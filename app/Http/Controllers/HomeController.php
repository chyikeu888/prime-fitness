<?php

namespace App\Http\Controllers;

use App\Models\MembershipPlan;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $plans = MembershipPlan::active()->orderBy('duration_months')->get();
        return view('landing', compact('plans'));
    }
}
