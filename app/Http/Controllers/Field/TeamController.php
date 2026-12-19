<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\FieldVerificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * ফিল্ড টিম:
 *   অ্যাডমিন        → ফিল্ড ম্যানেজার ও ফিল্ড অফিসার তৈরি/এডিট, অফিসারকে কোন ম্যানেজারের অধীনে দেবেন
 *   ফিল্ড ম্যানেজার  → নিজের টিমে অফিসার তৈরি/এডিট (অন্যদের দেখতে পারে না)
 *   performance()   → অফিসারদের কাজের হিসাব (ভিজিট, অনুমোদন হার, গড় সময়)
 */
class TeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $managers = $user->isAdmin()
            ? User::where('role', User::ROLE_FIELD_MANAGER)->withCount('officers')->orderBy('name')->get()
            : collect([$user->loadCount('officers')]);
        $officers = User::where('role', User::ROLE_FIELD_OFFICER)
            ->when($user->isFieldManager(), fn ($q) => $q->where('supervisor_id', $user->id))
            ->with('supervisor:id,name')
            ->withCount(['assignedVerifications as open_count' => fn ($q) => $q->whereIn('status', ['assigned', 'returned'])])
            ->orderBy('name')->get();

        return view('field.team', compact('managers', 'officers'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);
        if ($user->isFieldManager()) {
            // ফিল্ড ম্যানেজার শুধু নিজের টিমে অফিসার বানাতে পারে
            $data['role'] = User::ROLE_FIELD_OFFICER;
            $data['supervisor_id'] = $user->id;
        }
        $member = User::create($data + ['phone_verified_at' => now(), 'status' => $data['status'] ?? 'active']);
        ActivityLogService::log('field.member_created', $member, [], ['role' => $member->role, 'phone' => $member->phone]);

        return back()->with('success', __(':role তৈরি হয়েছে।', ['role' => $member->roleLabel()]));
    }

    public function update(Request $request, User $member)
    {
        $user = $request->user();
        abort_unless($member->isFieldStaff(), 404);
        abort_if($user->isFieldManager() && ($member->supervisor_id !== $user->id), 403);
        $data = $this->validated($request, $member);
        if ($user->isFieldManager()) {
            unset($data['role'], $data['supervisor_id']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $old = $member->only(['name', 'phone', 'status', 'role', 'supervisor_id', 'field_area', 'upazila_id']);
        $member->update($data);
        if (($data['role'] ?? $member->role) === User::ROLE_FIELD_MANAGER) {
            $member->update(['supervisor_id' => null]);
        }
        ActivityLogService::log('field.member_updated', $member, $old, collect($data)->except('password')->all());

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function performance(Request $request, FieldVerificationService $service)
    {
        $user = $request->user();
        $from = $request->date('from') ?? now()->startOfMonth();

        return view('field.performance', [
            'rows' => $service->performance($user->isFieldManager() ? $user : null, $from),
            'from' => $from,
        ]);
    }

    private function validated(Request $request, ?User $member = null): array
    {
        $user = $request->user();

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($member?->id)],
            'password' => [$member ? 'nullable' : 'required', Password::min(8)],
            'role' => [$user->isAdmin() ? 'required' : 'nullable', 'in:field_manager,field_officer'],
            'supervisor_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_FIELD_MANAGER)],
            'field_area' => ['nullable', 'string', 'max:150'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'status' => ['nullable', 'in:active,blocked'],
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
    }
}
