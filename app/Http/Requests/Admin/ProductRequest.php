<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** প্রোডাক্ট ফর্ম। ছবি: শুধু jpg/png/webp, সর্বোচ্চ ৩ MB */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user->isAdmin()) {
            return true;
        }
        // শপ ম্যানেজার: নতুন প্রোডাক্ট যোগ করতে পারে, এডিট শুধু নিজের যোগ করাগুলো
        $product = $this->route('product');

        // v5.0 জোনাল ম্যানেজার: নিজের জেলার জন্য প্রোডাক্ট যোগ, এডিট শুধু নিজের যোগ করাগুলো
        if ($user->isZonalManager()) {
            return $user->district_id && (! $product || (int) $product->created_by === $user->id);
        }

        return $user->isShopManager() && $user->managedShopId() && (! $product || (int) $product->created_by === $user->id);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:190'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['required', 'string', 'max:30'],
            'status' => ['required', 'in:active,inactive'],
            'compare_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'audience' => ['nullable', 'in:all,shop,customer'],                 // v6.0
            'customer_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'], // v6.0: সাধারণ কাস্টমারের দাম
            'shop_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],     // v6.1: দোকানদারের দাম
            'stock_all_shops' => ['nullable', 'boolean'],                          // v6.1: সব শপে একই স্টক
            'add_qty_all' => ['nullable', 'integer', 'min:1', 'max:1000000'],      // v6.1: এডিটে সব শপে স্টক যোগ
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:90'],
            'min_order_qty' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'qty_step' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'delivery_days_cash' => ['nullable', 'integer', 'min:0', 'max:90'],
            'delivery_days_credit' => ['nullable', 'integer', 'min:0', 'max:90'],
            // যত খুশি ছবি (একসাথে সর্বোচ্চ ১০টা আপলোড, পরে আরও যোগ করা যায়)
            'images' => ['nullable', 'array', 'max:20'],
            // v6.1: ছবির মাপ (W × H px) — খালি রাখলে সাধারণ সেটিং
            'img_w' => ['nullable', 'required_with:img_h', 'integer', 'min:100', 'max:3000'],
            'img_h' => ['nullable', 'required_with:img_w', 'integer', 'min:100', 'max:3000'],
            'img_fit' => ['nullable', 'in:cover,contain'],
            'img_resize_old' => ['nullable', 'boolean'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'], // v6.1: ব্রাউজারেই ছোট করে পাঠায়, তাই বড় ছবিও চলে
            'remove_images' => ['nullable', 'array'], 'remove_images.*' => ['integer'],
            'image_order' => ['nullable', 'array'], 'image_order.*' => ['integer'],
            // কেনা দাম ও প্রথম স্টক (v4.1) — দিলে স্টক ইন হয় এবং ক্রয় হিসাবে ওঠে
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'initial_qty' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'initial_shop_id' => ['nullable', 'exists:shops,id'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'invoice_no' => ['nullable', 'string', 'max:80'],
            // v5.0: কোন সাপ্লায়ার মাল দেয় ও তাকে প্রতি ইউনিটে কত দিতে হবে; কোন জেলা/থানা/শপে বিক্রি হবে
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'supplier_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ] + \App\Models\Product::areaRules();
    }

    public function messages(): array
    {
        return [
            'discount_percent.max' => __('ছাড় সর্বোচ্চ ৯০% দেওয়া যাবে।'),
            'images.max' => __('একসাথে সর্বোচ্চ ১০টা ছবি আপলোড করুন।'),
        ];
    }
}
