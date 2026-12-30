<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\DiningTable;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Models\VisitDevice;
use App\Services\VisitService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TableManager extends Controller
{
    public function __construct(private VisitService $visits) {}

    public function index()
    {
        return view('admin.tables', ['tables' => DiningTable::with('activeVisit')->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $r->validate(['name' => 'required|string|max:40', 'seats' => 'integer|min:1|max:40', 'zone' => 'nullable|string|max:40']);
        $t = DiningTable::create($r->only('name', 'seats', 'zone') + ['qr_token' => Str::random(32), 'qr_token_hash' => '']);
        $t->qr_token_hash = hash('sha256', $t->qr_token);
        $t->save();
        AuditEvent::record('table.created', $t);

        return back()->with('ok', 'Table added');
    }

    public function openVisit(DiningTable $table, Request $r)
    {
        $visit = $this->visits->openVisit($table, $r->user()->id);

        return back()->with('ok', "Visit opened — code {$visit->code}");
    }

    public function closeVisit(Visit $visit, Request $r)
    {
        $this->visits->close($visit, $r->user()->id);

        return back()->with('ok', 'Visit closed, guest access revoked');
    }

    public function approveDevice(VisitDevice $device, Request $r)
    {
        $device->update(['approved' => true, 'approved_by' => $r->user()->id]);
        AuditEvent::record('visit.device_approved', $device->visit);

        return back()->with('ok', 'Device approved');
    }

    public function rotateQr(DiningTable $table)
    {
        DiningTable::rotateToken($table);
        AuditEvent::record('table.qr_rotated', $table);

        return back()->with('ok', 'QR rotated — old link revoked. Print the new QR.');
    }

    public function transfer(Visit $visit, Request $r)
    {
        $r->validate(['table_id' => 'required|exists:dining_tables,id']);
        $this->visits->transfer($visit, DiningTable::findOrFail($r->table_id), $r->user()->id);

        return back()->with('ok', 'Table transferred');
    }

    public function merge(Visit $visit, Request $r)
    {
        $r->validate(['into' => 'required|exists:visits,id']);
        $this->visits->merge($visit, Visit::where('status', 'active')->findOrFail($r->into), $r->user()->id);

        return back()->with('ok', 'Tables merged');
    }

    public function ackRequest(ServiceRequest $sr)
    {
        $sr->update(['status' => 'ack', 'acknowledged_at' => now()]);

        return back()->with('ok', 'Acknowledged');
    }

    public function resolveRequest(ServiceRequest $sr)
    {
        $sr->update(['status' => 'resolved', 'resolved_at' => now()]);

        return back()->with('ok', 'Resolved');
    }

    public function qrPng(DiningTable $table)
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300"><rect width="300" height="300" fill="#fff"/><text x="150" y="140" text-anchor="middle" font-size="14">Scan to order</text><text x="150" y="165" text-anchor="middle" font-size="18" font-weight="bold">'.$table->name.'</text><text x="150" y="190" text-anchor="middle" font-size="10" fill="#555">'.e($table->qrUrl()).'</text></svg>';
        $png = \QrCode::format('png')->size(300)->generate($table->qrUrl());

        return response($png, 200, ['Content-Type' => 'image/png', 'Content-Disposition' => 'attachment; filename="qr-'.strtolower($table->name).'.png"']);
    }
}
