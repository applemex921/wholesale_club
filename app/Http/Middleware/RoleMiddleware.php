<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * রুটে রোল চেক। ব্যবহার: ->middleware('role:super_admin,shop_manager') বা ->middleware('role:shopkeeper')
 * রোল না মিললে 403। ব্লক করা ইউজার হলে লগআউট করে দেয়।
 * দোকানদার approve এর আগে (status=pending) লগইন করতে পারে — ওয়ালেটে কেনা/প্রোফাইল দেখার জন্য।
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $loginRoute = $request->is('admin*') ? 'admin.login' : 'login';
        if (! $user) {
            return redirect()->route($loginRoute);
        }
        $allowedStatus = $user->isShopkeeper() ? ['active', 'pending'] : ['active'];
        if (! in_array($user->status, $allowedStatus, true)) {
            auth()->logout();

            return redirect()->route($loginRoute)->withErrors(['phone' => __('আপনার অ্যাকাউন্ট সক্রিয় নয়।')]);
        }
        if (! in_array($user->role, $roles, true)) {
            abort(403, __('এই পেজ দেখার অনুমতি নেই।'));
        }
        // শপ ম্যানেজারের শপ না থাকলে প্যানেল চলবে না
        if ($user->isShopManager() && ! $user->managedShop) {
            auth()->logout();

            return redirect()->route('admin.login')->withErrors(['phone' => __('আপনাকে কোনো শপে অ্যাসাইন করা হয়নি।')]);
        }

        return $next($request);
    }
}
