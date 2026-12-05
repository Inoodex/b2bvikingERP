<?php

namespace App\Services;

use App\Imports\ProductsImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductImportService
{
    /**
     * Store uploaded spreadsheet temporarily and return preview rows & headers.
     *
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        $originalName = $file->getClientOriginalName();
        $tempName = 'temp_import_' . time() . '_' . $originalName;
        $path = $file->storeAs('temp', $tempName, 'public');
        $fullPath = Storage::disk('public')->path($path);

        $importer = new ProductsImport();
        $preview = $importer->getPreviewData($fullPath, $originalName);

        return [
            'preview' => $preview,
            'temp_path' => $path,
            'original_name' => $originalName,
        ];
    }

    /**
     * Execute full product import from either stored temp path or direct upload.
     *
     * @return array<string, mixed>
     */
    public function import(?string $tempPath, ?string $originalName, ?UploadedFile $uploadedFile = null): array
    {
        if ($tempPath) {
            $fullPath = Storage::disk('public')->path($tempPath);
        } elseif ($uploadedFile) {
            $fullPath = $uploadedFile->getRealPath();
            $originalName = $uploadedFile->getClientOriginalName();
        } else {
            throw new \InvalidArgumentException('No import file supplied.');
        }

        if (!$fullPath || !file_exists($fullPath)) {
            throw new \RuntimeException('Could not access uploaded import file.');
        }

        try {
            $importer = new ProductsImport();
            return $importer->import($fullPath, $originalName);
        } finally {
            if ($tempPath && Storage::disk('public')->exists($tempPath)) {
                Storage::disk('public')->delete($tempPath);
            }
        }
    }
}

