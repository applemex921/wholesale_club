<?php

namespace App\Http\Middleware;

use App\Support\Buyer;
use Closure;
use Illuminate\Http\Request;

/** লগইন করা ক্রেতার ধরন (দোকানদার / সাধারণ কাস্টমার) — দাম ও প্রোডাক্ট সেই অনুযায়ী (App\Support\Buyer) */
class SetBuyerType
{
    public function handle(Request $request, Closure $next)
    {
        Buyer::use($request->user());

        return $next($request);
    }
}
