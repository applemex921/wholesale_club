<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\ManualProof;
use Illuminate\Http\Request;

/**
 * দোকানদারের নিজের অর্ডার: তালিকা, বিস্তারিত, ইনভয়েস প্রিন্ট, ক্যানসেল, অনলাইন পেমেন্ট আবার চেষ্টা।
 * অন্যের অর্ডার খুললে OrderPolicy → 403 (IDOR প্রতিরোধ)।
 * দোকানদার শুধু "pending" অর্ডার ক্যানসেল করতে পারে; কনফার্মের পর শপ ম্যানেজার/অ্যাডমিন করবে।
 */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(15)->withQueryString();

        return view('shopkeeper.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop', 'plan', 'currentVoucher', 'currentAgreement', 'cashbackAward', 'histories', 'paymentRequests.method');

        return view('shopkeeper.orders.show', [
            'order' => $order,
            'gateways' => PaymentService::onlineGateways(),
            'manualMethods' => \App\Models\Setting::enabled('manual_payment_enabled') ? \App\Models\PaymentMethod::active()->get() : collect(),
        ]);
    }

    public function invoice(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop', 'shopkeeper.profile');

        return view('admin.orders.invoice', compact('order')); // অ্যাডমিনের প্রিন্ট ভিউটাই ব্যবহার
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $this->authorize('view', $order);
        if (! in_array($order->status, ['pending', 'awaiting_payment'], true)) {
            throw new BusinessException(__('কনফার্ম হয়ে যাওয়া অর্ডার বাতিল করতে শপে যোগাযোগ করুন।'));
        }
        $orders->cancel($order, 'দোকানদার নিজে বাতিল করেছেন');

        return back()->with('success', __('অর্ডার বাতিল হয়েছে। টাকা/ক্রেডিট/স্টক ফেরত দেওয়া হয়েছে।'));
    }

    /** অনলাইন পেমেন্ট অর্ডারের টাকা না দেওয়া থাকলে আবার SSLCommerz এ পাঠানো */
    public function pay(Request $request, Order $order, PaymentService $payments)
    {
        $this->authorize('view', $order);
        $this->assertAwaiting($order);
        $data = $request->validate(['online_gateway' => ['nullable', 'string', 'max:30']]);
        if (! PaymentService::onlineGateways()) {
            throw new BusinessException(__('অনলাইন পেমেন্ট এখন চালু নেই। অন্য মেথড বাছাই করুন।'));
        }

        return redirect()->away($payments->initiate($request->user(), 'order', $order->total, null, $order, $data['online_gateway'] ?? null));
    }

    /** বিকাশ/নগদ/রকেট/ব্যাংকে টাকা পাঠিয়ে TrxID + প্রুফ জমা (অর্ডারের টাকা) */
    public function submitProof(Request $request, Order $order, PaymentService $payments)
    {
        $this->authorize('view', $order);
        $this->assertAwaiting($order);
        if ($order->paymentRequests()->where('status', 'pending')->exists()) {
            throw new BusinessException(__('আপনার আগের পেমেন্ট যাচাইয়ের অপেক্ষায় আছে।'));
        }
        $request->validate(ManualProof::rules(), ManualProof::messages());
        [$method, $trx, $sender, $path] = ManualProof::fromRequest($request);
        try {
            $payments->submitManual($request->user(), 'order', $method, $order->total, $trx, $sender, $path, $order);
        } catch (\Throwable $e) {
            \App\Support\PrivateImage::delete($path);
            throw $e;
        }

        return back()->with('success', __('পেমেন্টের তথ্য জমা হয়েছে। যাচাই হলে অর্ডার কনফার্ম হবে।'));
    }

    /** আগের অর্ডারের প্রোডাক্টগুলো আবার কার্টে (যেগুলো এখন স্টকে আছে) */
    public function reorder(Request $request, Order $order, \App\Services\CartService $cart)
    {
        $this->authorize('view', $order);
        $added = 0;
        foreach ($order->items as $item) {
            try {
                $cart->add($request->user(), $item->product_id, $item->qty);
                $added++;
            } catch (BusinessException) {
                // স্টকে না থাকলে বাদ
            }
        }

        return redirect()->route('cart.index')->with($added ? 'success' : 'error', $added ? __(':countটি প্রোডাক্ট কার্টে যোগ হয়েছে।', ['count' => $added]) : __('এই অর্ডারের কোনো প্রোডাক্ট এখন স্টকে নেই।'));
    }

    private function assertAwaiting(Order $order): void
    {
        if (! in_array($order->payment_type, ['gateway', 'manual'], true) || $order->payment_status === 'paid' || $order->status !== 'awaiting_payment') {
            throw new BusinessException(__('এই অর্ডারের জন্য পেমেন্ট প্রয়োজন নেই।'));
        }
    }
}
