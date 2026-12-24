<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;

/** কার্ট: দেখা, যোগ, পরিমাণ বদল, মুছে ফেলা। সব লজিক CartService এ। */
class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index(Request $request)
    {
        $lines = $this->cart->lines($request->user());

        return view('shopkeeper.cart', ['lines' => $lines, 'total' => $this->cart->total($lines)]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:1', 'max:100000']]);
        $this->cart->add($request->user(), $data['product_id'], $data['qty']);
        $p = \App\Models\Product::find($data['product_id']);
        \App\Support\Seo::event('AddToCart', ['value' => $p ? (float) $p->salePrice() * $data['qty'] : 0, 'currency' => 'BDT', 'content_ids' => [(string) $data['product_id']], 'content_type' => 'product']);

        return back()->with('success', __('কার্টে যোগ হয়েছে।'));
    }

    public function update(Request $request, int $product)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:100000']]);
        $this->cart->set($request->user(), $product, $data['qty']);

        return back()->with('success', __('কার্ট আপডেট হয়েছে।'));
    }

    public function remove(Request $request, int $product)
    {
        $this->cart->set($request->user(), $product, 0);

        return back()->with('success', __('কার্ট থেকে মুছে ফেলা হয়েছে।'));
    }
}
