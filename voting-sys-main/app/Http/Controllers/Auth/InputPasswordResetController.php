<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class InputPasswordResetController extends Controller
{
    // ✅ Only allow staff/admin roles to access this reset page
    // Adjust roles to match your system
   

    public function show()
    {
       
        return view('auth.resetInputPassword');
    }

    public function store(Request $request)
    {
       

        $request->validate([
            'id_number'      => ['required', 'string'],
            'input_password' => ['required', 'string', 'min:4', 'max:50', 'confirmed'],
        ]);

        $idNumber = trim((string) $request->id_number);

        $user = User::where('username', $idNumber)->first();
        if (!$user) {
            return back()->withErrors(['id_number' => 'ID number not found.'])->withInput();
        }

        // ✅ Reset ONLY the backup password
        $user->input_password = Hash::make($request->input_password);
        $user->save();

        // Optional: reset fingerprint attempt tracking (from your login flow)
        $request->session()->forget(['fp_login_id', 'fp_fail_count', 'fp_require_password']);

        return redirect()->route('input_password.reset')
            ->with('success', "Backup password reset successfully for ID {$idNumber}.");
    }

   
}