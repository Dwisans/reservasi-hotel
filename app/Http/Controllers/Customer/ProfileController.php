<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProfileUpdateRequest;
use App\Http\Requests\Customer\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profil tamu: ubah nama/email/telepon & ganti password (route #26–#28).
 * Password di-hash otomatis oleh cast `hashed` pada model User.
 */
class ProfileController extends Controller
{
    /** GET /my/profile */
    public function edit(Request $request): View
    {
        return view('landing.customer.profile', [
            'user' => $request->user(),
        ]);
    }

    /** PUT /my/profile */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /** PUT /my/profile/password */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated()['password'],
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
