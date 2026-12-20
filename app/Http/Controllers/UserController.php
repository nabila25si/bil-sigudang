<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\WelcomeUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::all();

        return view('admin.user.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.user.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:Admin,Staff',
            'password' => 'required|min:8|confirmed',
            'password_confirmation' => 'required',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $validated;
        $data['password'] = Hash::make($request->password);
        unset($data['profile_picture']);

        if ($request->hasFile('profile_picture')) {
            $path = $request->file('profile_picture')->store('profile_pictures', 'public');

            if (! $path) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }

            $data['profile_picture'] = $path;
        }

        $user = User::create($data);

        $user->notify(new WelcomeUser);

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = User::findOrFail($id);

        return view('admin.user.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);

        return view('admin.user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $rules = [
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'role' => 'required|in:Admin,Staff',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_profile_picture' => 'nullable|boolean',
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'required|min:8|confirmed';
            $rules['password_confirmation'] = 'required';
        }

        $validated = $request->validate($rules);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];
        $oldPicture = $user->profile_picture;

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('profile_picture')) {
            $path = $request->file('profile_picture')->store('profile_pictures', 'public');

            if (! $path) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }

            $data['profile_picture'] = $path;
        } elseif ($request->boolean('remove_profile_picture')) {
            $data['profile_picture'] = null;
        }

        $user->update($data);

        if ($oldPicture && $oldPicture !== $user->profile_picture && Storage::disk('public')->exists($oldPicture)) {
            if (! Storage::disk('public')->delete($oldPicture)) {
                throw new RuntimeException('Foto profil lama gagal dihapus.');
            }
        }

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $picture = $user->profile_picture;
        $user->delete();

        if ($picture && Storage::disk('public')->exists($picture) && ! Storage::disk('public')->delete($picture)) {
            throw new RuntimeException('Foto profil gagal dihapus.');
        }

        return redirect()
            ->route('user.index')
            ->with('success', 'User berhasil dihapus.');
    }
}
