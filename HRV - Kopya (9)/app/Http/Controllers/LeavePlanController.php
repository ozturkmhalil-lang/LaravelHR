<?php

namespace App\Http\Controllers;

class LeavePlanController extends Controller
{
    public function periods()
    {
        return view('definitions.leave-plan-periods');
    }

    public function annualPlan()
    {
        return view('definitions.annual-leave-plan');
    }

    public function myPlan()
    {
        return view('employees.my-leave-plan');
    }
}
