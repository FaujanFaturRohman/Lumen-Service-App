<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfilesController extends Controller
{
    // POST /profiles -> menambah atau mengupdate profile (form-data, boleh dengan image)
    public function store(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (
            $error = $this->validationFailed($request, [
                'first_name' => 'required|string|min:2|max:100',
                'last_name' => 'required|string|min:2|max:100',
                'summary' => 'required|string|min:10',
                'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            ], $format)
        ) {
            return $error;
        }

        $userId = Auth::user()->id;

        // kalau profile milik user ini sudah ada -> update, kalau belum -> create
        $profile = Profile::firstOrNew(['user_id' => $userId]);
        $profile->first_name = $request->input('first_name');
        $profile->last_name = $request->input('last_name');
        $profile->summary = $request->input('summary');

        // jika ada image yang diupload
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            // nama image: {user_id}_{first_name}_{last_name} (tanpa ekstensi)
            $name = $userId . '_' . $request->input('first_name') . '_' . $request->input('last_name');
            $imageName = preg_replace('/[^A-Za-z0-9_]/', '', str_replace(' ', '_', $name));

            // hapus image sebelumnya
            if ($profile->image) {
                $old = storage_path('uploads/image_profile') . '/' . basename($profile->image);
                if (is_file($old)) {
                    unlink($old);
                }
            }

            $file->move(storage_path('uploads/image_profile'), $imageName);
            $profile->image = $imageName;
        }

        $profile->save();

        return $this->respond([
            'message' => 'Profil berhasil disimpan',
            'data' => $this->withImageUrl($profile),
        ], $profile->wasRecentlyCreated ? 201 : 200, $format);
    }

    // Tambahkan image_url pada data profile
    private function withImageUrl($profile)
    {
        $data = $profile->toArray();
        $data['image_url'] = $profile->image ? url('/profile/image/' . $profile->image) : null;

        return $data;
    }

    // GET /profile/{userId} -> menampilkan profile (tanpa login)
    public function show(Request $request, $userId)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $profile = Profile::where('user_id', $userId)->first();
        if (!$profile) {
            return $this->notFound('Profil user', $userId, $format);
        }

        return $this->respond([
            'message' => 'Detail profil',
            'data' => $this->withImageUrl($profile),
        ], 200, $format);
    }

    // GET /profile/image/{imageName} -> menampilkan image profile (tanpa login)
    public function image($imageName)
    {
        $path = storage_path('uploads/image_profile') . '/' . basename($imageName);

        if (is_file($path)) {
            return response(file_get_contents($path), 200)
                ->header('Content-Type', mime_content_type($path));
        }

        return response()->json(['message' => 'Image not found'], 404);
    }
}