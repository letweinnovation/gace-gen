<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required'],
            'password' => ['required'],
        ]);

        // Get credentials from .env (password not exposed in code)
        $systemEmail = env('SYSTEM_USER_EMAIL');
        $systemPassword = env('SYSTEM_USER_PASSWORD');

        // Validate against configured credentials
        if ($credentials['email'] === $systemEmail && $credentials['password'] === $systemPassword) {
            // Ensure the user exists in the local DB so Auth::login works
            $user = User::firstOrCreate(
                ['email' => $systemEmail],
                ['name' => 'Usuario', 'password' => Hash::make($systemPassword)]
            );

            Auth::login($user);

            $request->session()->regenerate();

            return redirect()->route('editor.index');
        }

        return back()->withErrors([
            'email' => 'Credenciais inválidas.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
