<?php

use App\Exceptions\BusinessException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // হোস্টিং/Codespaces/Cloudflare এর https প্রক্সির পেছনে চললেও লিংক ও CSS যেন https এ তৈরি হয়
        $middleware->trustProxies(at: '*');
        // 'role:super_admin' এভাবে রুটে ব্যবহার করার জন্য alias
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'feature' => \App\Http\Middleware\FeatureMiddleware::class,   // 'feature:sk.wallet'
        ]);

        // প্রতিটা পেজে ভাষা (bn/en/hi) সেট করা — app/Http/Middleware/SetLocale.php
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class, \App\Http\Middleware\SessionTimeout::class, \App\Http\Middleware\DetectAppShell::class, \App\Http\Middleware\SetBuyerType::class,
            \App\Http\Middleware\OtpGate::class, \App\Http\Middleware\TrackVisit::class]); // v6.1
        // v6.1: পুরনো লিংক রিডাইরেক্ট — রুট না মিললেও (404 এর আগেই) কাজ করবে, তাই গ্লোবাল
        $middleware->append(\App\Http\Middleware\SeoRedirects::class);
        // 'locale' কুকি এনক্রিপ্ট ছাড়া (লগইনের আগে ভাষা মনে রাখতে)
        $middleware->encryptCookies(except: ['locale']);

        // SSLCommerz সার্ভার থেকে POST আসে, তাই এই রুটগুলো CSRF চেক থেকে বাদ।
        // (IPN এ validation API ছাড়া কিছু বিশ্বাস করা হয় না — PaymentService দেখো)
        $middleware->validateCsrfTokens(except: [
            'payment/ipn',
            'payment/success',
            'payment/fail',
            'payment/cancel',
            'payment/bkash/callback',
            'payment/nagad/*',
            'payment/aamarpay/*',
            'payment/shurjopay/*',
            'payment/paystation/*',
            'payment/paystation-ipn',
            'payment/eps/*',
            'payment/card/*',
            'payment/stripe/*',
            'payment/stripe-webhook',
        ]);

        // লগইন না করা অবস্থায় প্যানেলে ঢুকলে কোথায় পাঠাবে
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin*') ? route('admin.login') : route('login'));

        // লগইন করা অবস্থায় লগইন/রেজিস্ট্রেশন পেজে গেলে নিজের ড্যাশবোর্ডে পাঠাবে
        // v6.1: অ্যাডমিন/স্টাফ লগইন অবস্থায় দোকানদারের লগইন/রেজিস্ট্রেশন খুললে চুপচাপ অ্যাডমিন প্যানেলে না পাঠিয়ে হোমে জানানো হয়
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();
            if ($user?->isShopkeeper()) {
                return route('dashboard');
            }
            if ($user && ! $request->is('admin*')) {
                session()->flash('staff_notice', 1);

                return route('home');
            }

            return $user ? route($user->homeRoute()) : route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // বিজনেস রুল ভাঙা কোনো বাগ না, তাই লগ ফাইলে error হিসেবে লেখা হবে না
        $exceptions->dontReport(BusinessException::class);

        // v6.0: ডাটাবেজ কানেক্ট না হলে / migrate না করলে — সাদা এরর পেজের বদলে বাংলায় কী করতে হবে (App\Support\DbHelp)
        $exceptions->render(function (\Throwable $e, $request) {
            return \App\Support\DbHelp::response($e, $request);
        });

        // v6.1: 419 (পেজ অনেকক্ষণ খোলা ছিল / অন্য ট্যাবে লগইন-লগআউট হয়েছে) — এরর পেজের বদলে আগের পেজে ফিরে নতুন টোকেনসহ আবার চেষ্টা করতে বলে
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => __('পেজের মেয়াদ শেষ হয়েছিল। আবার চেষ্টা করুন।'), 'token' => csrf_token()], 419);
            }
            $back = url()->previous();
            if (! $back || $back === $request->fullUrl() || ! str_starts_with($back, $request->getSchemeAndHttpHost())) {
                $back = $request->is('admin*') ? route('admin.login') : ($request->user() ? route($request->user()->homeRoute()) : route('login'));
            }

            return redirect()->to($back)->withInput($request->except(['password', 'password_confirmation', '_token', 'code', 'photo_data', 'signature_data']))
                ->with('error', __('পেজটা অনেকক্ষণ খোলা ছিল, তাই নিরাপত্তার জন্য আবার চাপতে হবে। এখন আবার চেষ্টা করুন।'));
        });

        // v6.1: হোস্টের post_max_size এর চেয়ে বড় ফর্ম (যেমন অনেক বড় ছবি) — এরর পেজের বদলে আগের পেজে বাংলা মেসেজ
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) {
            $msg = __('ছবিগুলো একসাথে অনেক বড় হয়ে গেছে। একটু ছোট ছবি দিয়ে আবার জমা দিন।');
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 413);
            }

            return redirect()->to(url()->previous() ?: '/')->with('error', $msg);
        });

        // বিজনেস রুল ভাঙলে আগের পেজে ফেরত গিয়ে লাল মেসেজ দেখাবে
        $exceptions->render(function (BusinessException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
