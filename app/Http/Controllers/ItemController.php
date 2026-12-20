<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class ItemController extends Controller
{
    public function index()
    {
        $items = Item::with(['category', 'images'])->latest()->get();

        return view('admin.items.index', compact('items'));
    }

    public function create()
    {
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.items.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|unique:items,kode_barang',
            'nama_barang' => 'required',
            'category_id' => 'required|exists:categories,id',
            'stok' => 'required|integer|min:0',
            'satuan' => 'required',
            'lokasi' => 'nullable|string',
            'deskripsi' => 'nullable|string',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        $category = Category::findOrFail($request->category_id);
        $validated['kategori'] = $category->nama_kategori;
        unset($validated['images']);

        $item = Item::create($validated);
        $this->storeImages($request, $item);
        $this->notifyAdminsIfLowStock($item);

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item)
    {
        $item->load('category');

        return view('admin.items.show', compact('item'));
    }

    public function edit(Item $item)
    {
        $item->load('images');
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.items.edit', compact('item', 'categories'));
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|unique:items,kode_barang,'.$item->id,
            'nama_barang' => 'required',
            'category_id' => 'required|exists:categories,id',
            'stok' => 'required|integer|min:0',
            'satuan' => 'required',
            'lokasi' => 'nullable|string',
            'deskripsi' => 'nullable|string',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,jpg,png,webp|max:2048',
            'remove_images' => 'nullable|array',
            'remove_images.*' => [
                'integer',
                'distinct',
                Rule::exists('item_images', 'id')->where('item_id', $item->id),
            ],
        ]);

        $imagesToRemove = $item->images()->whereIn('id', $validated['remove_images'] ?? [])->get();
        $newImages = $request->file('images', []);
        $remainingImageCount = $item->images()->count() - $imagesToRemove->count();

        if ($remainingImageCount + count($newImages) > 10) {
            return back()
                ->withErrors(['images' => 'Jumlah foto produk maksimal 10. Hapus foto lama atau kurangi foto baru.'])
                ->withInput();
        }

        $category = Category::findOrFail($request->category_id);
        $validated['kategori'] = $category->nama_kategori;
        unset($validated['images'], $validated['remove_images']);

        $item->update($validated);
        $this->storeImages($request, $item);

        foreach ($imagesToRemove as $image) {
            $image->delete();

            if (Storage::disk('public')->exists($image->path) && ! Storage::disk('public')->delete($image->path)) {
                throw new RuntimeException('Foto produk gagal dihapus.');
            }
        }

        $this->notifyAdminsIfLowStock($item);

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        $imagePaths = $item->images()->pluck('path');
        $item->delete();

        foreach ($imagePaths as $path) {
            if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Foto produk gagal dihapus.');
            }
        }

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    private function storeImages(Request $request, Item $item): void
    {
        foreach ($request->file('images', []) as $file) {
            $path = $file->store('items', 'public');

            if (! $path) {
                throw new RuntimeException('Foto produk gagal disimpan.');
            }

            $item->images()->create(['path' => $path]);
        }
    }

    private function notifyAdminsIfLowStock(Item $item): void
    {
        if ($item->stok > 5) {
            return;
        }

        $item->loadMissing('category');
        $admins = User::where('role', 'Admin')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LowStockNotification($item));
        }
    }
}
