<?php

namespace App\Http\Controllers\Admin;

use App\Models\CardGateway;
use App\Services\ActivityLogService;
use App\Support\BdBanks;
use App\Support\PublicImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * ব্যাংক কার্ড গেটওয়ে (শুধু সুপার অ্যাডমিন) — যত খুশি ব্যাংক।
 * ব্যাংক মার্চেন্ট অ্যাকাউন্ট খুললে যে Gateway URL + Merchant ID + API Password দেয়, সেগুলো এখানে বসালেই
 * চেকআউটে "কার্ড (ব্যাংকের নাম)" অপশন চলে আসে। তালিকা দেখায় সেটআপ → পেমেন্ট গেটওয়ে পেজে।
 */
class CardGatewayController extends AdminController
{
    public function create()
    {
        return view('admin.card-gateways.form', ['g' => new CardGateway(['provider' => 'mpgs', 'api_version' => 72, 'operation' => 'PURCHASE', 'is_active' => true, 'sort' => 0, 'base_url' => BdBanks::MPGS_TEST_URL])]);
    }

    public function store(Request $request)
    {
        $g = CardGateway::create($this->validated($request));
        ActivityLogService::log('card_gateway.created', $g, [], ['bank' => $g->bank_name]);

        return redirect()->route('admin.integrations.edit', 'payments')->with('success', __('কার্ড গেটওয়ে যোগ হয়েছে। এখন “সংযোগ পরীক্ষা” চাপুন।'));
    }

    public function edit(CardGateway $cardGateway)
    {
        return view('admin.card-gateways.form', ['g' => $cardGateway]);
    }

    public function update(Request $request, CardGateway $cardGateway)
    {
        $cardGateway->update($this->validated($request, $cardGateway));
        ActivityLogService::log('card_gateway.updated', $cardGateway, [], ['bank' => $cardGateway->bank_name]);

        return redirect()->route('admin.integrations.edit', 'payments')->with('success', __('কার্ড গেটওয়ে আপডেট হয়েছে।'));
    }

    public function destroy(CardGateway $cardGateway)
    {
        if (\App\Models\Payment::where('card_gateway_id', $cardGateway->id)->exists()) {
            $cardGateway->update(['is_active' => false]);

            return back()->with('success', __('এই গেটওয়েতে পেমেন্ট হয়েছে, তাই ডিলিট না করে বন্ধ করা হলো।'));
        }
        PublicImage::delete($cardGateway->logo_path);
        $cardGateway->delete();
        ActivityLogService::log('card_gateway.deleted', null, [], ['bank' => $cardGateway->bank_name]);

        return back()->with('success', __('কার্ড গেটওয়ে মুছে ফেলা হয়েছে।'));
    }

    /** সংযোগ পরীক্ষা: ১ টাকার একটা চেকআউট সেশন বানিয়ে দেখা (কোনো টাকা কাটে না, সেশন নিজে থেকে বাতিল হয়) */
    public function test(CardGateway $cardGateway)
    {
        try {
            $res = Http::timeout(20)->acceptJson()->withBasicAuth('merchant.' . $cardGateway->merchant_id, (string) $cardGateway->api_password)
                ->post($cardGateway->apiBase() . '/session', [
                    'apiOperation' => 'INITIATE_CHECKOUT',
                    'interaction' => ['operation' => $cardGateway->operation, 'returnUrl' => url('/'), 'merchant' => ['name' => 'Test']],
                    'order' => ['id' => 'TEST' . now()->timestamp, 'amount' => '1.00', 'currency' => 'BDT', 'description' => 'connection test'],
                ]);
            $ok = $res->json('result') === 'SUCCESS' && $res->json('session.id');
            $msg = $ok ? __('ব্যাংক গেটওয়ে সংযোগ সফল।') : __('সংযোগ ব্যর্থ:') . ' ' . ($res->json('error.explanation') ?? $res->json('error.cause') ?? $res->status());
        } catch (\Illuminate\Http\Client\ConnectionException) {
            [$ok, $msg] = [false, __('ব্যাংকের গেটওয়ে URL এ পৌঁছানো যায়নি। URL ঠিক আছে কিনা দেখুন।')];
        }

        return back()->with($ok ? 'success' : 'error', $msg);
    }

    private function validated(Request $request, ?CardGateway $g = null): array
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:120'],
            'display_name' => ['nullable', 'string', 'max:120'],
            'base_url' => ['required', 'url', 'max:200', 'regex:#^https://#'],
            'merchant_id' => ['required', 'string', 'max:100'],
            'api_password' => [$g ? 'nullable' : 'required', 'string', 'max:300'],
            'api_version' => ['required', 'integer', 'min:50', 'max:120'],
            'operation' => ['required', 'in:PURCHASE,PAY'],
            'merchant_name' => ['nullable', 'string', 'max:40'],
            'logo' => ['nullable', 'image', 'max:1024'],
            'sort' => ['nullable', 'integer'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'fee_fixed' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'max_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000', 'gte:min_amount'],
        ], ['base_url.regex' => __('গেটওয়ে URL https:// দিয়ে শুরু হতে হবে।')]);
        if ($g && ($data['api_password'] ?? '') === '') {
            unset($data['api_password']); // ফাঁকা = আগের পাসওয়ার্ড থাকবে
        }
        if ($request->hasFile('logo')) {
            PublicImage::delete($g?->logo_path);
            $data['logo_path'] = PublicImage::store($request->file('logo'), 'banks', 256);
        }
        unset($data['logo']);
        $data['provider'] = 'mpgs';
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['fee_percent'] = (float) ($data['fee_percent'] ?? 0);
        $data['fee_fixed'] = (float) ($data['fee_fixed'] ?? 0);

        return $data;
    }
}
