<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class PrintStickerController extends Controller
{
    protected function generateMpdf($html, $widthMm, $heightMm)
    {
        // Convert mm to points is handled automatically by mPDF
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm], // Width x Height in mm
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'default_font' => 'notosanskhmer',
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
        $totalAmount = $request->get('total_amount');

        $sale = Sale::with(['customer', 'user', 'items.product'])->find($saleId);

        $html = view('print.sticker', [
            'sale' => $sale,
            'customerName' => $customerName,
            'senderNumber' => $senderNumber,
            'customerPhone' => $customerPhone,
            'logistic' => $logistic,
            'location' => $location,
            'products' => $products,
            'totalAmount' => $totalAmount,
        ])->render();

        $mpdf = $this->generateMpdf($html, 80, 'auto'); // 80x80mm sticker
        return $mpdf->Output('sticker-' . $saleId . '-' . now()->format('Y-m-d') . '.pdf', 'I');
    }

    public function printMultipleStickers(Request $request)
    {
        $ids = explode(',', $request->input('sale_ids', ''));
        $sales = Sale::with(['customer', 'items.product'])->whereIn('id', $ids)->get();

        $html = view('exports.multi-sticker', ['sales' => $sales])->render();

        $mpdf = $this->generateMpdf($html, 80, 'auto');  // Adjust size per your sticker, e.g., 80x100mm
        return $mpdf->Output('stickers-' . now()->format('Y-m-d') . '.pdf', 'I');
    }
}
