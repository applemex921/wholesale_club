<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * প্রোডাক্ট CRUD। ছবি resize (সর্বোচ্চ ১০০০px) ও compress করে
 * storage/app/public/products এ সেভ হয় (প্রোডাক্টের ছবি পাবলিক, তাই public ডিস্ক)।
 */
class ProductController extends AdminController
{
    public function index(Request $request)
    {
        $me = $request->user();
        $products = Product::with(['category', 'images', 'creator:id,name', 'ownerShop:id,name'])->withCount('images')
            ->with('supplier:id,business_name')
            ->when($request->query('mine') && ($me->isShopManager() || $me->isZonalManager()), fn ($q) => $q->where('created_by', $me->id))
            // v5.0: জোনাল ম্যানেজার নিজের জেলার (+ সারা বাংলাদেশের) প্রোডাক্ট দেখে
            ->when($me->isZonalManager(), fn ($q) => $q->forArea(['district_id' => $me->district_id, 'upazila_id' => null, 'shop_id' => null]))
            ->when($request->district_id, fn ($q, $d) => $q->forArea(['district_id' => (int) $d, 'upazila_id' => null, 'shop_id' => null]))
            ->when($request->supplier_id, fn ($q, $s) => $q->where('supplier_id', $s))
            ->when($request->query('added_by') === 'managers', fn ($q) => $q->whereNotNull('shop_id'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when(in_array($request->audience, Product::AUDIENCES, true), fn ($q) => $q->where('audience', $request->audience))
            ->latest('id')->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $this->guardManager();

        return view('admin.products.form', ['product' => new Product(['status' => 'active', 'unit' => 'pcs', 'area_scope' => 'all', 'audience' => request('audience', 'all')]), 'categories' => Category::orderBy('name')->get(), 'shops' => $this->stockShops()] + $this->v5Data());
    }

    public function store(ProductRequest $request, \App\Services\StockService $stock)
    {
        $me = $request->user();
        $data = $this->fields($request);
        if ($me->isShopManager()) {
            $data['created_by'] = $me->id;
            $data['shop_id'] = $me->managedShopId();
        } else {
            $data['created_by'] = $me->id;
        }
        $product = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data, $stock, $me) {
            $product = Product::create($data);
            // প্রথম স্টক + কেনা দাম (দিলে) → স্টক ইন ও ক্রয় হিসাব
            if ($request->filled('initial_qty')) {
                $shopId = $me->isShopManager() ? $me->managedShopId() : ((int) $request->input('initial_shop_id') ?: null);
                if ($shopId && $me->isZonalManager() && ! in_array($shopId, \App\Support\Zone::shopIds($me->district_id), true)) {
                    $shopId = null; // জোনাল ম্যানেজার শুধু নিজের জেলার শপে স্টক দিতে পারে
                }
                // v6.1: "সব শপে" টিক দিলে প্রতিটা শপে একই পরিমাণ (সারা বাংলাদেশের প্রোডাক্ট সব জায়গায় কেনা যায়)
                $shopIds = $request->boolean('stock_all_shops') ? $this->stockShops()->pluck('id')->all() : array_filter([$shopId]);
                foreach ($shopIds as $sid) {
                    $stock->stockIn((int) $sid, $product->id, (int) $request->input('initial_qty'), 'নতুন প্রোডাক্ট: প্রথম স্টক', [
                        'unit_cost' => $request->input('cost_price'), 'supplier' => $request->input('supplier'), 'invoice_no' => $request->input('invoice_no'),
                    ]);
                }
            }

            return $product;
        });
        $this->syncImages($request, $product);
        $product->syncAreasFrom($request, $this->forcedDistrict()); // v5.0: সারা বাংলাদেশ / নির্দিষ্ট জেলা
        ActivityLogService::log('product.created', $product, [], $data);

        return redirect()->route('admin.products.index', ($me->isShopManager() || $me->isZonalManager()) ? ['mine' => 1] : [])->with('success', __('প্রোডাক্ট তৈরি হয়েছে।'));
    }

