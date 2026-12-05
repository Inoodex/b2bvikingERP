<?php

namespace App\Services;

use App\Models\Company;
use App\Models\GeneralSetting;
use App\Models\Order;
use App\Support\PdfImageHelper;
use App\Support\PiInfoSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class OrderPiInvoiceService
{
    /**
     * Build unified view/PDF payload for an Order Proforma Invoice (PI).
     *
     * @return array<string, mixed>
     */
    public function prepareViewData(Order $order, bool $reconcile = true, bool $forPdf = false): array
    {
        if ($reconcile) {
            $order->reconcileTotals();
            $order->refresh();
        }

        $order->load([
            'items.product.category',
            'items.product.subCategory',
            'items.product.childCategory',
            'items.product.brand',
            'items.product.vendor',
            'items.product.unit',
            'items.product.productType',
            'items.variant.color',
            'items.variant.size',
            'user.company',
        ]);

        $settings = GeneralSetting::first() ?? new GeneralSetting();
        $company = $order->user?->company ?: Company::active()->first();

        $issuedItems = $order->items;
        $itemCount = $issuedItems->count();

        $piInfo = PiInfoSupport::prepare($order->pi_info, $issuedItems, 'quantity');
        $piTotals = PiInfoSupport::summarize($piInfo);
        $hasSavedPiInfo = PiInfoSupport::hasContent($order->pi_info);

        if ($forPdf) {
            if (isset($piInfo['blocks']) && is_array($piInfo['blocks'])) {
                foreach ($piInfo['blocks'] as &$block) {
                    if (!empty($block['image'])) {
                        $block['optimized_image'] = PdfImageHelper::optimize($block['image'], 400, 400, 95);
                    }
                }
                unset($block);
            }

            $logoPath = $company?->logo ?: ($settings->site_logo ?: 'uploads/logo.png');
            $settings->optimized_logo = PdfImageHelper::optimize($logoPath, 480, 400, 95);

            foreach ($issuedItems as $item) {
                $item->optimized_image = PdfImageHelper::optimize($item->product_image, 400, 400, 95);
            }
        }

        return [
            'order' => $order,
            'settings' => $settings,
            'company' => $company,
            'piInfo' => $piInfo,
            'piTotals' => $piTotals,
            'hasSavedPiInfo' => $hasSavedPiInfo,
            'issuedItems' => $issuedItems,
            'itemCount' => $itemCount,
            'isPdf' => $forPdf,
        ];
    }

    /**
     * Render PI Invoice PDF binary using the canonical backend.orders.pi_invoice template.
     */
    public function renderPdfBinary(Order $order): string
    {
        $data = $this->prepareViewData($order, reconcile: false, forPdf: true);

        $pdf = Pdf::setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
            'defaultFont' => 'sans-serif',
            'enable_remote' => false,
        ])->loadView('backend.orders.pi_invoice', $data);

        return $pdf->output();
    }

    /**
     * Generate and persist the canonical PI Invoice PDF on public storage, returning relative disk path.
     */
    public function generateAndStorePdf(Order $order): string
    {
        $path = $this->getStoragePath($order);
        $binary = $this->renderPdfBinary($order);
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function getStoragePath(Order $order): string
    {
        return 'invoices/pi-invoice-' . $order->order_no . '.pdf';
    }
}

