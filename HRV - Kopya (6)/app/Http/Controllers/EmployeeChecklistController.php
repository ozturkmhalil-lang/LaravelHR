<?php

namespace App\Http\Controllers;

class EmployeeChecklistController extends Controller
{
    public function index()
    {
        return view('employees.employee-checklist');
    }
}
