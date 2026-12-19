<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ManagerRequest;
use App\Models\User;
use App\Services\ActivityLogService;

/** শপ ম্যানেজার ইউজার তৈরি/এডিট (শুধু অ্যাডমিন)। শপে অ্যাসাইন হয় শপ ফর্ম থেকে। */
class ManagerController extends AdminController
{
    public function index()
    {
        $managers = User::where('role', User::ROLE_SHOP_MANAGER)->with('managedShop')->orderBy('name')->paginate(25);

        return view('admin.managers.index', compact('managers'));
    }

    public function create()
    {
        return view('admin.managers.form', ['manager' => new User(['status' => 'active'])]);
    }

    public function store(ManagerRequest $request)
    {
        $data = $request->validated();
        $manager = User::create($data + ['role' => User::ROLE_SHOP_MANAGER, 'phone_verified_at' => now()]);
        ActivityLogService::log('manager.created', $manager, [], ['phone' => $manager->phone]);

        return redirect()->route('admin.managers.index')->with('success', __('শপ ম্যানেজার তৈরি হয়েছে। এখন শপ এডিট করে তাকে অ্যাসাইন করুন।'));
    }

    public function edit(User $manager)
    {
        abort_unless($manager->isShopManager(), 404);

        return view('admin.managers.form', compact('manager'));
    }

    public function update(ManagerRequest $request, User $manager)
    {
        abort_unless($manager->isShopManager(), 404);
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $old = $manager->only(['name', 'phone', 'email', 'status']);
        $manager->update($data);
        ActivityLogService::log('manager.updated', $manager, $old, collect($data)->except('password')->all());

        return redirect()->route('admin.managers.index')->with('success', __('ম্যানেজার আপডেট হয়েছে।'));
    }

    public function destroy(User $manager)
    {
        abort_unless($manager->isShopManager(), 404);
        $manager->managedShop?->update(['manager_user_id' => null]);
        $manager->update(['status' => 'blocked']);
        $manager->delete();
        ActivityLogService::log('manager.deleted', $manager);

        return back()->with('success', __('ম্যানেজার মুছে ফেলা হয়েছে।'));
    }
}
