<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\FieldVerification;
use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldVerificationService;
use Illuminate\Http\Request;

/**
 * ফিল্ড টিমের ড্যাশবোর্ড।
 *   ফিল্ড অফিসার   → আজকের ভিজিট, বাকি কাজ, দেরি হওয়া কাজ, নিজের হিসাব
 *   ফিল্ড ম্যানেজার → টিমের হিসাব, রিভিউ বাকি রিপোর্ট, অ্যাসাইন বাকি আবেদন, অফিসার পারফরম্যান্স
 *   অ্যাডমিন       → পুরো ফিল্ড টিমের সারাংশ ও অনুমোদন বাকি
 */
class DashboardController extends Controller
{
    public function index(Request $request, FieldVerificationService $service)
    {
        $user = $request->user();
        $scope = fn () => FieldVerification::visibleTo($user);

        $stats = [
            'requested' => $scope()->where('status', 'requested')->count(),
            'todo' => $scope()->whereIn('status', ['assigned', 'returned'])->count(),
            'overdue' => $scope()->whereIn('status', ['assigned', 'returned'])->whereDate('due_date', '<', today())->count(),
            'review' => $scope()->where('status', 'submitted')->count(),
            'approval' => $scope()->whereIn('status', ['reviewed', 'submitted'])->count(),
            'approved_month' => $scope()->where('status', 'approved')->where('decided_at', '>=', now()->startOfMonth())->count(),
            'visits_today' => FieldVisit::when($user->isFieldOfficer(), fn ($q) => $q->where('officer_id', $user->id))
                ->when($user->isFieldManager(), fn ($q) => $q->whereIn('officer_id', $user->officers()->pluck('id')))
                ->whereDate('visited_at', today())->count(),
            'credit_month' => (string) $scope()->where('status', 'approved')->where('decided_at', '>=', now()->startOfMonth())->sum('approved_limit'),
        ];

        $tasks = $scope()->whereIn('status', $user->isFieldOfficer() ? ['assigned', 'returned'] : ['requested', 'assigned', 'returned', 'submitted', 'reviewed'])
            ->with(['shopkeeper.profile.upazila.district', 'officer:id,name'])
            ->orderByRaw('due_date IS NULL')->orderBy('due_date')->latest('id')->limit(12)->get();

        $recent = $user->isFieldOfficer()
            ? FieldVisit::where('officer_id', $user->id)->with('verification.shopkeeper.profile')->latest('visited_at')->limit(6)->get()
            : collect();

        return view('field.dashboard', [
            'stats' => $stats,
            'tasks' => $tasks,
            'recent' => $recent,
            'team' => $user->isFieldOfficer() ? collect() : $service->performance($user->isFieldManager() ? $user : null)->take(8),
            'officerCount' => $user->isFieldManager() ? $user->officers()->count() : User::where('role', User::ROLE_FIELD_OFFICER)->count(),
        ]);
    }
}
