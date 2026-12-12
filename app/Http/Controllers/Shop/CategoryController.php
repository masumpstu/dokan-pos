<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('parent_id')->with(['children' => fn ($q) => $q->withCount('products')])->withCount('products')->orderBy('sort')->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('products.categories', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'parent_id' => 'nullable|integer', 'image' => 'nullable|image|max:2048']);
        if (! empty($data['parent_id'])) {
            abort_unless(Category::whereKey($data['parent_id'])->exists(), 404);
        }
        if ($request->hasFile('image')) {
            $data['image'] = store_upload($request->file('image'), 'categories');
        }
        $c = Category::create($data);

        return $request->expectsJson() ? response()->json($c) : back()->with('success', __('ক্যাটাগরি যোগ হয়েছে।'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $category->update($data);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('success', __('মুছে ফেলা হয়েছে।'));
    }

    public function storeUnit(Request $request)
    {
        Unit::create($request->validate(['name' => 'required|string|max:50']));

        return back()->with('success', __('একক যোগ হয়েছে।'));
    }

    public function destroyUnit(Unit $unit)
    {
        $unit->delete();

        return back();
    }
}
