@extends('layouts.admin')
@section('title','Tables')
@section('content')
<div class="card" style="margin-bottom:18px"><h3>Add table</h3>
  <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px">@csrf
    <input class="f" name="name" placeholder="Table 07" style="max-width:140px" required>
    <input class="f" name="seats" type="number" placeholder="Seats" style="max-width:90px" value="4">
    <input class="f" name="zone" placeholder="Zone" style="max-width:120px">
    <button class="btn btn-primary btn-sm">Add</button>
  </form></div>
<div class="grid-cards" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))">
@foreach($tables as $t)
<div class="card">
  <div style="display:flex;justify-content:space-between"><h3>{{ $t->name }}</h3><span class="status-pill {{ $t->state()==='available'?'ready':'pending' }}">{{ str_replace('_',' ',$t->state()) }}</span></div>
  <p style="font-size:.82rem;color:var(--ink-soft)">{{ $t->seats }} seats · {{ $t->zone }}</p>
  @if($v=$t->activeVisit)
    <p style="font-size:.85rem;margin:6px 0">Visit code <b>{{ $v->code }}</b> · opened {{ $v->opened_at->diffForHumans() }} · bill ₹{{ number_format(($v->bill?->total_paise ?? 0)/100,0) }} (due ₹{{ number_format(($v->bill?->due_paise ?? 0)/100,0) }})</p>
    @foreach($v->devices->where('approved',false)->where('revoked_at',null) as $d)
      <form method="post" action="/admin/devices/{{ $d->id }}/approve">@csrf<button class="add-btn">Approve device</button></form>
    @endforeach
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
      <form method="post" action="/admin/visits/{{ $v->id }}/transfer" style="display:flex;gap:4px">@csrf
        <select name="table_id" class="f" style="width:110px;padding:6px">@foreach($tables->where('id','!=',$t->id)->whereNull('activeVisit') as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select>
        <button class="btn btn-ghost btn-sm">Move</button></form>
      <form method="post" action="/admin/visits/{{ $v->id }}/close" onsubmit="return confirm('Close visit? Bill must be settled.')">@csrf<button class="btn btn-primary btn-sm">Close visit</button></form>
    </div>
  @else
    <form method="post" action="/admin/tables/{{ $t->id }}/open" style="margin-top:8px">@csrf<button class="btn btn-yellow btn-sm">Open visit</button></form>
  @endif
  <div style="display:flex;gap:8px;margin-top:10px">
    <a class="btn btn-ghost btn-sm" href="/admin/tables/{{ $t->id }}/qr.png">Download QR</a>
    <form method="post" action="/admin/tables/{{ $t->id }}/rotate" onsubmit="return confirm('Rotate QR? Old link stops working.')">@csrf<button class="btn btn-ghost btn-sm">Rotate</button></form>
  </div>
</div>
@endforeach
</div>
@endsection
