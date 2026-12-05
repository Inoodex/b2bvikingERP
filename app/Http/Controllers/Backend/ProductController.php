<?php

namespace App\Http\Controllers\Backend;

use App\DataTables\ProductAnnouncementDataTable;
use App\DataTables\ProductDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\ProductCreateRequest;
use App\Http\Requests\Product\ProductImportRequest;
use App\Http\Requests\Product\ProductUpdateRequest;
use App\Services\ProductImportService;
use App\Models\Brand;
use App\Models\ProductType;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\ChildCategory;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\ProductPricingTaxService;
use App\Traits\ImageUploadTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\InventoryStock;
use App\Models\StockLedger;
use App\Jobs\DispatchProductAnnouncementChunksJob;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsImport;
use App\Events\ProductsPublished;
use App\Models\PurchaseDetail;
use App\Models\CustomerProductVisibility;
use App\Models\Company;
use App\Models\Outlet;
use App\Models\User;
use App\Services\InventoryVelocityService;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProductController extends Controller implements HasMiddleware
{
    use ImageUploadTrait;

    public static function middleware(): array
    {
        return [
            new Middleware('can:Manage Products', except: ['index', 'stockMovement', 'velocityMetrics']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Product::withCount('orderItems')->with([
            'category',
            'variants.color',
            'variants.size',
            'inventoryStocks',
            'vendor',
            'activePurchaseDetails.purchase.vendor',
            'activePurchaseDetails.purchase.shipments'
        ]);
        
        // Visibility Constraints for non-admins and non-product-managers
        if (!Auth::user()->hasRole('Admin') && !Auth::user()->can('Manage Products')) {
            $query->where('status', 1)
                  ->whereHas('category', function($q) {
                      $q->where('status', 1);
                  })
                  ->where(function($q) {
                      $q->whereNull('product_type_id')
                        ->orWhereHas('productType', function($sq) {
                            $sq->where('status', 1);
                        });
                  });
        }

        // Handle Sorting
        $sort = $request->sort ?? 'latest';
        if ($sort == 'z-a') {
            $query->orderBy('name', 'desc');
        } elseif ($sort == 'a-z') {
            $query->orderBy('name', 'asc');
        } elseif ($sort == 'active') {
            $query->where('status', 1)->latest();
        } elseif ($sort == 'inactive') {
            $query->where('status', 0)->latest();
        } else {
            $query->latest();
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('product_number', 'like', "%{$search}%")
                    ->orWhere('self_number', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($subQ) use ($search) {
                        $subQ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->has('category') && $request->category != '') {
            $query->where('category_id', $request->category);
        }

        if ($request->has('sub_category') && $request->sub_category != '') {
            $query->where('sub_category_id', $request->sub_category);
        }

        if ($request->has('child_category') && $request->child_category != '') {
            $query->where('child_category_id', $request->child_category);
        }

        if ($request->has('product_type') && $request->product_type != '') {
            $type = $request->product_type;
            if (is_numeric($type)) {
                $query->where('product_type_id', $type);
            } else {
                $query->where('product_type', $type);
            }
        }

        if ($request->has('alphabet') && $request->alphabet != '') {
            $query->where('name', 'like', $request->alphabet . '%');
        }

        if ($request->has('vendor') && $request->vendor != '') {
            $query->where('vendor_id', $request->vendor);
        }

        if ($request->filled('order_status')) {
            $os = $request->order_status;
            if ($os === 'on_order') {
                $query->whereHas('activePurchaseDetails');
            } elseif ($os === 'in_shipment') {
                $query->whereHas('activePurchaseDetails.purchase', function($q) {
                    $q->where('milestone_status', 'shipped')
                      ->orWhereHas('shipments', function($sq) {
                          $sq->where('status', 'in_transit');
                      });
                });
            } elseif ($os === 'in_stock') {
                $query->whereHas('inventoryStocks', function($q) {
                    $q->select('product_id')->groupBy('product_id')->havingRaw('SUM(quantity) > 0');
                });
            } elseif ($os === 'out_of_stock_not_ordered') {
                $inStockSubquery = InventoryStock::select('product_id')
                    ->groupBy('product_id')
                    ->havingRaw('SUM(quantity) > 0');
                $query->whereNotIn('id', $inStockSubquery)
                    ->whereDoesntHave('activePurchaseDetails');
            } elseif ($os === 'out_of_stock_ordered') {
                $inStockSubquery = InventoryStock::select('product_id')
                    ->groupBy('product_id')
                    ->havingRaw('SUM(quantity) > 0');
                $query->whereNotIn('id', $inStockSubquery)
                    ->whereHas('activePurchaseDetails');
            }
        }

        if ($request->filled('procurement_status')) {
            $ps = $request->procurement_status;
            if ($ps === 'active') {
                $query->where(function ($q) {
                    $q->where('procurement_status', 'active')
                      ->orWhereNull('procurement_status');
                });
            } elseif (in_array($ps, ['do_not_order', 'discontinued'])) {
                $query->where('procurement_status', $ps);
            }
        }

        // Point 20: Sales Velocity Filter (Frequently Ordered, Slow Going, Not Going)
        if ($request->filled('sales_velocity')) {
            $sv = $request->sales_velocity;
            if ($sv === 'frequently_ordered') {
                $query->whereIn('id', function ($sub) {
                    $sub->select('product_id')
                        ->from('order_items')
                        ->whereNotNull('product_id')
                        ->groupBy('product_id')
                        ->havingRaw('COUNT(*) >= 10 OR SUM(quantity) >= 50');
                });
            } elseif ($sv === 'slow_going') {
                $query->whereIn('id', function ($sub) {
                    $sub->select('product_id')
                        ->from('order_items')
                        ->whereNotNull('product_id')
                        ->groupBy('product_id')
                        ->havingRaw('COUNT(*) > 0 AND COUNT(*) < 10 AND SUM(quantity) < 50');
                });
            } elseif ($sv === 'not_going') {
                $query->whereNotIn('id', function ($sub) {
                    $sub->select('product_id')
                        ->from('order_items')
                        ->whereNotNull('product_id');
                });
            }
        }

        $products = $query->paginate(20)->withQueryString();
        $categories = Category::where('status', 1)->get();
        $productTypes = ProductType::where('status', 1)->get();
        $vendors = Vendor::where('status', 1)->get();
        
        $procurementCounts = [
            'all' => Product::count(),
            'active' => Product::where(function($q) { $q->where('procurement_status', 'active')->orWhereNull('procurement_status'); })->count(),
            'do_not_order' => Product::where('procurement_status', 'do_not_order')->count(),
            'discontinued' => Product::where('procurement_status', 'discontinued')->count(),
        ];

        if ($request->ajax()) {
            return view('backend.product.product_grid', compact('products'))->render();
        }

        return view('backend.product.index', compact('products', 'categories', 'productTypes', 'vendors', 'procurementCounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Category::where('status', 1)->get();
        $brands = Brand::where('status', 1)->get();
        $units = Unit::where('status', 1)->get();
        $vendors = Vendor::where('status', 1)->get();
        $colors = Color::where('status', 1)->get();
        $sizes = Size::where('status', 1)->get();
        $productTypes = ProductType::where('status', 1)->get();
        $taxes = Tax::where('status', 1)->orderByDesc('is_default')->orderBy('name')->get();
        
        return view('backend.product.create', compact('categories', 'brands', 'units', 'vendors', 'colors', 'sizes', 'productTypes', 'taxes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductCreateRequest $request)
    {
        DB::beginTransaction();
        try {
            $pricingTaxService = app(ProductPricingTaxService::class);
            $discountConfig = $pricingTaxService->normalizeDiscountInput(
                $request->input('discount_type'),
                (float) ($request->input('discount') ?? 0)
            );
            $vatConfig = $pricingTaxService->normalizeVatInput(
                $request->input('vat_type'),
                (float) ($request->input('vat_value') ?? 0)
            );
            $rawMaterialCost = max(0, (float) ($request->raw_material_cost ?? 0));
            $taxConfig = $pricingTaxService->normalizeProductTaxInput(
                $request->input('tax_type'),
                $request->filled('tax_rate') ? (float) $request->input('tax_rate') : null,
                $request->filled('tax') ? (float) $request->input('tax') : null
            );
            $imagePath = $this->upload_image($request, 'image', 'uploads/products');
            $variantRows = $this->extractVariantRows($request->input('variants', []), false);
            $hasVariantRows = !empty($variantRows);

            $product = new Product();
            $product->thumb_image = $imagePath;
            $product->name = $request->name;
            $product->slug = Str::slug($request->name);
            $product->category_id = $request->category_id;
            $product->sub_category_id = $request->sub_category_id;
            $product->child_category_id = $request->child_category_id;
            $product->brand_id = $request->brand_id;
            $product->vendor_id = $request->vendor_id;
            $product->unit_id = $request->unit_id;
            $product->product_number = $request->product_number;
            $product->long_description = $request->long_description;
            $product->purchase_price = $request->purchase_price ?? 0;
            $product->price = $request->price ?? 0;
            $product->outlet_price = $request->outlet_price ?? 0;
            $product->barcode = $request->barcode;
            $product->status = $request->status;
            $product->procurement_status = $request->procurement_status ?? 'active';
            $product->procurement_note = $request->procurement_note;
            $product->product_type = $request->product_type;
            $product->product_type_id = $request->product_type_id;
            $product->custom_label = $request->custom_label;
            $product->self_number = $request->self_number;
            $product->raw_material_cost = $rawMaterialCost;
            $product->transport_cost = max(0, (float) ($request->transport_cost ?? 0));
            $product->tax_id = $taxConfig['tax_id'];
            $product->tax_type = $taxConfig['tax_type'];
            $product->tax_rate = $taxConfig['tax_rate'];
            $product->tax = $taxConfig['tax'];
            $product->minimum_order_qty = max(1, (int) ($request->minimum_order_qty ?? 1));
            $product->discount_type = $discountConfig['type'];
            $product->discount = $discountConfig['value'];
            $product->vat_type = $vatConfig['type'];
            $product->vat_value = $vatConfig['value'];
            
            // Set qty for backward compatibility if needed, but we reflect in InventoryStock
            $product->qty = $hasVariantRows ? 0 : max(0, (int) ($request->qty ?? 0));
            $product->save();

            // Handle Product Opening Stock
            if ($product->qty > 0 && !$hasVariantRows) {
                $stock = InventoryStock::firstOrCreate([
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'outlet_id' => 1 // Default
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
                    'date' => date('Y-m-d')
                ]);
            }

            // Handle Variants
            foreach ($variantRows as $row) {
                $productVariant = new ProductVariant();
                $productVariant->product_id = $product->id;
                $productVariant->color_id = $row['color_id'];
                $productVariant->size_id = $row['size_id'];
                $productVariant->qty = $row['qty'];
                $productVariant->name = $this->resolveVariantDisplayName($row['color_id'], $row['size_id']);
                $productVariant->price = $row['price'];
                $productVariant->outlet_price = $row['outlet_price'];
                $productVariant->save();

                // Variant Opening Stock
                if ($productVariant->qty > 0) {
                    $stock = InventoryStock::firstOrCreate([
                        'product_id' => $product->id,
                        'variant_id' => $productVariant->id,
                        'outlet_id' => 1 // Default
                    ]);
                    $stock->increment('quantity', $productVariant->qty);

                    StockLedger::create([
                        'product_id' => $product->id,
                        'variant_id' => $productVariant->id,
                        'outlet_id' => 1,
                        'reference_type' => 'opening',
                        'reference_id' => $productVariant->id,
                        'in_qty' => $productVariant->qty,
                        'out_qty' => 0,
                        'balance_qty' => $stock->quantity,
                        'date' => date('Y-m-d')
                    ]);
                }
            }

            DB::commit();
            Toastr::success('Product Created Successfully!');
            return redirect()->route('admin.products.index');

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Error: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::where('status', 1)
            ->orWhere('id', $product->category_id)
            ->orderBy('name', 'asc')
            ->get();
        $subCategories = SubCategory::where('category_id', $product->category_id)
            ->where(function ($q) use ($product) {
                $q->where('status', 1)->orWhere('id', $product->sub_category_id);
            })
            ->orderBy('name', 'asc')
            ->get();
        $childCategories = ChildCategory::where('sub_category_id', $product->sub_category_id)
            ->where(function ($q) use ($product) {
                $q->where('status', 1)->orWhere('id', $product->child_category_id);
            })
            ->orderBy('name', 'asc')
            ->get();
        $brands = Brand::where('status', 1)->get();
        $units = Unit::where('status', 1)->get();
        $vendors = Vendor::where('status', 1)->get();
        $colors = Color::where('status', 1)->get();
        $sizes = Size::where('status', 1)->get();
        $productTypes = ProductType::where('status', 1)->get();
        $taxes = Tax::where('status', 1)->orderByDesc('is_default')->orderBy('name')->get();
        
        // Stock Movement, Inflows, Velocity & B2B Rules (Phase 2)
        $velocityService = app(InventoryVelocityService::class);
        $movements = StockLedger::where('product_id', $product->id)
            ->with(['outlet', 'batch'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(35)
            ->get();
        $purchaseInflows = PurchaseDetail::where('product_id', $product->id)
            ->whereHas('purchase', function ($q) {
                $q->whereIn('status', ['goods_received', 'approved', 'shipped']);
            })
            ->with(['purchase.vendor'])
            ->latest()
            ->limit(15)
            ->get();
        $currentStock = (float) ($product->inventory_stock ?? $product->inventoryStocks()->sum('quantity'));
        $lifetimeInflow = (float) StockLedger::where('product_id', $product->id)->sum('in_qty');
        $lifetimeOutflow = (float) StockLedger::where('product_id', $product->id)->sum('out_qty');
        $velocity = $velocityService->calculateVelocity($product->id, '90_days');
        
        $imagePath = $product->thumb_image;
        $thumbImage = $imagePath 
            ? ((strpos($imagePath, 'http') === 0) 
                ? $imagePath 
                : (file_exists(public_path($imagePath)) 
                    ? asset($imagePath) 
                    : asset('storage/' . $imagePath))) 
            : asset('uploads/no-image.svg');

        $visibilities = $product->customerVisibilities()->with(['user', 'company', 'outlet'])->latest()->get();
        $companies = \App\Models\Company::orderBy('name')->get(['id', 'name']);
        $outlets = \App\Models\Outlet::orderBy('name')->get(['id', 'name']);
        $customers = \App\Models\User::orderBy('name')->limit(60)->get(['id', 'name', 'phone']);

        return view('backend.product.edit', compact(
            'product', 'categories', 'subCategories', 'childCategories', 'brands', 'units', 'vendors', 'colors', 'sizes', 'productTypes', 'taxes',
            'movements', 'purchaseInflows', 'currentStock', 'lifetimeInflow', 'lifetimeOutflow', 'velocity', 'thumbImage', 'visibilities', 'companies', 'outlets', 'customers'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductUpdateRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $pricingTaxService = app(ProductPricingTaxService::class);
            $discountConfig = $pricingTaxService->normalizeDiscountInput(
                $request->input('discount_type'),
                (float) ($request->input('discount') ?? 0)
            );
            $vatConfig = $pricingTaxService->normalizeVatInput(
                $request->input('vat_type'),
                (float) ($request->input('vat_value') ?? 0)
            );
            $rawMaterialCost = max(0, (float) ($request->raw_material_cost ?? 0));
            $taxConfig = $pricingTaxService->normalizeProductTaxInput(
                $request->input('tax_type'),
                $request->filled('tax_rate') ? (float) $request->input('tax_rate') : null,
                $request->filled('tax') ? (float) $request->input('tax') : null
            );
            $variantRows = $this->extractVariantRows($request->input('variants', []), true);
            $hasVariantRows = !empty($variantRows);
            $product = Product::findOrFail($id);
            $imagePath = $this->update_image($request, 'image', 'uploads/products', $product->thumb_image);

            if ($request->hasFile('image')) {
                $product->thumb_image = $imagePath;
            }

            $product->name = $request->name;
            $product->slug = Str::slug($request->name);
            $product->category_id = (int) $request->category_id;

            // Ensure sub-category belongs to selected category and sanitize
            $subCategoryId = $request->filled('sub_category_id') ? (int) $request->sub_category_id : null;
            if ($subCategoryId) {
                $subCategoryValid = SubCategory::where('id', $subCategoryId)->where('category_id', $product->category_id)->exists();
                if (!$subCategoryValid) {
                    $subCategoryId = null;
                }
            }
            $product->sub_category_id = $subCategoryId;

            // Ensure child-category belongs to selected sub-category and sanitize
            $childCategoryId = ($subCategoryId && $request->filled('child_category_id')) ? (int) $request->child_category_id : null;
            if ($childCategoryId) {
                $childCategoryValid = ChildCategory::where('id', $childCategoryId)->where('sub_category_id', $subCategoryId)->exists();
                if (!$childCategoryValid) {
                    $childCategoryId = null;
                }
            }
            $product->child_category_id = $childCategoryId;
            $product->brand_id = $request->brand_id;
            $product->vendor_id = $request->vendor_id;
            $product->unit_id = $request->unit_id;
            $product->product_number = $request->product_number;
            $product->long_description = $request->long_description;
            $product->purchase_price = $request->purchase_price ?? 0;
            $product->price = $request->price ?? 0;
            $product->outlet_price = $request->outlet_price ?? 0;
            $product->barcode = $request->barcode;
            $product->status = $request->status;
            $product->procurement_status = $request->procurement_status ?? 'active';
            $product->procurement_note = $request->procurement_note;
            $product->product_type = $request->product_type;
            $product->product_type_id = $request->product_type_id;
            $product->custom_label = $request->custom_label;
            $product->self_number = $request->self_number;
            $product->raw_material_cost = $rawMaterialCost;
            $product->transport_cost = max(0, (float) ($request->transport_cost ?? 0));
            $product->tax_id = $taxConfig['tax_id'];
            $product->tax_type = $taxConfig['tax_type'];
            $product->tax_rate = $taxConfig['tax_rate'];
            $product->tax = $taxConfig['tax'];
            $product->minimum_order_qty = max(1, (int) ($request->minimum_order_qty ?? 1));
            $product->discount_type = $discountConfig['type'];
            $product->discount = $discountConfig['value'];
            $product->vat_type = $vatConfig['type'];
            $product->vat_value = $vatConfig['value'];
            
            if ($hasVariantRows) {
                $product->qty = 0;
            }
            $product->save();

            // Handle Product Manual Stock Adjustment
            $adjustment = 0;
            if (!$hasVariantRows && $request->has('current_stock')) {
                $currentDbStock = $product->inventory_stock;
                $submittedStock = (float)$request->current_stock;
                
                if ($submittedStock != $currentDbStock) {
                    $adjustment = $submittedStock - $currentDbStock;
                }
            }
            
            if ($adjustment != 0) {
                $stock = InventoryStock::firstOrCreate([
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'outlet_id' => 1
                ]);
                $stock->increment('quantity', $adjustment);

                StockLedger::create([
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'outlet_id' => 1,
                    'reference_type' => 'adjustment',
                    'reference_id' => $product->id,
                    'in_qty' => $adjustment > 0 ? $adjustment : 0,
                    'out_qty' => $adjustment < 0 ? abs($adjustment) : 0,
                    'balance_qty' => $stock->quantity,
                    'date' => date('Y-m-d')
                ]);
                
                $product->increment('qty', $adjustment);
            }

            // Non-destructive Variant Update
            $keepVariantIds = [];
            foreach ($variantRows as $vData) {
                $variant = null;
                if (isset($vData['id'])) {
                    $variant = ProductVariant::where('product_id', $product->id)->find($vData['id']);
                }

                if (!$variant) {
                    $variant = new ProductVariant();
                    $variant->product_id = $product->id;
                }

                $variant->color_id = $vData['color_id'];
                $variant->size_id = $vData['size_id'];
                $variant->name = $this->resolveVariantDisplayName($vData['color_id'], $vData['size_id']);
                $variant->price = $vData['price'];
                $variant->outlet_price = $vData['outlet_price'];
                $variant->save();
                
                $keepVariantIds[] = $variant->id;

                // Variant Manual Stock Adjustment
                $vAdjustment = 0;
                $vCurrentDbStock = $variant->inventory_stock ?? 0;
                $vSubmittedVal = (float) ($vData['current_stock'] ?? 0);
                if ($vSubmittedVal != $vCurrentDbStock) {
                    $vAdjustment = $vSubmittedVal - $vCurrentDbStock;
                }
                
                if ($vAdjustment != 0) {
                    $vStock = InventoryStock::firstOrCreate([
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'outlet_id' => 1
                    ]);
                    $vStock->increment('quantity', $vAdjustment);

                    StockLedger::create([
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'outlet_id' => 1,
                        'reference_type' => 'adjustment',
                        'reference_id' => $variant->id,
                        'in_qty' => $vAdjustment > 0 ? $vAdjustment : 0,
                        'out_qty' => $vAdjustment < 0 ? abs($vAdjustment) : 0,
                        'balance_qty' => $vStock->quantity,
                        'date' => date('Y-m-d')
                    ]);
                    
                    $variant->increment('qty', $vAdjustment);
                }
            }

            // Delete variants not in request
            ProductVariant::where('product_id', $product->id)->whereNotIn('id', $keepVariantIds)->delete();

            DB::commit();
            Toastr::success('Product Updated Successfully!');
            
            if ($request->has('return_url')) {
                return redirect($request->return_url);
            }
            
            return redirect()->route('admin.products.index');

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Toastr::error('Error: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        $this->delete_image($product->thumb_image);
        $product->delete();
        
        return response(['status' => 'success', 'message' => 'Deleted Successfully!']);
    }

    /**
     * Change product status.
     */
    public function changeStatus(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->status = $request->status == 'true' ? 1 : 0;
        $product->save();

        return response(['status' => 'success', 'message' => 'Status Updated Successfully!']);
    }

    /**
     * Display the import form
     */
    public function importView()
    {
        return view('backend.product.import');
    }

    /**
     * Preview the uploaded file
     */
    public function importPreview(ProductImportRequest $request, ProductImportService $importService)
    {
        try {
            $result = $importService->preview($request->file('import_file'));

            return response()->json([
                'success' => true,
                'preview' => $result['preview'],
                'temp_path' => $result['temp_path'],
                'original_name' => $result['original_name'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Handle the Excel import
     */
    public function importStore(ProductImportRequest $request, ProductImportService $importService)
    {
        try {
            $results = $importService->import(
                $request->input('temp_path'),
                $request->input('original_name'),
                $request->file('import_file')
            );

            $failedCount = (int) ($results['failed'] ?? 0);
            $successCount = (int) ($results['success'] ?? 0);
            $skippedCount = (int) ($results['skipped'] ?? 0);
            $errors = $results['errors'] ?? [];

            $message = 'Import completed! Success: ' . $successCount
                . ', Skipped: ' . $skippedCount
                . ', Failed: ' . $failedCount;

            if (!empty($errors)) {
                $previewErrors = array_slice($errors, 0, 3);
                $message .= ' | Errors: ' . implode(' ; ', $previewErrors);
                if (count($errors) > 3) {
                    $message .= ' (+' . (count($errors) - 3) . ' more)';
                }
            }

            if ($failedCount > 0 && $successCount === 0) {
                Toastr::error($message);
            } elseif ($failedCount > 0) {
                Toastr::warning($message);
            } else {
                Toastr::success($message);
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'results' => [
                        'success' => $successCount,
                        'skipped' => $skippedCount,
                        'failed' => $failedCount,
                        'errors' => $errors,
                    ],
                    'redirect' => route('admin.products.index'),
                ]);
            }

            return redirect()->route('admin.products.index');
        } catch (\Throwable $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Toastr::error('Import failed: ' . $e->getMessage());

            return redirect()->back();
        }
    }

    /**
     * Clean up temporary spreadsheet when admin cancels import preview.
     */
    public function importCancel(Request $request, ProductImportService $importService)
    {
        $importService->cleanupTemp($request->input('temp_path'));

        return response()->json(['success' => true]);
    }

    /**
     * Manual product announcement page (admin only).
     */
    public function announcementIndex(ProductAnnouncementDataTable $dataTable)
    {
        $categories = Category::where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);
        $productTypes = ProductType::where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);
        $vendors = Vendor::where('status', 1)
            ->orderBy('shop_name')
            ->get(['id', 'shop_name']);

        return $dataTable->render('backend.product.announcement', compact('categories', 'productTypes', 'vendors'));
    }

    /**
     * Queue manual product announcement emails to all active users.
     */
    public function sendAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $productIds = collect($validated['product_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn ($id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $validProductIds = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($validProductIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid products selected.',
            ], 422);
        }

        $subject = trim((string) ($validated['subject'] ?? ''));
        $message = trim((string) ($validated['message'] ?? ''));

        DispatchProductAnnouncementChunksJob::dispatch(
            productIds: $validProductIds,
            source: 'manual',
            actorId: Auth::id() ? (int) Auth::id() : null,
            customSubject: $subject !== '' ? $subject : null,
            customMessage: $message !== '' ? $message : null,
            campaignId: 'manual-' . (string) Str::uuid()
        )->onConnection('database')->onQueue('mail-notifications');

        return response()->json([
            'success' => true,
            'message' => 'Announcement queued for ' . count($validProductIds) . ' selected products.',
        ]);
    }

    /**
     * @param mixed $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function extractVariantRows($rawRows, bool $isUpdate): array
    {
        if (!is_array($rawRows)) {
            return [];
        }

        $rows = [];
        $seenPairs = [];

        foreach ($rawRows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $colorId = isset($row['color_id']) && $row['color_id'] !== '' ? (int) $row['color_id'] : null;
            $sizeId = isset($row['size_id']) && $row['size_id'] !== '' ? (int) $row['size_id'] : null;

            if ($colorId === null && $sizeId === null) {
                continue;
            }

            $pairKey = ($colorId ?? 0) . '|' . ($sizeId ?? 0);
            if (isset($seenPairs[$pairKey])) {
                throw ValidationException::withMessages([
                    'variants' => 'Duplicate variant combination found. Please keep each color-size combination unique.',
                ]);
            }
            $seenPairs[$pairKey] = true;

            $prepared = [
                'color_id' => $colorId,
                'size_id' => $sizeId,
                'price' => max(0, (float) ($row['price'] ?? 0)),
                'outlet_price' => max(0, (float) ($row['outlet_price'] ?? 0)),
            ];

            if ($isUpdate) {
                if (!empty($row['id'])) {
                    $prepared['id'] = (int) $row['id'];
                }
                $prepared['current_stock'] = max(0, (float) ($row['current_stock'] ?? 0));
            } else {
                $prepared['qty'] = max(0, (int) ($row['qty'] ?? 0));
            }

            $rows[] = $prepared;
        }

        return $rows;
    }

    /**
     * Resolve variant display name from color and size IDs.
     */
    private function resolveVariantDisplayName(?int $colorId, ?int $sizeId): string
    {
        $colorName = '';
        $sizeName = '';

        if ($colorId) {
            $colorName = trim((string) optional(Color::find($colorId))->name);
        }
        if ($sizeId) {
            $sizeName = trim((string) optional(Size::find($sizeId))->name);
        }

        $name = trim(implode(' ', array_filter([$colorName, $sizeName])));
        return $name !== '' ? $name : 'Default';
    }

    /**
     * Normalize discount input.
     */
    private function normalizeDiscountInput(Request $request): array
    {
        $type = strtolower(trim((string) $request->input('discount_type', '')));
        $value = max(0, (float) $request->input('discount', 0));

        if (!in_array($type, ['flat', 'percent'], true) || $value <= 0) {
            return [
                'type' => null,
                'value' => 0.0,
            ];
        }

        if ($type === 'percent' && $value > 100) {
            throw new \InvalidArgumentException('Product discount percent cannot be greater than 100.');
        }

        return [
            'type' => $type,
            'value' => round($value, 2),
        ];
    }

    /**
     * Normalize VAT input.
     */
    private function normalizeVatInput(Request $request): array
    {
        $type = strtolower(trim((string) $request->input('vat_type', '')));
        $value = max(0, (float) $request->input('vat_value', 0));

        if (!in_array($type, ['flat', 'percent'], true) || $value <= 0) {
            return [
                'type' => null,
                'value' => null,
            ];
        }

        if ($type === 'percent' && $value > 100) {
            throw new \InvalidArgumentException('Product VAT percent cannot be greater than 100.');
        }

        return [
            'type' => $type,
            'value' => round($value, 2),
        ];
    }

    /**
     * @param array<int, int|string> $productIds
     */
    private function dispatchProductsPublishedEvent(array $productIds, string $source): void
    {
        $ids = array_values(array_unique(array_map(
            static fn ($id): int => (int) $id,
            array_filter($productIds, static fn ($id): bool => (int) $id > 0)
        )));
        sort($ids);

        if (empty($ids)) {
            return;
        }

        $source = in_array($source, ['created', 'imported'], true) ? $source : 'created';
        $dispatchLockKey = 'product-announcement:dispatch:' . $source . ':' . sha1(json_encode($ids));

        if (!Cache::add($dispatchLockKey, 1, now()->addMinutes(10))) {
            return;
        }

        try {
            event(new ProductsPublished(
                productIds: $ids,
                source: $source,
                actorId: Auth::id() ? (int) Auth::id() : null
            ));
        } catch (\Throwable $e) {
            Log::warning('Unable to dispatch product announcement event', [
                'source' => $source,
                'product_ids_count' => count($ids),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get variants for a specific product via AJAX
     */
    public function getVariants(Request $request, $id)
    {
        try {
            $product = Product::with(['variants.color', 'variants.size', 'variants.inventoryStocks', 'inventoryStocks', 'vendor', 'category'])->findOrFail($id);
            
            $variants = $product->variants->map(function ($variant) {
                return [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'qty' => $variant->inventory_stock,
                    'price' => $variant->price,
                    'outlet_price' => $variant->outlet_price,
                    'color' => optional($variant->color)->name,
                    'size' => optional($variant->size)->name,
                ];
            });

            $imagePath = $product->thumb_image;
            $thumbImage = $imagePath 
                ? ((strpos($imagePath, 'http') === 0) 
                    ? $imagePath 
                    : (file_exists(public_path($imagePath)) 
                        ? asset($imagePath) 
                        : asset('storage/' . $imagePath))) 
                : asset('uploads/no-image.svg');

            return response()->json([
                'status' => 'success',
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'qty' => $product->inventory_stock,
                    'price' => $product->price,
                    'outlet_price' => $product->outlet_price,
                    'thumb_image' => $thumbImage,
                    'category' => optional($product->category)->name ?? 'CLOTHS',
                    'vendor' => optional($product->vendor)->shop_name ?? 'Primary Supplier',
                ],
                'variants' => $variants
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found'
            ], 404);
        }
    }

    /**
     * Get stock movement, PO inflow timeline, and velocity for a product via AJAX / View.
     */
    public function stockMovement(Request $request, $id, InventoryVelocityService $velocityService)
    {
        try {
            $product = Product::with(['category', 'subCategory', 'vendor', 'unit', 'inventoryStocks'])->findOrFail($id);

            // 1. Fetch recent stock ledger movements (in and out)
            $movements = StockLedger::where('product_id', $product->id)
                ->with(['outlet', 'batch'])
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc')
                ->limit(35)
                ->get();

            // 2. Fetch specific Purchase Inflows (Receipts) with vendor, PO number, and cost
            $purchaseInflows = PurchaseDetail::where('product_id', $product->id)
                ->whereHas('purchase', function ($q) {
                    $q->whereIn('status', ['goods_received', 'approved', 'shipped']);
                })
                ->with(['purchase.vendor'])
                ->latest()
                ->limit(15)
                ->get();

            // 3. Compute Current Stock and Lifetime KPI metrics
            $currentStock = (float) ($product->inventory_stock ?? $product->inventoryStocks()->sum('quantity'));
            $lifetimeInflow = (float) StockLedger::where('product_id', $product->id)->sum('in_qty');
            $lifetimeOutflow = (float) StockLedger::where('product_id', $product->id)->sum('out_qty');

            // 4. Compute default velocity (90 days / 3 months) or requested filters
            $velocity = $velocityService->calculateVelocity(
                $product->id,
                $request->input('preset', '90_days'),
                $request->input('start_date'),
                $request->input('end_date'),
                $request->input('month'),
                $request->input('year')
            );

            $imagePath = $product->thumb_image;
            $thumbImage = $imagePath 
                ? ((strpos($imagePath, 'http') === 0) 
                    ? $imagePath 
                    : (file_exists(public_path($imagePath)) 
                        ? asset($imagePath) 
                        : asset('storage/' . $imagePath))) 
                : asset('uploads/no-image.svg');

            // 5. Fetch B2B customer visibility overrides and selector options
            $visibilities = $product->customerVisibilities()->with(['user', 'company', 'outlet'])->latest()->get();
            $companies = \App\Models\Company::orderBy('name')->get(['id', 'name']);
            $outlets = \App\Models\Outlet::where('type', '!=', 'warehouse')
                ->where('status', 1)
                ->orderBy('code')
                ->get(['id', 'name', 'code']);
            $customers = \App\Models\User::customers()
                ->where('status', 1)
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'email']);

            if ($request->ajax()) {
                return view('backend.product.partials.stock_movement_modal', compact(
                    'product', 'movements', 'purchaseInflows', 'currentStock', 'lifetimeInflow', 'lifetimeOutflow', 'velocity', 'thumbImage',
                    'visibilities', 'companies', 'outlets', 'customers'
                ))->render();
            }

            return view('backend.product.partials.stock_movement_modal', compact(
                'product', 'movements', 'purchaseInflows', 'currentStock', 'lifetimeInflow', 'lifetimeOutflow', 'velocity', 'thumbImage',
                'visibilities', 'companies', 'outlets', 'customers'
            ));
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
            }
            abort(404, 'Product not found');
        }
    }

    /**
     * Real-time velocity metrics recalculation via AJAX (for dynamic presets, custom date, or month/year)
     */
    public function velocityMetrics(Request $request, $id, InventoryVelocityService $velocityService)
    {
        try {
            $product = Product::findOrFail($id);
            $metrics = $velocityService->calculateVelocity(
                $product->id,
                $request->input('preset'),
                $request->input('start_date'),
                $request->input('end_date'),
                $request->input('month'),
                $request->input('year')
            );

            return response()->json([
                'status' => 'success',
                'metrics' => $metrics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Store a customer-specific visibility override for a product.
     */
    public function saveB2bVisibility(Request $request, $id)
    {
        try {
            $request->validate([
                'visibility_mode' => 'required|in:force_in_stock,force_out_of_stock,hide_product',
                'user_id' => 'nullable|exists:users,id',
                'company_id' => 'nullable|exists:companies,id',
                'outlet_id' => 'nullable|exists:outlets,id',
                'phone_number' => 'nullable|string|max:50',
                'reserved_qty' => 'nullable|integer|min:0',
                'notes' => 'nullable|string|max:500'
            ]);

            $product = Product::findOrFail($id);

            $visibility = CustomerProductVisibility::create([
                'product_id' => $product->id,
                'user_id' => $request->user_id,
                'company_id' => $request->company_id,
                'outlet_id' => $request->outlet_id,
                'phone_number' => $request->phone_number,
                'visibility_mode' => $request->visibility_mode,
                'reserved_qty' => $request->reserved_qty,
                'notes' => $request->notes,
                'created_by' => Auth::id()
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'B2B stock visibility rule saved successfully!',
                    'visibility' => $visibility
                ]);
            }

            Toastr::success('B2B stock visibility rule saved successfully!');
            return redirect()->back();
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ], 422);
            }
            Toastr::error($e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Delete a customer-specific visibility override.
     */
    public function deleteB2bVisibility(Request $request, $id)
    {
        try {
            $visibility = CustomerProductVisibility::findOrFail($id);
            $visibility->delete();

            if ($request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Visibility rule removed successfully!'
                ]);
            }

            Toastr::success('Visibility rule removed successfully!');
            return redirect()->back();
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ], 404);
            }
            Toastr::error($e->getMessage());
            return redirect()->back();
        }
    }
}