<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleOffline;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class PrintStickerController extends Controller
{
    protected function generateMpdf($html, $widthMm, $heightMm)
    {
        // Convert mm to points is handled automatically by mPDF
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm]
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf;
    }

    public function printSticker(Request $request)
    {
        $saleId = $request->get('sale_id');
        $customerName = $request->get('customer_name');
        $senderNumber = $request->get('sender_number');
        $customerPhone = $request->get('customer_phone');
        $logistic = $request->get('logistic');
        $location = $request->get('location');
        $products = $request->get('products');
        $subtotal = $request->get('subtotal');
        $totalDiscount = $request->get('total_discount');
        $tax = $request->get('tax');
        $grandTotal = $request->get('grand_total');
        $deliveryFee = $request->get('delivery_fee');
        $paymentMethod = $request->get('payment_method');

        $sale = Sale::with(['customer', 'user', 'items.product', 'items.product.setItems.itemProduct'])->find($saleId);

        // Update status to PRINT
        if ($sale) {
            $sale->status = 'PRINTED';
            $sale->save();
        }

        $html = view('print.sticker', [
            'sale' => $sale,
            'customerName' => $customerName,
            'senderNumber' => $senderNumber,
            'customerPhone' => $customerPhone,
            'logistic' => $logistic,
            'location' => $location,
            'products' => $products,
            'subtotal' => $subtotal,
            'total_discount' => $totalDiscount,
            'tax' => $tax,
            'grand_total' => $grandTotal,
            'delivery_fee' => $deliveryFee,
            'payment_method' => $paymentMethod,
        ])->render();

        $mpdf = $this->generateMpdf($html, 80, 297); 
        return $mpdf->Output('sticker-' . $saleId . '-' . now()->format('Y-m-d') . '.pdf', 'I');
    }

    public function printReceipt(Request $request)
    {
        $saleOfflineId = $request->get('sale_offline_id');
        $products = $request->get('products');
        $subtotal = $request->get('subtotal');
        $totalDiscount = $request->get('total_discount');
        $tax = $request->get('tax');
        $grandTotal = $request->get('grand_total');
        $paymentMethod = $request->get('payment_method');


        $saleOffline = SaleOffline::with(['user', 'items.product', 'items.product.setItems.itemProduct'])->find($saleOfflineId);


        $html = view('print.receipt', [
            'saleOffline' => $saleOffline,
            'products' => $products,
            'subtotal' => $subtotal,
            'total_discount' => $totalDiscount,
            'tax' => $tax,
            'grand_total' => $grandTotal,
            'payment_method' => $paymentMethod,
        ])->render();

        $mpdf = $this->generateMpdf($html, 80, 297); 
        return $mpdf->Output('sticker-' . $saleOfflineId . '-' . now()->format('Y-m-d') . '.pdf', 'I');
    }

    public function printMultipleStickers(Request $request)
    {
        $ids = explode(',', $request->input('sale_ids', ''));
        $sales = Sale::with(['customer', 'items.product', 'items.product.setItems.itemProduct'])->whereIn('id', $ids)->get();

        // Update status to PRINT for all selected sales
        foreach ($sales as $sale) {
            $sale->status = 'PRINTED';
            $sale->save();
        }

        $html = view('exports.multi-sticker', ['sales' => $sales])->render();

        $mpdf = $this->generateMpdf($html, 80, 297);  
        return $mpdf->Output('stickers-' . now()->format('Y-m-d') . '.pdf', 'I');
    }
}
