<?php

use App\Http\Controllers\Backend\AccountController as BackendAccountController;
use App\Http\Controllers\Backend\ApprovalInboxController;
use App\Http\Controllers\Backend\ApprovalWorkflowController;
// use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Backend\AssetController;
use App\Http\Controllers\Backend\B2bProductVisibilityController;
use App\Http\Controllers\Backend\BackupController;
use App\Http\Controllers\Backend\BankAccountController;
use App\Http\Controllers\Backend\BankReconciliationController;
use App\Http\Controllers\Backend\BarcodeLabelController;
use App\Http\Controllers\Backend\BinTransferController;
use App\Http\Controllers\Backend\BookingController;
use App\Http\Controllers\Backend\BrandController;
use App\Http\Controllers\Backend\CartController as BackendCartController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\ChartOfAccountController;
use App\Http\Controllers\Backend\ChildCategoryController;
use App\Http\Controllers\Backend\CodManagementController;
use App\Http\Controllers\Backend\ColorController;
use App\Http\Controllers\Backend\CompanyController;
use App\Http\Controllers\Backend\ComparisonStatementController;
use App\Http\Controllers\Backend\CouponController;
use App\Http\Controllers\Backend\CreditNoteController;
use App\Http\Controllers\Backend\CurrencyController;
use App\Http\Controllers\Backend\CustomerPaymentController;
use App\Http\Controllers\Backend\CustomProductRequestController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\DeliveryOrderController;
use App\Http\Controllers\Backend\DepartmentController;
use App\Http\Controllers\Backend\DiscountController;
use App\Http\Controllers\Backend\DocumentSequenceController;
use App\Http\Controllers\Backend\FeatureToggleController;
use App\Http\Controllers\Backend\FinancialReportController;
use App\Http\Controllers\Backend\FiscalYearController;
use App\Http\Controllers\Backend\FrontendOrderController;
use App\Http\Controllers\Backend\FundTransferController;
use App\Http\Controllers\Backend\GiftCardController;
use App\Http\Controllers\Backend\GoodsReceiptController;
use App\Http\Controllers\Backend\HandlingUnitController;
use App\Http\Controllers\Backend\InventoryReportController;
use App\Http\Controllers\Backend\JournalVoucherController;
use App\Http\Controllers\Backend\LandedCostController;
use App\Http\Controllers\Backend\LetterOfCreditController;
use App\Http\Controllers\Backend\MenuSearchController;
use App\Http\Controllers\Backend\MonthEndSnapshotController;
use App\Http\Controllers\Backend\OrderApprovalController;
use App\Http\Controllers\Backend\OutletController;
use App\Http\Controllers\Backend\PayablesReceivablesReportController;
use App\Http\Controllers\Backend\PaymentSettingController;
use App\Http\Controllers\Backend\PaymentTransactionController;
use App\Http\Controllers\Backend\PayPalPaymentController;
use App\Http\Controllers\Backend\PermissionController;
use App\Http\Controllers\Backend\PettyCashController;
use App\Http\Controllers\Backend\PricelistController;
use App\Http\Controllers\Backend\PricingRuleController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\ProductRequestController;
use App\Http\Controllers\Backend\ProductTypeController;
use App\Http\Controllers\Backend\ProfileController;
use App\Http\Controllers\Backend\ProformaInvoiceController;
use App\Http\Controllers\Backend\StationeryController;
use App\Http\Controllers\Backend\PurchaseController;
use App\Http\Controllers\Backend\PurchaseOrderController;
use App\Http\Controllers\Backend\PurchasePaymentController;
use App\Http\Controllers\Backend\PurchaseReportController;
use App\Http\Controllers\Backend\RecycleBinController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\ReviewController;
use App\Http\Controllers\Backend\RfqController;
use App\Http\Controllers\Backend\RolesController;
use App\Http\Controllers\Backend\SalesInvoiceController;
use App\Http\Controllers\Backend\SalesOrderController;
use App\Http\Controllers\Backend\SalesQuotationController;
use App\Http\Controllers\Backend\SalesReportController;
use App\Http\Controllers\Backend\SalesReturnController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Backend\ShipmentController;
use App\Http\Controllers\Backend\SizeController;
use App\Http\Controllers\Backend\SliderController;
use App\Http\Controllers\Backend\StockAdjustmentController;
use App\Http\Controllers\Backend\StockBatchController;
use App\Http\Controllers\Backend\StockLedgerController;
use App\Http\Controllers\Backend\StockTransferController;
use App\Http\Controllers\Backend\SubCategoryController;
use App\Http\Controllers\Backend\TaxController;
use App\Http\Controllers\Backend\UnitController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\Backend\VendorBillController;
use App\Http\Controllers\Backend\VendorController;
use App\Http\Controllers\Backend\VendorLedgerController;
use App\Http\Controllers\Backend\VendorQuotationController;
use App\Http\Controllers\Backend\VendorReturnController;
use App\Http\Controllers\Backend\WarehouseBinController;
use App\Http\Controllers\Backend\WarehouseZoneController;
use App\Http\Controllers\Frontend\AccountController as FrontendAccountController;
use App\Http\Controllers\Frontend\CartController as FrontendCartController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\InvoicePaymentController;
use App\Http\Controllers\Frontend\OrderController as FrontendCustomerOrderController;
use App\Http\Controllers\Frontend\ProductRequestController as FrontendProductRequestController;
use App\Http\Controllers\Frontend\WishlistController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::middleware('auth')->group(function () {

    // Sample file download route (public)
    Route::get('/sample/{filename}', function ($filename) {
        $safeFilename = basename((string) $filename);
        $path = 'sample/' . $safeFilename;
        if ($safeFilename !== '' && Storage::disk('public')->exists($path)) {
            $file = Storage::disk('public')->path($path);

            return response()->download($file, $safeFilename);
        }
        abort(404);
    })->name('admin.products.sample.download');

    Route::controller(HomeController::class)->group(function () {
        Route::get('/', 'index')->name('home');
        Route::get('/shop', 'shop')->name('shop');
        Route::get('/about', 'about')->name('about');
        Route::get('/b2b-policy', 'b2bPolicy')->name('b2b.policy');
        Route::get('/terms-conditions', 'termsConditions')->name('terms.conditions');
        Route::get('/contact', 'contact')->name('contact');
        Route::post('/contact', 'submitContact')->name('contact.submit');
        Route::get('/product/{slug}', 'productDetails')->name('product.details');
        Route::get('/products/live-search', 'liveSearch')->name('frontend.products.live-search');
    });
    Route::get('/frontend/reviews/product/{productId}', [ReviewController::class, 'getProductReviews'])->name('frontend.reviews.product');
    // Frontend cart page
    Route::get('/cart', [FrontendCartController::class, 'index'])->name('cart.index');

    if (app()->environment('local')) {
        Route::get('/_preview/error/{code}', function (int $code) {
            abort($code);
        })->whereNumber('code')->name('error.preview');
    }

    // ── Frontend Cart API (DB-backed, auth users only) ──────────────────────────
    Route::middleware(['auth', 'role:Outlet User|User'])->group(function () {
        Route::controller(FrontendAccountController::class)->group(function () {
            Route::get('/my-account', 'index')->name('account.index');
            Route::post('/my-account/profile', 'updateProfile')->name('account.profile.update');
            Route::post('/my-account/password', 'updatePassword')->name('account.password.update');
            Route::post('/my-account/order-form/add-to-cart', 'addOrderFormToCart')->name('account.order-form.add-to-cart');
            Route::post('/my-account/order-form/save', 'saveOrderForm')->name('account.order-form.save');
            Route::post('/my-account/saved-forms/{savedRequest}/checkout', 'checkoutSavedForm')->name('account.saved-forms.checkout');
            Route::delete('/my-account/saved-forms/{savedRequest}', 'deleteSavedForm')->name('account.saved-forms.delete');
            Route::post('/my-account/custom-product-requests', 'storeCustomProductRequest')->name('account.custom-product-requests.store');
            Route::get('/my-account/custom-product-requests/{customProductRequest}', 'showCustomProductRequest')->name('account.custom-product-requests.show');
            Route::get('/my-account/custom-product-requests/{customProductRequest}/images/{index}', 'showCustomProductRequestImage')
                ->whereNumber('index')
                ->name('account.custom-product-requests.images.show');
            Route::post('/my-account/custom-product-requests/{customProductRequest}/reorder', 'reorderCustomProductRequest')->name('account.custom-product-requests.reorder');
        });

        Route::controller(FrontendCartController::class)->group(function () {
            Route::get('/checkout', 'checkout')->name('checkout.index');
            Route::post('/checkout/place-order', 'placeOrder')->name('checkout.place-order');
            Route::get('/frontend/cart/items', 'items')->name('frontend.cart.items');
            Route::post('/frontend/cart/add', 'add')->name('frontend.cart.add');
            Route::post('/frontend/cart/remove', 'remove')->name('frontend.cart.remove');
            Route::post('/frontend/cart/update-qty', 'updateQuantity')->name('frontend.cart.update-qty');
            Route::post('/frontend/cart/clear', 'clear')->name('frontend.cart.clear');
            Route::get('/checkout/paypal/success', 'paypalSuccess')->name('checkout.paypal.success');
            Route::get('/checkout/paypal/cancel', 'paypalCancel')->name('checkout.paypal.cancel');
            Route::post('/my-orders/{order}/retry-paypal', 'retryPayPalPayment')->name('orders.retry-paypal');
        });

        Route::controller(FrontendCustomerOrderController::class)->group(function () {
            Route::get('/my-orders', 'index')->name('orders.index');
            Route::get('/my-orders/{order}', 'show')->name('orders.show');
            Route::get('/my-orders/{order}/pi-invoice', 'piInvoice')->name('orders.pi-invoice');
            Route::get('/my-orders/{order}/pi-invoice/download', 'downloadPiInvoice')->name('orders.pi-invoice.download');
            Route::post('/my-orders/{order}/reorder', 'reorder')->name('orders.reorder');
        });

        Route::controller(FrontendProductRequestController::class)->group(function () {
            Route::get('/my-product-requests/{productRequest}', 'show')->name('product-requests.show');
            Route::get('/my-product-requests/{productRequest}/pi-invoice', 'piInvoice')->name('product-requests.pi-invoice');
            Route::get('/my-product-requests/{productRequest}/pi-invoice/download', 'downloadPiInvoice')->name('product-requests.pi-invoice.download');
        });

        // ── Wishlist ─────────────────────────────────────────────────────────────
        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
        Route::get('/wishlist/ids', [WishlistController::class, 'getIds'])->name('wishlist.ids');
        Route::post('/wishlist/clear', [WishlistController::class, 'clearAll'])->name('wishlist.clear');
        Route::get('/frontend/reviews/user-product/{productId}', [ReviewController::class, 'getUserProductReview'])->name('frontend.reviews.user-product');
        Route::post('/frontend/reviews/store', [ReviewController::class, 'store'])->name('frontend.reviews.store');
        Route::delete('/frontend/reviews/{reviewId}', [ReviewController::class, 'destroy'])->name('frontend.reviews.destroy');
    });

    // Route::get('/dashboard', function () {
    //     return view('backend.dashboard');
    // })->middleware(['auth', 'verified'])->name('dashboard');

    // Route::middleware('auth')->group(function () {
    //     Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    //     Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    //     Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // });

    /** Backend Routes */
    Route::group(['middleware' => ['auth', 'check.permission'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
        /** Global Menu Search Command Palette */
        Route::get('menu-search/registry', [MenuSearchController::class, 'registry'])->name('menu-search.registry');
        Route::post('menu-search/clear-cache', [MenuSearchController::class, 'clearCache'])->name('menu-search.clear-cache');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::put('users/change-status', [UserController::class, 'changeStatus'])->name('users.change-status');
        Route::resource('users', UserController::class);
        Route::resource('role', RolesController::class);
        Route::resource('permission', PermissionController::class);

        /** category routes */
        Route::put('category/change-status', [CategoryController::class, 'changeStatus'])->name('category.change-status');
        Route::put('category/change-frontend-show', [CategoryController::class, 'changeFrontendShow'])->name('category.change-frontend-show');
        Route::resource('category', CategoryController::class);

        /** slider routes */
        Route::put('slider/change-status', [SliderController::class, 'changeStatus'])->name('slider.change-status');
        Route::resource('slider', SliderController::class);

        /** subcategory routes */
        Route::put('subcategory/change-status', [SubCategoryController::class, 'changeStatus'])->name('subcategory.change-status');
        Route::resource('sub-category', SubCategoryController::class);

        /** child category routes */
        Route::controller(ChildCategoryController::class)->group(function () {
            Route::put('child-category/change-status', 'changeStatus')->name('child-category.change-status');
            Route::get('get-subcategories', 'getSubCategories')->name('get-subCategories');
            Route::get('get-child-categories', 'getChildCategories')->name('get-child-categories');
        });
        Route::resource('child-category', ChildCategoryController::class);
        /* brand controller */
        Route::put('brand/change-status', [BrandController::class, 'changeStatus'])->name('brand.change-status');
        Route::resource('brand', BrandController::class);

        /** vendor */
        Route::controller(VendorController::class)->group(function () {
            Route::get('vendor/get-details', 'getVendorDetails')->name('vendor.get-details');
            Route::put('vendor/change-status', 'changeStatus')->name('vendor.change-status');
        });
        Route::resource('vendor', VendorController::class);

        /** Unit Routes */
        Route::put('units/change-status', [UnitController::class, 'changeStatus'])->name('units.change-status');
        Route::resource('units', UnitController::class);

        /** Color Routes */
        Route::put('colors/change-status', [ColorController::class, 'changeStatus'])->name('colors.change-status');
        Route::resource('colors', ColorController::class);

        /** Document Sequence Routes */
        Route::get('document-sequences', [DocumentSequenceController::class, 'index'])->name('document-sequences.index');
        Route::put('document-sequences/{documentSequence}', [DocumentSequenceController::class, 'update'])->name('document-sequences.update');

        /** Sales Quotation Routes */
        Route::post('sales-quotations/{salesQuotation}/clone', [SalesQuotationController::class, 'clone'])->name('sales-quotations.clone');
        Route::post('sales-quotations/{salesQuotation}/convert-to-order', [SalesQuotationController::class, 'convertToOrder'])->name('sales-quotations.convert-to-order');
        Route::get('sales-quotations/{salesQuotation}/pdf', [SalesQuotationController::class, 'pdf'])->name('sales-quotations.pdf');
        Route::get('sales-quotations/{salesQuotation}/excel', [SalesQuotationController::class, 'excel'])->name('sales-quotations.excel');
        Route::post('sales-quotations/{salesQuotation}/catalog-pdf-async', [SalesQuotationController::class, 'catalogPdfAsync'])->name('sales-quotations.catalog-pdf.async');
        Route::get('sales-quotations/catalog-pdf/status', [SalesQuotationController::class, 'checkCatalogStatus'])->name('sales-quotations.catalog-pdf.status');
        Route::get('sales-quotations/catalog-pdf/download/{file}', [SalesQuotationController::class, 'downloadCatalogPdf'])->name('sales-quotations.catalog-pdf.download');
        Route::resource('sales-quotations', SalesQuotationController::class);

        /** Sales Order Routes */
        Route::post('orders/{order}/release-credit', [FrontendOrderController::class, 'releaseCreditHold'])->name('orders.release-credit');
        Route::post('sales-orders/{order}/release-credit', [SalesOrderController::class, 'releaseCreditHold'])->name('sales-orders.release-credit');
        Route::get('sales-orders/check-credit', [SalesOrderController::class, 'checkCustomerCredit'])->name('sales-orders.check-credit');
        Route::resource('sales-orders', SalesOrderController::class);

        /** Pricelist Routes */
        Route::put('pricelists/change-status', [PricelistController::class, 'changeStatus'])->name('pricelists.change-status');
        Route::get('pricelists/resolve-price', [PricelistController::class, 'resolvePrice'])->name('pricelists.resolve-price');
        Route::resource('pricelists', PricelistController::class);

        /** B2B Customer & Outlet Stock Availability Matrix (Tier 1 Central Hub) */
        Route::controller(B2bProductVisibilityController::class)->prefix('b2b-stock-rules')->name('b2b-stock-rules.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::get('/search-products', 'searchProducts')->name('search-products');
            Route::get('/matrix-data', 'matrixData')->name('matrix-data');
            Route::post('/matrix-toggle', 'matrixToggle')->name('matrix-toggle');
            Route::post('/bulk-store', 'bulkStore')->name('bulk-store');
        });

        /** Coupon Routes */
        Route::put('coupons/change-status', [CouponController::class, 'changeStatus'])->name('coupons.change-status');
        Route::get('coupons/validate', [CouponController::class, 'validateCoupon'])->name('coupons.validate');
        Route::resource('coupons', CouponController::class);

        /** Gift Card Routes */
        Route::put('gift-cards/change-status', [GiftCardController::class, 'changeStatus'])->name('gift-cards.change-status');
        Route::post('gift-cards/{giftCard}/adjust-balance', [GiftCardController::class, 'adjustBalance'])->name('gift-cards.adjust-balance');
        Route::get('gift-cards/validate', [GiftCardController::class, 'validateGiftCard'])->name('gift-cards.validate');
        Route::resource('gift-cards', GiftCardController::class);

        /** Size Routes */
        Route::put('sizes/change-status', [SizeController::class, 'changeStatus'])->name('sizes.change-status');
        Route::resource('sizes', SizeController::class);

        /** Product Routes */
        Route::controller(ProductController::class)->group(function () {
            Route::put('products/change-status', 'changeStatus')->name('products.change-status');
            Route::get('products/import', 'importView')->name('products.import.view');
            Route::post('products/import/preview', 'importPreview')->name('products.import.preview');
            Route::post('products/import/cancel', 'importCancel')->name('products.import.cancel');
            Route::post('products/import', 'importStore')->name('products.import.store');
            Route::get('products/announcement', 'announcementIndex')->name('products.announcement.index');
            Route::post('products/announcement/send', 'sendAnnouncement')->name('products.announcement.send');
            Route::get('products/{id}/variants', 'getVariants')->name('products.variants');
            Route::get('products/{id}/stock-movement', 'stockMovement')->name('products.stock-movement');
            Route::get('products/{id}/velocity-metrics', 'velocityMetrics')->name('products.velocity-metrics');
            Route::post('products/{id}/b2b-visibility', 'saveB2bVisibility')->name('products.b2b-visibility.store');
            Route::delete('products/b2b-visibility/{id}', 'deleteB2bVisibility')->name('products.b2b-visibility.destroy');
        });
        Route::resource('products', ProductController::class);

        /** Product Type Routes */
        Route::put('product-types/change-status', [ProductTypeController::class, 'changeStatus'])->name('product-types.change-status');
        Route::resource('product-types', ProductTypeController::class);

        /** Procurement (Phase 2) Routes */
        // Comparison Statement Routes
        Route::get('rfqs/{rfq}/cs', [ComparisonStatementController::class, 'create'])->name('rfqs.cs.create');
        Route::post('rfqs/{rfq}/cs', [ComparisonStatementController::class, 'store'])->name('rfqs.cs.store');
        Route::post('rfqs/cs/{cs}/approve', [ComparisonStatementController::class, 'approve'])->name('rfqs.cs.approve');
        Route::post('rfqs/cs/{cs}/reject', [ComparisonStatementController::class, 'reject'])->name('rfqs.cs.reject');
        Route::get('rfqs/{rfq}/cs/{cs}/pdf', [ComparisonStatementController::class, 'downloadPdf'])->name('rfqs.cs.pdf');
        Route::get('rfqs/{rfq}/cs/{cs}/pdf/view', [ComparisonStatementController::class, 'streamPdf'])->name('rfqs.cs.pdf.view');

        Route::controller(RfqController::class)->group(function () {
            Route::put('rfqs/{id}/close', 'close')->name('rfqs.close');
            Route::get('rfqs/fetch-source-items', 'fetchSourceItems')->name('rfqs.fetch-source-items');
            Route::get('rfqs/{id}/pdf/view', 'streamPdf')->name('rfqs.pdf.view');
            Route::get('rfqs/{id}/pdf/download', 'downloadPdf')->name('rfqs.pdf.download');
            Route::post('rfqs/{rfq}/send-emails', 'sendVendorEmails')->name('rfqs.send-emails');
        });
        Route::resource('rfqs', RfqController::class);

        Route::controller(VendorQuotationController::class)->group(function () {
            Route::get('rfqs/{rfq}/vendors/{vendor}/quotation', 'create')->name('rfqs.quotations.create');
            Route::post('rfqs/quotations', 'store')->name('rfqs.quotations.store');
            Route::get('rfqs/{rfq}/quotations/{quotation}', 'show')->name('rfqs.quotations.show');
        });

        /** Phase 2 Step 2: PO, PI & LC Routes */
        Route::controller(PurchaseOrderController::class)->group(function () {
            Route::get('purchase-orders', 'index')->name('purchase-orders.index');
            Route::post('purchase-orders/generate-from-cs/{cs}', 'generateFromCs')->name('purchase-orders.generate-from-cs');
            Route::get('purchase-orders/{id}', 'show')->name('purchase-orders.show');
            Route::post('purchase-orders/{id}/approve', 'approve')->name('purchase-orders.approve');
            Route::post('purchase-orders/{id}/cancel', 'cancel')->name('purchase-orders.cancel');
            Route::post('purchase-orders/{id}/send-email', 'sendEmail')->name('purchase-orders.send-email');
            Route::get('purchase-orders/{id}/pdf/download', 'downloadPdf')->name('purchase-orders.pdf.download');
            Route::get('purchase-orders/{id}/pdf/view', 'streamPdf')->name('purchase-orders.pdf.view');
        });

        Route::post('proforma-invoices/store', [ProformaInvoiceController::class, 'store'])->name('proforma-invoices.store');

        Route::controller(LetterOfCreditController::class)->group(function () {
            Route::get('letters-of-credit', 'index')->name('letters-of-credit.index');
            Route::post('letters-of-credit', 'store')->name('letters-of-credit.store');
            Route::get('letters-of-credit/{id}', 'show')->name('letters-of-credit.show');
            Route::post('letters-of-credit/{id}/approve', 'approve')->name('letters-of-credit.approve');
            Route::post('letters-of-credit/{id}/reject', 'reject')->name('letters-of-credit.reject');
            Route::post('letters-of-credit/{id}/amendments', 'addAmendment')->name('letters-of-credit.amendments.store');
        });

        /** Phase 2 Step 3: Shipment, SIT, GRN, Landed Cost & Vendor Return Routes */
        Route::controller(ShipmentController::class)->group(function () {
            Route::get('shipments', 'index')->name('shipments.index');
            Route::get('shipments/create', 'create')->name('shipments.create');
            Route::post('shipments', 'store')->name('shipments.store');
            Route::get('shipments/{id}', 'show')->name('shipments.show');
            Route::get('shipments/{id}/edit', 'edit')->name('shipments.edit');
            Route::put('shipments/{id}', 'update')->name('shipments.update');
            Route::patch('shipments/{id}/status', 'updateStatus')->name('shipments.update-status');
            Route::delete('shipments/{id}', 'destroy')->name('shipments.destroy');
        });

        Route::controller(GoodsReceiptController::class)->group(function () {
            Route::get('goods-receipts', 'index')->name('goods-receipts.index');
            Route::get('goods-receipts/create', 'create')->name('goods-receipts.create');
            Route::post('goods-receipts', 'store')->name('goods-receipts.store');
            Route::get('goods-receipts/{id}', 'show')->name('goods-receipts.show');
            Route::get('goods-receipts/{id}/pdf', 'streamPdf')->name('goods-receipts.pdf');
        });

        Route::controller(LandedCostController::class)->group(function () {
            Route::get('landed-cost/{purchase_id}', 'show')->name('landed-cost.show');
            Route::get('landed-cost/{purchase_id}/recalculate', 'recalculate')->name('landed-cost.recalculate');
        });

        Route::controller(VendorReturnController::class)->group(function () {
            Route::get('vendor-returns', 'index')->name('vendor-returns.index');
            Route::get('vendor-returns/create', 'create')->name('vendor-returns.create');
            Route::post('vendor-returns', 'store')->name('vendor-returns.store');
            Route::get('vendor-returns/{id}', 'show')->name('vendor-returns.show');
            Route::post('vendor-returns/{id}/approve', 'approve')->name('vendor-returns.approve');
            Route::post('vendor-returns/{id}/reject', 'reject')->name('vendor-returns.reject');
            Route::post('vendor-returns/settle-replacement', 'settleReplacement')->name('vendor-returns.settle-replacement');
            Route::post('vendor-returns/settle-refund', 'settleRefund')->name('vendor-returns.settle-refund');
        });

        /** Booking Routes */
        Route::controller(BookingController::class)->group(function () {
            Route::get('bookings/get-subcategories', 'getSubCategories')->name('bookings.get-subcategories');
            Route::get('bookings/get-childcategories', 'getChildCategories')->name('bookings.get-childcategories');
            Route::get('bookings/view-invoice/{id}', 'viewInvoice')->name('bookings.view-invoice');
            Route::get('bookings/download-pdf/{id}', 'downloadPdf')->name('bookings.download-pdf');
            Route::get('bookings/download-excel/{id}', 'downloadExcel')->name('bookings.download-excel');
            Route::get('bookings/export-excel', 'exportExcel')->name('bookings.export-excel');
        });
        // New route (Primary)
        Route::controller(BookingController::class)->group(function () {
            Route::put('bookings/status-update', 'changeStatus')->name('bookings.status-update');
            // Legacy route (Fallback to prevent RouteNotFoundException)
            Route::put('bookings/change-status', 'changeStatus')->name('bookings.change-status');
        });

        Route::resource('bookings', BookingController::class);

        /** Purchase Routes */
        Route::controller(PurchaseController::class)->group(function () {
            Route::get('purchases/get-booking-details', 'getBookingDetails')->name('purchases.get-booking-details');
            Route::get('purchases/{id}/invoice', 'viewInvoice')->name('purchases.view-invoice');
            Route::get('purchases/{id}/download-pdf', 'downloadPdf')->name('purchases.download-pdf');
            Route::get('purchases/{id}/download-excel', 'downloadExcel')->name('purchases.download-excel');
            Route::get('purchases/export-excel', 'exportExcel')->name('purchases.export-excel');
            Route::get('purchases/{id}/attachment/download', 'downloadLegacyAttachment')->name('purchases.download-legacy-attachment');
            Route::get('purchases/{id}/attachments/{attachmentId}/download', 'downloadAttachment')->name('purchases.download-attachment');
            Route::post('purchases/{id}/attachments', 'uploadAttachments')->name('purchases.upload-attachments');
            Route::delete('purchases/{id}/attachments/{attachmentId}', 'deleteAttachment')->name('purchases.delete-attachment');
        });
        Route::resource('purchases', PurchaseController::class);

        /** Frontend Orders (Customer Orders) */
        Route::controller(FrontendOrderController::class)->group(function () {
            Route::get('orders', 'index')->name('orders.index');
            Route::post('orders/{order}/pi-info', 'savePiInfo')->name('orders.pi-info.save');
            Route::get('orders/{order}/pi-invoice', 'piInvoice')->name('orders.pi-invoice');
            Route::get('orders/{order}/pi-invoice/download', 'downloadPiInvoice')->name('orders.pi-invoice.download');
            Route::get('orders/{order}/view-invoice', 'viewInvoice')->name('orders.view-invoice');
            Route::get('orders/{order}/download-invoice', 'downloadInvoice')->name('orders.download-invoice');
            Route::get('orders/{order}/download-customer-invoice', 'downloadCustomerInvoice')->name('orders.download-customer-invoice');
            Route::get('orders/{order}', 'show')->name('orders.show');
            Route::put('orders/{order}/status', 'updateStatus')->name('orders.update-status');
            Route::post('orders/{order}/approve', [OrderApprovalController::class, 'approve'])->name('orders.approve');
            Route::post('orders/{order}/reject', [OrderApprovalController::class, 'reject'])->name('orders.reject');
            Route::delete('orders/{order}', 'destroy')->name('orders.destroy');
        });

        /** Pricing Rules (Multipliers) */
        Route::resource('pricing-rules', PricingRuleController::class);

        /** Tax / VAT Rules */
        Route::put('taxes/change-status', [TaxController::class, 'changeStatus'])->name('taxes.change-status');
        Route::put('taxes/set-default', [TaxController::class, 'setDefault'])->name('taxes.set-default');
        Route::resource('taxes', TaxController::class);

        /** Discount Rules */
        Route::put('discounts/change-status', [DiscountController::class, 'changeStatus'])->name('discounts.change-status');
        Route::put('discounts/set-default', [DiscountController::class, 'setDefault'])->name('discounts.set-default');
        Route::resource('discounts', DiscountController::class);

        /** Report Routes */
        Route::controller(ReportController::class)->group(function () {
            Route::get('reports', 'index')->name('reports.index');
            Route::get('reports/stock', 'stockReport')->name('reports.stock');
            Route::get('reports/stock/pdf', 'stockReportPdf')->name('reports.stock.pdf');
            Route::get('reports/stock/pdf/async', 'stockReportPdfAsync')->name('reports.stock.pdf.async');
            Route::get('reports/stock/pdf/download/{file}', 'downloadReportPdf')->name('reports.stock.pdf.download');
            Route::get('reports/stock/check-status', 'checkReportStatus')->name('reports.stock.check-status');
            Route::get('reports/stock/expected/pdf/async', 'expectedStockReportPdfAsync')->name('reports.stock.expected.pdf.async');
            Route::get('reports/stock/expected/pdf/download/{file}', 'downloadReportPdf')->name('reports.stock.expected.pdf.download');
            Route::get('reports/purchase', 'purchaseReport')->name('reports.purchase');
            Route::get('reports/purchase/pdf', 'procurementReportPdf')->name('reports.procurement.pdf');
            Route::get('reports/purchase/pdf/async', 'procurementReportPdfAsync')->name('reports.procurement.pdf.async');
            Route::get('reports/purchase/pdf/download/{file}', 'downloadReportPdf')->name('reports.procurement.pdf.download');
            Route::get('reports/purchase/check-status', 'checkReportStatus')->name('reports.procurement.check-status');
            Route::get('reports/product-purchase-history', 'productPurchaseHistory')->name('reports.product-purchase-history');
            Route::get('reports/low-stock', 'lowStockReport')->name('reports.low-stock');
            Route::get('reports/audit', 'auditReport')->name('reports.audit');
            Route::get('reports/audit/pdf/async', 'auditReportPdfAsync')->name('reports.audit.pdf.async');
            Route::get('reports/audit/pdf/download/{file}', 'downloadReportPdf')->name('reports.audit.pdf.download');
            Route::get('reports/audit/check-status', 'checkReportStatus')->name('reports.audit.check-status');
            Route::get('reports/best-sellers', 'bestSellers')->name('reports.best-sellers');
            Route::get('reports/procurement-split', 'procurementSplit')->name('reports.procurement-split');
            Route::get('reports/supplier-negotiation', 'supplierNegotiation')->name('reports.supplier-negotiation');
            Route::get('reports/reorder-risk', 'reorderRiskReport')->name('reports.reorder-risk');
            Route::get('reports/top-customers', 'topCustomers')->name('reports.top-customers');
            Route::get('reports/orders', 'orderReport')->name('reports.orders');
            Route::get('reports/orders/pdf', 'orderReportPdf')->name('reports.orders.pdf');
            Route::get('reports/orders/pdf/async', 'orderReportPdfAsync')->name('reports.orders.pdf.async');
            Route::get('reports/orders/pdf/download/{file}', 'downloadReportPdf')->name('reports.orders.pdf.download');
            Route::get('reports/orders/check-status', 'checkReportStatus')->name('reports.orders.check-status');
            Route::get('low-stock-check', 'lowStockCheck')->name('low-stock-check'); // AJAX endpoint
            Route::post('low-stock-mark-read', 'markNotificationsRead')->name('low-stock-mark-read');
            Route::get('notifications/all', 'allNotifications')->name('notifications.all');
            Route::get('reports/current-stock', 'currentStockReport')->name('reports.current-stock');
            Route::get('reports/current-stock/export', 'exportCurrentStockReport')->name('reports.current-stock.export');
        });

        /** Product Request Routes */
        Route::controller(ProductRequestController::class)->group(function () {
            Route::post('product-requests/{id}/pi-info', 'savePiInfo')->name('product-requests.pi-info.save');
            Route::get('product-requests/{id}/pi-invoice', 'piInvoice')->name('product-requests.pi-invoice');
            Route::get('product-requests/{id}/pi-invoice/download', 'downloadPiInvoice')->name('product-requests.pi-invoice.download');
            Route::get('product-requests/{id}/view-invoice', 'viewInvoice')->name('product-requests.view-invoice');
            Route::get('product-requests/{id}/invoice', 'printPdf')->name('product-requests.download-invoice');
            Route::get('product-requests/{id}/download-customer-invoice', 'downloadCustomerInvoice')->name('product-requests.download-customer-invoice');
            Route::put('product-requests/update-status/{id}', 'updateStatus')->name('product-requests.update-status');
        });
        Route::resource('product-requests', ProductRequestController::class);

        /** Custom Product Request Routes */
        Route::controller(CustomProductRequestController::class)->group(function () {
            Route::get('custom-product-requests/{customProductRequest}/images/{index}', 'showImage')
                ->whereNumber('index')
                ->name('custom-product-requests.images.show');
            Route::put('custom-product-requests/update-status/{id}', 'updateStatus')->name('custom-product-requests.update-status');
        });
        Route::resource('custom-product-requests', CustomProductRequestController::class);

        // Settings
        Route::controller(SettingController::class)->group(function () {
            Route::get('settings', 'index')->name('settings.index');
            Route::get('settings/general', 'general')->name('settings.general');
            Route::put('settings/general', 'updateGeneral')->name('settings.general.update');
            Route::get('settings/email', 'email')->name('settings.email');
            Route::put('settings/email', 'updateEmail')->name('settings.email.update');
            Route::post('settings/email/test', 'sendTestEmail')->name('settings.email.test');
        });

        /** Phase 6: Enterprise Feature Toggles Center */
        Route::controller(FeatureToggleController::class)->group(function () {
            Route::get('settings/feature-toggles', 'index')->name('settings.feature-toggles');
            Route::post('settings/feature-toggles/toggle', 'toggle')->name('settings.feature-toggles.toggle');
            Route::post('settings/feature-toggles/update', 'updateAll')->name('settings.feature-toggles.update');
        });

        /** Phase 6: Database Backups & Disaster Recovery */
        Route::controller(BackupController::class)->group(function () {
            Route::get('backups', 'index')->name('backups.index');
            Route::post('backups', 'create')->name('backups.create');
            Route::get('backups/{id}/download', 'download')->name('backups.download');
            Route::delete('backups/{id}', 'destroy')->name('backups.destroy');
        });

        /** Phase 6: Universal Recycle Bin (Soft Delete Restoration Center) */
        Route::controller(RecycleBinController::class)->group(function () {
            Route::get('recycle-bin', 'index')->name('recycle-bin.index');
            Route::post('recycle-bin/{type}/{id}/restore', 'restore')->name('recycle-bin.restore');
            Route::post('recycle-bin/{type}/restore-all', 'restoreAll')->name('recycle-bin.restore-all');
            Route::delete('recycle-bin/{type}/{id}', 'forceDelete')->name('recycle-bin.force-delete');
        });

        /** Payment Settings (Dedicated Gateway Configuration matching Enterprise UI) */
        Route::controller(PaymentSettingController::class)->prefix('payment-settings')->name('payment-settings.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('paypal', 'updatePaypal')->name('paypal.update');
            Route::post('paypal/test', 'testPaypal')->name('paypal.test');
            Route::put('cod', 'updateCod')->name('cod.update');
            Route::put('payoneer', 'updatePayoneer')->name('payoneer.update');
            Route::put('mobile-pay', 'updateMobilePay')->name('mobile-pay.update');
        });

        Route::controller(PayPalPaymentController::class)->group(function () {
            Route::post('payments/paypal/create-order', 'createOrder')->name('payments.paypal.create-order');
            Route::get('payments/paypal/success', 'success')->name('payments.paypal.success');
            Route::get('payments/paypal/cancel', 'cancel')->name('payments.paypal.cancel');
        });

        Route::controller(CodManagementController::class)->group(function () {
            Route::get('payments/cod-collections', 'index')->name('payments.cod.index');
            Route::post('payments/cod-collections/{id}/dispatch', 'markOutForDelivery')->name('payments.cod.dispatch');
            Route::post('payments/cod-collections/{id}/collect', 'markCollected')->name('payments.cod.collect');
            Route::post('payments/cod-collections/{id}/settle', 'settleHandover')->name('payments.cod.settle');
        });

        Route::controller(PaymentTransactionController::class)->group(function () {
            Route::get('payments/transactions', 'index')->name('payments.transactions.index');
        });

        /** Enterprise Inventory: Stock Adjustments & Stock Transfers */
        Route::controller(StockAdjustmentController::class)->group(function () {
            Route::get('stock-adjustments/get-item-stock', 'getItemStock')->name('stock-adjustments.get-item-stock');
            Route::post('stock-adjustments/{stockAdjustment}/approve', 'approve')->name('stock-adjustments.approve');
            Route::post('stock-adjustments/{stockAdjustment}/cancel', 'cancel')->name('stock-adjustments.cancel');
        });
        Route::resource('stock-adjustments', StockAdjustmentController::class);

        Route::controller(StockTransferController::class)->group(function () {
            Route::get('stock-transfers/get-product-stock', 'getProductStock')->name('stock-transfers.get-product-stock');
            Route::post('stock-transfers/{stockTransfer}/dispatch', 'dispatchTransfer')->name('stock-transfers.dispatch');
            Route::post('stock-transfers/{stockTransfer}/approve', 'approve')->name('stock-transfers.approve');
            Route::post('stock-transfers/{stockTransfer}/reject', 'reject')->name('stock-transfers.reject');
            Route::get('stock-transfers/{stockTransfer}/receive', 'receiveForm')->name('stock-transfers.receive-form');
            Route::post('stock-transfers/{stockTransfer}/receive', 'receiveTransfer')->name('stock-transfers.receive');
            Route::post('stock-transfers/{stockTransfer}/cancel', 'cancel')->name('stock-transfers.cancel');
            Route::get('stock-transfers/{stockTransfer}/pdf', 'downloadPdf')->name('stock-transfers.pdf');
            Route::delete('stock-transfers/{stockTransfer}/items/{item}', 'removeItem')->name('stock-transfers.items.remove');
            Route::put('stock-transfers/{stockTransfer}/items/{item}', 'updateItemQty')->name('stock-transfers.items.update-qty');
        });
        Route::resource('stock-transfers', StockTransferController::class);

        Route::get('stock-ledger', [StockLedgerController::class, 'index'])->name('stock-ledger.index');
        Route::get('stock-batches', [StockBatchController::class, 'index'])->name('stock-batches.index');
        Route::get('month-end-snapshots', [MonthEndSnapshotController::class, 'index'])->name('month-end-snapshots.index');
        Route::get('bin-transfers/create', [BinTransferController::class, 'create'])->name('bin-transfers.create');
        Route::post('bin-transfers', [BinTransferController::class, 'store'])->name('bin-transfers.store');
        Route::get('bin-transfers/get-bin-products', [BinTransferController::class, 'getBinProducts'])->name('bin-transfers.get-bin-products');

        Route::resource('warehouse-zones', WarehouseZoneController::class);
        Route::get('warehouse-bins/{warehouse_bin}/stocks', [WarehouseBinController::class, 'stocks'])->name('warehouse-bins.stocks');
        Route::resource('warehouse-bins', WarehouseBinController::class);

        /** Enterprise Product Barcode Labels Engine */
        Route::controller(BarcodeLabelController::class)->prefix('barcode-labels')->name('barcode-labels.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/search-products', 'searchProducts')->name('search-products');
            Route::post('/generate-barcode', 'generateBarcode')->name('generate-barcode');
            Route::post('/generate-all-missing', 'generateAllMissing')->name('generate-all-missing');
            Route::post('/preview', 'preview')->name('preview');
            Route::post('/print', 'printView')->name('print');
        });

        /** Enterprise Packaging Units & Handling Units (Cartons, Boxes, Pallets, Containers) */
        Route::controller(HandlingUnitController::class)->prefix('packaging-units')->name('packaging-units.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{handlingUnit}', 'show')->name('show');
            Route::get('/{handlingUnit}/print', 'printLabel')->name('print');
            Route::post('/{handlingUnit}/nest', 'nestUnit')->name('nest');
            Route::post('/{handlingUnit}/unpack', 'unpack')->name('unpack');
            Route::delete('/{handlingUnit}', 'destroy')->name('destroy');
            Route::post('/scan-receive', 'scanReceive')->name('scan-receive');
            Route::post('/scan-ship', 'scanShip')->name('scan-ship');
        });
        Route::controller(InventoryReportController::class)->group(function () {
            Route::get('inventory-reports/export-pdf', 'exportPdf')->name('inventory-reports.export-pdf');
            Route::get('inventory-reports', 'index')->name('inventory-reports.index');
        });

        /** Stationery & Supplies Management Routes */
        Route::prefix('stationery-supplies')->name('stationery-supplies.')->controller(StationeryController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/store', 'storeItem')->name('store');
            Route::put('/update/{item}', 'updateItem')->name('update');
            Route::delete('/destroy/{item}', 'destroyItem')->name('destroy');
            Route::post('/toggle-sale/{item}', 'toggleAllowSale')->name('toggle-sale');

            Route::get('/purchases', 'purchases')->name('purchases');
            Route::get('/purchases/create', 'createPurchase')->name('purchases.create');
            Route::post('/purchases/store', 'storePurchase')->name('purchases.store');
            Route::post('/purchases/{purchase}/settle-payment', 'settlePurchasePayment')->name('purchases.settle-payment');

            Route::get('/consumptions', 'consumptions')->name('consumptions');
            Route::get('/consumptions/create', 'createConsumption')->name('consumptions.create');
            Route::post('/consumptions/store', 'storeConsumption')->name('consumptions.store');

            Route::get('/ledger', 'ledger')->name('ledger');
        });

        /** profile routes */
        Route::controller(ProfileController::class)->group(function () {
            Route::get('/profile', 'index')->name('profile');
            Route::post('/profile/update', 'updateProfile')->name('profile.update');
            Route::post('/profile/update/password', 'updatePassword')->name('password.update');
        });

        /** Review Routes */
        Route::controller(ReviewController::class)->group(function () {
            Route::get('reviews/user-product/{productId}', 'getUserProductReview')->name('reviews.user-product');
            Route::post('reviews/store', 'store')->name('reviews.store');
            Route::get('reviews/product/{productId}', 'getProductReviews')->name('reviews.product');
            Route::get('reviews/best-rated', 'bestRatedProducts')->name('reviews.best-rated');
            Route::get('reviews/show/{review}', 'show')->name('reviews.show');
            Route::post('reviews/change-status', 'changeStatus')->name('reviews.change-status');
            Route::delete('reviews/{reviewId}', 'destroy')->name('reviews.destroy');
            Route::get('reviews', 'index')->name('reviews.index');
        });

        /** Cart Routes (Database Cart System) */
        Route::controller(BackendCartController::class)->group(function () {
            Route::get('cart/all-state', 'getAllState')->name('cart.all-state');
            Route::get('cart/count', 'getCount')->name('cart.count');
            Route::get('cart/items', 'getItems')->name('cart.items');
            Route::get('cart/product-ids', 'getProductIds')->name('cart.product-ids');
            Route::get('cart/vendor', 'getVendor')->name('cart.vendor');
            Route::post('cart/add', 'add')->name('cart.add');
            Route::post('cart/bulk-add-products', 'bulkAddProducts')->name('cart.bulk-add-products');
            Route::post('cart/remove', 'remove')->name('cart.remove');
            Route::post('cart/clear', 'clear')->name('cart.clear');
            Route::post('cart/update-quantity', 'updateQuantity')->name('cart.update-quantity');
        });
        /** Accounts & Payments */
        Route::controller(BackendAccountController::class)->group(function () {
            Route::get('accounts', 'index')->name('accounts.index');
            Route::get('accounts/record-payment', 'create')->name('accounts.record-payment');
            Route::get('accounts/search-order', 'searchOrder')->name('accounts.search-order');
            Route::get('accounts/due-orders', 'dueOrders')->name('accounts.due-orders');
            Route::get('accounts/vendor-payments', 'vendorPaymentIndex')->name('accounts.vendor-payments.index');
            Route::get('accounts/vendor-payments/record-payment', 'createVendorPayment')->name('accounts.vendor-payments.record-payment');
            Route::get('accounts/vendor-payments/search-purchase', 'searchPurchase')->name('accounts.vendor-payments.search-purchase');
            Route::get('accounts/vendor-payments/due-purchases', 'vendorDuePurchases')->name('accounts.vendor-payments.due-purchases');
            Route::get('accounts/vendor-payments/pdf', 'vendorPaymentHistoryPdf')->name('accounts.vendor-payments.pdf');
            Route::get('accounts/vendor-payments/pdf/view', 'vendorPaymentHistoryView')->name('accounts.vendor-payments.pdf.view');
            Route::get('accounts/vendor-payments/{payment}/pdf', 'vendorPaymentSinglePdf')->name('accounts.vendor-payments.single.pdf');
            Route::get('accounts/vendor-payments/{payment}/view', 'vendorPaymentSingleView')->name('accounts.vendor-payments.single.view');
            Route::get('accounts/purchases/{purchase}/payments/pdf', 'vendorPurchasePaymentsPdf')->name('accounts.vendor-purchases.payments.pdf');
            Route::get('accounts/purchases/{purchase}/payments/view', 'vendorPurchasePaymentsView')->name('accounts.vendor-purchases.payments.view');
            Route::get('accounts/payments/pdf', 'paymentHistoryPdf')->name('accounts.payments.pdf');
            Route::get('accounts/payments/pdf/view', 'paymentHistoryPdfView')->name('accounts.payments.pdf.view');
            Route::get('accounts/payments/{payment}/pdf', 'paymentSinglePdf')->name('accounts.payments.single.pdf');
            Route::get('accounts/payments/{payment}/view', 'paymentSingleView')->name('accounts.payments.single.view');
            Route::get('accounts/orders/{order}/payments/pdf', 'paymentOrderPdf')->name('accounts.orders.payments.pdf');
            Route::get('accounts/orders/{order}/payments/view', 'paymentOrderView')->name('accounts.orders.payments.view');
            Route::post('accounts/orders/{order}/payment', 'storePayment')->name('accounts.store-payment');
            Route::post('accounts/purchases/{purchase}/payment', 'storePurchasePayment')->name('accounts.vendor-payments.store');
            Route::get('accounts/payments/receipts/{receipt}/download', 'downloadReceipt')->name('accounts.receipts.download');
            Route::delete('accounts/payments/receipts/{receipt}', 'destroyReceipt')->name('accounts.receipts.destroy');
            Route::get('accounts/vendor-payments/receipts/{receipt}/download', 'downloadPurchaseReceipt')->name('accounts.vendor-payments.receipts.download');
            Route::delete('accounts/vendor-payments/receipts/{receipt}', 'destroyPurchaseReceipt')->name('accounts.vendor-payments.receipts.destroy');
        });

        /** Phase 5 Core Financial Accounting Routes */
        Route::resource('chart-of-accounts', ChartOfAccountController::class);
        Route::resource('fiscal-years', FiscalYearController::class)->only(['index', 'store', 'update']);
        Route::post('fiscal-years/{fiscalYear}/toggle-close', [FiscalYearController::class, 'toggleClose'])->name('fiscal-years.toggle-close');

        /** Banking & Treasury Routes */
        Route::post('bank-accounts/{bankAccount}/toggle-status', [BankAccountController::class, 'toggleStatus'])->name('bank-accounts.toggle-status');
        Route::resource('bank-accounts', BankAccountController::class)->except(['create', 'show']);
        Route::get('bank-reconciliation', [BankReconciliationController::class, 'index'])->name('bank-reconciliation.index');
        Route::post('bank-reconciliation', [BankReconciliationController::class, 'reconcile'])->name('bank-reconciliation.reconcile');

        /** Petty Cash Register Routes */
        Route::resource('petty-cash', PettyCashController::class)->only(['index', 'store']);

        /** Fund Transfers (Contra) Routes */
        Route::post('fund-transfers/{id}/approve', [FundTransferController::class, 'approve'])->name('fund-transfers.approve');
        Route::post('fund-transfers/{id}/reject', [FundTransferController::class, 'reject'])->name('fund-transfers.reject');
        Route::resource('fund-transfers', FundTransferController::class)->only(['index', 'store']);

        /** Fixed Assets & Depreciation Routes */
        Route::post('assets/run-depreciation', [AssetController::class, 'runDepreciation'])->name('assets.run-depreciation');
        Route::resource('assets', AssetController::class)->only(['index', 'store']);

        /** Financial Reports Routes */
        Route::controller(FinancialReportController::class)->group(function () {
            Route::get('reports/general-ledger', 'generalLedger')->name('reports.general-ledger');
            Route::get('reports/general-ledger/pdf', 'generalLedgerPdf')->name('reports.general-ledger.pdf');
            Route::get('reports/trial-balance', 'trialBalance')->name('reports.trial-balance');
            Route::get('reports/trial-balance/pdf', 'trialBalancePdf')->name('reports.trial-balance.pdf');
            Route::get('reports/profit-loss', 'profitAndLoss')->name('reports.profit-loss');
            Route::get('reports/profit-loss/pdf', 'profitAndLossPdf')->name('reports.profit-loss.pdf');
            Route::get('reports/balance-sheet', 'balanceSheet')->name('reports.balance-sheet');
            Route::get('reports/balance-sheet/pdf', 'balanceSheetPdf')->name('reports.balance-sheet.pdf');
            Route::get('reports/financial/download/{file}', 'downloadReportPdf')->name('reports.financial.download');
            Route::get('reports/financial/check-status', 'checkReportStatus')->name('reports.financial.check-status');
        });

        /** Manual Journal Voucher Routes */
        Route::get('journal-vouchers', [JournalVoucherController::class, 'index'])->name('journal-vouchers.index');
        Route::get('journal-vouchers/create', [JournalVoucherController::class, 'create'])->name('journal-vouchers.create');
        Route::post('journal-vouchers', [JournalVoucherController::class, 'store'])->name('journal-vouchers.store');

        /** Enterprise Master Data Routes */
        Route::group(['prefix' => 'master', 'as' => 'master.'], function () {
            Route::resource('currencies', CurrencyController::class);
            Route::resource('companies', CompanyController::class);
            Route::resource('departments', DepartmentController::class);
            Route::resource('outlets', OutletController::class);
            Route::resource('approval-workflows', ApprovalWorkflowController::class);
        });

        /** Centralized Approvals Inbox Routes */
        Route::get('approvals', [ApprovalInboxController::class, 'index'])->name('approvals.index');
        Route::post('approvals/{id}/approve', [ApprovalInboxController::class, 'approve'])->name('approvals.approve');
        Route::post('approvals/{id}/reject', [ApprovalInboxController::class, 'reject'])->name('approvals.reject');

        /** Phase 2 Step 4: Vendor Bills, Payments, Ledger, Returns & Reports */
        Route::post('vendor-bills/{id}/approve', [VendorBillController::class, 'approve'])->name('vendor-bills.approve');
        Route::post('vendor-bills/{id}/reject', [VendorBillController::class, 'reject'])->name('vendor-bills.reject');
        Route::resource('vendor-bills', VendorBillController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('purchase-payments/{purchase_payment}/pdf', [PurchasePaymentController::class, 'streamPdf'])->name('purchase-payments.pdf');
        Route::resource('purchase-payments', PurchasePaymentController::class)->only(['index', 'create', 'store', 'show']);

        Route::controller(VendorLedgerController::class)->prefix('vendor-ledger')->name('vendor-ledger.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/aging', 'agingReport')->name('aging');
            Route::get('/aging/pdf', 'exportAgingPdf')->name('aging.pdf');
            Route::get('/{vendor_id}', 'show')->name('show');
            Route::get('/{vendor_id}/pdf', 'exportPdf')->name('pdf');
        });

        Route::controller(PurchaseReportController::class)->prefix('purchase-reports')->name('purchase-reports.')->group(function () {
            Route::get('/supplier-wise', 'supplierWise')->name('supplier-wise');
            Route::get('/item-wise', 'itemWise')->name('item-wise');
            Route::get('/item-wise/{product}/breakdown', 'itemPcBreakdown')->name('item-wise.breakdown');
            Route::get('/total-value', 'totalValue')->name('total-value');
            Route::get('/total-value/pdf/async', 'totalValuePdfAsync')->name('total-value.pdf.async');
            Route::get('/total-value/pdf/download/{file}', 'downloadReportPdf')->name('total-value.pdf.download');
            Route::get('/total-value/check-status', 'checkReportStatus')->name('total-value.check-status');
            Route::get('/vs-last-year', 'vsLastYear')->name('vs-last-year');
            Route::get('/vs-last-year/pdf/async', 'vsLastYearPdfAsync')->name('vs-last-year.pdf.async');
            Route::get('/vs-last-year/pdf/download/{file}', 'downloadReportPdf')->name('vs-last-year.pdf.download');
            Route::get('/vs-last-year/check-status', 'checkReportStatus')->name('vs-last-year.check-status');
            Route::get('/pr-status', 'prStatus')->name('pr-status');
            Route::get('/po-status', 'poStatus')->name('po-status');
        });

        /** Phase 3 Step 3.7: Customer Sales Return (RMA) & Credit Notes Engine */
        Route::controller(SalesReturnController::class)->group(function () {
            Route::get('sales-returns/get-order-items', 'getOrderItems')->name('sales-returns.get-order-items');
            Route::post('sales-returns/{salesReturn}/approve', 'approve')->name('sales-returns.approve');
        });
        Route::resource('sales-returns', SalesReturnController::class);

        Route::controller(CreditNoteController::class)->group(function () {
            Route::post('credit-notes/{creditNote}/settle', 'settle')->name('credit-notes.settle');
            Route::get('credit-notes/{creditNote}/pdf', 'downloadPdf')->name('credit-notes.pdf');
        });
        Route::resource('credit-notes', CreditNoteController::class);

        /** Phase 3 Step 3.8: Delivery Orders, Packing Slips & Partial Fulfillment Engine */
        Route::controller(DeliveryOrderController::class)->group(function () {
            Route::get('delivery-orders/get-order-items', 'getOrderItems')->name('delivery-orders.get-order-items');
            Route::post('delivery-orders/{deliveryOrder}/dispatch', 'dispatch')->name('delivery-orders.dispatch');
            Route::get('delivery-orders/{deliveryOrder}/pdf', 'downloadPdf')->name('delivery-orders.pdf');
        });
        Route::resource('delivery-orders', DeliveryOrderController::class);

        /** Phase 3 Step 3.9: Commercial B2B Sales Invoicing & Billing Engine */
        Route::controller(SalesInvoiceController::class)->group(function () {
            Route::get('sales-invoices/get-items', 'getItems')->name('sales-invoices.get-items');
            Route::post('sales-invoices/{salesInvoice}/post', 'post')->name('sales-invoices.post');
            Route::get('sales-invoices/{salesInvoice}/pdf', 'downloadPdf')->name('sales-invoices.pdf');
            Route::post('sales-invoices/{salesInvoice}/send-payment-link', [InvoicePaymentController::class, 'sendEmail'])->name('sales-invoices.send-payment-link');
        });
        Route::resource('sales-invoices', SalesInvoiceController::class);

        /** Phase 3 Step 3.10: Customer Payment Collection & Receipt Vouchers Engine */
        Route::controller(CustomerPaymentController::class)->group(function () {
            Route::get('customer-payments/get-invoice-details', 'getInvoiceDetails')->name('customer-payments.get-invoice-details');
            Route::get('customer-payments/get-customer-invoices', 'getCustomerInvoices')->name('customer-payments.get-customer-invoices');
            Route::get('customer-payments/{customerPayment}/pdf', 'pdf')->name('customer-payments.pdf');
        });
        Route::resource('customer-payments', CustomerPaymentController::class);
        /** Phase 3 Step 3.12: Enterprise Sales Analytics & AR Aging Receivables Engine */
        Route::controller(SalesReportController::class)->group(function () {
            Route::get('reports/ar-aging', 'arAging')->name('reports.ar-aging');
            Route::get('reports/ar-aging/pdf', 'exportArAgingPdf')->name('reports.ar-aging.pdf');
            Route::get('reports/salesperson-performance', 'salespersonPerformance')->name('reports.salesperson-performance');
        });

        /** Payables & Receivables Ephemeral Download and Status Routes */
        Route::controller(PayablesReceivablesReportController::class)->group(function () {
            Route::get('reports/payables-receivables/download/{file}', 'downloadReportPdf')->name('reports.payables-receivables.download');
            Route::get('reports/payables-receivables/check-status', 'checkReportStatus')->name('reports.payables-receivables.check-status');
        });

    });
});

/** Public Hosted Invoice Payment Routes (Enterprise Payment Portal) */
Route::controller(InvoicePaymentController::class)->group(function () {
    Route::get('/invoices/pay/{token}', 'show')->name('invoices.pay');
    Route::post('/invoices/pay/{token}/paypal', 'payPayPal')->name('invoices.pay.paypal');
    Route::get('/invoices/pay/{token}/paypal/success', 'paypalSuccess')->name('invoices.pay.paypal.success');
    Route::get('/invoices/pay/{token}/paypal/cancel', 'paypalCancel')->name('invoices.pay.paypal.cancel');
});

/** Public QR Code & Barcode Scan Resolver for Customers & Couriers (GS1 Digital Link) */
Route::get('/scan/{code}', [\App\Http\Controllers\Frontend\BarcodeScanController::class, 'resolveScan'])->name('public.barcode.scan');

require __DIR__.'/auth.php';
