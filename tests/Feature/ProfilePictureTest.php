<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePictureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user_with_a_profile_picture(): void
    {
        Storage::fake('public');
        Notification::fake();
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->post(route('user.store'), [
                'name' => 'Staff Foto',
                'email' => 'staff-foto@sigudang.test',
                'role' => 'Staff',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'profile_picture' => $this->fakeImage('staff.png'),
            ])
            ->assertRedirect(route('user.index'));

        $user = User::where('email', 'staff-foto@sigudang.test')->firstOrFail();
        $this->assertNotNull($user->profile_picture);
        Storage::disk('public')->assertExists($user->profile_picture);
    }

    public function test_admin_can_upload_and_replace_a_picture_from_user_management(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($admin)
            ->get(route('user.edit', $user))
            ->assertOk()
            ->assertSee('Foto Profil');

        $this->actingAs($admin)
            ->put(route('user.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'profile_picture' => $this->fakeImage('first.png'),
            ])
            ->assertRedirect(route('user.index'));

        $firstPicture = $user->fresh()->profile_picture;
        $this->assertNotNull($firstPicture);
        Storage::disk('public')->assertExists($firstPicture);

        $this->actingAs($admin)
            ->put(route('user.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'profile_picture' => $this->fakeImage('second.png'),
            ])
            ->assertRedirect(route('user.index'));

        $secondPicture = $user->fresh()->profile_picture;
        $this->assertNotSame($firstPicture, $secondPicture);
        Storage::disk('public')->assertMissing($firstPicture);
        Storage::disk('public')->assertExists($secondPicture);

        $this->actingAs($admin)
            ->get(route('user.index'))
            ->assertSee(Storage::disk('public')->url($secondPicture));
    }

    public function test_admin_can_remove_a_user_picture_from_user_management(): void
    {
        Storage::fake('public');
        $picture = $this->fakeImage('avatar.png')->store('profile_pictures', 'public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create([
            'role' => 'Staff',
            'profile_picture' => $picture,
        ]);

        $this->actingAs($admin)
            ->put(route('user.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'remove_profile_picture' => '1',
            ])
            ->assertRedirect(route('user.index'));

        $this->assertNull($user->fresh()->profile_picture);
        Storage::disk('public')->assertMissing($picture);
    }

    public function test_users_can_update_and_delete_their_own_profile_picture(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'profile_picture' => $this->fakeImage('avatar.png'),
            ])
            ->assertRedirect(route('profile.edit'));

        $picture = $user->fresh()->profile_picture;
        $this->assertNotNull($picture);
        Storage::disk('public')->assertExists($picture);

        $this->actingAs($user)
            ->delete(route('profile.destroy'))
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->profile_picture);
        Storage::disk('public')->assertMissing($picture);
    }

    public function test_user_management_rejects_non_image_profile_pictures(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($admin)
            ->from(route('user.edit', $user))
            ->put(route('user.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'profile_picture' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('user.edit', $user))
            ->assertSessionHasErrors('profile_picture');

        $this->assertNull($user->fresh()->profile_picture);
        $this->assertSame([], Storage::disk('public')->allFiles('profile_pictures'));
    }

    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/9ioAAAAASUVORK5CYII=')
        );
    }
}