    public function edit(Product $product)
    {
        $this->guardManager($product);

        return view('admin.products.form', ['product' => $product->load('images'), 'categories' => Category::orderBy('name')->get(), 'shops' => $this->stockShops()] + $this->v5Data());
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->guardManager($product);
        $data = $this->fields($request);
        $old = $product->only(array_keys($data));
        $product->update($data);
        // v6.1: এডিট পেজ থেকে সব শপে একসাথে স্টক যোগ
        if ($request->filled('add_qty_all')) {
            foreach ($this->stockShops() as $sh) {
                app(\App\Services\StockService::class)->stockIn($sh->id, $product->id, (int) $request->input('add_qty_all'), 'সব শপে স্টক যোগ', ['unit_cost' => $product->cost_price]);
            }
        }
        $this->syncImages($request, $product);
        $product->syncAreasFrom($request, $this->forcedDistrict());
        ActivityLogService::log('product.updated', $product, $old, $data);

        return redirect()->route('admin.products.index', ($request->user()->isShopManager() || $request->user()->isZonalManager()) ? ['mine' => 1] : [])->with('success', __('প্রোডাক্ট আপডেট হয়েছে।'));
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete — পুরনো অর্ডারে নাম/দাম snapshot থাকে
        ActivityLogService::log('product.deleted', $product);

        return back()->with('success', __('প্রোডাক্ট ডিলিট হয়েছে।'));
    }

    /** শপ ম্যানেজার শুধু নিজের যোগ করা প্রোডাক্ট এডিট করতে পারে, আর শপ না থাকলে প্রোডাক্ট যোগ করতে পারে না */
    private function guardManager(?Product $product = null): void
    {
        $me = auth()->user();
        if ($me->isShopManager()) {
            abort_unless($me->managedShopId(), 403, __('আপনার কোনো শপ নেই। অ্যাডমিনকে শপ দিতে বলুন।'));
            abort_if($product && (int) $product->created_by !== $me->id, 403, __('শুধু নিজের যোগ করা প্রোডাক্ট এডিট করা যায়।'));
        }
        if ($me->isZonalManager()) {
            abort_unless($me->district_id, 403, __('আপনাকে কোনো জেলা দেওয়া হয়নি। অ্যাডমিনের সাথে যোগাযোগ করুন।'));
            abort_if($product && (int) $product->created_by !== $me->id, 403, __('শুধু নিজের যোগ করা প্রোডাক্ট এডিট করা যায়।'));
        }
    }

    /** জোনাল ম্যানেজার ও শপ ম্যানেজারের প্রোডাক্ট শুধু তার নিজের জেলায় বিক্রি হয় */
    private function forcedDistrict(): ?int
    {
        $me = auth()->user();
        if ($me->isZonalManager()) {
            return (int) $me->district_id;
        }
        if ($me->isShopManager()) {
            return \App\Support\Area::of($me)['district_id'];
        }

        return null;
    }

    /** v5.0 ফর্ম ডাটা: সাপ্লায়ার তালিকা, এলাকা লক */
    private function v5Data(): array
    {
        $me = auth()->user();
        $district = $this->forcedDistrict();

        return [
            'suppliers' => \App\Models\Supplier::where('status', 'active')->when($district, fn ($q) => $q->where(fn ($w) => $w->where('district_id', $district)->orWhereNull('district_id')))
                ->orderBy('business_name')->get(['id', 'business_name', 'district_id']),
            'lockDistrict' => $district ? \App\Models\District::find($district) : null,
        ];
    }

    private function stockShops()
    {
        $me = auth()->user();

        if ($me->isZonalManager()) {
            return \App\Models\Shop::whereIn('id', \App\Support\Zone::shopIds($me->district_id))->orderBy('name')->get(['id', 'name']);
        }

        return $me->isShopManager() ? \App\Models\Shop::whereKey($me->managedShopId())->get(['id', 'name']) : \App\Models\Shop::orderBy('name')->get(['id', 'name']);
    }

