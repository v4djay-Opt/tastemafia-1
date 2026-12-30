@extends('layouts.admin')
@section('title','Expenses')
@section('content')
<div class="card" style="max-width:560px"><h3>Record expense</h3>
  <form method="post">@csrf
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px">
      <input class="f" name="category" placeholder="Category" style="max-width:150px" required>
      <input class="f" name="amount" type="number" step="0.01" placeholder="₹" style="max-width:100px" required>
      <input class="f" name="spent_on" type="date" value="{{ today()->toDateString() }}" required>
      <select class="f" name="mode" style="max-width:110px"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option></select>
      <input class="f" name="note" placeholder="Note" style="flex:1">
      <button class="btn btn-primary btn-sm">Save</button>
    </div></form></div>
<div class="card" style="margin-top:16px"><table class="tbl"><tr><th>Date</th><th>Category</th><th>Mode</th><th>Note</th><th class="r">Amount</th></tr>
@foreach($expenses as $e)<tr><td>{{ $e->spent_on }}</td><td>{{ $e->category }}</td><td>{{ $e->mode }}</td><td>{{ $e->note }}</td><td style="text-align:right">₹{{ number_format($e->amount_paise/100,2) }}</td></tr>@endforeach
</table>{{ $expenses->links() }}</div>
@endsection
