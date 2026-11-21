<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use Illuminate\Http\Request;

class MembershipPlanController extends Controller
{
    public function index()
    {
        $plans = MembershipPlan::withCount('members')->orderBy('duration_months')->get();
        return view('admin.plans.index', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'duration_months' => 'required|integer|min:1',
            'student_price'   => 'required|integer|min:0',
            'general_price'   => 'required|integer|min:0',
            'is_active'       => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        MembershipPlan::create($data);
        return back()->with('success', 'Paket berhasil ditambahkan.');
    }

    public function update(Request $request, MembershipPlan $plan)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'duration_months' => 'required|integer|min:1',
            'student_price'   => 'required|integer|min:0',
            'general_price'   => 'required|integer|min:0',
            'is_active'       => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $plan->update($data);
        return back()->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroy(MembershipPlan $plan)
    {
        if ($plan->members()->exists()) {
            return back()->with('error', 'Paket tidak dapat dihapus karena masih digunakan member.');
        }
        $plan->delete();
        return back()->with('success', 'Paket berhasil dihapus.');
    }
}
