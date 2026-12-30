<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ShiftClosure;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    private function query(Request $r): array
    {
        $from = $r->input('from', now()->subDays(7)->toDateString());
        $to = $r->input('to', now()->toDateString());
        $fromUtc = now()->parse($from)->startOfDay();
        $toUtc = now()->parse($to)->endOfDay();

        return [$from, $to, $fromUtc, $toUtc];
    }

    public function index(Request $r)
    {
        [$from, $to, $f, $t] = $this->query($r);
        $bills = Bill::where('status', 'paid')->whereBetween('paid_at', [$f, $t]);

        return view('admin.reports', [
            'from' => $from, 'to' => $to,
            'sales' => (int) $bills->sum('total_paise'), 'billCount' => $bills->count(),
            'byMethod' => Payment::where('status', 'confirmed')->whereBetween('created_at', [$f, $t])
                ->selectRaw('method, sum(amount_paise) as t')->groupBy('method')->pluck('t', 'method'),
            'items' => OrderLine::where('status', 'active')->whereBetween('created_at', [$f, $t])
                ->selectRaw('name, sum(qty) as q, sum(line_total_paise) as t')->groupBy('name')->orderByDesc('q')->take(50)->get(),
            'expenses' => Expense::whereBetween('spent_on', [$from, $to])->get(),
            'refunds' => Refund::whereBetween('created_at', [$f, $t])->get(),
            'closures' => ShiftClosure::whereBetween('created_at', [$f, $t])->get(),
            'dinein' => Order::where('channel', 'dinein')->whereBetween('created_at', [$f, $t])->count(),
            'takeaway' => Order::whereIn('channel', ['pickup', 'counter'])->whereBetween('created_at', [$f, $t])->count(),
        ]);
    }

    public function exportXlsx(Request $r)
    {
        [$from, $to, $f, $t] = $this->query($r);
        $ss = new Spreadsheet;
        $sh = $ss->getActiveSheet();
        $sh->fromArray(['Taste Mafiaa report', "$from to $to", 'Generated '.now()->setTimezone('Asia/Kolkata')->toDateTimeString()], null, 'A1');
        $rows = Bill::where('status', 'paid')->whereBetween('paid_at', [$f, $t])->get();
        $sh->fromArray(['Invoice', 'Paid at', 'Method(s)', 'Total (₹)'], null, 'A5');
        $i = 6;
        foreach ($rows as $b) {
            $sh->fromArray([$b->invoice_no, $b->paid_at->setTimezone('Asia/Kolkata')->toDateTimeString(),
                $b->confirmedPayments->pluck('method')->unique()->join('+'), $b->total_paise / 100], null, 'A'.$i++);
        }
        $sh->fromArray(['', '', 'Total', $rows->sum('total_paise') / 100], null, 'A'.$i);
        $tmp = tempnam(sys_get_temp_dir(), 'rep');
        (new Xlsx($ss))->save($tmp);

        return response()->download($tmp, "report-$from-$to.xlsx")->deleteFileAfterSend();
    }

    public function exportPdf(Request $r)
    {
        [$from, $to, $f, $t] = $this->query($r);
        $bills = Bill::where('status', 'paid')->whereBetween('paid_at', [$f, $t])->with('confirmedPayments')->get();
        $pdf = Pdf::loadView('admin.report-pdf', ['from' => $from, 'to' => $to, 'bills' => $bills]);

        return $pdf->download("report-$from-$to.pdf");
    }
}
