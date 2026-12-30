<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\PrintJob;
use App\Models\ServiceRequest;
use App\Models\Shift;

class DashboardController extends Controller
{
    public function index()
    {
        $tz = config('app.business_timezone', 'Asia/Kolkata');
        $today = now()->setTimezone($tz)->startOfDay();
        $orders = Order::where('created_at', '>=', $today->setTimezone('UTC'));
        $paidBills = Bill::where('status', 'paid')->where('paid_at', '>=', $today->setTimezone('UTC'));

        return view('admin.dashboard', [
            'salesToday' => (int) $paidBills->sum('total_paise'),
            'byMethod' => Payment::where('status', 'confirmed')->where('created_at', '>=', $today->setTimezone('UTC'))
                ->selectRaw('method, sum(amount_paise) as total')->groupBy('method')->pluck('total', 'method'),
            'openBills' => Bill::where('status', 'open')->where('due_paise', '>', 0)->count(),
            'orderCount' => (clone $orders)->count(),
            'avgBill' => (int) $paidBills->avg('total_paise'),
            'occupied' => DiningTable::whereHas('activeVisit')->count(),
            'tables' => DiningTable::with('activeVisit.bill')->orderBy('name')->get(),
            'pendingOrders' => Order::where('status', 'pending')->latest()->take(20)->get(),
            'openRequests' => ServiceRequest::where('status', 'open')->with('visit.table')->latest()->take(20)->get(),
            'recent' => Order::latest()->take(15)->get(),
            'shift' => Shift::where('status', 'open')->latest()->first(),
            'printerIssues' => PrintJob::whereIn('status', ['failed', 'uncertain'])->count(),
            'bestsellers' => OrderLine::where('status', 'active')
                ->where('created_at', '>=', $today->setTimezone('UTC'))
                ->selectRaw('name, sum(qty) as q')->groupBy('name')->orderByDesc('q')->take(5)->get(),
        ]);
    }
}
