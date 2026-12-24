<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * ভাউচার PDF (mPDF + Hind Siliguri, তাই বাংলা যুক্তাক্ষর ঠিক থাকে)। v5.0 থেকে দুই ধরনের:
 *   invoice   → প্রতিটি অর্ডারের ইনভয়েস (মেইন ব্যালেন্স/অনলাইন/ক্রেডিট সব) — resources/views/voucher/pdf.blade.php, নম্বর WC-...
 *   agreement → শুধু ক্রেডিট অর্ডারের এক্সট্রা "ক্রেডিট এগ্রিমেন্ট" (সেলফি + ডিজিটাল সিগনেচার + লোনের শর্ত + কিস্তির তালিকা)
 *               resources/views/voucher/agreement.blade.php, নম্বর AG-...
 * ফাইল সেভ: storage/app/private/vouchers/  (পাবলিক না)
 * ভাউচার immutable: একবার তৈরি হলে বদলায় না; generate() আবার কল করলে নতুন version হয়,
 * পুরনোটা is_current=false হয়ে রেকর্ডে থাকে।
 */
class VoucherService
{
    /** অর্ডারের সব ভাউচার: ইনভয়েস + (ক্রেডিট হলে) এগ্রিমেন্ট। ইনভয়েস ফেরত দেয়। */
    public function generateAll(Order $order): Voucher
    {
        $invoice = $this->generate($order, 'invoice');
        if ($order->payment_type === 'credit') {
            $this->generate($order, 'agreement');
        }

        return $invoice;
    }

