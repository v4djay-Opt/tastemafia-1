<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\ShiftClosure;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index()
    {
        return view('admin.shifts', [
            'open' => Shift::where('status', 'open')->with('user')->latest()->first(),
            'closures' => ShiftClosure::with('shift.user', 'closedBy')->latest()->take(30)->get(),
            'expected' => ($s = Shift::where('status', 'open')->latest()->first()) ? app(ShiftService::class)->expectedCash($s) : null,
        ]);
    }

    public function open(Request $r)
    {
        $r->validate(['float' => 'required|numeric|min:0']);
        app(ShiftService::class)->open($r->user()->id, (int) round($r->float * 100));

        return back()->with('ok', 'Shift opened');
    }

    public function close(Request $r, Shift $shift)
    {
        $r->validate(['counted' => 'required|numeric|min:0', 'reason' => 'nullable|string|max:200']);
        app(ShiftService::class)->close($shift, (int) round($r->counted * 100), $r->reason, $r->user()->id);

        return back()->with('ok', 'Shift closed and locked');
    }
}
