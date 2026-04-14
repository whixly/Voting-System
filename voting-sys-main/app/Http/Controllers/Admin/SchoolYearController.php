<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchoolYearModel;

class SchoolYearController extends Controller
{
   public function store(Request $request)
    {
        $request->validate([
            'school_year' => 'required|string',
            'school_semester' => 'required|string',
            
        ]);

        // Assuming you have a SchoolYear model
        \App\Models\SchoolYearModel::create([
            'school_year' => $request->input('school_year'),
            'semester' => $request->input('school_semester'),
            'is_active' => $request->input('is_active', true),
        ]);

        return redirect()->back()->with('success', 'School year added successfully.');
    }
}
