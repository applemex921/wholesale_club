<?php

use App\Models\ShopkeeperProfile;
use Illuminate\Database\Migrations\Migration;

/** আগের দোকানদারদের NID hash বসানো (ডুপ্লিকেট NID চেক কাজ করার জন্য)। একই NID দুবার থাকলে দ্বিতীয়টা ফাঁকা থাকে। */
return new class extends Migration
{
    public function up(): void
    {
        $seen = [];
        ShopkeeperProfile::whereNull('nid_hash')->orderBy('id')->each(function ($p) use (&$seen) {
            try {
                $hash = ShopkeeperProfile::nidHash($p->nid_no);
            } catch (\Throwable) {
                return; // APP_KEY বদলালে পুরনো NID পড়া যায় না
            }
            if ($hash && ! isset($seen[$hash]) && ! ShopkeeperProfile::where('nid_hash', $hash)->exists()) {
                $seen[$hash] = true;
                $p->forceFill(['nid_hash' => $hash])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
    }
};
