<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * অ্যাডমিন ইউজার (শুধু সুপার অ্যাডমিন তৈরি করতে পারেন)।
 * অ্যাডমিন সব দৈনন্দিন কাজ করতে পারে (দোকানদার, অর্ডার, ফিল্ড যাচাই অনুমোদন, ক্যাশব্যাক, রিপোর্ট),
 * কিন্তু ফাইন্যান্সিয়াল সেটিংস, পেমেন্ট গেটওয়ে/API, ওয়ালেট অ্যাডজাস্ট, প্রফিট রেট ও অ্যাডমিন তৈরি পারে না।
 */
class StaffController extends AdminController
{
    public function index()
    {
        $admins = User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->orderByRaw("role = 'super_admin' desc")->orderBy('name')->get();

        return view('admin.admins.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.admins.form', ['admin' => new User(['status' => 'active', 'role' => User::ROLE_ADMIN])]);
    }

    public function store(Request $request)
    {
        $admin = User::create($this->validated($request) + ['role' => User::ROLE_ADMIN, 'phone_verified_at' => now()]);
        ActivityLogService::log('admin.created', $admin, [], ['phone' => $admin->phone]);

        return redirect()->route('admin.admins.index')->with('success', __('অ্যাডমিন তৈরি হয়েছে।'));
    }

    public function edit(User $admin)
    {
        abort_unless($admin->role === User::ROLE_ADMIN, 404);

        return view('admin.admins.form', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        abort_unless($admin->role === User::ROLE_ADMIN, 404);
        $data = $this->validated($request, $admin);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $old = $admin->only(['name', 'phone', 'email', 'status']);
        $admin->update($data);
        ActivityLogService::log('admin.updated', $admin, $old, collect($data)->except('password')->all());

        return redirect()->route('admin.admins.index')->with('success', __('অ্যাডমিন আপডেট হয়েছে।'));
    }

    public function destroy(User $admin)
    {
        abort_unless($admin->role === User::ROLE_ADMIN, 404);
        $admin->update(['status' => 'blocked']);
        $admin->delete();
        ActivityLogService::log('admin.deleted', $admin);

        return back()->with('success', __('অ্যাডমিন মুছে ফেলা হয়েছে।'));
    }

    private function validated(Request $request, ?User $admin = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($admin?->id)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($admin?->id)],
            'password' => [$admin ? 'nullable' : 'required', Password::min(8)],
            'status' => ['required', 'in:active,blocked'],
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
    }
}
