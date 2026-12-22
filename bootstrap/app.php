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
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class, \App\Http\Middleware\SessionTimeout::class, \App\Http\Middleware\DetectAppShell::class, \App\Http\Middleware\SetBuyerType::class]);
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
            'payment/card/*',
            'payment/stripe/*',
            'payment/stripe-webhook',
        ]);

        // লগইন না করা অবস্থায় প্যানেলে ঢুকলে কোথায় পাঠাবে
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin*') ? route('admin.login') : route('login'));

        // লগইন করা অবস্থায় লগইন/রেজিস্ট্রেশন পেজে গেলে নিজের ড্যাশবোর্ডে পাঠাবে
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->isShopkeeper() ? route('dashboard') : route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // বিজনেস রুল ভাঙা কোনো বাগ না, তাই লগ ফাইলে error হিসেবে লেখা হবে না
        $exceptions->dontReport(BusinessException::class);

        // বিজনেস রুল ভাঙলে আগের পেজে ফেরত গিয়ে লাল মেসেজ দেখাবে
        $exceptions->render(function (BusinessException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
