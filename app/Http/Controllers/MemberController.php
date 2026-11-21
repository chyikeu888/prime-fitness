<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function dashboard()
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        return view('member.dashboard', compact('member'));
    }
}