    private function fields(ProductRequest $request): array
    {
        $data = $request->safe()->except(['images', 'remove_images', 'image_order', 'initial_qty', 'initial_shop_id', 'supplier', 'invoice_no', 'stock_all_shops', 'add_qty_all', 'area_scope', 'area_districts', 'area_upazilas', 'area_shops', 'img_resize_old']);
        if ($request->has('supplier_id')) {
            $data['supplier_id'] = $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null;
            $data['supplier_price'] = $request->filled('supplier_price') ? $request->input('supplier_price') : null;
        }
        if (! $request->has('cost_price')) {
            unset($data['cost_price']); // ফর্মে না থাকলে আগের কেনা দাম যেমন আছে থাকবে
        } elseif ($data['cost_price'] === '' || $data['cost_price'] === null) {
            $data['cost_price'] = null;
        }
        $data['discount_percent'] = (float) ($data['discount_percent'] ?? 0);
        $data['audience'] = in_array($data['audience'] ?? 'all', Product::AUDIENCES, true) ? ($data['audience'] ?? 'all') : 'all';
        $data['customer_price'] = isset($data['customer_price']) && $data['customer_price'] !== '' && (float) $data['customer_price'] > 0 ? $data['customer_price'] : null;
        $data['shop_price'] = isset($data['shop_price']) && $data['shop_price'] !== '' && (float) $data['shop_price'] > 0 ? $data['shop_price'] : null;
        if ($data['audience'] === 'shop') {
            $data['customer_price'] = null; // শুধু দোকানদারের প্রোডাক্টে কাস্টমারের দাম লাগে না
        }
        if ($data['audience'] === 'customer') {
            $data['shop_price'] = null;
        }
        $data['min_order_qty'] = (int) ($data['min_order_qty'] ?? 1) ?: 1;
        $data['qty_step'] = (int) ($data['qty_step'] ?? 1) ?: 1;
        foreach (['delivery_days_cash', 'delivery_days_credit'] as $k) {
            $data[$k] = isset($data[$k]) && $data[$k] !== '' ? (int) $data[$k] : null; // ফাঁকা = সাধারণ সেটিং
        }

        return $data;
    }

    /**
     * ছবি: নতুনগুলো যোগ, টিক দেওয়াগুলো মুছে ফেলা, ক্রম ঠিক করা।
     * প্রথম ছবি products.image কলামেও থাকে (পুরনো কোড ও কার্ট/অর্ডার পেজের জন্য)।
     */
    private function syncImages(ProductRequest $request, Product $product): void
    {
        foreach ($product->images()->whereIn('id', (array) $request->input('remove_images', []))->get() as $img) {
            Storage::disk('public')->delete($img->path);
            $img->delete();
        }
        foreach ((array) $request->input('image_order', []) as $sort => $id) {
            $product->images()->whereKey((int) $id)->update(['sort' => (int) $sort]);
        }
        // v6.1: মাপ বদলালে চাইলে আগের ছবিগুলোও নতুন মাপে
        if ($request->boolean('img_resize_old') && $product->imgSize()) {
            foreach ($product->images()->get() as $img) {
                $disk = Storage::disk('public');
                if ($disk->exists($img->path)) {
                    $new = $this->storeImage($disk->path($img->path), $product);
                    $disk->delete($img->path);
                    $img->update(['path' => $new]);
                }
            }
        }
        $next = (int) $product->images()->max('sort') + 1;
        foreach ((array) $request->file('images', []) as $file) {
            $product->images()->create(['path' => $this->storeImage($file->getRealPath(), $product), 'sort' => $next++]);
        }
        $product->forceFill(['image' => $product->images()->value('path')])->save();
    }

    /** র‍্যান্ডম নাম + resize + webp compress; v6.1: প্রোডাক্টে W × H দেওয়া থাকলে ঠিক ওই মাপে (কেটে বা পুরো ছবি রেখে) */
    private function storeImage(string $source, ?Product $product = null): string
    {
        $path = 'products/' . Str::uuid() . '.webp';
        $image = Image::read($source)->orient();
        if ($size = $product?->imgSize()) {
            [$w, $h] = $size;
            $image = $product->img_fit === 'contain' ? $image->contain($w, $h, 'ffffff') : $image->cover($w, $h);
        } else {
            $max = max(600, min(2000, (int) \App\Models\Setting::get('product_img_max', 1000)));
            $image = $image->scaleDown(width: $max, height: $max);
        }
        Storage::disk('public')->put($path, (string) $image->toWebp(quality: 80));

        return $path;
    }
}
