@extends('layouts.admin')
@section('title','Reports')
@section('content')
<div class="card"><form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
<label class="lbl">From<input class="f" type="date" name="from" value="{{ $from }}"></label>
<label class="lbl">To<input class="f" type="date" name="to" value="{{ $to }}"></label>
<button class="btn btn-primary btn-sm">Apply</button>
@if(auth()->user()->isOwner())
<a class="btn btn-ghost btn-sm" href="/admin/reports/export.xlsx?from={{ $from }}&to={{ $to }}">XLSX</a>
<a class="btn btn-ghost btn-sm" href="/admin/reports/export.pdf?from={{ $from }}&to={{ $to }}">PDF</a>@endif
</form></div>
<div class="stat-grid" style="margin-top:16px">
  <div class="stat"><div class="v">₹{{ number_format($sales/100,0) }}</div><div class="l">Billed sales</div></div>
  <div class="stat"><div class="v">{{ $billCount }}</div><div class="l">Bills</div></div>
  <div class="stat"><div class="v">{{ $dinein }}</div><div class="l">Dine-in orders</div></div>
  <div class="stat"><div class="v">{{ $takeaway }}</div><div class="l">Takeaway</div></div>
  <div class="stat"><div class="v">₹{{ number_format($expenses->sum('amount_paise')/100,0) }}</div><div class="l">Expenses</div></div>
  <div class="stat"><div class="v">{{ $refunds->count() }}</div><div class="l">Refunds</div></div>
</div>
<div class="pos-grid" style="height:auto;grid-template-columns:1fr 1fr">
<div class="card"><h3>Collections by method</h3>
@foreach($byMethod as $m=>$t)<div class="tot-row"><span>{{ ucfirst($m) }}</span><b>₹{{ number_format($t/100,2) }}</b></div>@endforeach</div>
<div class="card"><h3>Top items</h3>
@foreach($items as $i)<div class="tot-row"><span>{{ $i->name }} × {{ $i->q }}</span><b>₹{{ number_format($i->t/100,0) }}</b></div>@endforeach</div>
</div>
<div class="card" style="margin-top:16px"><h3>Shift closures</h3>
<table class="tbl"><tr><th>When</th><th>Expected</th><th>Counted</th><th>Diff</th></tr>
@foreach($closures as $c)<tr><td>{{ $c->created_at->setTimezone('Asia/Kolkata')->format('d M H:i') }}</td><td>₹{{ number_format($c->expected_cash_paise/100,0) }}</td><td>₹{{ number_format($c->counted_cash_paise/100,0) }}</td><td>₹{{ number_format($c->discrepancy_paise/100,0) }}</td></tr>@endforeach</table></div>
@endsection
