<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

   public function register(Request $request)
{
    // Validate basic fields first
    $validatedData = $request->validate([
        'name' => 'required|string|max:255',
        'id_number' => 'required|numeric|unique:users',
        'email' => 'required|string|email|max:255|unique:users',
        'password' => 'required|string|min:8|confirmed',
    ]);

    // Check in second database if student exists
    $studentSystemId = DB::connection('mysql_second')
        ->table('student')
        ->where('username', $validatedData['id_number'])
        ->value('student_id');

     User::create([
        'name' => $validatedData['name'],
        'id_number' => $validatedData['id_number'],
        'email' => $validatedData['email'],
        'password' => Hash::make($validatedData['password']),
    ]);

    if (!$studentSystemId) {
        return back()->withErrors(['id_number' => 'ID Number does not exist in the student records.'])->withInput();
    }



    return redirect()->route('login')->with('success', 'Registration successful. Please log in.');
}
}