    public function generate(Order $order, string $kind = 'invoice'): Voucher
    {
        $kind = $kind === 'agreement' ? 'agreement' : 'invoice';
        $order->loadMissing('items', 'shop', 'plan', 'shopkeeper.profile.upazila.district');

        return DB::transaction(function () use ($order, $kind) {
            $previous = Voucher::where('order_id', $order->id)->where('kind', $kind)->lockForUpdate()->orderByDesc('version')->first();
            $version = $previous ? $previous->version + 1 : 1;
            $base = $previous ? explode('-V', $previous->voucher_no)[0] : $this->nextNumber($kind);
            $voucherNo = $version > 1 ? "{$base}-V{$version}" : $base;

            $token = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(12));
            // QR-এ অনুমানযোগ্য নম্বরের সাথে র‍্যান্ডম টোকেন (PDF v1.1 A14) যাতে সিরিয়াল ঘুরিয়ে তথ্য দেখা না যায়
            $verifyUrl = route('voucher.verify', ['voucherNo' => $voucherNo, 'token' => $token]);
            $qrSvg = (string) QrCode::format('svg')->size(110)->margin(0)->generate($verifyUrl);

            $agreementNo = $kind === 'invoice' ? Voucher::where('order_id', $order->id)->where('kind', 'agreement')->where('is_current', true)->value('voucher_no') : null;
            $invoiceNo = $kind === 'agreement' ? Voucher::where('order_id', $order->id)->where('kind', 'invoice')->where('is_current', true)->value('voucher_no') : null;

            $html = view($kind === 'agreement' ? 'voucher.agreement' : 'voucher.pdf', [
                'order' => $order,
                'plan' => $order->plan,
                'profile' => $order->shopkeeper->profile,
                'user' => $order->shopkeeper,
                'voucherNo' => $voucherNo,
                'agreementNo' => $agreementNo,
                'invoiceNo' => $invoiceNo,
                'version' => $version,
                'qrSvg' => $qrSvg,
                'photo' => $kind === 'agreement' ? $this->dataUri($order->photo_path) : null,
                'signature' => $kind === 'agreement' ? $this->dataUri($order->signature_path) : null,
                'company' => Setting::get('company_name'),
                'terms' => $kind === 'agreement' ? \App\Support\Agreement::get('agr_terms') : Setting::get('voucher_terms'),
                'helpline' => Setting::get('company_phone'),
            ])->render();

            $binary = $this->render($html, $voucherNo, $kind);

            $path = "vouchers/{$voucherNo}.pdf";
            Storage::disk('local')->put($path, $binary);

            if ($previous) {
                Voucher::where('order_id', $order->id)->where('kind', $kind)->update(['is_current' => false]);
            }

            return Voucher::create([
                'voucher_no' => $voucherNo,
                'order_id' => $order->id,
                'plan_id' => $order->plan?->id,
                'kind' => $kind,
                'version' => $version,
                'is_current' => true,
                'pdf_path' => $path,
                'hash' => hash('sha256', $binary),
                'generated_at' => now(),
                'supersedes_id' => $previous?->id,
                'verify_token' => $token,
            ]);
        });
    }

    /**
     * পেমেন্ট/ডেলিভারি স্ট্যাটাস বদলালে ভাউচারের নতুন ভার্সন (পুরনোটা রেকর্ডে থাকে)।
     * বাতিল অর্ডারে নতুন ভাউচার হয় না।
     */
    public function refresh(Order $order): ?Voucher
    {
        if ($order->status === 'cancelled') {
            return null;
        }
        try {
            return $this->generateAll($order);
        } catch (\Throwable $e) {
            report($e); // PDF তৈরিতে সমস্যা হলেও অর্ডারের কাজ থামবে না

            return null;
        }
    }

    /** ইনভয়েস WC-YYYYMM-000123, এগ্রিমেন্ট AG-YYYYMM-000045 (SequenceService → রেস-সেফ) */
    private function nextNumber(string $kind = 'invoice'): string
    {
        return app(SequenceService::class)->next($kind === 'agreement' ? 'agreement' : 'voucher');
    }

    /** অর্ডার ক্যানসেলে ভাউচার void (মুছবে না, রেকর্ডে থাকবে; verify পেজে "বাতিল" দেখাবে) */
    public function voidFor(Order $order, string $reason): void
    {
        Voucher::where('order_id', $order->id)->whereNull('voided_at')->update(['voided_at' => now(), 'void_reason' => $reason]);
    }

    /** যেকোনো HTML → PDF (পেমেন্ট রিসিপ্ট, ডিউ লিস্ট ইত্যাদিতে একই বাংলা ফন্ট) */
    public function pdfFromHtml(string $html, string $title): string
    {
        return $this->render($html, $title);
    }

    /**
     * HTML → PDF বাইনারি।
     * নতুন Noto ফন্টে কিছু glyph এর unicode ম্যাপিং নেই, mPDF তখন "Undefined array key" warning দেয়
     * (রেন্ডারিং এ কোনো সমস্যা হয় না)। Laravel warning কে exception বানায়, তাই শুধু mPDF এর ভেতরের
     * warning গুলো এখানে চুপ করানো হয়েছে।
     */
    private function render(string $html, string $voucherNo, string $kind = 'doc'): string
    {
        set_error_handler(function (int $no, string $msg, string $file) {
            return str_contains($file, DIRECTORY_SEPARATOR . 'mpdf' . DIRECTORY_SEPARATOR) && in_array($no, [E_WARNING, E_NOTICE, E_DEPRECATED], true);
        });
        try {
            $pdf = $this->mpdf();
            $pdf->SetTitle(($kind === 'agreement' ? 'Credit Agreement ' : ($kind === 'invoice' ? 'Invoice ' : '')) . $voucherNo);
            $pdf->WriteHTML($html);

            return $pdf->Output('', 'S');
        } finally {
            restore_error_handler();
        }
    }

    private function mpdf(): Mpdf
    {
        File::ensureDirectoryExists(storage_path('app/mpdf')); // mPDF এর টেম্প ফোল্ডার
        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => storage_path('app/mpdf'),
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,   // বাংলা যুক্তাক্ষরের জন্য OpenType layout চালু
                ],
            ],
            'default_font' => 'hindsiliguri',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);
    }

    /** private ছবিকে PDF এ বসানোর জন্য base64 data URI */
    private function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('local')->get($path));
    }
}
