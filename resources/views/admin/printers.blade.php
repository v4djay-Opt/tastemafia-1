@extends('layouts.admin')
@section('title','Printers')
@section('content')
<div class="card" style="max-width:560px"><h3>Register printer</h3>
<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">@csrf
<input class="f" name="name" placeholder="Kitchen 80mm" style="max-width:160px" required>
<select class="f" name="kind" style="max-width:130px"><option value="kitchen">Kitchen</option><option value="receipt">Receipt</option></select>
<input class="f" name="destination" placeholder="USB/LAN id" style="max-width:150px">
<button class="btn btn-primary btn-sm">Add</button></form></div>
<div class="card" style="margin-top:16px"><h3>Printers</h3>
@foreach($printers as $p)<div class="tot-row"><span>{{ $p->name }} ({{ $p->kind }})</span><span>{{ $p->last_heartbeat_at?'♥ '.$p->last_heartbeat_at->diffForHumans():'no heartbeat' }}</span></div>@endforeach</div>
<div class="card" style="margin-top:16px"><h3>Print jobs</h3>
<table class="tbl"><tr><th>#</th><th>Kind</th><th>Ticket</th><th>Status</th><th>Reprint</th><th></th></tr>
@foreach($jobs as $j)<tr><td>{{ $j->id }}</td><td>{{ $j->kind }}</td><td>{{ $j->ticket?->kot_no ?? '—' }} {{ $j->ticket?->type }}</td>
<td><span class="status-pill {{ $j->status==='acknowledged'?'ready':($j->status==='queued'?'pending':'rejected') }}">{{ $j->status }}</span></td>
<td>{{ $j->reprint_of_id?'REPRINT of #'.$j->reprint_of_id:'' }}</td>
<td><form method="post" action="/admin/print-jobs/{{ $j->id }}/reprint" style="display:flex;gap:4px">@csrf
<input class="f" name="reason" placeholder="Reason" style="max-width:120px;padding:4px" required>
@if($j->status==='uncertain')<label style="font-size:.75rem"><input type="checkbox" name="confirmed_uncertain" value="1"> verified blank</label>@endif
<button class="add-btn">Reprint</button></form></td></tr>@endforeach</table></div>
@endsection
