<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    // GET /profile -> data user yang login beserta profile, orders, dan comments
    public function show(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $user = User::with(['profile', 'orders', 'comments'])->find(Auth::user()->id);

        return $this->respond([
            'message' => 'Profil pengguna',
            'data' => $user->toArray(),
        ], 200, $format);
    }

    // PUT /profile -> membuat profile jika belum ada, atau memperbaruinya
    public function update(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (!$this->isJsonContent($request)) {
            return response('Unsupported Media Type', 415);
        }

        if (
            $error = $this->validationFailed($request, [
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:255',
                'bio' => 'nullable|string|max:500',
            ], $format)
        ) {
            return $error;
        }

        $profile = Profile::updateOrCreate(
            ['user_id' => Auth::user()->id],
            $request->only(['phone', 'address', 'bio'])
        );

        return $this->respond([
            'message' => 'Profil berhasil disimpan',
            'data' => $profile->fresh()->toArray(),
        ], $profile->wasRecentlyCreated ? 201 : 200, $format);
    }
}