<?php

namespace App\Http\Middleware;

use App\Support\OtpPoints;
use Closure;
use Illuminate\Http\Request;

/**
 * v6.1 "এই পেজে ঢোকার আগে OTP" (সুপার অ্যাডমিন → OTP ও SMS)।
 * লগইন করা ইউজার চালু থাকা কোনো পেজ খুললে আগে OTP পেজে নিয়ে যায়; সঠিক OTP দিলে নির্দিষ্ট মিনিট আর চাইবে না।
 */
class OtpGate
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! $request->isMethod('GET') || $request->expectsJson() || $request->routeIs('otp-gate.*', 'logout', 'admin.logout')) {
            return $next($request);
        }
        $gate = rescue(fn () => OtpPoints::gateFor($request->path()), null, false);
        if (! $gate) {
            return $next($request);
        }
        $ok = (int) $request->session()->get('otp_gate_ok.' . $gate['id'], 0);
        if ($ok && $ok > now()->subMinutes($gate['minutes'])->timestamp) {
            return $next($request);
        }
        $request->session()->put('otp_gate_back', $request->fullUrl());

        return redirect()->route('otp-gate.show', ['g' => $gate['id']]);
    }
}
