<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('articles')->orderBy('position')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['position' => Category::max('position') + 1])]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request, new Category()));
        return redirect()->route('admin.categories.index')->with('status', 'Rubrique créée.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));
        return redirect()->route('admin.categories.index')->with('status', 'Rubrique enregistrée.');
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return back()->with('status', 'Rubrique supprimée (ses analyses restent, sans rubrique).');
    }

    private function validated(Request $request, Category $c): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['nullable', 'regex:/^[a-z0-9-]+$/', 'max:80', Rule::unique('categories', 'slug')->ignore($c->id)],
            'description' => 'nullable|string|max:500',
            'seo_title' => 'nullable|string|max:90',
            'seo_description' => 'nullable|string|max:320',
            'position' => 'nullable|integer|min:0',
        ], [], ['name' => 'nom']);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['position'] = $data['position'] ?? 0;
        return $data;
    }
}
