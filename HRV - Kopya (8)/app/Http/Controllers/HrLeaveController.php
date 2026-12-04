<?php

namespace App\Http\Controllers;

class HrLeaveController extends Controller
{
    public function index()
    {
        return view('definitions.hr-leaves');
    }
}
