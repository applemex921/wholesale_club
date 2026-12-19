<?php

namespace App\Http\Controllers\Admin;

use App\Models\PaymentMethod;
use App\Services\ActivityLogService;
use App\Support\PublicImage;
use Illuminate\Http\Request;

/**
 * ম্যানুয়াল পেমেন্ট অ্যাকাউন্ট (শুধু সুপার অ্যাডমিন): বিকাশ / নগদ / রকেট / উপায় নম্বর এবং
 * যত খুশি ব্যাংক / কার্ড অ্যাকাউন্ট (ডাচ-বাংলা, ব্র্যাক ইত্যাদি) — লোগো ও ছবি (যেমন QR কোড) সহ।
 * দোকানদার চেকআউট/ওয়ালেট/কিস্তি পেজে এগুলো দেখে টাকা পাঠায় ও TrxID + প্রুফ জমা দেয়।
 */
class PaymentMethodController extends AdminController
{
    public function index()
    {
        return view('admin.payment-methods.index', [
            'methods' => PaymentMethod::withCount(['requests as pending_count' => fn ($q) => $q->where('status', 'pending')])->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $kind = $request->kind === 'bank' ? 'bank' : 'mobile';

        return view('admin.payment-methods.form', ['method' => new PaymentMethod([
            'kind' => $kind, 'provider' => $kind === 'bank' ? 'bank' : 'bkash', 'account_type' => $kind === 'bank' ? null : 'personal',
            'is_active' => true, 'require_proof' => $kind === 'bank', 'sort' => 0,
        ])]);
    }

    public function store(Request $request)
    {
        $method = PaymentMethod::create($this->validated($request));
        ActivityLogService::log('payment_method.created', $method);

        return redirect()->route('admin.payment-methods.index')->with('success', __('পেমেন্ট মেথড যোগ হয়েছে।'));
    }

    public function edit(PaymentMethod $paymentMethod)
    {
        return view('admin.payment-methods.form', ['method' => $paymentMethod]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $paymentMethod->update($this->validated($request, $paymentMethod));
        ActivityLogService::log('payment_method.updated', $paymentMethod);

        return redirect()->route('admin.payment-methods.index')->with('success', __('পেমেন্ট মেথড আপডেট হয়েছে।'));
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->requests()->exists()) {
            $paymentMethod->update(['is_active' => false]);

            return back()->with('success', __('এই মেথডে পেমেন্ট জমা আছে, তাই ডিলিট না করে বন্ধ করা হলো।'));
        }
        PublicImage::delete($paymentMethod->logo_path, $paymentMethod->image_path);
        $paymentMethod->delete();
        ActivityLogService::log('payment_method.deleted', $paymentMethod);

        return back()->with('success', __('পেমেন্ট মেথড ডিলিট হয়েছে।'));
    }

    private function validated(Request $request, ?PaymentMethod $m = null): array
    {
        $data = $request->validate([
            'kind' => ['required', 'in:mobile,bank'],
            'provider' => ['required', 'in:' . implode(',', array_keys(PaymentMethod::PROVIDERS))],
            'name' => ['required', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'max:60'],
            'account_type' => ['nullable', 'in:personal,agent,merchant'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'branch' => ['nullable', 'string', 'max:120'],
            'routing_no' => ['nullable', 'string', 'max:30'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['require_proof'] = $request->boolean('require_proof');
        $data['sort'] = (int) ($data['sort'] ?? 0);
        unset($data['logo'], $data['image']);
        if ($request->hasFile('logo')) {
            PublicImage::delete($m?->logo_path);
            $data['logo_path'] = PublicImage::store($request->file('logo'), 'payment-methods', 400);
        }
        if ($request->hasFile('image')) {
            PublicImage::delete($m?->image_path);
            $data['image_path'] = PublicImage::store($request->file('image'), 'payment-methods', 1200);
        }
        foreach (['logo' => 'logo_path', 'image' => 'image_path'] as $f => $col) {
            if ($m && $request->boolean('remove_' . $f) && ! $request->hasFile($f)) {
                PublicImage::delete($m->$col);
                $data[$col] = null;
            }
        }

        return $data;
    }
}
