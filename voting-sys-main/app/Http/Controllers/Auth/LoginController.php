<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
     public function login(Request $request)
    {
        // Validate input
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Attempt login
        if (Auth::attempt($request->only('username', 'password'), $request->remember)) {
            // Get authenticated user
            $user = Auth::user();

            // Get user role (assuming 'role' column exists)
            $role = $user->role ?? null;

           
            if ($role === 'student') {
                return redirect()->route('user.dashboard');
            } else {
                return redirect()->route('admin.dashboard');
            }
        }

        // If failed
        return back()->withErrors([
            'username' => 'Invalid credentials.',
        ])->withInput($request->only('username', 'remember'));
    }

    // Logout
    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }
}
