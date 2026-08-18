<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            $allowedRoles = ['admin', 'manager', 'cashier', 'kitchen', 'captain'];
            if (in_array(Auth::user()->role, $allowedRoles)) {
                if (Auth::user()->role === 'kitchen') {
                    return redirect()->route('admin.kitchen.index');
                }
                return redirect()->route('admin.dashboard');
            }
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $allowedRoles = ['admin', 'manager', 'cashier', 'kitchen', 'captain'];
            if (in_array(Auth::user()->role, $allowedRoles)) {
                if (Auth::user()->role === 'kitchen') {
                    return redirect()->intended(route('admin.kitchen.index'));
                }
                return redirect()->intended(route('admin.dashboard'));
            }

            Auth::logout();
            return back()->withErrors([
                'email' => __('Unauthorized access. Staff only.'),
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => __('The provided credentials do not match our records.'),
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
