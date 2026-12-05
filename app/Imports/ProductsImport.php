<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\ChildCategory;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Vendor;
use App\Models\Color;
use App\Models\Size;
use App\Models\ProductType;
use App\Models\InventoryStock;
use App\Models\StockLedger;
use App\Services\ProductPricingTaxService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use ZipArchive;

class ProductsImport
{
    private $embeddedImages = [];
    
    public function import($filePath, $originalName = null)
    {
        // Get extension from original filename if provided
        if ($originalName) {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        } else {
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        }
        
        // Log::info('Original filename: ' . ($originalName ?? 'none'));
        // Log::info('Detected extension: ' . $extension);
        
        // For Excel files (.xlsx), extract embedded images first with coordinate mapping
        if ($extension === 'xlsx') {
            $this->embeddedImages = $this->extractImagesFromExcel($filePath);
        }
        
        // For CSV files
        if ($extension === 'csv') {
            return $this->importCsv($filePath);
        }
        
        // For Excel files
        if (in_array($extension, ['xlsx', 'xls'])) {
            return $this->importExcel($filePath);
        }
        
        throw new \Exception('Unsupported file format: ' . $extension . '. Please use CSV format.');
    }

    public function getPreviewData($filePath, $originalName = null)
    {
        if ($originalName) {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        } else {
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        }

        // Log::info('Generating preview for file: ' . $filePath . ' (Extension: ' . $extension . ')');

        if ($extension === 'csv') {
            $data = $this->getPreviewCsv($filePath);
            // Log::info('CSV Preview generated. Headers count: ' . count($data['headers']) . ', Data rows: ' . count($data['data']));
            return $data;
        }

        if (in_array($extension, ['xlsx', 'xls'])) {
            $data = $this->getPreviewExcel($filePath, $originalName);
            // Log::info('Excel Preview generated. Headers count: ' . count($data['headers']) . ', Data rows: ' . count($data['data']));
            return $data;
        }

        throw new \Exception('Unsupported file format: ' . $extension);
    }

    private function getPreviewCsv($filePath)
    {
        $parsed = $this->readCsvFile($filePath, 1000);
        $headers = $parsed['headers'];
        $headerCount = count($headers);

        $imageColIndex = -1;
        foreach ($headers as $idx => $h) {
            if (in_array(strtolower(trim((string) $h)), ['image', 'image_url', 'img', 'product_image', 'thumb_image'], true)) {
                $imageColIndex = $idx;
                break;
            }
        }

        $data = [];
        foreach ($parsed['rows'] as $row) {
            $rowWithPadding = array_pad(array_slice($row, 0, $headerCount), $headerCount, '');

            if ($imageColIndex !== -1 && !empty($rowWithPadding[$imageColIndex])) {
                $rowWithPadding[$imageColIndex] = $this->resolvePreviewImageValue((string) $rowWithPadding[$imageColIndex]);
            }

            $data[] = $rowWithPadding;
        }

        return [
            'headers' => $headers,
            'data' => $data,
        ];
    }

