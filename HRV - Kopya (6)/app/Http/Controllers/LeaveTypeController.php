<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    public function index()
    {
        return view('definitions.leave-types');
    }
}
