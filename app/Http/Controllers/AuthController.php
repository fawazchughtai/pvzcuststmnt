<?php

// namespace App\Http\Controllers;

// use Illuminate\Http\Request;

// class AuthController extends Controller
// {
//     //
// }

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // Dev-only login page (later replaced by Scriptcase menu / POST)
    public function devLogin()
    {
        return view('auth.dev-login');
    }

    // This endpoint is the final interface Scriptcase will POST to later (no querystrings)
    public function validateLogin(Request $request)
    {
        $login = trim((string) $request->input('login', ''));
        $pswd  = (string) $request->input('pswd', '');

        if ($login === '' || $pswd === '') {
            return back()->withErrors(['Invalid login or password.']);
        }

        // Plain-text check as you confirmed
        $user = DB::connection('cha_sqlsrv')
            ->table('sec_users')
            ->select(['login', 'name', 'email', 'active'])
            ->where('login', $login)
            ->where('pswd', $pswd)
            ->first();

        if (!$user) {
            return back()->withErrors(['Invalid login or password.']);
        }

        // If you want to enforce active flag later, we can add it here.
        // For now we keep it permissive.

        $request->session()->put('addon_user', [
            'login' => $user->login,
            'name'  => $user->name,
            'email' => $user->email,
        ]);

        return redirect()->route('index');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('addon_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.dev-login');
    }
}

