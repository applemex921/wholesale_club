<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * v5.0 অ্যাডমিন: জোনাল ম্যানেজার (প্রতিটি জেলায় একজন) ও ডেলিভারি ম্যান তৈরি/এডিট।
 * ফিল্ড অফিসার (থানাভিত্তিক) → ফিল্ড টিম পেজ; জোনাল ম্যানেজার নিজের জেলার অফিসার/ডেলিভারি ম্যান নিজেও বানাতে পারে।
 */
class TeamController extends AdminController
{
    public function index(Request $request)
    {
        $role = in_array($request->query('role'), ['zonal_manager', 'delivery_man'], true) ? $request->query('role') : 'zonal_manager';
        $rows = User::where('role', $role)->with('district', 'upazila')
            ->when($role === 'delivery_man', fn ($q) => $q->withCount(['deliveries as active_count' => fn ($d) => $d->whereIn('status', ['confirmed', 'processing', 'shipped'])]))
            ->when($request->district_id, fn ($q, $d) => $q->where('district_id', $d))
            ->orderBy('name')->paginate(50)->withQueryString();
        $covered = User::where('role', User::ROLE_ZONAL_MANAGER)->whereNotNull('district_id')->distinct()->count('district_id');

        return view('admin.team.index', compact('rows', 'role', 'covered'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $member = User::create($data + ['phone_verified_at' => now(), 'status' => 'active']);
        ActivityLogService::log('team.member_created', $member, [], ['role' => $member->role, 'district' => $member->district_id]);

        return redirect()->route('admin.team.index', ['role' => $member->role])->with('success', __(':role তৈরি হয়েছে।', ['role' => $member->roleLabel()]));
    }

    public function update(Request $request, User $member)
    {
        abort_unless(in_array($member->role, [User::ROLE_ZONAL_MANAGER, User::ROLE_DELIVERY_MAN], true), 404);
        $data = $this->validated($request, $member);
        unset($data['role']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['status'] = $request->input('status') === 'blocked' ? 'blocked' : 'active';
        $old = $member->only(['name', 'phone', 'district_id', 'upazila_id', 'status']);
        $member->update($data);
        ActivityLogService::log('team.member_updated', $member, $old, collect($data)->except('password')->all());

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    private function validated(Request $request, ?User $member = null): array
    {
        $role = $member?->role ?? $request->input('role');

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($member?->id)],
            'password' => [$member ? 'nullable' : 'required', Password::min(8)],
            'role' => [$member ? 'nullable' : 'required', 'in:zonal_manager,delivery_man'],
            'district_id' => [$role === 'zonal_manager' ? 'required' : 'nullable', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
    }
}
