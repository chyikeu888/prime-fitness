<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\RenewalReminder;
use Illuminate\Http\Request;

class RenewalReminderController extends Controller
{
    public function index(Request $request)
    {
        $query = RenewalReminder::with('member')->orderByDesc('scheduled_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $reminders = $query->paginate(20)->withQueryString();
        return view('admin.reminders.index', compact('reminders'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id'    => 'required|exists:members,id',
            'scheduled_at' => 'required|date',
            'message'      => 'required|string',
        ]);

        RenewalReminder::create(array_merge($data, ['channel' => 'whatsapp', 'status' => 'scheduled']));
        return back()->with('success', 'Pengingat berhasil dijadwalkan.');
    }

    public function markSent(RenewalReminder $reminder)
    {
        $reminder->update(['status' => 'sent', 'sent_at' => now()]);
        return back()->with('success', 'Pengingat ditandai terkirim.');
    }

    public function destroy(RenewalReminder $reminder)
    {
        $reminder->delete();
        return back()->with('success', 'Pengingat dihapus.');
    }
}
