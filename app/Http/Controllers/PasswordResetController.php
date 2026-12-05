<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordResetController extends Controller
{
    public function forgotForm()
    {
        return view('auth.forgot-password');
    }

    // Langkah 1: verifikasi username + nama lengkap
    public function verify(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'name'     => 'required',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || strcasecmp(trim($user->name), trim($request->name)) !== 0) {
            return back()->withInput()
                ->with('error', 'Username dan nama lengkap tidak cocok.');
        }

        session([
            'reset_user_id' => $user->id,
            'reset_expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('password.reset.form');
    }

    // Langkah 2: form password baru
    public function resetForm()
    {
        if (!$this->sessionValid()) {
            return redirect()->route('password.forgot')
                ->with('error', 'Sesi verifikasi habis, silakan ulangi.');
        }

        return view('auth.reset-password');
    }

    public function reset(Request $request)
    {
        if (!$this->sessionValid()) {
            return redirect()->route('password.forgot')
                ->with('error', 'Sesi verifikasi habis, silakan ulangi.');
        }

        $request->validate([
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::findOrFail(session('reset_user_id'));
        $user->update(['password' => Hash::make($request->password)]);

        session()->forget(['reset_user_id', 'reset_expires']);

        return redirect('/login')->with('success', 'Password berhasil diubah, silakan login.');
    }

    private function sessionValid(): bool
    {
        return session()->has('reset_user_id')
            && session('reset_expires', 0) >= now()->timestamp;
    }
}