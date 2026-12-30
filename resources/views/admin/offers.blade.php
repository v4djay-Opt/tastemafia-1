@extends('layouts.admin')
@section('title','Offers')
@section('content')
<div class="card" style="max-width:640px"><h3>Create offer</h3>
  <form method="post">@csrf
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <input class="f" name="name" placeholder="Offer name" style="max-width:200px" required>
      <select class="f" name="type" style="max-width:130px"><option value="percentage">% off</option><option value="fixed">₹ off</option><option value="combo">Combo ₹</option></select>
      <input class="f" name="value" type="number" step="0.01" placeholder="Value" style="max-width:100px" required>
      <input class="f" name="coupon_code" placeholder="CODE (optional)" style="max-width:140px">
      <select class="f" name="channel" style="max-width:120px"><option value="all">All</option><option value="dinein">Dine-in</option><option value="pickup">Pickup</option></select>
      <input class="f" name="min_basket" type="number" step="0.01" placeholder="Min basket ₹" style="max-width:130px" value="0">
      <input class="f" name="usage_cap" type="number" placeholder="Usage cap" style="max-width:110px">
      <input class="f" name="max_discount" type="number" step="0.01" placeholder="Max discount ₹" style="max-width:140px">
      <input class="f" name="starts_at" type="datetime-local"><input class="f" name="ends_at" type="datetime-local">
    </div><button class="btn btn-primary btn-sm" style="margin-top:10px">Create</button>
  </form></div>
<div class="card" style="margin-top:16px"><table class="tbl"><tr><th>Name</th><th>Type</th><th>Code</th><th>Channel</th><th>Used</th><th>Status</th><th></th></tr>
@foreach($offers as $o)
<tr><td>{{ $o->name }}</td><td>{{ $o->type==='percentage'?$o->value.'%':'₹'.number_format($o->value/100,0) }}</td><td>{{ $o->coupon_code ?? '—' }}</td><td>{{ $o->channel }}</td>
<td>{{ $o->used_count }}{{ $o->usage_cap?'/'.$o->usage_cap:'' }}</td>
<td><span class="status-pill {{ $o->is_active?'ready':'cancelled' }}">{{ $o->is_active?'active':'off' }}</span></td>
<td><form method="post" action="/admin/offers/{{ $o->id }}/toggle">@csrf<button class="add-btn">{{ $o->is_active?'Disable':'Enable' }}</button></form></td></tr>
@endforeach</table></div>
@endsection
