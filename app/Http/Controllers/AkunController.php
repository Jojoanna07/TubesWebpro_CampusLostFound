<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Akun Saya": ubah nama dan nomor HP (kontak yang dipakai admin saat serah terima). */
class AkunController extends Controller
{
    public function edit(Request $request): View
    {
        return view('akun.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);

        $request->user()->update($data);

        return back()->with('status', 'Akun diperbarui.');
    }
}
