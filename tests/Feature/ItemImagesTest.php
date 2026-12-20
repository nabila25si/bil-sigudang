<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product_with_multiple_images_visible_in_the_guest_catalog(): void
    {
        Storage::fake('public');
        Notification::fake();
        $admin = User::factory()->create(['role' => 'Admin']);
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->get(route('items.create'))
            ->assertOk()
            ->assertSee('name="images[]"', false)
            ->assertSee('multiple');

        $this->actingAs($admin)
            ->post(route('items.store'), [
                'kode_barang' => 'BRG-FOTO-001',
                'nama_barang' => 'Produk Bergambar',
                'category_id' => $category->id,
                'stok' => 20,
                'satuan' => 'Pcs',
                'images' => [$this->fakeImage('one.png'), $this->fakeImage('two.png')],
            ])
            ->assertRedirect(route('items.index'));

        $item = Item::where('kode_barang', 'BRG-FOTO-001')->firstOrFail();
        $this->assertSame(2, $item->images()->count());
        $item->images->each(fn (ItemImage $image) => Storage::disk('public')->assertExists($image->path));

        $guestResponse = $this->get(route('guest'));
        $guestResponse->assertOk()->assertSee('Produk Bergambar');
        foreach ($item->images as $image) {
            $guestResponse->assertSee(Storage::disk('public')->url($image->path));
        }
    }

    public function test_admin_can_add_and_remove_product_images_when_editing(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $item = $this->createItemWithImages(2);
        $original = $item->images()->first();

        $this->actingAs($admin)
            ->get(route('items.edit', $item))
            ->assertOk()
            ->assertSee('Hapus foto')
            ->assertSee(Storage::disk('public')->url($original->path));

        $this->actingAs($admin)
            ->put(route('items.update', $item), [
                'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang,
                'category_id' => $item->category_id,
                'stok' => $item->stok,
                'satuan' => $item->satuan,
                'remove_images' => [$original->id],
                'images' => [$this->fakeImage('added.png')],
            ])
            ->assertRedirect(route('items.index'));

        $this->assertSame(2, $item->images()->count());
        $this->assertDatabaseMissing('item_images', ['id' => $original->id]);
        Storage::disk('public')->assertMissing($original->path);
    }

    public function test_product_image_count_cannot_exceed_ten(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $item = $this->createItemWithImages(10);

        $this->actingAs($admin)
            ->from(route('items.edit', $item))
            ->put(route('items.update', $item), [
                'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang,
                'category_id' => $item->category_id,
                'stok' => $item->stok,
                'satuan' => $item->satuan,
                'images' => [$this->fakeImage('extra.png')],
            ])
            ->assertRedirect(route('items.edit', $item))
            ->assertSessionHasErrors('images');

        $this->assertSame(10, $item->images()->count());
        $this->assertCount(10, Storage::disk('public')->allFiles('items'));
    }

    public function test_product_image_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $category = $this->createCategory();

        $this->actingAs($admin)
            ->from(route('items.create'))
            ->followingRedirects()
            ->post(route('items.store'), [
                'kode_barang' => 'BRG-FILE-001',
                'nama_barang' => 'Produk Invalid',
                'category_id' => $category->id,
                'stok' => 10,
                'satuan' => 'Pcs',
                'images' => [UploadedFile::fake()->create('document.txt', 10, 'text/plain')],
            ])
            ->assertOk()
            ->assertSee('The images.0 field must be an image.');

        $this->assertDatabaseMissing('items', ['kode_barang' => 'BRG-FILE-001']);
        $this->assertSame([], Storage::disk('public')->allFiles('items'));
    }

    public function test_deleting_a_product_also_removes_its_image_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $item = $this->createItemWithImages(2);
        $paths = $item->images->pluck('path');

        $this->actingAs($admin)
            ->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    private function createCategory(): Category
    {
        return Category::create([
            'nama_kategori' => 'Produk',
            'deskripsi' => 'Kategori untuk pengujian foto',
        ]);
    }

    private function createItemWithImages(int $imageCount): Item
    {
        $category = $this->createCategory();
        $item = Item::create([
            'kode_barang' => 'BRG-TEST-'.uniqid(),
            'nama_barang' => 'Produk Uji',
            'category_id' => $category->id,
            'kategori' => $category->nama_kategori,
            'stok' => 20,
            'satuan' => 'Pcs',
            'lokasi' => 'Rak A1',
        ]);

        foreach (range(1, $imageCount) as $index) {
            $path = $this->fakeImage("image-{$index}.png")->store('items', 'public');
            $item->images()->create(['path' => $path]);
        }

        return $item->load('images');
    }

    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/9ioAAAAASUVORK5CYII=')
        );
    }
}
