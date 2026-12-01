<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\PaymentInfo;
use Illuminate\Http\Request;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;

class ReceiptController extends Controller
{
    // public function PrintReceipt(Request $request)
    // {
    //     $id=$request->query('app_id');
    //     $applicant=Applicant::query()->where('id',$id)->first();

    //     $printUrl = url('/print-receipt?app_id=') .  $id;

    //     // SVG-based QR code (no Imagick required)
    //     $renderer = new ImageRenderer(
    //         new RendererStyle(200),
    //         new SvgImageBackEnd()
    //     );

    //     $writer = new Writer($renderer);
    //     $qr = $writer->writeString($printUrl);


    //     $qrImage = 'data:image/svg+xml;base64,' . base64_encode($qr);
    //     return view('receipt.receiptview', compact('applicant','qrImage'));
    // }
    public function PrintReceipt(Request $request)
    {
        $id = $request->query('app_id');

        $applicant = Applicant::with(['area', 'category'])->findOrFail($id);

        // Only successful invoices (payments and refunds), oldest first
        $infos = PaymentInfo::with('items')
            ->where('applicant_id', $applicant->id)
            ->where('status', 'success')
            ->orderBy('id')
            ->get();

        // Nothing paid yet: there is no receipt to print
        abort_if($infos->isEmpty(), 404);

        // Amounts without trailing zeros: 200.00 -> 200, 1545.50 -> 1545.5
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

        // One row per payment_item, grouped by fee_type for the view
        $byType = $infos->flatMap(function ($info) use ($fmt) {
            return $info->items->map(function ($item) use ($info, $fmt) {
                $date = $item->fee_date ?? $info->payment_date;

                return [
                    'fee_type'   => $item->fee_type,
                    'invoice_no' => $info->invoice_no,
                    'date'       => $date ? Carbon::parse($date)->format('d/m/Y') : null,
                    'amount'     => $fmt($item->amount),
                    // gateway payments have a ref_id; old counter payments do not
                    'bank'       => $info->ref_id ? 'অনলাইন (জনতা পেমেন্ট)' : 'অফিস',
                ];
            });
        })->groupBy('fee_type');

        $printUrl = url('/print-receipt?app_id=') . $id;

        // SVG-based QR code (no Imagick required)
        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd());
        $writer   = new Writer($renderer);
        $qr       = $writer->writeString($printUrl);

        $qrImage = 'data:image/svg+xml;base64,' . base64_encode($qr);

        return view('receipt.receiptview', compact('applicant', 'qrImage', 'byType'));
    }
}