    /**
     * Read CSV headers and non-empty rows with BOM stripping and delimiter detection.
     *
     * @return array{headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function readCsvFile(string $filePath, ?int $maxRows = null): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception('File not found: ' . $filePath);
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \Exception('Could not open file');
        }

        try {
            $firstLine = '';
            while (($line = fgets($handle)) !== false) {
                $cleanLine = preg_replace('/^\xEF\xBB\xBF/', '', $line);
                if (trim((string) $cleanLine) !== '') {
                    $firstLine = (string) $cleanLine;
                    break;
                }
            }

            if ($firstLine === '') {
                throw new \Exception('Could not read header row');
            }

            $delimiter = ',';
            $bestCount = substr_count($firstLine, ',');
            foreach ([';', "\t"] as $candidate) {
                $candidateCount = substr_count($firstLine, $candidate);
                if ($candidateCount > $bestCount) {
                    $delimiter = $candidate;
                    $bestCount = $candidateCount;
                }
            }

            rewind($handle);
            $headers = null;
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                }
                if (!empty(array_filter($row, static fn ($v): bool => trim((string) $v) !== ''))) {
                    $headers = array_map(static fn ($h): string => trim((string) $h), $row);
                    break;
                }
            }

            if (!$headers) {
                throw new \Exception('Could not read header row');
            }

            $rows = [];
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($maxRows !== null && count($rows) >= $maxRows) {
                    break;
                }
                if (empty(array_filter($row, static fn ($v): bool => trim((string) $v) !== ''))) {
                    continue;
                }
                $rows[] = $row;
            }

            return [
                'headers' => $headers,
                'rows' => $rows,
            ];
        } finally {
            fclose($handle);
        }
    }

    private function getPreviewExcel($filePath, ?string $originalName = null)
    {
        $parsed = $this->parseSpreadsheetViaPhpSpreadsheet($filePath, 1000);
        $headers = $parsed['headers'];
        $rows = $parsed['preview_rows'];

        $imageColIndex = -1;
        foreach ($headers as $idx => $h) {
            if (in_array(strtolower(trim((string) $h)), ['image', 'image_url', 'img', 'product_image', 'thumb_image'], true)) {
                $imageColIndex = $idx;
                break;
            }
        }

        $extension = $originalName
            ? strtolower(pathinfo($originalName, PATHINFO_EXTENSION))
            : strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        // Encode embedded images strictly in-memory for preview so storage stays clean before Confirm Import
        if ($imageColIndex !== -1 && empty($this->embeddedImages) && $extension === 'xlsx') {
            $this->embeddedImages = $this->extractImagesFromExcel($filePath, false);
        }

        $data = [];
        foreach ($rows as $rowEntry) {
            $rowData = $rowEntry['values'];
            $excelRowNum = $rowEntry['row_number'];

            if ($imageColIndex !== -1) {
                $cellVal = trim((string) ($rowData[$imageColIndex] ?? ''));
                $colLetter = $this->indexToColumnLetter($imageColIndex);
                $coordinate = $colLetter . $excelRowNum;
                $dispKey = $this->extractDispImgKey($cellVal);

                if (isset($this->embeddedImages[$coordinate]) && ($cellVal === '' || !filter_var($cellVal, FILTER_VALIDATE_URL))) {
                    $rowData[$imageColIndex] = $this->embeddedImages[$coordinate];
                } elseif ($dispKey !== null && isset($this->embeddedImages[$dispKey])) {
                    $rowData[$imageColIndex] = $this->embeddedImages[$dispKey];
                } elseif ($cellVal !== '') {
                    $rowData[$imageColIndex] = $this->resolvePreviewImageValue($cellVal);
                }
            }

            $data[] = $rowData;
        }

        return [
            'headers' => $headers,
            'data' => $data,
        ];
    }

    /**
     * Resolve local, storage, public, or remote image references for import preview display.
     */
    private function resolvePreviewImageValue(string $imageVal): string
    {
        $trimmed = trim($imageVal);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) || str_starts_with($trimmed, 'data:')) {
            return $trimmed;
        }

        $candidates = [
            $trimmed,
            Storage::disk('public')->path(ltrim($trimmed, '/')),
            public_path(ltrim($trimmed, '/')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate && file_exists($candidate) && is_file($candidate)) {
                return $this->convertToBase64($candidate);
            }
        }

        return $trimmed;
    }

    /**
     * Extract WPS/Office DISPIMG("ID_...", 1) image identifier if present.
     */
    private function extractDispImgKey(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (preg_match('/DISPIMG\("([^"]+)"/i', $value, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Import products accurately from .xlsx or .xls via PhpSpreadsheet.
     */
    private function importExcel($filePath)
    {
        $results = [
            'success' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
            'created_product_ids' => [],
        ];

        $parsed = $this->parseSpreadsheetViaPhpSpreadsheet($filePath);

        foreach ($parsed['mapped_rows'] as $entry) {
            $rowIndex = $entry['row_number'];
            $rowData = $entry['data'];

            try {
                $status = $this->processExcelRow($rowData, $rowIndex);
                if ($status === 'skipped') {
                    $results['skipped']++;
                } else {
                    $results['success']++;
                    if ($status instanceof Product) {
                        $results['created_product_ids'][] = (int) $status->id;
                    }
                }
            } catch (\Throwable $e) {
                $results['failed']++;
                $results['errors'][] = 'Row ' . $rowIndex . ': ' . $e->getMessage();
            }
        }

        $results['created_product_ids'] = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $results['created_product_ids']),
            static fn ($id): bool => $id > 0
        )));

        return $results;
    }

    /**
     * Parse .xlsx/.xls sheets using PhpSpreadsheet (handles RichText, formulas, dates, and blank rows accurately).
     *
     * @return array{headers: array<int, string>, preview_rows: array<int, array<string, mixed>>, mapped_rows: array<int, array<string, mixed>>}
     */
    private function parseSpreadsheetViaPhpSpreadsheet(string $filePath, ?int $maxRows = null): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow < 1 || $highestColumnIndex < 1) {
            throw new \Exception('No data found in Excel file.');
        }

        $headers = [];
        $normalizedHeaders = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $cell = $sheet->getCellByColumnAndRow($col, 1);
            $rawHeader = trim($this->extractSpreadsheetCellString($cell));
            $headers[] = $rawHeader;
            $normalizedHeaders[$col] = [
                'raw' => strtolower($rawHeader),
                'snake' => trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($rawHeader)), '_'),
                'letter' => Coordinate::stringFromColumnIndex($col),
            ];
        }

        $previewRows = [];
        $mappedRows = [];
        $count = 0;

        for ($row = 2; $row <= $highestRow; $row++) {
            if ($maxRows !== null && $count >= $maxRows) {
                break;
            }

            $values = [];
            $rowAssoc = [];
            $hasAnyContent = false;

            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $cell = $sheet->getCellByColumnAndRow($col, $row);
                $val = trim($this->extractSpreadsheetCellString($cell));
                if ($val !== '') {
                    $hasAnyContent = true;
                }
                $values[] = $val;

                $meta = $normalizedHeaders[$col];
                if ($meta['raw'] !== '') {
                    $rowAssoc[$meta['raw']] = $val;
                }
                if ($meta['snake'] !== '') {
                    $rowAssoc[$meta['snake']] = $val;
                }
                if (in_array($meta['snake'], ['image', 'image_url', 'img', 'product_image', 'thumb_image'], true)) {
                    $rowAssoc['_image_coordinate'] = $meta['letter'] . $row;
                }
            }

            if (!$hasAnyContent) {
                continue;
            }

            $previewRows[] = [
                'row_number' => $row,
                'values' => $values,
            ];
            $mappedRows[] = [
                'row_number' => $row,
                'data' => $rowAssoc,
            ];
            $count++;
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'headers' => $headers,
            'preview_rows' => $previewRows,
            'mapped_rows' => $mappedRows,
        ];
    }

    private function extractSpreadsheetCellString($cell): string
    {
        if (!$cell) {
            return '';
        }

        $raw = $cell->getValue();
        if ($raw instanceof RichText) {
            return $raw->getPlainText();
        }

        if ($cell->isFormula()) {
            try {
                $calc = $cell->getCalculatedValue();
                if ($calc instanceof RichText) {
                    return $calc->getPlainText();
                }

                return (string) ($calc ?? '');
            } catch (\Throwable $e) {
                return (string) ($cell->getFormattedValue() ?? '');
            }
        }

        if (is_bool($raw)) {
            return $raw ? '1' : '0';
        }

        if ($raw === null) {
            return '';
        }

        return (string) $raw;
    }

    private function parseDecimal($value, float $default = 0.0): float
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $withoutThousands = str_replace(',', '', trim((string) $value));
        if (preg_match('/-?\d+(?:\.\d+)?/', $withoutThousands, $matches)) {
            return (float) $matches[0];
        }

        return $default;
    }
    
    private function processExcelRow($rowData, $excelRowIndex = null)
    {
        DB::beginTransaction();
        
        try {
            // Map Excel columns
            $getValue = function($key, $default = null) use ($rowData) {
                // Try multiple column variations based on the key
                $keyVariations = [];
                
                if ($key === 'name') {
                    $keyVariations = ['name', 'product_name', 'item_name', 'item', 'title'];
                } elseif ($key === 'product_number') {
                    $keyVariations = ['product_number', 'sku', 'item_no', 'item_number', 'article_no', 'model_no', 'code'];
                } elseif ($key === 'purchase_price') {
                    $keyVariations = ['purchase_price', 'unit_cost', 'unit_price', 'cost_price', 'fob_price'];
                } elseif ($key === 'price') {
                    $keyVariations = ['price', 'selling_price', 'sales_price', 'retail_price', 'outlet_customer_price'];
                } elseif ($key === 'outlet_price') {
                    $keyVariations = ['outlet_price', 'wholesale_price', 'whole_sale_price', 'b2b_price'];
                } elseif ($key === 'qty') {
                    $keyVariations = ['qty', 'quantity', 'stock', 'opening_stock', 'total_qty'];
                } elseif ($key === 'color_name') {
                    $keyVariations = ['color_name', 'color', 'colour', 'variant_1_color_name', 'variant_1_color'];
                } elseif ($key === 'size_name') {
                    $keyVariations = ['size_name', 'size', 'variant_1_size_name', 'variant_1_size'];
                } elseif ($key === 'variant_price') {
                    $keyVariations = ['variant_price', 'var_price', 'vprice', 'selling_price', 'variant_1_price', 'variant_1_selling_price', 'variant_1_size_price'];
                } elseif ($key === 'variant_outlet_price') {
                    $keyVariations = ['variant_outlet_price', 'variant_outlet', 'wholesale_price', 'whole_sale_price', 'variant_1_outlet_price', 'variant_1_wholesale_price'];
                } elseif ($key === 'variant_qty') {
                    $keyVariations = ['variant_qty', 'variant_quantity', 'var_qty', 'vqty', 'variant_1_qty', 'variant_1_size_qty'];
                } elseif ($key === 'image') {
                    $keyVariations = ['image', 'image_url', 'img', 'product_image', 'thumb_image'];
                } elseif ($key === 'product_type') {
                    $keyVariations = ['product_type', 'producttype', 'type', 'product_type_name'];
                } elseif ($key === 'minimum_order_qty') {
                    $keyVariations = ['minimum_order_qty', 'min_order_qty', 'minimum_qty', 'minimum_order_quantity', 'moq'];
                } elseif ($key === 'custom_label') {
                    $keyVariations = ['custom_label', 'customlabel', 'label', 'customer_label'];
                } else {
                    $keyVariations = [$key, str_replace('_', '', $key), str_replace(' ', '_', $key)];
                }
                
                foreach ($keyVariations as $k) {
                    if (isset($rowData[$k]) && trim((string) $rowData[$k]) !== '') {
                        return trim((string) $rowData[$k]);
                    }
                    if (isset($rowData[strtolower($k)]) && trim((string) $rowData[strtolower($k)]) !== '') {
                        return trim((string) $rowData[strtolower($k)]);
                    }
                }
                return $default;
            };

            $name = $getValue('name');
            $productNumber = $getValue('product_number');
            if (empty($name)) {
                DB::rollBack();
                return 'skipped';
            }
            
            // Get image - use coordinate if available
            $imagePath = null;
            $imageValue = $getValue('image');
            $coordinate = $rowData['_image_coordinate'] ?? null;
            
            // Log::info("Image Processing Check - Row {$excelRowIndex}: imageValue='" . ($imageValue ?? 'null') . "', coordinate='" . ($coordinate ?? 'null') . "'");
            // Log::info("Embedded images keys: " . json_encode(array_keys($this->embeddedImages)));
            
            if (!empty($imageValue) || !empty($coordinate)) {
                $imagePath = $this->handleImage($imageValue, $coordinate);
                // Log::info("Image Processing Match Found - Result: " . ($imagePath ?: 'FAILED'));
            } else {
                // Log::info("Image Processing - No value or coordinate for row {$excelRowIndex}");
            }
            
            // ========== Duplicate Check (OR Logic) ==========
            // Log::info('Excel - Product name: ' . $name . ', product_number: ' . ($productNumber ?? 'empty'));

            $existingQuery = Product::query();
            $existingQuery->where(function($q) use ($name, $productNumber) {
                if (!empty($name)) {
                    $q->where('name', $name);
                }
                if (!empty($productNumber)) {
                    $q->orWhere('product_number', $productNumber);
                }
            });

            if ($existingQuery->exists()) {
                DB::rollBack();
                // Log::info('Excel - Skipped: Product with same name or number already exists.');
                return 'skipped';
            }
            
            $product = new Product();
            $product->thumb_image = $imagePath;
            $product->name = $name;
            $product->slug = Str::slug($name) ?: Str::random(8);
            $product->product_number = $productNumber;
            
            // Create new product attributes
            $product->category_id = null;
            $product->sub_category_id = null;
            $product->child_category_id = null;
            $product->brand_id = null;
            $product->vendor_id = null;
            $product->unit_id = null;
            $product->long_description = $getValue('description') ?? $getValue('long_description');
            $product->barcode = $getValue('barcode');
            $product->self_number = $getValue('self_number');
            $product->custom_label = $getValue('custom_label');
            $product->status = intval($getValue('status', 1));
            $product->qty = max(0, intval($this->parseDecimal($getValue('qty'), 0.0)));
            $this->applyPricingAndTax($product, $getValue);
            
            // ========== Look up Category, Brand, Vendor, Unit ==========
            // Category
            $catId = $getValue('category_id');
            if (!empty($catId)) {
                $category = Category::find($catId);
                $product->category_id = $category ? $category->id : null;
            } else {
                $catName = $getValue('category_name');
                // Log::info('Excel - Looking up category: ' . ($catName ?? 'not provided'));
                if (!empty($catName)) {
                    $category = Category::where('name', 'like', '%' . $catName . '%')->first();
                    $product->category_id = $category ? $category->id : null;
                    // Log::info('Excel - Category result: ' . ($category ? $category->name : 'NOT FOUND'));
                }
            }
            
            // Sub Category
            if ($product->category_id) {
                $subCatId = $getValue('sub_category_id');
                if (!empty($subCatId)) {
                    $subCategory = SubCategory::find($subCatId);
                    $product->sub_category_id = $subCategory ? $subCategory->id : null;
                } else {
                    $subCatName = $getValue('sub_category_name');
                    if (!empty($subCatName)) {
                        $subCategory = SubCategory::where('name', 'like', '%' . $subCatName . '%')
                            ->where('category_id', $product->category_id)
                            ->first();
                        $product->sub_category_id = $subCategory ? $subCategory->id : null;
                    }
                }
                
                // Child Category
                if ($product->sub_category_id) {
                    $childCatId = $getValue('child_category_id');
                    if (!empty($childCatId)) {
                        $childCategory = ChildCategory::find($childCatId);
                        $product->child_category_id = $childCategory ? $childCategory->id : null;
                    } else {
                        $childCatName = $getValue('child_category_name');
                        if (!empty($childCatName)) {
                            $childCategory = ChildCategory::where('name', 'like', '%' . $childCatName . '%')
                                ->where('sub_category_id', $product->sub_category_id)
                                ->first();
                            $product->child_category_id = $childCategory ? $childCategory->id : null;
                        }
                    }
                }
            }
            
            // Brand
            $brandIdVal = $getValue('brand_id');
            if (!empty($brandIdVal)) {
                $brand = Brand::find($brandIdVal);
                $product->brand_id = $brand ? $brand->id : null;
            } else {
                $brandName = $getValue('brand_name');
                // Log::info('Excel - Looking up brand: ' . ($brandName ?? 'not provided'));
                if (!empty($brandName)) {
                    $brand = Brand::where('name', 'like', '%' . $brandName . '%')->first();
                    $product->brand_id = $brand ? $brand->id : null;
                    // Log::info('Excel - Brand result: ' . ($brand ? $brand->name : 'NOT FOUND'));
                }
            }
            
            // Vendor
            $vendorIdVal = $getValue('vendor_id');
            if (!empty($vendorIdVal)) {
                $vendor = Vendor::find($vendorIdVal);
                $product->vendor_id = $vendor ? $vendor->id : null;
            } else {
                $vendorName = $getValue('vendor_name');
                // Log::info('Excel - Looking up vendor: ' . ($vendorName ?? 'not provided'));
                if (!empty($vendorName)) {
                    $vendor = Vendor::where('shop_name', 'like', '%' . $vendorName . '%')->first();
                    $product->vendor_id = $vendor ? $vendor->id : null;
                    // Log::info('Excel - Vendor result: ' . ($vendor ? $vendor->shop_name : 'NOT FOUND'));
                }
            }
            
            // Unit
            $unitIdVal = $getValue('unit_id');
            if (!empty($unitIdVal)) {
                $unit = Unit::find($unitIdVal);
                $product->unit_id = $unit ? $unit->id : null;
            } else {
                $unitName = $getValue('unit_name');
                if (!empty($unitName)) {
                    $unit = Unit::where('name', 'like', '%' . $unitName . '%')->first();
                    $product->unit_id = $unit ? $unit->id : null;
                }
            }
            // Product Type
            $product->product_type = $getValue('product_type');
            $productTypeId = $getValue('product_type_id');
            if (!empty($productTypeId) && ProductType::find((int) $productTypeId)) {
                $product->product_type_id = (int) $productTypeId;
            } else {
                $product->product_type_id = null;
            }
            $product->minimum_order_qty = max(1, intval($getValue('minimum_order_qty', 1)));
            
            $product->save();

            $this->createOpeningStock($product);
            $this->importVariantsFromGetter($product, array_keys($rowData), $getValue);
            DB::commit();
            return $product;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    public function importCsv($filePath)
    {
        $results = [
            'success' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
            'created_product_ids' => [],
        ];

        $parsed = $this->readCsvFile($filePath);
        $headers = array_map(static fn ($h): string => strtolower(trim((string) $h)), $parsed['headers']);
        $columnMap = $this->mapColumns($headers);

        $rowNumber = 1;
        foreach ($parsed['rows'] as $row) {
            $rowNumber++;

            try {
                $status = $this->processRow($row, $columnMap);
                if ($status === 'skipped') {
                    $results['skipped']++;
                } else {
                    $results['success']++;
                    if ($status instanceof Product) {
                        $results['created_product_ids'][] = (int) $status->id;
                    }
                }
            } catch (\Throwable $e) {
                $results['failed']++;
                $results['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                Log::error("Import Error Row {$rowNumber}: " . $e->getMessage());
            }

            if ($rowNumber % 100 === 0) {
                gc_collect_cycles();
            }
        }

        $results['created_product_ids'] = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $results['created_product_ids']),
            static fn ($id): bool => $id > 0
        )));

        return $results;
    }
    
    private function mapColumns($headers)
    {
        $map = [];
        
        // Log::info('Received headers from file: ' . implode(', ', array_map('trim', $headers)));
        
        foreach ($headers as $index => $header) {
            $header = strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $header)));
            
            // Name
            if (in_array($header, ['name', 'product_name', 'product'])) {
                $map['name'] = $index;
            }
            // Category
            elseif (in_array($header, ['category_id', 'categoryid'])) {
                $map['category_id'] = $index;
            }
            elseif (in_array($header, ['category_name', 'category', 'cat_name'])) {
                $map['category_name'] = $index;
            }
            // Sub Category
            elseif (in_array($header, ['sub_category_id', 'subcategoryid'])) {
                $map['sub_category_id'] = $index;
            }
            elseif (in_array($header, ['sub_category_name', 'sub_category', 'subcat_name'])) {
                $map['sub_category_name'] = $index;
            }
            // Brand
            elseif (in_array($header, ['brand_id', 'brandid'])) {
                $map['brand_id'] = $index;
            }
            elseif (in_array($header, ['brand_name', 'brand'])) {
                $map['brand_name'] = $index;
            }
            // Vendor
            elseif (in_array($header, ['vendor_id', 'vendorid'])) {
                $map['vendor_id'] = $index;
            }
            elseif (in_array($header, ['vendor_name', 'vendor'])) {
                $map['vendor_name'] = $index;
            }
            // Unit
            elseif (in_array($header, ['unit_id', 'unitid'])) {
                $map['unit_id'] = $index;
            }
            elseif (in_array($header, ['unit_name', 'unit'])) {
                $map['unit_name'] = $index;
            }
            // Product Type
            elseif (in_array($header, ['product_type_name', 'product_type', 'producttype', 'type'])) {
                $map['product_type'] = $index;
            }
            elseif (in_array($header, ['product_type_id', 'producttype_id'])) {
                $map['product_type_id'] = $index;
            }
            // Custom Label
            elseif (in_array($header, ['custom_label', 'customlabel', 'label', 'customer_label'])) {
                $map['custom_label'] = $index;
            }
            // Minimum Order Qty
            elseif (in_array($header, ['minimum_order_qty', 'min_order_qty', 'minimum_qty', 'minimum_order_quantity'])) {
                $map['minimum_order_qty'] = $index;
            }
            // Self Number
            elseif (in_array($header, ['self_number', 'selfnumber', 'self_no'])) {
                $map['self_number'] = $index;
            }
            // Child Category
            elseif (in_array($header, ['child_category_id', 'childcategoryid'])) {
                $map['child_category_id'] = $index;
            }
            elseif (in_array($header, ['child_category_name', 'child_category', 'childcat_name'])) {
                $map['child_category_name'] = $index;
            }
            // Other fields
            elseif ($header === 'product_number' || $header === 'product_no') {
                $map['product_number'] = $index;
            }
            elseif ($header === 'barcode') {
                $map['barcode'] = $index;
            }
            elseif (in_array($header, ['description', 'long_description', 'long_desc'])) {
                $map['long_description'] = $index;
            }
            elseif (in_array($header, ['purchase_price', 'unit_cost', 'unit_price', 'cost_price', 'cost', 'fob_price'])) {
                $map['purchase_price'] = $index;
            }
            elseif (in_array($header, ['price', 'sale_price', 'selling_price', 'sales_price', 'retail_price', 'outlet_customer_price'])) {
                $map['price'] = $index;
            }
            elseif (in_array($header, ['outlet_price', 'outlet', 'wholesale_price', 'whole_sale_price', 'b2b_price'])) {
                $map['outlet_price'] = $index;
            }
            elseif (in_array($header, ['qty', 'quantity', 'stock', 'opening_stock', 'total_qty'])) {
                $map['qty'] = $index;
            }
            elseif (in_array($header, ['image', 'image_url', 'img', 'thumb_image', 'product_image'])) {
                $map['image'] = $index;
            }
            elseif (in_array($header, ['raw_material_cost', 'material_cost'])) {
                $map['raw_material_cost'] = $index;
            }
            elseif (in_array($header, ['transport_cost', 'transport'])) {
                $map['transport_cost'] = $index;
            }
            elseif ($header === 'tax') {
                $map['tax'] = $index;
            }
            elseif (in_array($header, ['tax_type', 'taxtype'])) {
                $map['tax_type'] = $index;
            }
            elseif (in_array($header, ['tax_rate', 'taxrate', 'tax_percent', 'tax_percentage'])) {
                $map['tax_rate'] = $index;
            }
            elseif (in_array($header, ['discount_type', 'discounttype'])) {
                $map['discount_type'] = $index;
            }
            elseif (in_array($header, ['discount', 'discount_value'])) {
                $map['discount'] = $index;
            }
            elseif (in_array($header, ['vat_type', 'vattype'])) {
                $map['vat_type'] = $index;
            }
            elseif (in_array($header, ['vat_value', 'vatvalue', 'vat', 'vat_rate'])) {
                $map['vat_value'] = $index;
            }
            elseif ($header === 'status') {
                $map['status'] = $index;
            }
            // Variant fields (single/fallback)
            elseif (in_array($header, ['color_name', 'color', 'colour'])) {
                $map['color_name'] = $index;
            }
            elseif (in_array($header, ['size_name', 'size'])) {
                $map['size_name'] = $index;
            }
            elseif (in_array($header, ['variant_price', 'selling_price'])) {
                $map['variant_price'] = $index;
            }
            elseif (in_array($header, ['variant_outlet_price', 'variant_outlet', 'wholesale_price', 'whole_sale_price'])) {
                $map['variant_outlet_price'] = $index;
            }
            elseif (in_array($header, ['variant_qty', 'variant_quantity'])) {
                $map['variant_qty'] = $index;
            }
            // Combined variant format:
            // variant_1_color_name, variant_1_size_name, variant_1_qty, variant_1_outlet_price, variant_1_price
            elseif (preg_match('/^variant_(\d+)_(color_name|color|colour)$/', $header, $matches)) {
                $map['variant_' . $matches[1] . '_color_name'] = $index;
            }
            elseif (preg_match('/^variant_(\d+)_(size_name|size)$/', $header, $matches)) {
                $map['variant_' . $matches[1] . '_size_name'] = $index;
            }
            elseif (preg_match('/^variant_(\d+)_(qty|quantity|stock|size_qty)$/', $header, $matches)) {
                $map['variant_' . $matches[1] . '_qty'] = $index;
            }
            elseif (preg_match('/^variant_(\d+)_(outlet_price|outlet|wholesale_price|whole_sale_price)$/', $header, $matches)) {
                $map['variant_' . $matches[1] . '_outlet_price'] = $index;
            }
            elseif (preg_match('/^variant_(\d+)_(price|selling_price|size_price)$/', $header, $matches)) {
                $map['variant_' . $matches[1] . '_price'] = $index;
            }
            // Alternate indexed format:
            // color_name_1, size_name_1, qty_1, outlet_price_1, price_1
            elseif (preg_match('/^(color_name|color|colour)_(\d+)$/', $header, $matches)) {
                $map['variant_' . $matches[2] . '_color_name'] = $index;
            }
            elseif (preg_match('/^(size_name|size)_(\d+)$/', $header, $matches)) {
                $map['variant_' . $matches[2] . '_size_name'] = $index;
            }
            elseif (preg_match('/^(qty|quantity|stock)_(\d+)$/', $header, $matches)) {
                $map['variant_' . $matches[2] . '_qty'] = $index;
            }
            elseif (preg_match('/^(outlet_price|outlet|wholesale_price|whole_sale_price)_(\d+)$/', $header, $matches)) {
                $map['variant_' . $matches[2] . '_outlet_price'] = $index;
            }
            elseif (preg_match('/^(price|selling_price|size_price)_(\d+)$/', $header, $matches)) {
                $map['variant_' . $matches[2] . '_price'] = $index;
            }
        }
        
        // Log::info('Mapped columns: ' . json_encode($map));
        
        return $map;
    }
    
    private function processRow($row, $columnMap)
    {
        DB::beginTransaction();
        
        try {
            // Get values from row
            $getValue = function($key, $default = null) use ($row, $columnMap) {
                // Try to find the key in columnMap
                if (!isset($columnMap[$key]) || !isset($row[$columnMap[$key]])) {
                    // Try variations for color and size
                    if ($key === 'color_name') {
                        $altKeys = ['color', 'colour', 'variant_1_color_name', 'variant_1_color'];
                    } elseif ($key === 'size_name') {
                        $altKeys = ['size', 'variant_1_size_name', 'variant_1_size'];
                    } elseif ($key === 'variant_price') {
                        $altKeys = ['variant_price', 'selling_price'];
                    } elseif ($key === 'variant_outlet_price') {
                        $altKeys = ['variant_outlet_price', 'variant_outlet', 'wholesale_price', 'whole_sale_price'];
                    } elseif ($key === 'variant_qty') {
                        $altKeys = ['variant_qty', 'variant_quantity'];
                    } elseif ($key === 'minimum_order_qty') {
                        $altKeys = ['minimum_order_qty', 'min_order_qty', 'minimum_qty', 'minimum_order_quantity'];
                    } elseif ($key === 'image') {
                        $altKeys = ['image', 'image_url', 'img', 'thumb_image', 'product_image'];
                    } elseif ($key === 'product_type') {
                        $altKeys = ['product_type', 'producttype', 'type', 'product_type_name'];
                    } elseif ($key === 'custom_label') {
                        $altKeys = ['custom_label', 'customlabel', 'label', 'customer_label'];
                    } else {
                        $altKeys = [];
                    }
                    
                    foreach ($altKeys as $altKey) {
                        if (isset($columnMap[$altKey]) && isset($row[$columnMap[$altKey]])) {
                            return trim($row[$columnMap[$altKey]]);
                        }
                    }
                    
                    return $default;
                }
                return trim($row[$columnMap[$key]]);
            };
            
            // ========== Image Handle ==========
            $imagePath = null;
            $imageUrl = $getValue('image');
            // Log::info("Image Processing - CSV Row: imageValue='{$imageUrl}'");
            if (!empty($imageUrl)) {
                $imagePath = $this->handleImage($imageUrl);
                // Log::info("Image Processing - Result: " . ($imagePath ?: 'NULL'));
            }

            // ========== Category ID ==========
            $categoryId = null;
            $catId = $getValue('category_id');
            if (!empty($catId)) {
                $category = Category::find($catId);
                $categoryId = $category ? $category->id : null;
            } else {
                $catName = $getValue('category_name');
                // Log::info('Looking for category: ' . ($catName ?? 'not provided'));
                if (!empty($catName)) {
                    $category = Category::where('name', 'like', '%' . $catName . '%')->first();
                    $categoryId = $category ? $category->id : null;
                    // Log::info('Category found: ' . ($category ? $category->name : 'not found'));
                }
            }

            // ========== Sub Category ID ==========
            $subCategoryId = null;
            $subCatId = $getValue('sub_category_id');
            if (!empty($subCatId)) {
                $subCategoryId = $subCatId;
            } else {
                $subCatName = $getValue('sub_category_name');
                if (!empty($subCatName) && $categoryId) {
                    $subCategory = SubCategory::where('category_id', $categoryId)
                        ->where('name', 'like', '%' . $subCatName . '%')
                        ->first();
                    $subCategoryId = $subCategory ? $subCategory->id : null;
                }
            }

            // ========== Child Category ID ==========
            $childCategoryId = null;
            $childCatId = $getValue('child_category_id');
            if (!empty($childCatId)) {
                $childCategoryId = $childCatId;
            } else {
                $childCatName = $getValue('child_category_name');
                if (!empty($childCatName) && $subCategoryId) {
                    $childCategory = ChildCategory::where('sub_category_id', $subCategoryId)
                        ->where('name', 'like', '%' . $childCatName . '%')
                        ->first();
                    $childCategoryId = $childCategory ? $childCategory->id : null;
                }
            }

            // ========== Brand ID ==========
            $brandId = null;
            $brandIdVal = $getValue('brand_id');
            if (!empty($brandIdVal)) {
                $brand = Brand::find($brandIdVal);
                $brandId = $brand ? $brand->id : null;
            } else {
                $brandName = $getValue('brand_name');
                // Log::info('Looking for brand: ' . ($brandName ?? 'not provided'));
                if (!empty($brandName)) {
                    $brand = Brand::where('name', 'like', '%' . $brandName . '%')->first();
                    $brandId = $brand ? $brand->id : null;
                    // Log::info('Brand found: ' . ($brand ? $brand->name : 'not found'));
                }
            }

            // ========== Vendor ID ==========
            $vendorId = null;
            $vendorIdVal = $getValue('vendor_id');
            if (!empty($vendorIdVal)) {
                $vendor = Vendor::find($vendorIdVal);
                $vendorId = $vendor ? $vendor->id : null;
            } else {
                $vendorName = $getValue('vendor_name');
                if (!empty($vendorName)) {
                    $vendor = Vendor::where('shop_name', 'like', '%' . $vendorName . '%')->first();
                    $vendorId = $vendor ? $vendor->id : null;
                }
            }

            // ========== Unit ID ==========
            $unitId = null;
            $unitIdVal = $getValue('unit_id');
            if (!empty($unitIdVal)) {
                $unit = Unit::find($unitIdVal);
                $unitId = $unit ? $unit->id : null;
            } else {
                $unitName = $getValue('unit_name');
                if (!empty($unitName)) {
                    $unit = Unit::where('name', 'like', '%' . $unitName . '%')->first();
                    $unitId = $unit ? $unit->id : null;
                }
            }
            
            // ========== Product Type ==========
            
            $productTypeNameRaw = $getValue('product_type');

            // ========== Duplicate Check (OR Logic) ==========
            $name = $getValue('name');
            $productNumber = $getValue('product_number');
            if (empty($name)) {
                DB::rollBack();
                return 'skipped';
            }
            
            $existingQuery = Product::query();
            $existingQuery->where(function($q) use ($name, $productNumber) {
                if (!empty($name)) {
                    $q->where('name', $name);
                }
                if (!empty($productNumber)) {
                    $q->orWhere('product_number', $productNumber);
                }
            });

            if ($existingQuery->exists()) {
                DB::rollBack();
                // Log::info('CSV - Skipped: Product with same name or number already exists.');
                return 'skipped';
            }

            // ========== Create Product ==========
            $product = new Product();
            $product->thumb_image = $imagePath;
            $product->name = $name;
            $product->slug = Str::slug($name) ?: Str::random(8);
            $product->category_id = $categoryId;
            $product->sub_category_id = $subCategoryId;
            $product->child_category_id = $childCategoryId;
            $product->brand_id = $brandId;
            $product->vendor_id = $vendorId;
            $product->unit_id = $unitId;
            $product->product_type = $productTypeNameRaw;
            $productTypeId = $getValue('product_type_id');
            if (!empty($productTypeId) && ProductType::find((int) $productTypeId)) {
                $product->product_type_id = (int) $productTypeId;
            } else {
                $product->product_type_id = null;
            }
            $product->product_number = $productNumber;
            $product->long_description = $getValue('long_description');
            $product->barcode = $getValue('barcode');
            $product->self_number = $getValue('self_number');
            $product->custom_label = $getValue('custom_label');
            $product->status = intval($getValue('status', 1));
            $product->minimum_order_qty = max(1, intval($getValue('minimum_order_qty', 1)));
            $product->qty = max(0, intval($this->parseDecimal($getValue('qty'), 0.0)));
            $this->applyPricingAndTax($product, $getValue);
            $product->save();

            $this->createOpeningStock($product);
            $this->importVariantsFromGetter($product, array_keys($columnMap), $getValue);

            DB::commit();
            return $product;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Normalize and assign pricing, independent Product tax, discount, and VAT attributes.
     */
    private function applyPricingAndTax(Product $product, callable $getValue): void
    {
        $parsedPurchasePrice = $this->parseDecimal($getValue('purchase_price'), 0.0);
        $product->price = $this->parseDecimal($getValue('price'), 0.0);
        $product->outlet_price = $this->parseDecimal($getValue('outlet_price'), 0.0);

        $pricingTaxService = app(ProductPricingTaxService::class);
        $rawMat = max(0.0, $this->parseDecimal($getValue('raw_material_cost'), 0.0));
        $transCost = max(0.0, $this->parseDecimal($getValue('transport_cost'), 0.0));

        $taxRateRaw = $getValue('tax_rate');
        $taxAmountRaw = $getValue('tax');
        $taxConfig = $pricingTaxService->normalizeProductTaxInput(
            $getValue('tax_type'),
            $taxRateRaw !== null && $taxRateRaw !== '' ? $this->parseDecimal($taxRateRaw, 0.0) : null,
            $taxAmountRaw !== null && $taxAmountRaw !== '' ? $this->parseDecimal($taxAmountRaw, 0.0) : null
        );

        // Keep fallback aligned with independent Product Tax (tax is already its final amount)
        if ($parsedPurchasePrice <= 0.0 && ($rawMat + $transCost) > 0.0) {
            $parsedPurchasePrice = round($rawMat + $transCost + $taxConfig['tax'], 2);
        }

        $product->purchase_price = $parsedPurchasePrice;
        $product->raw_material_cost = $rawMat;
        $product->transport_cost = $transCost;
        $product->tax_id = $taxConfig['tax_id'];
        $product->tax_type = $taxConfig['tax_type'];
        $product->tax_rate = $taxConfig['tax_rate'];
        $product->tax = $taxConfig['tax'];

        $discountConfig = $pricingTaxService->normalizeDiscountInput(
            $getValue('discount_type'),
            $this->parseDecimal($getValue('discount'), 0.0)
        );
        $vatConfig = $pricingTaxService->normalizeVatInput(
            $getValue('vat_type'),
            $this->parseDecimal($getValue('vat_value'), 0.0)
        );

        $product->discount_type = $discountConfig['type'];
        $product->discount = $discountConfig['value'];
        $product->vat_type = $vatConfig['type'];
        $product->vat_value = $vatConfig['value'];
    }

    /**
     * Record initial warehouse stock and ledger entry when product opening qty > 0.
     */
    private function createOpeningStock(Product $product): void
    {
        if ($product->qty <= 0) {
            return;
        }

        $stock = InventoryStock::firstOrCreate([
            'product_id' => $product->id,
            'variant_id' => null,
            'outlet_id' => 1,
        ]);
        $stock->increment('quantity', $product->qty);

        StockLedger::create([
            'product_id' => $product->id,
            'variant_id' => null,
            'outlet_id' => 1,
            'reference_type' => 'opening',
            'reference_id' => $product->id,
            'in_qty' => $product->qty,
            'out_qty' => 0,
            'balance_qty' => $stock->quantity,
            'date' => date('Y-m-d'),
        ]);
    }

    /**
     * Create combined color/size variants (or single fallback variant) with formatted number parsing.
     *
     * @param array<int, string> $availableKeys
     */
    private function importVariantsFromGetter(Product $product, array $availableKeys, callable $getValue): void
    {
        $variantsAddedCount = 0;
        $variantIndexes = $this->collectVariantIndexes($availableKeys);
        $lastColorName = null;
        $lastSizeName = null;

        foreach ($variantIndexes as $i) {
            $varColorName = $this->getVariantFieldValue($getValue, $i, [
                'variant_{i}_color_name',
                'variant_{i}_color',
                'color_name_{i}',
                'color_{i}',
            ]);
            $varSizeName = $this->getVariantFieldValue($getValue, $i, [
                'variant_{i}_size_name',
                'variant_{i}_size',
                'size_name_{i}',
                'size_{i}',
            ]);

            if (($varColorName === null || $varColorName === '') && $varSizeName !== null && $lastColorName !== null) {
                $varColorName = $lastColorName;
            }
            if (($varSizeName === null || $varSizeName === '') && $varColorName !== null && $lastSizeName !== null) {
                $varSizeName = $lastSizeName;
            }
            if ($varColorName !== null && $varColorName !== '') {
                $lastColorName = $varColorName;
            }
            if ($varSizeName !== null && $varSizeName !== '') {
                $lastSizeName = $varSizeName;
            }

            $varQtyRaw = $this->getVariantFieldValue($getValue, $i, [
                'variant_{i}_qty',
                'variant_{i}_quantity',
                'variant_{i}_stock',
                'qty_{i}',
                'quantity_{i}',
                'stock_{i}',
                'variant_{i}_size_qty',
            ]);
            $varOutletPriceRaw = $this->getVariantFieldValue($getValue, $i, [
                'variant_{i}_outlet_price',
                'variant_{i}_outlet',
                'variant_{i}_wholesale_price',
                'variant_{i}_whole_sale_price',
                'outlet_price_{i}',
                'outlet_{i}',
                'wholesale_price_{i}',
                'whole_sale_price_{i}',
            ]);
            $varPriceRaw = $this->getVariantFieldValue($getValue, $i, [
                'variant_{i}_price',
                'variant_{i}_selling_price',
                'price_{i}',
                'selling_price_{i}',
                'variant_{i}_size_price',
            ]);

            $created = $this->createCombinedVariant(
                $product,
                $varColorName,
                $varSizeName,
                $varPriceRaw !== null && $varPriceRaw !== '' ? $this->parseDecimal($varPriceRaw, 0.0) : null,
                $varOutletPriceRaw !== null && $varOutletPriceRaw !== '' ? $this->parseDecimal($varOutletPriceRaw, 0.0) : null,
                $varQtyRaw !== null && $varQtyRaw !== '' ? max(0, intval($this->parseDecimal($varQtyRaw, 0.0))) : 0
            );

            if ($created) {
                $variantsAddedCount++;
            }
        }

        if ($variantsAddedCount === 0) {
            $colorName = $getValue('color_name');
            $sizeName = $getValue('size_name');
            $variantPrice = $getValue('variant_price');
            $variantOutletPrice = $getValue('variant_outlet_price');
            $variantQty = $getValue('variant_qty', 0);

            $this->createCombinedVariant(
                $product,
                $colorName,
                $sizeName,
                $variantPrice !== null && $variantPrice !== '' ? $this->parseDecimal($variantPrice, 0.0) : null,
                $variantOutletPrice !== null && $variantOutletPrice !== '' ? $this->parseDecimal($variantOutletPrice, 0.0) : null,
                max(0, intval($this->parseDecimal($variantQty, 0.0)))
            );
        }
    }

    /**
     * Collect variant indexes from headers/keys.
     *
     * @param array<int, string> $keys
     * @return array<int, int>
     */
    private function collectVariantIndexes(array $keys): array
    {
        $indexes = [];

        foreach ($keys as $key) {
            $normalized = strtolower(trim((string) $key));

            if (preg_match('/^variant_(\d+)_(color_name|color|colour|size_name|size|qty|quantity|stock|wholesale_price|whole_sale_price|price|selling_price|outlet_price|outlet|size_price|size_qty)$/', $normalized, $match)) {
                $indexes[(int) $match[1]] = true;
                continue;
            }

            if (preg_match('/^(color_name|color|colour|size_name|size|qty|quantity|stock|wholesale_price|whole_sale_price|price|selling_price|outlet_price|outlet)_(\d+)$/', $normalized, $match)) {
                $indexes[(int) $match[2]] = true;
            }
        }

        $indexes = array_keys($indexes);
        sort($indexes);

        return $indexes;
    }

    /**
     * Read first non-empty value from multiple indexed variant key patterns.
     */
    private function getVariantFieldValue(callable $getter, int $index, array $patterns): ?string
    {
        foreach ($patterns as $pattern) {
            $key = str_replace('{i}', (string) $index, $pattern);
            $value = $getter($key, null);

            if ($value === null) {
                continue;
            }

            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function createCombinedVariant(
        Product $product,
        ?string $colorName,
        ?string $sizeName,
        ?float $variantPrice,
        ?float $variantOutletPrice,
        int $qty
    ): bool {
        $colorName = trim((string) $colorName);
        $sizeName = trim((string) $sizeName);

        if ($colorName === '' && $sizeName === '') {
            return false;
        }

        $colorId = null;
        if ($colorName !== '') {
            $color = Color::whereRaw('LOWER(name) = ?', [strtolower($colorName)])->first();
            if (!$color) {
                $color = Color::create(['name' => $colorName, 'status' => 1]);
            }
            $colorId = $color->id;
            $colorName = $color->name;
        }

        $sizeId = null;
        if ($sizeName !== '') {
            $size = Size::whereRaw('LOWER(name) = ?', [strtolower($sizeName)])->first();
            if (!$size) {
                $size = Size::create(['name' => $sizeName, 'status' => 1]);
            }
            $sizeId = $size->id;
            $sizeName = $size->name;
        }

        $existingVariant = ProductVariant::where('product_id', $product->id)
            ->where('color_id', $colorId)
            ->where('size_id', $sizeId)
            ->first();

        if ($existingVariant) {
            return false;
        }

        $productVariant = new ProductVariant();
        $productVariant->product_id = $product->id;
        $productVariant->color_id = $colorId;
        $productVariant->size_id = $sizeId;
        $productVariant->color = $colorName !== '' ? $colorName : null;
        $productVariant->size = $sizeName !== '' ? $sizeName : null;
        $productVariant->name = trim(implode(' ', array_filter([$colorName, $sizeName]))) ?: 'Default';
        // Keep same meaning as Product create form:
        // price = Outlet/Customer price, outlet_price = Whole Sale price.
        $productVariant->price = $variantPrice !== null ? max(0, $variantPrice) : (float) $product->price;
        $productVariant->outlet_price = $variantOutletPrice !== null ? max(0, $variantOutletPrice) : (float) $product->outlet_price;
        $productVariant->qty = max(0, $qty);
        $productVariant->save();

        $this->updateVariantStock($product, $productVariant, $productVariant->qty);

        return true;
    }

    // ========== Image Handle Method ==========
    private function handleImage($imageValue, $coordinate = null)
    {
        try {
            $imageValueStr = trim((string) ($imageValue ?? ''));
            $dispKey = $this->extractDispImgKey($imageValueStr);

            if ($dispKey !== null && isset($this->embeddedImages[$dispKey])) {
                return $this->embeddedImages[$dispKey];
            }

            // If coordinate is provided, check embedded images map first
            if ($coordinate && isset($this->embeddedImages[$coordinate])) {
                return $this->embeddedImages[$coordinate];
            }

            if ($imageValueStr === '') {
                return null;
            }

            // If URL
            if (filter_var($imageValueStr, FILTER_VALIDATE_URL)) {
                return $this->downloadImage($imageValueStr);
            }

            // Reuse existing file path on public storage disk if present
            $storageRelative = ltrim($imageValueStr, '/');
            if (Storage::disk('public')->exists($storageRelative)) {
                return $storageRelative;
            }

            // Local server file path
            if (file_exists($imageValueStr) && is_file($imageValueStr)) {
                $ext = strtolower(File::extension($imageValueStr) ?: 'jpg');
                $filename = 'product_' . uniqid() . '.' . $ext;
                $path = 'uploads/products/' . $filename;

                if (!Storage::disk('public')->exists('uploads/products')) {
                    Storage::disk('public')->makeDirectory('uploads/products');
                }

                Storage::disk('public')->put($path, File::get($imageValueStr));
                return $path;
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Image Handle Error: ' . $e->getMessage());
            return null;
        }
    }

    private function downloadImage($url)
    {
        try {
            $response = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'B2BVikingERP-Importer/1.0'])
                ->get($url);

            if (!$response->successful()) {
                return null;
            }

            $contents = $response->body();
            if ($contents === '' || strlen($contents) > 10 * 1024 * 1024) {
                return null;
            }

            // Reject HTML error pages or non-image payloads
            $imageInfo = @getimagesizefromstring($contents);
            if ($imageInfo === false || empty($imageInfo['mime']) || !str_starts_with((string) $imageInfo['mime'], 'image/')) {
                return null;
            }

            $mimeToExt = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                'image/bmp' => 'bmp',
            ];
            $urlExt = strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $ext = $mimeToExt[$imageInfo['mime']] ?? ($urlExt !== '' ? $urlExt : 'jpg');

            $filename = 'product_' . time() . '_' . uniqid() . '.' . $ext;
            $path = 'uploads/products/' . $filename;

            if (!Storage::disk('public')->exists('uploads/products')) {
                Storage::disk('public')->makeDirectory('uploads/products');
            }

            Storage::disk('public')->put($path, $contents);
            return $path;
        } catch (\Throwable $e) {
            Log::error('Image Download Error: ' . $e->getMessage());
            return null;
        }
    }

    private function convertToBase64($filePath)
    {
        try {
            if (file_exists($filePath) && is_file($filePath)) {
                $ext = pathinfo($filePath, PATHINFO_EXTENSION);
                $data = file_get_contents($filePath);
                if ($data !== false) {
                    return $this->encodeImageToDataUri($data, $ext);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Base64 Conversion Error: ' . $e->getMessage());
        }
        return $filePath;
    }

    private function encodeImageToDataUri(string $contents, string $ext): string
    {
        $normalizedExt = strtolower(trim($ext));
        $mimeMap = [
            'jpg' => 'jpeg',
            'jpeg' => 'jpeg',
            'png' => 'png',
            'gif' => 'gif',
            'webp' => 'webp',
            'bmp' => 'bmp',
            'svg' => 'svg+xml',
        ];
        $mime = $mimeMap[$normalizedExt] ?? ($normalizedExt !== '' ? $normalizedExt : 'jpeg');

        return 'data:image/' . $mime . ';base64,' . base64_encode($contents);
    }

    private function columnLetterToIndex($column)
    {
        $column = strtoupper($column);
        $length = strlen($column);
        $index = 0;
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($column[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    private function indexToColumnLetter($index)
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr($index % 26 + ord('A')) . $letter;
            $index = intval($index / 26) - 1;
        }
        return $letter;
    }

    private function extractImagesFromExcel($filePath, bool $persistToStorage = true)
    {
        $images = [];
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return $images;
        }

        try {
            $this->extractDrawingImagesFromZip($zip, $persistToStorage, $images);
            $this->extractRichDataCellImagesFromZip($zip, $persistToStorage, $images);
            $this->extractDispImgCellImagesFromZip($zip, $persistToStorage, $images);
        } finally {
            $zip->close();
        }

        return $images;
    }

    /**
     * Store extracted binary image to public storage or return in-memory Data URI for preview.
     */
    private function persistOrEncodeExtractedImage(string $contents, string $ext, bool $persistToStorage): string
    {
        $safeExt = strtolower(trim($ext)) ?: 'png';
        if (!$persistToStorage) {
            return $this->encodeImageToDataUri($contents, $safeExt);
        }

        $filename = 'excel_product_' . time() . '_' . uniqid() . '.' . $safeExt;
        $savePath = 'uploads/products/' . $filename;

        if (!Storage::disk('public')->exists('uploads/products')) {
            Storage::disk('public')->makeDirectory('uploads/products');
        }

        Storage::disk('public')->put($savePath, $contents);
        return $savePath;
    }

    /**
     * Resolve relative ZIP relationship targets such as ../media/image1.png into xl/... paths.
     */
    private function resolveZipTargetPath(string $baseDir, string $target): string
    {
        $combined = ltrim($baseDir, '/') !== ''
            ? rtrim($baseDir, '/') . '/' . $target
            : $target;
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $combined)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $segment;
        }

        return implode('/', $parts);
    }

    /**
     * Safely load an XML entry from a ZIP archive without falling into SimpleXMLElement boolean traps.
     */
    private function loadZipXml(ZipArchive $zip, string $entry): ?\SimpleXMLElement
    {
        if ($zip->locateName($entry) === false) {
            return null;
        }

        $raw = $zip->getFromName($entry);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $xml = @simplexml_load_string($raw);

        return $xml instanceof \SimpleXMLElement ? $xml : null;
    }

    /**
     * Parse relationships XML file into rId => resolved zip path map.
     *
     * @return array<string, string>
     */
    private function parseZipRelsMap(ZipArchive $zip, string $relsPath, string $baseDir): array
    {
        $map = [];
        $xml = $this->loadZipXml($zip, $relsPath);
        if ($xml === null) {
            return $map;
        }

        foreach ($xml->Relationship as $rel) {
            $id = (string) $rel['Id'];
            $target = (string) $rel['Target'];
            if ($id !== '' && $target !== '') {
                $map[$id] = $this->resolveZipTargetPath($baseDir, $target);
            }
        }

        return $map;
    }

    /**
     * Extract traditional floating pictures from all xl/drawings/drawing*.xml files.
     *
     * @param array<string, string> $images
     */
    private function extractDrawingImagesFromZip(ZipArchive $zip, bool $persistToStorage, array &$images): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!is_string($name) || !preg_match('#^xl/drawings/(drawing\d+\.xml)$#', $name, $match)) {
                continue;
            }

            $relsPath = 'xl/drawings/_rels/' . $match[1] . '.rels';
            $drawingRels = $this->parseZipRelsMap($zip, $relsPath, 'xl/drawings');
            $drawingXml = $this->loadZipXml($zip, $name);
            if ($drawingXml === null) {
                continue;
            }

            $drawingXml->registerXPathNamespace('xdr', 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');
            $drawingXml->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

            foreach (['twoCellAnchor', 'oneCellAnchor'] as $anchorType) {
                $anchors = $drawingXml->xpath('//xdr:' . $anchorType) ?: [];
                foreach ($anchors as $anchor) {
                    try {
                        $xdr = $anchor->children('http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');
                        if (!isset($xdr->from)) {
                            continue;
                        }

                        $col = (int) $xdr->from->col;
                        $row = (int) $xdr->from->row;
                        $coordinate = $this->indexToColumnLetter($col) . ($row + 1);

                        $a = $anchor->xpath('.//a:blip');
                        if (empty($a)) {
                            continue;
                        }
                        $blipId = (string) $a[0]->attributes('r', true)->embed;
                        if (!$blipId || !isset($drawingRels[$blipId])) {
                            continue;
                        }

                        $targetPath = $drawingRels[$blipId];
                        if ($zip->locateName($targetPath) !== false) {
                            $contents = (string) $zip->getFromName($targetPath);
                            $ext = pathinfo($targetPath, PATHINFO_EXTENSION);
                            $images[$coordinate] = $this->persistOrEncodeExtractedImage($contents, $ext, $persistToStorage);
                        }
                    } catch (\Throwable $e) {
                        Log::error("Error processing {$anchorType}: " . $e->getMessage());
                    }
                }
            }
        }
    }

    /**
     * Extract modern Microsoft 365 "Place in Cell" images (RichData + valueMetadata).
     *
     * @param array<string, string> $images
     */
    private function extractRichDataCellImagesFromZip(ZipArchive $zip, bool $persistToStorage, array &$images): void
    {
        $relTargets = $this->parseZipRelsMap($zip, 'xl/richData/_rels/richValueRel.xml.rels', 'xl/richData');
        if (empty($relTargets)) {
            return;
        }

        $richRelXml = $this->loadZipXml($zip, 'xl/richData/richValueRel.xml');
        $richValXml = $this->loadZipXml($zip, 'xl/richData/rdrichvalue.xml');
        $metadataXml = $this->loadZipXml($zip, 'xl/metadata.xml');
        $sheetXml = $this->loadZipXml($zip, 'xl/worksheets/sheet1.xml');
        if ($richRelXml === null || $richValXml === null || $metadataXml === null || $sheetXml === null) {
            return;
        }

        $relIndexToPath = [];
        foreach ($richRelXml->rel as $relNode) {
            $attrs = $relNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = (string) ($attrs['id'] ?? $relNode['id'] ?? '');
            $relIndexToPath[] = $relTargets[$rId] ?? null;
        }

        $rvIndexToPath = [];
        foreach ($richValXml->rv as $rv) {
            $firstVal = isset($rv->v[0]) ? (int) $rv->v[0] : -1;
            $rvIndexToPath[] = $relIndexToPath[$firstVal] ?? null;
        }

        $vmIndexToRv = [];
        if (isset($metadataXml->valueMetadata->bk)) {
            foreach ($metadataXml->valueMetadata->bk as $bk) {
                $vAttr = isset($bk->rc['v']) ? (int) $bk->rc['v'] : -1;
                $vmIndexToRv[] = $vAttr;
            }
        }

        foreach ($sheetXml->xpath('//*[local-name()="c" and @vm]') ?: [] as $cell) {
            $coord = (string) $cell['r'];
            $vmIdx = (int) $cell['vm'] - 1; // 1-based vm attribute
            if ($coord === '' || $vmIdx < 0 || !isset($vmIndexToRv[$vmIdx])) {
                continue;
            }
            $rvIdx = $vmIndexToRv[$vmIdx];
            $targetPath = $rvIndexToPath[$rvIdx] ?? null;
            if ($targetPath && $zip->locateName($targetPath) !== false) {
                $contents = (string) $zip->getFromName($targetPath);
                $ext = pathinfo($targetPath, PATHINFO_EXTENSION);
                $images[$coord] = $this->persistOrEncodeExtractedImage($contents, $ext, $persistToStorage);
            }
        }
    }

    /**
     * Extract WPS/Office DISPIMG "Place in Cell" images from xl/cellimages.xml.
     *
     * @param array<string, string> $images
     */
    private function extractDispImgCellImagesFromZip(ZipArchive $zip, bool $persistToStorage, array &$images): void
    {
        $cellRels = $this->parseZipRelsMap($zip, 'xl/_rels/cellimages.xml.rels', 'xl');
        $xml = $this->loadZipXml($zip, 'xl/cellimages.xml');
        if ($xml === null || empty($cellRels)) {
            return;
        }

        $xml->registerXPathNamespace('xdr', 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');
        $xml->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

        foreach ($xml->xpath('//*[local-name()="cellImage"]') ?: [] as $cellImage) {
            $cNvPr = $cellImage->xpath('.//xdr:cNvPr');
            $blip = $cellImage->xpath('.//a:blip');
            if (empty($cNvPr) || empty($blip)) {
                continue;
            }
            $imgId = (string) ($cNvPr[0]['name'] ?? '');
            $rId = (string) $blip[0]->attributes('r', true)->embed;
            if ($imgId !== '' && $rId !== '' && isset($cellRels[$rId]) && $zip->locateName($cellRels[$rId]) !== false) {
                $targetPath = $cellRels[$rId];
                $contents = (string) $zip->getFromName($targetPath);
                $ext = pathinfo($targetPath, PATHINFO_EXTENSION);
                $images[$imgId] = $this->persistOrEncodeExtractedImage($contents, $ext, $persistToStorage);
            }
        }
    }
    private function updateVariantStock($product, $productVariant, $qty)
    {
        if ($qty > 0) {
            $stock = InventoryStock::firstOrCreate([
                'product_id' => $product->id,
                'variant_id' => $productVariant->id,
                'outlet_id' => 1
            ]);
            $stock->increment('quantity', $qty);

            StockLedger::create([
                'product_id' => $product->id,
                'variant_id' => $productVariant->id,
                'outlet_id' => 1,
                'reference_type' => 'opening',
                'reference_id' => $productVariant->id,
                'in_qty' => $qty,
                'out_qty' => 0,
                'balance_qty' => $stock->quantity,
                'date' => date('Y-m-d')
            ]);
        }
    }
}
