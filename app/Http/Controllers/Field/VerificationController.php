<?php

namespace App\Http\Controllers\Field;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\FieldVerification;
use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldVerificationService;
use App\Support\PrivateImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * ফিল্ড যাচাইয়ের সব পেজ — একই কন্ট্রোলার চার রোলের জন্য, প্রতিটা অ্যাকশনে রোল চেক:
 *   অ্যাডমিন         → সব দেখে, নতুন যাচাই খোলে, অ্যাসাইন, অনুমোদন/বাতিল
 *   ফিল্ড ম্যানেজার   → নিজের টিমের যাচাই দেখে, অ্যাসাইন, রিপোর্ট দেখে অ্যাডমিনকে পাঠায় বা ফেরত দেয়
 *   ফিল্ড অফিসার     → শুধু নিজের অ্যাসাইন হওয়া দোকান দেখে, ভিজিট রিপোর্ট জমা দেয়
 * ব্যবসার নিয়ম সব FieldVerificationService এ।
 */
class VerificationController extends Controller
{
    public function __construct(private FieldVerificationService $service)
    {
    }

    private function authorizeView(FieldVerification $fv): void
    {
        abort_unless(FieldVerification::visibleTo(auth()->user())->whereKey($fv->id)->exists(), 403);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status');
        $q = trim((string) $request->query('q'));
        $list = FieldVerification::visibleTo($user)
            ->with(['shopkeeper.profile.upazila', 'officer:id,name,phone', 'latestVisit'])
            ->when($status === 'open', fn ($x) => $x->whereIn('status', FieldVerification::OPEN))
            ->when($status && $status !== 'open', fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('ref_no', 'like', "%{$q}%")
                ->orWhereHas('shopkeeper', fn ($s) => $s->where('phone', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
                ->orWhereHas('shopkeeper.profile', fn ($s) => $s->where('business_name', 'like', "%{$q}%"))))
            ->orderByRaw("CASE status WHEN 'reviewed' THEN 0 WHEN 'submitted' THEN 1 WHEN 'returned' THEN 2 WHEN 'assigned' THEN 3 WHEN 'requested' THEN 4 ELSE 5 END")
            ->latest('id')->paginate(20)->withQueryString();

        $counts = FieldVerification::visibleTo($user)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('field.verifications.index', [
            'list' => $list,
            'counts' => $counts,
            'officers' => $this->assignableOfficers($user),
        ]);
    }

    public function show(FieldVerification $fieldVerification)
    {
        $this->authorizeView($fieldVerification);
        $fieldVerification->load(['shopkeeper.profile.upazila.district', 'shopkeeper.profile.shop', 'shopkeeper.creditAccount', 'officer', 'assigner', 'reviewer', 'decider', 'visits.officer']);
        $previous = FieldVerification::where('shopkeeper_id', $fieldVerification->shopkeeper_id)->where('id', '!=', $fieldVerification->id)->latest('id')->get();

        return view('field.verifications.show', [
            'fv' => $fieldVerification,
            'previous' => $previous,
            'officers' => $this->assignableOfficers(auth()->user()),
            'limits' => FieldVerificationService::limitOptions(),
        ]);
    }

    /** অ্যাডমিন / ফিল্ড ম্যানেজার: দোকানদারের জন্য নতুন যাচাই খোলা (দরকার হলে সাথে সাথে অফিসার) */
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isFieldManager(), 403);
        $data = $request->validate([
            'shopkeeper_id' => ['required', 'integer', 'exists:users,id'],
            'requested_limit' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $fv = $this->service->request(User::findOrFail($data['shopkeeper_id']), $user->isAdmin() ? 'admin' : 'field_manager', $data['requested_limit'] ?? null, $data['instructions'] ?? null);
            if (! empty($data['officer_id'])) {
                $this->service->assign($fv, User::findOrFail($data['officer_id']), $user, $data['due_date'] ?? null);
            }
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.field.verifications.show', $fv)->with('success', __('ফিল্ড যাচাই :ref খোলা হয়েছে।', ['ref' => $fv->ref_no]));
    }

    public function assign(Request $request, FieldVerification $fieldVerification)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isFieldManager(), 403);
        $this->authorizeView($fieldVerification);
        $data = $request->validate([
            'officer_id' => ['required', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $this->service->assign($fieldVerification, User::findOrFail($data['officer_id']), $user, $data['due_date'] ?? null, $data['instructions'] ?? null);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('ফিল্ড অফিসারকে দেওয়া হয়েছে।'));
    }

    public function visitForm(FieldVerification $fieldVerification)
    {
        $user = auth()->user();
        abort_unless($user->isFieldOfficer() && $fieldVerification->officer_id === $user->id, 403);
        if (! in_array($fieldVerification->status, ['assigned', 'returned'], true)) {
            return redirect()->route('admin.field.verifications.show', $fieldVerification)->with('error', __('এই যাচাইয়ের রিপোর্ট আগেই জমা হয়েছে।'));
        }
        $fieldVerification->load('shopkeeper.profile.upazila.district', 'visits');

        return view('field.verifications.visit', ['fv' => $fieldVerification, 'limits' => FieldVerificationService::limitOptions()]);
    }

    public function storeVisit(Request $request, FieldVerification $fieldVerification)
    {
        $user = $request->user();
        abort_unless($user->isFieldOfficer() && $fieldVerification->officer_id === $user->id, 403);
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'gps_accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'shop_exists' => ['nullable', 'boolean'],
            'owner_present' => ['nullable', 'boolean'],
            'nid_matched' => ['nullable', 'boolean'],
            'trade_license_seen' => ['nullable', 'boolean'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'shop_ownership' => ['nullable', 'in:own,rented'],
            'years_in_business' => ['nullable', 'integer', 'min:0', 'max:100'],
            'employees' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'monthly_sales' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'stock_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'neighbor_reference' => ['nullable', 'string', 'max:191'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'result' => ['required', 'in:recommend,not_recommend,revisit'],
            'recommended_limit' => ['nullable', 'required_if:result,recommend', 'numeric', 'min:1', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
        ], ['recommended_limit.required_if' => __('সুপারিশের লিমিট বাছাই করুন।')]);

        $paths = [];
        foreach ((array) $request->file('photos', []) as $file) {
            $paths[] = PrivateImage::fromUpload($file, 'field-visits');
        }
        try {
            $this->service->submitVisit($fieldVerification, $user, $data, $paths);
        } catch (BusinessException $e) {
            PrivateImage::delete(...$paths);

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.field.dashboard')->with('success', $data['result'] === 'revisit'
            ? __('ভিজিট সেভ হয়েছে। আবার ভিজিট করে রিপোর্ট দিন।')
            : __('রিপোর্ট জমা হয়েছে। ধন্যবাদ!'));
    }

    public function forward(Request $request, FieldVerification $fieldVerification)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isFieldManager(), 403);
        $this->authorizeView($fieldVerification);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);
        try {
            $this->service->forward($fieldVerification, $user, $data['note'] ?? null);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('অ্যাডমিনের অনুমোদনের জন্য পাঠানো হয়েছে।'));
    }

    public function sendBack(Request $request, FieldVerification $fieldVerification)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isFieldManager(), 403);
        $this->authorizeView($fieldVerification);
        $data = $request->validate(['note' => ['required', 'string', 'max:255']]);
        try {
            $this->service->sendBack($fieldVerification, $user, $data['note']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('অফিসারকে আবার ভিজিটে পাঠানো হয়েছে।'));
    }

    public function approve(Request $request, FieldVerification $fieldVerification)
    {
        $data = $request->validate([
            'approved_limit' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $this->service->approve($fieldVerification, $request->user(), $data['approved_limit'], $data['note'] ?? null);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('অনুমোদিত। দোকানদারের ক্রেডিট লিমিট সেট হয়েছে ও ক্রেডিট চালু হয়েছে।'));
    }

    public function reject(Request $request, FieldVerification $fieldVerification)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:255']]);
        try {
            $this->service->reject($fieldVerification, $request->user(), $data['note']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('ক্রেডিট আবেদন বাতিল করা হয়েছে।'));
    }

    /** অ্যাডমিন: দোকানদারের ক্রেডিট যাচাই তুলে নেওয়া */
    public function revoke(Request $request, User $user)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->service->revoke($user, $data['reason']);

        return back()->with('success', __('ক্রেডিট যাচাই বাতিল করা হয়েছে। নতুন ফিল্ড যাচাই ছাড়া ক্রেডিটে কেনা যাবে না।'));
    }

    /** ভিজিটের ছবি (private স্টোরেজ) — যারা যাচাইটা দেখতে পারে শুধু তারাই */
    public function photo(FieldVisit $fieldVisit, int $index)
    {
        $this->authorizeView($fieldVisit->verification);
        $path = $fieldVisit->photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=3600']);
    }

    /** v6.0: গ্রাহকের জমা দেওয়া NID/সেলফি — শুধু যারা ওই গ্রাহকের ফিল্ড যাচাই দেখতে পারেন */
    public function kycFile(\App\Models\KycRequest $kycRequest, string $side)
    {
        abort_unless(FieldVerification::visibleTo(auth()->user())->where('shopkeeper_id', $kycRequest->user_id)->exists(), 403);
        $path = ['front' => $kycRequest->nid_front_path, 'back' => $kycRequest->nid_back_path, 'selfie' => $kycRequest->selfie_path][$side] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=3600']);
    }

    /** কাকে অ্যাসাইন করা যাবে: অ্যাডমিন = সব সক্রিয় অফিসার, ফিল্ড ম্যানেজার = নিজের টিম */
    private function assignableOfficers(User $user)
    {
        if (! $user->isAdmin() && ! $user->isFieldManager()) {
            return collect();
        }

        return User::where('role', User::ROLE_FIELD_OFFICER)->where('status', 'active')
            ->when($user->isFieldManager(), fn ($q) => $q->where('supervisor_id', $user->id))
            ->withCount(['assignedVerifications as open_count' => fn ($q) => $q->whereIn('status', ['assigned', 'returned'])])
            ->orderBy('name')->get(['id', 'name', 'phone', 'field_area']);
    }
}
