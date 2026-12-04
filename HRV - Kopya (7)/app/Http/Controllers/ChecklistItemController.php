<?php

namespace App\Http\Controllers;

class ChecklistItemController extends Controller
{
    public function index()
    {
        return view('definitions.checklist-items');
    }
}
