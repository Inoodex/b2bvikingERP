@extends('backend.layouts.master')
@section('title', 'Create RFQ')

@section('content')
    <section class="section">
        <div class="section-header">
            <h1>Create RFQ (Request For Quotation)</h1>
        </div>

        <div class="section-body">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>New RFQ Details</h4>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.rfqs.store') }}" method="POST">
                                @csrf
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>RFQ No *</label>
                                            <input type="text" name="rfq_no" class="form-control" value="{{ $rfqNo }}" readonly required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Source Type (Optional)</label>
                                            <select name="source_type" id="source_type" class="form-control select2">
                                                <option value="">Select Source</option>
                                                <option value="App\Models\Order" {{ $selectedSourceType == 'App\Models\Order' ? 'selected' : '' }}>Order</option>
                                                <option value="App\Models\CustomProductRequest" {{ $selectedSourceType == 'App\Models\CustomProductRequest' ? 'selected' : '' }}>Custom Product Request</option>
                                                <!-- <option value="App\Models\ProductRequest" {{ $selectedSourceType == 'App\Models\ProductRequest' ? 'selected' : '' }}>Old Product Request</option> -->
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Reference ID</label>
                                            
                                            <!-- Default Empty Dropdown -->
                                            <div id="wrapper_default" class="source-wrapper">
                                                <select class="form-control select2" disabled>
                                                    <option>Select Source Type first</option>
                                                </select>
                                            </div>

                                            <!-- Orders Dropdown -->
                                            <div id="wrapper_order" class="source-wrapper" style="display: none;">
                                                <select name="source_id" id="source_id_order" class="form-control select2 source-id-dropdown">
                                                    <option value="">Select Order</option>
                                                    @foreach($orders as $order)
                                                        <option value="{{ $order->id }}" {{ ($selectedSourceType == 'App\Models\Order' && $selectedSourceId == $order->id) ? 'selected' : '' }}>
                                                            {{ $order->order_no }} ({{ optional($order->user)->outlet_name ?? optional($order->user)->name ?? 'N/A' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!-- Custom Requests Dropdown -->
                                            <div id="wrapper_custom" class="source-wrapper" style="display: none;">
                                                <select name="source_id" id="source_id_custom" class="form-control select2 source-id-dropdown">
                                                    <option value="">Select Custom Request</option>
                                                    @foreach($customRequests as $cr)
                                                        <option value="{{ $cr->id }}" {{ ($selectedSourceType == 'App\Models\CustomProductRequest' && $selectedSourceId == $cr->id) ? 'selected' : '' }}>
                                                            REQ-{{ $cr->request_no }} ({{ $cr->product_name }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!-- Product Requests Dropdown (Commented Out) -->
                                            <!--
                                            <div id="wrapper_pr" class="source-wrapper" style="display: none;">
                                                <select name="source_id" id="source_id_pr" class="form-control select2 source-id-dropdown">
                                                    <option value="">Select Old Request</option>
                                                    @foreach($productRequests as $pr)
                                                        <option value="{{ $pr->id }}" {{ ($selectedSourceType == 'App\Models\ProductRequest' && $selectedSourceId == $pr->id) ? 'selected' : '' }}>
                                                            PR-{{ str_pad($pr->id, 5, '0', STR_PAD_LEFT) }} ({{ optional($pr->user)->outlet_name ?? optional($pr->user)->name ?? 'N/A' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            -->
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Due Date</label>
                                            <input type="date" name="due_date" class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Select Vendors to Invite *</label>
                                    <select name="vendors[]" id="vendor_select" class="form-control select2" multiple required>
                                        @foreach($vendors as $vendor)
                                            <option value="{{ $vendor->id }}" {{ (isset($defaultVendorIds) && in_array($vendor->id, (array)$defaultVendorIds)) ? 'selected' : '' }}>{{ $vendor->shop_name }} ({{ $vendor->email }})</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">These vendors will receive the RFQ.</small>
                                </div>

                                <div class="form-group">
                                    <label>Technical Specification / Comments <small class="text-muted">(Optional)</small></label>
                                    <textarea name="specification" class="form-control" rows="3" placeholder="Enter material grade, packaging requirements, delivery terms, dimensions, or special vendor instructions...">{{ old('specification') }}</textarea>
                                    <small class="text-muted">Included in supplier RFQ details, PDF, and email notifications.</small>
                                </div>

                                <hr>
                                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 12px;">
                                    <div class="d-flex align-items-center" style="gap: 12px;">
                                        <h5 class="mb-0 font-weight-bold" style="color: #1e293b;">RFQ Items</h5>
                                        <span class="badge badge-primary px-3 py-1 font-weight-bold" id="rfq_items_count_badge" style="font-size: 13px; border-radius: 20px; background-color: #2563eb;">
                                            Total: <span id="rfq_items_count_num">{{ (isset($cartItems) && $cartItems->count() > 0) ? $cartItems->count() : 0 }}</span> items
                                        </span>
                                    </div>
                                    <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold px-3 py-1" id="btn_clear_all_rfq_items" style="border-radius: 6px;" {{ (!isset($cartItems) || $cartItems->count() === 0) ? 'disabled' : '' }}>
                                        <i class="fas fa-trash-alt mr-1"></i> Clear All Items
                                    </button>
                                </div>

                                {{-- Point 13: Cascading Category -> SubCategory -> ChildCategory & Occasion Filter --}}
                                <div class="card mb-3 border shadow-none" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="font-weight-bold text-dark" style="font-size: 0.85rem;">
                                                <i class="fas fa-filter text-primary mr-1"></i> Filter Products by Category & Occasion
                                            </span>
                                            <button type="button" class="btn btn-sm btn-link text-muted p-0" id="btn_reset_category_filter" style="font-size: 0.75rem;">
                                                <i class="fas fa-undo mr-1"></i> Reset Filters
                                            </button>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-3 col-6 form-group mb-2">
                                                <label class="font-weight-600 text-muted small mb-1">Category</label>
                                                <select id="filter_category" class="form-control select2">
                                                    <option value="">-- All Categories --</option>
                                                    @foreach($categories ?? [] as $cat)
                                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3 col-6 form-group mb-2">
                                                <label class="font-weight-600 text-muted small mb-1">Sub Category</label>
                                                <select id="filter_sub_category" class="form-control select2" disabled>
                                                    <option value="">-- Select Sub Category --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3 col-6 form-group mb-2">
                                                <label class="font-weight-600 text-muted small mb-1">Child Category</label>
                                                <select id="filter_child_category" class="form-control select2" disabled>
                                                    <option value="">-- Select Child Category --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3 col-6 form-group mb-2">
                                                <label class="font-weight-600 text-muted small mb-1">Occasion / Season</label>
                                                <select id="filter_occasion" class="form-control select2">
                                                    <option value="">-- All Occasions --</option>
                                                    @foreach($productTypes ?? [] as $pt)
                                                        <option value="{{ $pt->id }}">{{ $pt->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row align-items-end mb-3">
                                    <div class="col-md-7">
                                        <div class="form-group mb-0">
                                            <label class="font-weight-600">
                                                Select Product to Add
                                                <span id="filtered_products_count_badge" class="badge badge-light ml-2 text-muted font-weight-normal border" style="font-size: 11px;"></span>
                                            </label>
                                            <select class="form-control select2" id="product_selector">
                                                <option value="">-- Choose Product --</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}"
                                                        data-procurement-status="{{ $product->procurement_status ?? 'active' }}"
                                                        data-procurement-note="{{ $product->procurement_note ?? '' }}">
                                                        {{ $product->name }}{{ $product->category ? ' — [' . $product->category->name . ']' : '' }}{{ $product->procurement_status === 'do_not_order' ? ' (⚠️ Do Not Re-Order)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="items_table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Variant</th>
                                                <th>Current Stock</th>
                                                <th>Qty</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="items_body">
                                            @if(isset($cartItems) && $cartItems->count() > 0)
                                                @foreach($cartItems as $cIndex => $ci)
                                                    @php
                                                        $cp = $ci->product;
                                                        $vName = $ci->variant ? ($ci->variant->name ?: (optional($ci->variant->color)->name . ' ' . optional($ci->variant->size)->name)) : '-';
                                                    @endphp
                                                    <tr data-product-id="{{ $ci->product_id }}" data-variant-id="{{ $ci->variant_id ?: '' }}" data-cart-id="{{ $ci->id }}">
                                                        <td>
                                                            <strong>{{ $cp ? $cp->name : 'Product' }}</strong>
                                                            <input type="hidden" name="items[{{ $cIndex }}][product_id]" value="{{ $ci->product_id }}">
                                                            @if($ci->variant_id)
                                                                <input type="hidden" name="items[{{ $cIndex }}][variant_id]" value="{{ $ci->variant_id }}">
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($ci->variant_id)
                                                                <span class="badge badge-warning text-dark font-weight-bold">{{ $vName }}</span>
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>{{ $ci->variant ? ($ci->variant->qty ?? 0) : ($cp ? $cp->qty : 0) }}</td>
                                                        <td style="width: 160px;">
                                                            <input type="number" name="items[{{ $cIndex }}][qty]" class="form-control font-weight-bold" value="{{ (float)($ci->quantity ?: 1) }}" min="0.01" step="any" required>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn btn-danger btn-sm btn_remove_row"><i class="fas fa-trash"></i></button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <tr id="no_items_row">
                                                    <td colspan="5" class="text-center py-4 text-muted"><i class="fas fa-box-open mr-1"></i> No items added yet. Select a product above to add items.</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">Create RFQ</button>
                                    <a href="{{ route('admin.rfqs.index') }}" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bulk Variant Modal -->
    <div class="modal fade" id="bulkVariantModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select Variants</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modal_product_id">
                    <input type="hidden" id="modal_product_name">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Variant Name</th>
                                    <th>Current Stock</th>
                                    <th width="150">Quantity to Add</th>
                                </tr>
                            </thead>
                            <tbody id="modal_variants_body">
                                <!-- Variants will be loaded here via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="btn_add_selected_variants">Add Selected</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const products = @json($products);
    const vendorHistoryProductIds = @json($vendorHistoryProductIds ?? []);
    let rowIndex = {{ (isset($cartItems) && $cartItems->count() > 0) ? $cartItems->count() + 1 : 1 }};

    function renderProductSelector(selectedVendorIds) {
        const $selector = $('#product_selector');
        $selector.empty();
        $selector.append('<option value="">-- Choose Product --</option>');

        selectedVendorIds = (selectedVendorIds || $('#vendors_selector').val() || []).map(Number).filter(v => v > 0);

        const filterCatId = $('#filter_category').val();
        const filterSubCatId = $('#filter_sub_category').val();
        const filterChildCatId = $('#filter_child_category').val();
        const filterOccasionId = $('#filter_occasion').val();

        // Filter products pool by Category, SubCategory, ChildCategory, and Occasion Type
        let pool = products.filter(p => {
            if (filterCatId && p.category_id != filterCatId) return false;
            if (filterSubCatId && p.sub_category_id != filterSubCatId) return false;
            if (filterChildCatId && p.child_category_id != filterChildCatId) return false;
            if (filterOccasionId && p.product_type_id != filterOccasionId) return false;
            return true;
        });

        // Update count badge
        const hasFilters = filterCatId || filterSubCatId || filterChildCatId || filterOccasionId;
        if (hasFilters) {
            $('#filtered_products_count_badge').text(`${pool.length} items matching filters`).show();
        } else {
            $('#filtered_products_count_badge').text(`${pool.length} total items`).show();
        }

        if (selectedVendorIds.length === 0) {
            // No vendor selected: show all products from pool sorted by ID desc (latest first)
            pool.forEach(p => {
                const catName = p.category ? ` — [${p.category.name}]` : '';
                const statusWarn = p.procurement_status === 'do_not_order' ? ' (⚠️ Do Not Re-Order)' : '';
                $selector.append(`<option value="${p.id}" data-procurement-status="${p.procurement_status || 'active'}" data-procurement-note="${p.procurement_note || ''}">${p.name}${catName}${statusWarn}</option>`);
            });
        } else {
            // Collect all product IDs associated with the selected vendors
            let vendorAssociatedIds = new Set();
            selectedVendorIds.forEach(vId => {
                let historyIds = vendorHistoryProductIds[vId] || [];
                historyIds.forEach(id => vendorAssociatedIds.add(Number(id)));
            });

            const vendorProducts = [];
            const otherProducts = [];

            pool.forEach(p => {
                const isVendorDirect = selectedVendorIds.includes(Number(p.vendor_id));
                const isVendorHistory = vendorAssociatedIds.has(Number(p.id));

                if (isVendorDirect || isVendorHistory) {
                    vendorProducts.push(p);
                } else {
                    otherProducts.push(p);
                }
            });

            // Group 1: ⭐️ Vendor's Items & Previously Ordered (latest first)
            if (vendorProducts.length > 0) {
                let $optgroupVendor = $(`<optgroup label="⭐️ Selected Vendor Items & Previously Ordered (${vendorProducts.length})"></optgroup>`);
                vendorProducts.forEach(p => {
                    const catName = p.category ? ` — [${p.category.name}]` : '';
                    const statusWarn = p.procurement_status === 'do_not_order' ? ' (⚠️ Do Not Re-Order)' : '';
                    $optgroupVendor.append(`<option value="${p.id}" data-procurement-status="${p.procurement_status || 'active'}" data-procurement-note="${p.procurement_note || ''}">${p.name}${catName}${statusWarn}</option>`);
                });
                $selector.append($optgroupVendor);
            }

            // Group 2: 🌐 Other Products in Catalog (latest first)
            if (otherProducts.length > 0) {
                let $optgroupOther = $(`<optgroup label="🌐 Other Products in Catalog (${otherProducts.length})"></optgroup>`);
                otherProducts.forEach(p => {
                    const catName = p.category ? ` — [${p.category.name}]` : '';
                    const statusWarn = p.procurement_status === 'do_not_order' ? ' (⚠️ Do Not Re-Order)' : '';
                    $optgroupOther.append(`<option value="${p.id}" data-procurement-status="${p.procurement_status || 'active'}" data-procurement-note="${p.procurement_note || ''}">${p.name}${catName}${statusWarn}</option>`);
                });
                $selector.append($optgroupOther);
            }
        }

        $selector.trigger('change.select2');
    }

    // --- Cascading Category Filters ---
    $('#filter_category').on('change', function() {
        const catId = $(this).val();
        const $sub = $('#filter_sub_category');
        const $child = $('#filter_child_category');

        $sub.empty().append('<option value="">-- All Sub Categories --</option>').val('').trigger('change.select2');
        $child.empty().append('<option value="">-- All Child Categories --</option>').val('').trigger('change.select2').prop('disabled', true);

        if (catId) {
            $sub.prop('disabled', false);
            $.ajax({
                url: "{{ route('admin.get-subCategories') }}",
                type: 'GET',
                data: { id: catId },
                success: function(data) {
                    (data || []).forEach(sub => {
                        $sub.append(`<option value="${sub.id}">${sub.name}</option>`);
                    });
                    $sub.trigger('change.select2');
                }
            });
        } else {
            $sub.prop('disabled', true);
        }

        renderProductSelector();
    });

    $('#filter_sub_category').on('change', function() {
        const subId = $(this).val();
        const $child = $('#filter_child_category');

        $child.empty().append('<option value="">-- All Child Categories --</option>').val('').trigger('change.select2');

        if (subId) {
            $child.prop('disabled', false);
            $.ajax({
                url: "{{ route('admin.get-child-categories') }}",
                type: 'GET',
                data: { id: subId },
                success: function(data) {
                    (data || []).forEach(child => {
                        $child.append(`<option value="${child.id}">${child.name}</option>`);
                    });
                    $child.trigger('change.select2');
                }
            });
        } else {
            $child.prop('disabled', true);
        }

        renderProductSelector();
    });

    $('#filter_child_category').on('change', function() {
        renderProductSelector();
    });

    $('#filter_occasion').on('change', function() {
        renderProductSelector();
    });

    $('#btn_reset_category_filter').on('click', function() {
        $('#filter_category').val('').trigger('change.select2');
        $('#filter_sub_category').empty().append('<option value="">-- Select Sub Category --</option>').val('').trigger('change.select2').prop('disabled', true);
        $('#filter_child_category').empty().append('<option value="">-- Select Child Category --</option>').val('').trigger('change.select2').prop('disabled', true);
        $('#filter_occasion').val('').trigger('change.select2');
        renderProductSelector();
    });
    
    // Auto-fetch variants when product is selected
    $('#product_selector').on('change', function() {
        let productId = $(this).val();
        let productName = $(this).find('option:selected').text();
        if (!productId) return;

        let p = products.find(prod => prod.id == productId);
        if (p && p.procurement_status === 'do_not_order') {
            toastr.warning(p.procurement_note ? `Procurement Note: ${p.procurement_note}` : 'Notice: This product is marked as "Do Not Re-Order"');
        }

        // Reset selector
        $(this).val('').trigger('change.select2');

        // Fetch variants
        $.ajax({
            url: `/admin/products/${productId}/variants`,
            type: 'GET',
            success: function(response) {
                if (response.status === 'success') {
                    let variants = response.variants;
                    if (variants.length > 0) {
                        // Open Modal
                        $('#modal_product_id').val(productId);
                        $('#modal_product_name').val(productName);
                        let tbody = '';
                        variants.forEach(v => {
                            tbody += `<tr>
                                <td>${v.name}</td>
                                <td>${v.qty || 0}</td>
                                <td><input type="number" class="form-control variant_qty_input" data-variant-id="${v.id}" data-variant-name="${v.name}" data-stock="${v.qty || 0}" step="0.01" min="0"></td>
                            </tr>`;
                        });
                        $('#modal_variants_body').html(tbody);
                        $('#bulkVariantModal').modal('show');
                    } else {
                        // Add single row without variant
                        appendItemRow(productId, productName, null, '', 1, response.product.qty || 0);
                    }
                }
            },
            error: function() {
                toastr.error('Failed to fetch product variants.');
            }
        });
    });

    $('#btn_add_selected_variants').click(function() {
        let productId = $('#modal_product_id').val();
        let productName = $('#modal_product_name').val();
        let added = false;
        
        $('.variant_qty_input').each(function() {
            let qty = parseFloat($(this).val());
            if (qty > 0) {
                let variantId = $(this).data('variant-id');
                let variantName = $(this).data('variant-name');
                let stock = $(this).data('stock') || 0;
                appendItemRow(productId, productName, variantId, variantName, qty, stock);
                added = true;
            }
        });

        if (added) {
            $('#bulkVariantModal').modal('hide');
        } else {
            toastr.warning('Please enter quantity for at least one variant.');
        }
    });

    function updateRfqItemCount() {
        let count = $('#items_body tr:not(#no_items_row)').length;
        $('#rfq_items_count_num').text(count);
        if (count === 0) {
            $('#btn_clear_all_rfq_items').prop('disabled', true);
            if ($('#items_body tr').length === 0) {
                $('#items_body').html('<tr id="no_items_row"><td colspan="5" class="text-center py-4 text-muted"><i class="fas fa-box-open mr-1"></i> No items added yet. Select a product above to add items.</td></tr>');
            }
        } else {
            $('#btn_clear_all_rfq_items').prop('disabled', false);
            $('#no_items_row').remove();
        }
    }

    $('#btn_clear_all_rfq_items').on('click', function() {
        let count = $('#items_body tr:not(#no_items_row)').length;
        if (count === 0) return;

        Swal.fire({
            title: "Clear All Items?",
            text: "This will remove all items from this RFQ and empty your procurement cart!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#E11835",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Yes, clear all!",
            cancelButtonText: "Cancel"
        }).then((result) => {
            if (result.isConfirmed) {
                performClearAllRfqItems();
            }
        });
    });

    function performClearAllRfqItems() {
        $('#items_body').empty();
        updateRfqItemCount();

        // 1. Optimistic cartStore and Topbar Badge clear
        if (window.cartStore && window.cartStore.booking) {
            window.cartStore.booking.items = [];
            window.cartStore.booking.ids = [];
            window.cartStore.booking.count = 0;
            if (window.updateGlobalCartBadges) {
                window.updateGlobalCartBadges(0, undefined);
            }
        }

        // 2. Clear backend booking cart
        $.ajax({
            url: "{{ route('admin.cart.clear') }}",
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { cart_type: 'booking' },
            success: function(res) {
                if (window.updateGlobalCartBadges) {
                    window.updateGlobalCartBadges(0, undefined);
                }
                toastr.success('All items removed and procurement cart cleared.');
            },
            error: function() {
                toastr.info('Items removed from table.');
            }
        });
    }

    function appendItemRow(productId, productName, variantId, variantName, qty, stock = 0) {
        let variantInput = variantId ? `<input type="hidden" name="items[${rowIndex}][variant_id]" value="${variantId}">` : '';
        let variantDisplay = variantName ? variantName : '-';
        
        let row = `<tr data-product-id="${productId}" data-variant-id="${variantId || ''}">
            <td>
                <input type="hidden" name="items[${rowIndex}][product_id]" value="${productId}">
                <strong>${productName}</strong>
                ${variantInput}
            </td>
            <td>${variantDisplay}</td>
            <td>
                <span class="badge badge-info px-2 py-1">${stock}</span>
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][qty]" class="form-control font-weight-bold" step="0.01" value="${qty}" required>
            </td>
            <td>
                <button type="button" class="btn btn-danger btn-sm remove_row"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
        $('#no_items_row').remove();
        $('#items_body').append(row);
        rowIndex++;
        updateRfqItemCount();
    }

    $(document).on('click', '.btn_remove_row, .remove_row', function() {
        const $tr = $(this).closest('tr');
        const productId = $tr.data('product-id') || $tr.find('input[name*="[product_id]"]').val();
        const variantId = $tr.data('variant-id') || $tr.find('input[name*="[variant_id]"]').val() || null;
        const cartId = $tr.data('cart-id') || null;

        $tr.fadeOut(150, function() {
            $(this).remove();
            updateRfqItemCount();
        });

        // 1. Optimistic cartStore and Topbar Badge decrement (0ms)
        if (window.cartStore && window.cartStore.booking) {
            const store = window.cartStore.booking;
            store.items = store.items.filter(i => !((cartId && i.id == cartId) || (i.product_id == productId && (i.variant_id == variantId || (!i.variant_id && !variantId)))));
            const otherVariants = store.items.filter(i => i.product_id == productId);
            if (otherVariants.length === 0) {
                store.ids = store.ids.filter(id => id != productId);
            }
            store.count = store.items.length;
            if (window.updateGlobalCartBadges) {
                window.updateGlobalCartBadges(store.count, undefined);
            }
        }

        // 2. Background MySQL cart remove
        if (productId) {
            $.ajax({
                url: "{{ route('admin.cart.remove') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: {
                    cart_id: cartId,
                    product_id: productId,
                    variant_id: variantId,
                    cart_type: 'booking'
                },
                success: function(res) {
                    if (window.updateGlobalCartBadges && res && res.count !== undefined) {
                        window.updateGlobalCartBadges(res.count, undefined);
                    }
                }
            });
        }
    });

    // Handle Source Type Dropdown Change
    function handleSourceTypeChange() {
        let type = $('#source_type').val();
        
        // Hide all wrappers, disable their select name attributes so they don't submit if hidden
        $('.source-wrapper').hide();
        $('.source-id-dropdown').attr('name', '').prop('required', false);
        
        // Show the relevant wrapper and enable its name attribute
        if(type === 'App\\Models\\Order') {
            $('#wrapper_order').show();
            $('#source_id_order').attr('name', 'source_id').prop('required', true);
        } else if(type === 'App\\Models\\CustomProductRequest') {
            $('#wrapper_custom').show();
            $('#source_id_custom').attr('name', 'source_id').prop('required', true);
        } else {
            // Show default if nothing selected
            $('#wrapper_default').show();
        }
        /* 
        else if(type === 'App\\Models\\ProductRequest') {
            $('#wrapper_pr').show();
            $('#source_id_pr').attr('name', 'source_id').prop('required', true);
        } 
        */
    }

    $('#source_type').on('change', function() {
        handleSourceTypeChange();
    });

    // AJAX Auto-fetch Items for Orders
    $('#source_id_order').on('change', function() {
        let orderId = $(this).val();
        if (!orderId) return;

        let sourceType = 'App\\Models\\Order';
        
        // Show loading state
        $('#items_body').html('<tr><td colspan="3" class="text-center">Loading items...</td></tr>');

        $.ajax({
            url: "{{ route('admin.rfqs.fetch-source-items') }}",
            type: "GET",
            data: {
                source_type: sourceType,
                source_id: orderId
            },
            success: function(response) {
                if (response.status === 'success' && response.items.length > 0) {
                    $('#items_body').empty();
                    rowIndex = 0; // Reset row index
                    
                    response.items.forEach(function(item) {
                        let row = `<tr data-product-id="${item.product_id}" data-variant-id="${item.variant_id || ''}">
                            <td>
                                <input type="hidden" name="items[${rowIndex}][product_id]" value="${item.product_id}">
                                <strong>${item.product_name}</strong>
                                ${item.variant_id ? `<input type="hidden" name="items[${rowIndex}][variant_id]" value="${item.variant_id}">` : ''}
                            </td>
                            <td>${item.variant_name ? item.variant_name : '-'}</td>
                            <td>
                                <input type="number" name="items[${rowIndex}][qty]" class="form-control font-weight-bold" step="0.01" value="${item.qty}" required>
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm remove_row"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>`;
                        $('#items_body').append(row);
                        rowIndex++;
                    });
                    
                    $('.select2').select2(); // Re-initialize select2
                    updateRfqItemCount();
                    toastr.success('Items auto-fetched successfully!');
                } else {
                    $('#items_body').empty();
                    updateRfqItemCount();
                    toastr.info('No products found or it is a custom request.');
                }
            },
            error: function() {
                $('#items_body').empty();
                updateRfqItemCount();
                toastr.error('Failed to fetch items.');
            }
        });
    });

    // Trigger on load for pre-selected values and item count badge
    handleSourceTypeChange();
    updateRfqItemCount();

    // Render product selector on load & on vendor change
    renderProductSelector($('#vendor_select').val());
    $('#vendor_select').on('change', function() {
        renderProductSelector($(this).val());
    });
</script>
@endpush
