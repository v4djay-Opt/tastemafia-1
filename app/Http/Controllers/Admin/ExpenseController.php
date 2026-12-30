<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index()
    {
        return view('admin.expenses', ['expenses' => Expense::latest('spent_on')->latest()->paginate(30)]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'category' => 'required|max:60', 'amount' => 'required|numeric|min:0.01',
            'spent_on' => 'required|date', 'mode' => 'required|in:cash,upi,card', 'note' => 'nullable|max:200',
        ]);
        $data['amount_paise'] = (int) round($data['amount'] * 100);
        app(ShiftService::class)->recordExpense($data, $r->user()->id);

        return back()->with('ok', 'Expense recorded');
    }
}
