<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * রুটে ফিচার চেক। ব্যবহার: ->middleware('feature:sk.wallet')
 * সুপার অ্যাডমিন ফিচারটা বন্ধ করে রাখলে resources/views/errors/feature-off.blade.php দেখায়।
 */
class FeatureMiddleware
{
    public function handle(Request $request, Closure $next, string ...$keys): Response
    {
        foreach ($keys as $key) {
            if (! Features::on($key, $request->user())) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => __('এই ফিচারটি বর্তমানে বন্ধ আছে।')], 403);
                }

                return response()->view('errors.feature-off', ['key' => $key], 403);
            }
        }

        return $next($request);
    }
}
