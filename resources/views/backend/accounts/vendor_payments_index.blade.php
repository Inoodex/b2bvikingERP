@extends('backend.layouts.master')
@section('title', 'Vendor Payment Ledger — Accounts Payable')

@push('css')
<style>
    .vendor-payment-overview {
        overflow: hidden;
        border: 1px solid #e8ebf0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(31, 41, 55, 0.05);
    }

    .vendor-payment-overview .card-body {
        padding: 16px 20px;
    }

    .vendor-payment-total-label {
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
    }

    .vendor-payment-total {
        margin: 3px 0 0;
        color: #1f2937;
        font-size: clamp(23px, 2.6vw, 30px);
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .vendor-payment-chart {
        position: relative;
        height: 92px;
        margin-top: 8px;
    }

    .vendor-payment-quick-stat {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 64px;
        padding: 10px 12px;
        border: 1px solid #e8edf3;
        border-radius: 10px;
        background: #f8fafc;
    }

    .vendor-payment-quick-stat + .vendor-payment-quick-stat {
        margin-top: 8px;
    }

    .vendor-payment-quick-stat-icon {
        display: flex;
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #eaf1ff;
        color: #2563eb;
    }

    .vendor-payment-quick-stat-label {
        display: block;
        color: #6b7280;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.35px;
        text-transform: uppercase;
    }

    .vendor-payment-quick-stat-value {
        display: block;
        margin-top: 2px;
        color: #1f2937;
        font-size: 16px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .vendor-payment-page .vendor-payment-action-btn {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #374151;
        box-shadow: none;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .vendor-payment-page .vendor-payment-action-btn:hover,
    .vendor-payment-page .vendor-payment-action-btn:focus {
        border-color: #9ca3af;
        background: #f3f4f6;
        color: #1f2937;
        box-shadow: 0 0 0 2px rgba(107, 114, 128, 0.12);
    }

    .vendor-payment-page #vendor-payment-table_wrapper a[title="Download PDF Voucher"] {
        border-color: #dbeafe !important;
        background-color: #eff6ff !important;
        color: #2563eb !important;
        box-shadow: none !important;
    }

    .vendor-payment-page #vendor-payment-table_wrapper a[title="Download PDF Voucher"]:hover,
    .vendor-payment-page #vendor-payment-table_wrapper a[title="Download PDF Voucher"]:focus {
        border-color: #bfdbfe !important;
        background-color: #dbeafe !important;
        color: #1d4ed8 !important;
    }

    @media (max-width: 767.98px) {
        .vendor-payment-overview .card-body {
            padding: 14px;
        }

        .vendor-payment-chart {
            height: 100px;
        }
    }
</style>
@endpush

@section('content')
<section class="section vendor-payment-page">
    <!-- Header Section -->
    <div class="section-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="text-dark font-weight-bold mb-1"><i class="fas fa-money-check-alt text-primary mr-2"></i> Vendor Payment Ledger</h1>
            <p class="text-muted mb-0 small">Accounts Payable — All Vendor Payment Vouchers & Receipt Records</p>
        </div>
        <div class="section-header-breadcrumb">
            <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
            <div class="breadcrumb-item"><a href="{{ route('admin.chart-of-accounts.index') }}">Accounts</a></div>
            <div class="breadcrumb-item active">Vendor Payments</div>
        </div>
    </div>

    <!-- Payment overview -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card vendor-payment-overview">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-lg-8 mb-4 mb-lg-0">
                            <span class="vendor-payment-total-label">Total amount paid</span>
                            <h2 class="vendor-payment-total">{!! formatConverted($summary['total_amount']) !!}</h2>
                            <small class="text-muted">All recorded payments to vendors</small>
                            @if($summary['total_amount'] > 0)
                                <div class="vendor-payment-chart">
                                    <canvas id="vendor-payment-total-chart" role="img"
                                        aria-label="Chart showing the total amount paid to vendors"></canvas>
                                </div>
                            @else
                                <p class="text-muted mb-0 mt-3">No vendor payments recorded yet.</p>
                            @endif
                        </div>
                        <div class="col-lg-4">
                            <div class="vendor-payment-quick-stat">
                                <span class="vendor-payment-quick-stat-icon"><i class="fas fa-receipt"></i></span>
                                <span>
                                    <span class="vendor-payment-quick-stat-label">Total payments</span>
                                    <strong class="vendor-payment-quick-stat-value">{{ number_format($summary['count']) }}</strong>
                                </span>
                            </div>
                            <div class="vendor-payment-quick-stat">
                                <span class="vendor-payment-quick-stat-icon"><i class="fas fa-calculator"></i></span>
                                <span>
                                    <span class="vendor-payment-quick-stat-label">Average payment</span>
                                    <strong class="vendor-payment-quick-stat-value">
                                        {!! formatConverted($summary['count'] > 0 ? round($summary['total_amount'] / $summary['count'], 2) : 0) !!}
                                    </strong>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="section-body">
        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="font-weight-bold text-dark mb-0"><i class="fas fa-list text-primary mr-2"></i> Vendor Payment History</h5>
                <div class="mt-2 mt-md-0 d-flex align-items-center flex-wrap">
                    @if(!empty($latestPdf))
                        <a href="{{ $latestPdf['url'] }}" id="btn-download-pdf" class="btn btn-success btn-sm font-weight-bold mr-2" style="border-radius:6px;" title="{{ $latestPdf['filename'] }}">
                            <i class="fas fa-file-download mr-1"></i> Download PDF (Ready: {{ $latestPdf['time'] }})
                        </a>
                    @else
                        <a href="#" id="btn-download-pdf" class="btn btn-success btn-sm font-weight-bold mr-2" style="border-radius:6px; display: none;">
                            <i class="fas fa-file-download mr-1"></i> Download PDF (Ready)
                        </a>
                    @endif

                    <button type="button" id="btn-generate-pdf" class="btn btn-primary btn-sm font-weight-bold mr-2" style="border-radius:6px;" data-url="{{ route('admin.accounts.vendor-payments.pdf') }}" data-type="vendor_payments">
                        <i class="fas fa-file-pdf mr-1"></i> Generate PDF
                    </button>
                    <a href="{{ route('admin.accounts.vendor-payments.pdf.view') }}"
                       class="btn btn-outline-secondary btn-sm font-weight-bold mr-2" target="_blank" style="border-radius:6px;">
                        <i class="fas fa-eye mr-1"></i> View
                    </a>
                    <a href="{{ route('admin.accounts.vendor-payments.record-payment') }}"
                       class="btn btn-white btn-sm font-weight-bold vendor-payment-action-btn">
                        <i class="fas fa-plus-circle mr-1"></i> Pay Vendor Invoice
                    </a>
                </div>
            </div>

            <div class="card-body p-4">
                <!-- Modern Executive Filter Toolbar (Zero-Reload) -->
                <div class="p-3 mb-4" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);">
                    <form id="filter-form" class="row align-items-end mb-0">
                        <div class="col-lg-3 col-md-6 col-12 form-group mb-lg-0 mb-3">
                            <label class="font-weight-bold text-dark mb-1" style="font-size: 12px;">Vendor / Supplier</label>
                            <select id="vendor_id" name="vendor_id" class="form-control form-control-sm select2" style="width: 100%;">
                                <option value="">All Registered Vendors</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}">{{ $vendor->shop_name ?? $vendor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-6 form-group mb-lg-0 mb-3">
                            <label class="font-weight-bold text-dark mb-1" style="font-size: 12px;">From Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                        </div>
                        <div class="col-lg-2 col-md-3 col-6 form-group mb-lg-0 mb-3">
                            <label class="font-weight-bold text-dark mb-1" style="font-size: 12px;">To Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                        </div>
                        <div class="col-lg-2 col-md-6 col-6 form-group mb-lg-0 mb-3">
                            <label class="font-weight-bold text-dark mb-1" style="font-size: 12px;">Payment Method</label>
                            <select id="method" name="method" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                <option value="">All Methods</option>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="mobile_banking">Mobile Pay</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6 form-group mb-lg-0 mb-3 d-flex align-items-center">
                            <button type="button" id="btn-reset" class="btn reset-arrow-button btn-sm d-inline-flex align-items-center font-weight-bold mr-2" style="background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; height: 35px; padding: 0 16px; transition: all 0.2s;" title="Reset Filters">
                                <i class="fas fa-undo mr-1.5"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Yajra Server-Side DataTable -->
                <div class="table-responsive">
                    {{ $dataTable->table(['class' => 'table table-bordered table-striped table-hover align-middle mb-0']) }}
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
{{ $dataTable->scripts(attributes: ['type' => 'module']) }}
<script>
    (function() {
        var canvas = document.getElementById('vendor-payment-total-chart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        var totalPaid = @json((float) $summary['total_amount']);

        new Chart(canvas.getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: ['Paid to vendors'],
                datasets: [{
                    label: 'Total amount paid',
                    data: [totalPaid],
                    backgroundColor: 'rgba(37, 99, 235, 0.78)',
                    borderColor: '#2563eb',
                    borderWidth: 1,
                    barThickness: 22,
                    maxBarThickness: 26
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    display: false
                },
                animation: {
                    duration: 900,
                    easing: 'easeOutQuart'
                },
                tooltips: {
                    callbacks: {
                        label: function(item) {
                            return 'Total paid: ' + Number(item.xLabel).toLocaleString(undefined, {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                },
                scales: {
                    xAxes: [{
                        ticks: {
                            beginAtZero: true,
                            max: @json(max((float) $summary['total_amount'] * 1.15, 1)),
                            maxTicksLimit: 5,
                            callback: function(value) {
                                var amount = Number(value);
                                if (amount >= 1000000) {
                                    return (amount / 1000000).toFixed(1) + 'm';
                                }
                                if (amount >= 1000) {
                                    return (amount / 1000).toFixed(0) + 'k';
                                }
                                return amount.toLocaleString();
                            }
                        },
                        gridLines: {
                            color: 'rgba(31, 41, 55, 0.07)'
                        }
                    }],
                    yAxes: [{
                        gridLines: {
                            display: false
                        }
                    }]
                }
            }
        });
    })();

    $(document).ready(function() {
        const table = window.LaravelDataTables["vendor-payment-table"];

        if ($('.select2').length) {
            $('.select2').select2({
                placeholder: "All Registered Vendors",
                allowClear: true
            });
        }

        $('#vendor_id, #start_date, #end_date, #method').on('change', function() {
            if (table) {
                table.draw();
            }
        });

        $('#btn-reset').on('click', function(e) {
            e.preventDefault();
            $('#filter-form')[0].reset();
            if ($('#vendor_id').hasClass('select2-hidden-accessible')) {
                $('#vendor_id').val('').trigger('change.select2');
            }
            if (table) {
                table.draw();
            }
        });

        if (table) {
            table.on('preXhr.dt', function(e, settings, data) {
                data.vendor_id  = $('#vendor_id').val();
                data.start_date = $('#start_date').val();
                data.end_date   = $('#end_date').val();
                data.method     = $('#method').val();
            });
        }
    });
</script>
@include('backend.reports.partials.async_payables_receivables_pdf_js')
@endpush