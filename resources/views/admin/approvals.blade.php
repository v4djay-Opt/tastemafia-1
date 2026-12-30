@extends('layouts.admin')
@section('title','Approvals')
@section('content')
<div class="card" style="max-width:560px"><h3>Request approval (cashier)</h3>
<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">@csrf
<select class="f" name="action" style="max-width:220px"><option value="cancel_items">Cancel accepted items</option><option value="refund">Refund</option><option value="override_limit">Override limit</option><option value="reopen_shift">Reopen closed shift</option></select>
<input class="f" name="reason" placeholder="Reason" required>
<button class="btn btn-primary btn-sm">Request</button></form></div>
<div class="card" style="margin-top:16px"><table class="tbl"><tr><th>Action</th><th>By</th><th>Reason</th><th>Status</th><th></th></tr>
@foreach($requests as $a)<tr><td>{{ $a->action }}</td><td>{{ $a->user->name }}</td><td>{{ $a->reason }}</td><td><span class="status-pill {{ $a->status==='approved'?'ready':($a->status==='rejected'?'rejected':'pending') }}">{{ $a->status }}</span></td>
<td>@if($a->status==='pending' && auth()->user()->isOwner())
<form method="post" action="/admin/approvals/{{ $a->id }}/decide" style="display:inline-flex;gap:4px">@csrf
<button name="approve" value="1" class="add-btn">Approve</button><button name="approve" value="0" class="btn btn-ghost btn-sm">Reject</button></form>@endif</td></tr>@endforeach</table>
{{ $requests->links() }}</div>
@endsection
