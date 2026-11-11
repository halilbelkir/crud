<?php

namespace crudPackage\Http\Controllers;

use crudPackage\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user     = $request->user()->loadMissing('roleGroup');
        $coverage = Permissions::coverage($user->roleGroup);

        return view('crudPackage::profile.index', compact('user', 'coverage'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate(
        [
            'name'             => ['required', 'string', 'max:255'],
            'current_password' => ['nullable', 'required_with:password,password_confirmation', 'string'],
            'password'         => ['nullable', 'required_with:current_password,password_confirmation', 'string', 'min:8', 'confirmed'],
        ],
        [],
        [
            'name'                  => 'Ad & Soyad',
            'current_password'      => 'Mevcut şifre',
            'password'              => 'Yeni şifre',
            'password_confirmation' => 'Yeni şifre (tekrar)',
        ]);

        $changing = filled($data['password'] ?? null);

        if ($changing && ! Hash::check((string) $data['current_password'], $user->password))
        {
            throw ValidationException::withMessages(
            [
                'current_password' => 'Mevcut şifreniz hatalı.',
            ]);
        }

        $user->forceFill(['name' => $data['name']] + ($changing ? ['password' => Hash::make($data['password'])] : []))->save();

        return back()->with('status', $changing ? 'Profil bilgileriniz ve şifreniz güncellendi.' : 'Profil bilgileriniz güncellendi.');
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate(
        [
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ],
        [],
        [
            'current_password' => 'Mevcut şifre',
            'password'         => 'Yeni şifre',
        ]);

        if (! Hash::check($request->string('current_password')->toString(), $user->password))
        {
            throw ValidationException::withMessages(
            [
                'current_password' => 'Mevcut şifreniz hatalı.',
            ]);
        }

        $user->forceFill(['password' => Hash::make($request->string('password')->toString())])->save();

        return back()->with('status', 'Şifreniz değiştirildi.');
    }
}
