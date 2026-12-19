<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** ক্যাটাগরি CRUD (তৈরি/এডিট/ডিলিট শুধু অ্যাডমিন; ম্যানেজার শুধু তালিকা দেখে) */
class CategoryController extends AdminController
{
    public function index(Request $request)
    {
        $categories = Category::with('parent')->withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['status' => 'active']), 'parents' => Category::orderBy('name')->get()]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name']);
        $category = Category::create($data);
        ActivityLogService::log('category.created', $category, [], $data);

        return redirect()->route('admin.categories.index')->with('success', __('ক্যাটাগরি তৈরি হয়েছে।'));
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => Category::where('id', '!=', $category->id)->orderBy('name')->get()]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $category->id);
        $old = $category->only(array_keys($data));
        $category->update($data);
        ActivityLogService::log('category.updated', $category, $old, $data);

        return redirect()->route('admin.categories.index')->with('success', __('ক্যাটাগরি আপডেট হয়েছে।'));
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', __('এই ক্যাটাগরিতে প্রোডাক্ট আছে, আগে সেগুলো সরান।'));
        }
        $category->delete();
        ActivityLogService::log('category.deleted', $category);

        return back()->with('success', __('ক্যাটাগরি ডিলিট হয়েছে।'));
    }

    private function uniqueSlug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
