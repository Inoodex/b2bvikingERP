<?php

namespace App\DataTables;

use App\Models\Review;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Str;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ReviewDataTable extends DataTable
{
    /**
     * Build the DataTable class with clean sequential Category-style rows.
     *
     * @param QueryBuilder<Review> $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('category_name', function ($row) {
                $categoryName = $row->product?->category?->name ?? 'Uncategorized';

                return '<span class="badge badge-light border text-primary font-weight-bold px-2 py-1" style="font-size: 11px; background: #eff6ff; border-color: #bfdbfe !important;">' . e($categoryName) . '</span>';
            })
            ->addColumn('product', function ($row) {
                $product = $row->product;
                if (!$product) {
                    return '<span class="badge badge-light text-muted">Product Deleted</span>';
                }

                $name = e($product->name);
                $sku = e($product->sku ?? $product->product_number ?? 'N/A');
                $productUrl = route('product.details', $product->slug);

                return '
                    <a href="' . $productUrl . '" target="_blank" class="font-weight-bold text-dark d-block text-truncate" style="max-width: 210px; font-size: 13px;" title="' . $name . '">
                        ' . $name . '
                    </a>
                    <small class="text-muted" style="font-family: monospace;">SKU: ' . $sku . '</small>
                ';
            })
            ->addColumn('customer', function ($row) {
                $user = $row->user;
                if (!$user) {
                    return '<span class="text-muted">User Removed</span>';
                }

                $name = e($user->outlet_name ?: $user->name);

                return '<span class="font-weight-bold text-dark" style="font-size: 12.5px;">' . $name . '</span>';
            })
            ->addColumn('rating_display', function ($row) {
                return '<span class="badge badge-warning text-dark font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #fef3c7; color: #92400e !important; border: 1px solid #fde68a;">' . (int) $row->rating . '.0 ★</span>';
            })
            ->editColumn('comment', function ($row) {
                if (empty($row->comment)) {
                    return '<span class="text-muted" style="font-size: 12px;">—</span>';
                }

                $short = e(Str::limit($row->comment, 75));

                return '<span class="btn-view-review text-dark" data-id="' . $row->id . '" style="cursor: pointer; font-size: 12.5px;" title="Click to read full comment">' . $short . '</span>';
            })
            ->editColumn('status', function ($row) {
                $checked = $row->status ? 'checked' : '';

                return '
                    <label class="custom-switch m-0" style="cursor: pointer;">
                        <input type="checkbox" name="custom-switch-checkbox" data-id="' . $row->id . '" class="custom-switch-input toggle-review-status" ' . $checked . '>
                        <span class="custom-switch-indicator"></span>
                    </label>
                ';
            })
            ->editColumn('created_at', function ($row) {
                return '<span class="text-muted" style="font-size: 12px;">' . $row->created_at->format('Y-m-d') . '</span>';
            })
            ->addColumn('action', function ($row) {
                $viewBtn = '<button type="button" class="btn btn-sm btn-info mr-1 btn-view-review" data-id="' . $row->id . '" title="View Full Review"><i class="fas fa-eye"></i></button>';
                $deleteBtn = '<a href="' . route('admin.reviews.destroy', $row->id) . '" class="btn btn-sm btn-danger delete-item" title="Delete Review"><i class="fas fa-trash"></i></a>';

                return '<div class="btn-group" role="group">' . $viewBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['category_name', 'product', 'customer', 'rating_display', 'comment', 'status', 'created_at', 'action'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     *
     * @param Review $model
     * @return QueryBuilder<Review>
     */
    public function query(Review $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->with([
                'product:id,name,slug,sku,product_number,category_id',
                'product.category:id,name',
                'user:id,name,outlet_name',
            ]);

        if ($this->request()->filled('category_id')) {
            $query->whereHas('product', function ($q) {
                $q->where('category_id', (int) $this->request()->get('category_id'));
            });
        }

        if ($this->request()->filled('rating')) {
            $query->where('rating', (int) $this->request()->get('rating'));
        }

        if ($this->request()->filled('status')) {
            $query->where('status', (int) $this->request()->get('status'));
        }

        if ($this->request()->filled('product_id')) {
            $query->where('product_id', (int) $this->request()->get('product_id'));
        }

        return $query->orderByDesc('id');
    }

    /**
     * Configure DataTable HTML builder matching the clean sequential Category layout.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('reviews-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(7, 'desc')
            ->selectStyleSingle()
            ->parameters([
                'responsive' => false,
                'autoWidth' => false,
                'pageLength' => 15,
                'lengthMenu' => [
                    [10, 15, 25, 50, 100, -1],
                    [10, 15, 25, 50, 100, 'All'],
                ],
                'dom' => "<'row mb-3 align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" .
                    "<'row'<'col-sm-12'tr>>" .
                    "<'row mt-3 align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            ]);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('DT_RowIndex')->title('#')->width(45)->addClass('text-center'),
            Column::computed('category_name')->title('Category')->width(140),
            Column::computed('product')->title('Product')->width(210),
            Column::computed('customer')->title('Customer')->width(150),
            Column::computed('rating_display')->title('Rating')->width(85)->addClass('text-center'),
            Column::make('comment')->title('Review Comment')->width(220),
            Column::computed('status')->title('Status')->width(75)->addClass('text-center'),
            Column::make('created_at')->title('Date')->width(95)->addClass('text-center'),
            Column::computed('action')->title('Action')
                ->exportable(false)
                ->printable(false)
                ->width(90)
                ->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Review_' . date('YmdHis');
    }
}
