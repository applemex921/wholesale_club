<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Services\OtpService;
use App\Support\OtpPoints;
use Illuminate\Http\Request;

/**
 * v6.1 পেজে ঢোকার আগে OTP যাচাই (App\Http\Middleware\OtpGate দেখুন)।
 *   show()   → প্রথমবার খুললে নিজে থেকেই ইউজারের মোবাইলে OTP পাঠায়
 *   verify() → সঠিক হলে আগের পেজে ফেরত
 */
class OtpGateController extends Controller
{
    public function show(Request $request, OtpService $otp)
    {
        $gate = collect(OtpPoints::gates())->firstWhere('id', (string) $request->query('g'));
        if (! $gate) {
            return redirect($request->session()->pull('otp_gate_back', '/'));
        }
        $sentKey = 'otp_gate_sent.' . $gate['id'];
        if (! $request->session()->has($sentKey)) {
            try {
                $otp->send($request->user()->phone, 'gate', $request->user()->id);
                $request->session()->put($sentKey, now()->timestamp);
            } catch (BusinessException $e) {
                session()->flash('error', $e->getMessage());
            }
        }

        return view('auth.otp-gate', ['gate' => $gate, 'phone' => $request->user()->phone]);
    }

    public function verify(Request $request, OtpService $otp)
    {
        $data = $request->validate(['g' => ['required', 'string'], 'code' => ['required', 'digits:6']]);
        $gate = collect(OtpPoints::gates())->firstWhere('id', $data['g']);
        abort_unless($gate, 404);
        $otp->verify($request->user()->phone, 'gate', $data['code']); // ভুল হলে লাল মেসেজসহ ফেরত
        $request->session()->put('otp_gate_ok.' . $gate['id'], now()->timestamp);
        $request->session()->forget('otp_gate_sent.' . $gate['id']);

        return redirect($request->session()->pull('otp_gate_back', '/'))->with('success', __('যাচাই সম্পন্ন হয়েছে।'));
    }

    public function resend(Request $request, OtpService $otp)
    {
        $otp->send($request->user()->phone, 'gate', $request->user()->id);

        return back()->with('success', __('আবার OTP পাঠানো হয়েছে।'));
    }
}
