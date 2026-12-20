<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();
        $oldPicture = $user->profile_picture;
        $path = $request->file('profile_picture')->store('profile_pictures', 'public');

        if (! $path) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $user->profile_picture = $path;
        $user->save();

        if ($oldPicture && Storage::disk('public')->exists($oldPicture)) {
            if (! Storage::disk('public')->delete($oldPicture)) {
                throw new RuntimeException('Foto profil lama gagal dihapus.');
            }
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        $oldPicture = $user->profile_picture;

        if ($oldPicture) {
            $user->profile_picture = null;
            $user->save();

            if (Storage::disk('public')->exists($oldPicture)) {
                if (! Storage::disk('public')->delete($oldPicture)) {
                    throw new RuntimeException('Foto profil gagal dihapus.');
                }
            }
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Foto profil berhasil dihapus.');
    }
}
