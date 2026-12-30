@extends('layouts.admin')
@section('title','Dashboard')
@section('content')
<div class="stat-grid">
  <div class="stat"><div class="v">₹{{ number_format($salesToday/100,0) }}</div><div class="l">Today's billed sales</div></div>
  @foreach($byMethod as $m=>$t)<div class="stat"><div class="v">₹{{ number_format($t/100,0) }}</div><div class="l">{{ ucfirst($m) }} collections</div></div>@endforeach
  <div class="stat"><div class="v">{{ $orderCount }}</div><div class="l">Orders today</div></div>
  <div class="stat"><div class="v">₹{{ number_format($avgBill/100,0) }}</div><div class="l">Avg bill</div></div>
  <div class="stat"><div class="v">{{ $occupied }}/{{ $tables->count() }}</div><div class="l">Tables occupied</div></div>
  <div class="stat"><div class="v">{{ $openBills }}</div><div class="l">Open balances</div></div>
  @if($printerIssues)<div class="stat" style="border-left:4px solid var(--scarlet)"><div class="v">{{ $printerIssues }}</div><div class="l">Printer issues</div></div>@endif
</div>
<div class="pos-grid" style="height:auto;grid-template-columns:1fr 1fr">
  <div class="card"><h3 style="margin-bottom:10px">Pending orders</h3>
    @forelse($pendingOrders as $o)
      <div class="queue-item pending"><b>{{ $o->reference }}</b> · {{ $o->channel }} @if($o->visit)· {{ $o->visit->table?->name }}@endif @if($o->pickup_name)· {{ $o->pickup_name }}@endif
        <span class="status-pill pending" style="float:right">{{ $o->created_at->diffForHumans(null,true) }}</span>
        <div style="font-size:.85rem;margin-top:4px">₹{{ number_format($o->total_paise/100,0) }}</div></div>
    @empty<p>No pending orders.</p>@endforelse
  </div>
  <div class="card"><h3 style="margin-bottom:10px">Service requests & bestsellers</h3>
    @foreach($openRequests as $s)<div class="queue-item"><b>{{ ucfirst($s->type) }}</b> — {{ $s->visit->table?->name }} <span class="status-pill open">{{ $s->status }}</span></div>@endforeach
    <h4 style="margin:14px 0 6px">Top items today</h4>
    @foreach($bestsellers as $b)<div class="tot-row"><span>{{ $b->name }}</span><b>{{ $b->q }}</b></div>@endforeach
  </div>
</div>
@endsection
