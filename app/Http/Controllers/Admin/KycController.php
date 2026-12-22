<?php

namespace App\Http\Controllers\Admin;

use App\Models\KycRequest;
use App\Services\FieldVerificationService;
use App\Services\KycService;
use App\Support\Buyer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * v6.0: NID যাচাই (ক্রেডিট/কিস্তি চালুর আগে) — অ্যাডমিন / সুপার অ্যাডমিন।
 * দোকানদার ও সাধারণ কাস্টমারের NID নম্বর + ছবি দেখে অনুমোদন (লিমিটসহ) বা বাতিল (কারণসহ)।
 */
class KycController extends AdminController
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['pending', 'approved', 'rejected'], true) ? $request->status : 'pending';
        $items = KycRequest::with('user.profile.district', 'user.profile.upazila')
            ->where('status', $status)
            ->when(in_array($request->type, ['shop', 'customer'], true), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('account_type', $request->type)))
            ->when($request->q, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.kyc.index', [
            'items' => $items,
            'status' => $status,
            'counts' => KycRequest::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(KycRequest $kyc, KycService $service)
    {
        $kyc->load('user.profile.district', 'user.profile.upazila', 'user.profile.shop', 'decider:id,name');
        $user = $kyc->user;

        return view('admin.kyc.show', [
            'kyc' => $kyc,
            'user' => $user,
            'needsField' => $service->needsField($user),
            'limitOptions' => Buyer::as($user->account_type, fn () => FieldVerificationService::limitOptions()),
            'history' => KycRequest::where('user_id', $user->id)->where('id', '!=', $kyc->id)->latest('id')->get(),
        ]);
    }

    public function file(KycRequest $kyc, string $type)
    {
        $path = ['front' => $kyc->nid_front_path, 'back' => $kyc->nid_back_path, 'selfie' => $kyc->selfie_path][$type] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function approve(Request $request, KycRequest $kyc, KycService $service)
    {
        $data = $request->validate([
            'limit' => [$service->needsField($kyc->user) ? 'nullable' : 'required', 'numeric', 'min:1', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $service->approve($kyc, $request->user(), $data['limit'] ?? null, $data['note'] ?? null);

        return redirect()->route('admin.kyc.index')->with('success', __('NID অনুমোদিত হয়েছে। গ্রাহককে SMS পাঠানো হয়েছে।'));
    }

    public function reject(Request $request, KycRequest $kyc, KycService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $service->reject($kyc, $request->user(), $data['reason']);

        return redirect()->route('admin.kyc.index')->with('success', __('NID আবেদন বাতিল করা হয়েছে।'));
    }
}
