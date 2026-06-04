<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class ProfileController extends Controller
{
    public function index()
    {
        $tenant = Tenant::where('email', Auth::user()->email)->firstOrFail();
        return view('frontend.profile.index', compact('tenant'));
    }

    public function update(Request $request)
    {
        $tenant = Tenant::where('email', Auth::user()->email)->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $tenant->name = $validated['name'];
        $tenant->phone = $validated['phone'];
        $tenant->address = $validated['address'] ?? null;
        $tenant->save();

        $user = Auth::user();
        $user->name = $validated['name'];
        $user->save();

        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePhoto(Request $request)
    {
        $tenant = Tenant::where('email', Auth::user()->email)->firstOrFail();

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        File::ensureDirectoryExists(public_path('uploads/profile'));

        if (!empty($tenant->photo)) {
            $oldFile = basename($tenant->photo);
            $oldPaths = [
                public_path($tenant->photo),
                public_path('uploads/profile/' . $oldFile),
                public_path('profile_photos/' . $oldFile),
                public_path('storage/' . $tenant->photo),
                storage_path('app/public/' . $tenant->photo),
            ];

            foreach ($oldPaths as $path) {
                if (File::exists($path) && File::isFile($path)) {
                    File::delete($path);
                }
            }
        }

        $file = $request->file('photo');
        $filename = 'profile_' . $tenant->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/profile'), $filename);

        $tenant->photo = 'uploads/profile/' . $filename;
        $tenant->save();

        return redirect()->route('profile')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function photo(Request $request)
    {
        return $this->updatePhoto($request);
    }

    public function uploadPhoto(Request $request)
    {
        return $this->updatePhoto($request);
    }
}