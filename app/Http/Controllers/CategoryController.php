<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('categories')
            ->select('categories.id', 'categories.nama_kategori', 'categories.deskripsi', 'categories.created_at')
            ->selectRaw('COUNT(items.id) as total_items')
            ->leftJoin('items', 'items.category_id', '=', 'categories.id')
            ->groupBy('categories.id', 'categories.nama_kategori', 'categories.deskripsi', 'categories.created_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('categories.nama_kategori', 'like', "%{$search}%")
                    ->orWhere('categories.deskripsi', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('categories.nama_kategori', 'asc')->paginate(10)->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        DB::table('categories')->insert([
            'nama_kategori' => $validated['nama_kategori'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $category = DB::table('categories')->where('id', $id)->first();

        abort_if(! $category, 404);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        $category = DB::table('categories')->where('id', $id)->first();
        abort_if(! $category, 404);

        DB::table('categories')->where('id', $id)->update([
            'nama_kategori' => $validated['nama_kategori'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $category = DB::table('categories')->where('id', $id)->first();
        abort_if(! $category, 404);

        DB::table('categories')->where('id', $id)->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
