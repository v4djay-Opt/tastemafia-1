<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\AuditEvent;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Permission;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MiscController extends Controller
{
    public function customers()
    {
        return view('admin.customers', [
            'customers' => Customer::withCount([])->latest()->paginate(30),
            'feedback' => Feedback::latest()->take(30)->get(),
        ]);
    }

    public function staff()
    {
        return view('admin.staff', ['staff' => User::orderBy('name')->get(), 'permissions' => Permission::all()]);
    }

    public function storeStaff(Request $r)
    {
        $data = $r->validate(['name' => 'required|max:60', 'email' => 'required|email|unique:users', 'password' => 'required|min:8', 'role' => 'required|in:owner,cashier', 'pin' => 'nullable|digits_between:4,6']);
        User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => $data['role'], 'pin_hash' => $data['pin'] ?? null ? Hash::make($data['pin'] ?? '') : null]);

        return back()->with('ok', 'Staff added');
    }

    public function toggleStaff(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Cannot deactivate yourself');
        $user->update(['is_active' => ! $user->is_active]);
        AuditEvent::record('staff.'.($user->is_active ? 'activated' : 'deactivated'), $user);

        return back()->with('ok', 'Updated');
    }

    public function approvals()
    {
        return view('admin.approvals', ['requests' => ApprovalRequest::with('user')->latest()->paginate(30)]);
    }

    public function requestApproval(Request $r)
    {
        $r->validate(['action' => 'required|max:80', 'payload' => 'array', 'reason' => 'required|max:200']);
        ApprovalRequest::create(['user_id' => $r->user()->id, 'action' => $r->action, 'payload' => $r->payload ?? [], 'reason' => $r->reason]);

        return back()->with('ok', 'Approval requested');
    }

    public function decideApproval(ApprovalRequest $approval, Request $r)
    {
        abort_unless($r->user()->isOwner(), 403);
        $approval->update(['status' => $r->boolean('approve') ? 'approved' : 'rejected', 'decided_by' => $r->user()->id, 'decided_at' => now()]);
        AuditEvent::record('approval.'.$approval->status, $approval);

        return back()->with('ok', 'Decision recorded');
    }

    public function printers()
    {
        return view('admin.printers', [
            'printers' => Printer::all(),
            'jobs' => PrintJob::with('ticket', 'printer')->latest()->take(50)->get(),
        ]);
    }

    public function storePrinter(Request $r)
    {
        $r->validate(['name' => 'required|max:60', 'kind' => 'required|in:kitchen,receipt', 'destination' => 'nullable|max:120']);
        Printer::create($r->only('name', 'kind', 'destination'));

        return back()->with('ok', 'Printer registered');
    }

    public function reprint(PrintJob $job, Request $r)
    {
        $r->validate(['reason' => 'required|max:160', 'confirmed_uncertain' => 'boolean']);
        app(TicketService::class)->reprint($job, $r->reason, $r->boolean('confirmed_uncertain'));

        return back()->with('ok', 'Reprint queued — labelled REPRINT');
    }
}
