@extends('layouts.admin')
@section('title','Shifts & closing')
@section('content')
<div class="card" style="max-width:560px">
@if($open)
  <h3>Open shift — {{ $open->user->name }}</h3>
  <p style="margin:8px 0">Opened {{ $open->opened_at->setTimezone('Asia/Kolkata')->format('d M, g:i A') }} · Float ₹{{ number_format($open->opening_float_paise/100,0) }}</p>
  <p><b>Expected cash in drawer: ₹{{ number_format($expected/100,2) }}</b></p>
  <form method="post" action="/admin/shifts/{{ $open->id }}/close" style="margin-top:12px">@csrf
    <label class="lbl">Counted cash (₹)</label><input class="f" name="counted" type="number" step="0.01" required>
    <label class="lbl">Discrepancy reason (if any)</label><input class="f" name="reason">
    <button class="btn btn-primary" style="margin-top:14px">Close shift</button>
  </form>
@else
  <h3>Open a shift</h3>
  <form method="post" style="display:flex;gap:10px;margin-top:10px">@csrf
    <input class="f" name="float" type="number" step="0.01" placeholder="Opening float ₹" required>
    <button class="btn btn-primary btn-sm">Open shift</button></form>
@endif
</div>
<div class="card" style="margin-top:16px"><h3>Past closures</h3>
<table class="tbl"><tr><th>Shift</th><th>Expected</th><th>Counted</th><th>Diff</th><th>Reason</th><th>By</th></tr>
@foreach($closures as $c)<tr><td>#{{ $c->shift_id }} {{ $c->created_at->format('d M') }}</td>
<td>₹{{ number_format($c->expected_cash_paise/100,2) }}</td><td>₹{{ number_format($c->counted_cash_paise/100,2) }}</td>
<td style="color:{{ $c->discrepancy_paise?'#a01118':'#137a2a' }}">₹{{ number_format($c->discrepancy_paise/100,2) }}</td>
<td>{{ $c->reason }}</td><td>{{ $c->closedBy->name }}</td></tr>@endforeach</table></div>
@endsection
