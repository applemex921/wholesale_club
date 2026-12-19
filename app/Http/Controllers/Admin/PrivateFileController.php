<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\ShopkeeperProfile;
use Illuminate\Support\Facades\Storage;

/**
 * storage/app/private এর ফাইল (দোকানদারের ছবি, NID ছবি, অর্ডারের ছবি/সিগনেচার)
 * শুধু অনুমতি থাকলে দেখায়। এই ফাইলগুলো public ফোল্ডারে নেই, তাই সরাসরি URL দিয়ে খোলা যায় না।
 */
class PrivateFileController extends AdminController
{
    public function show(string $type, int $id)
    {
        [$path, $shopId] = match ($type) {
            'photo', 'nid', 'shop-photo' => (function () use ($type, $id) {
                $p = ShopkeeperProfile::findOrFail($id);

                return [['photo' => $p->photo_path, 'nid' => $p->nid_photo_path, 'shop-photo' => $p->shop_photo_path][$type], $p->shop_id];
            })(),
            'order-photo', 'signature' => (function () use ($type, $id) {
                $o = Order::findOrFail($id);

                return [$type === 'order-photo' ? $o->photo_path : $o->signature_path, $o->shop_id];
            })(),
            default => abort(404),
        };

        $this->authorizeShop($shopId);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
