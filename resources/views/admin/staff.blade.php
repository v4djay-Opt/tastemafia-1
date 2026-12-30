@extends('layouts.admin')
@section('title','Staff')
@section('content')
<div class="card" style="max-width:560px"><h3>Add staff</h3>
<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">@csrf
<input class="f" name="name" placeholder="Name" style="max-width:140px" required>
<input class="f" name="email" type="email" placeholder="Email" style="max-width:200px" required>
<input class="f" name="password" type="password" placeholder="Password (8+)" style="max-width:150px" required>
<select class="f" name="role" style="max-width:110px"><option value="cashier">Cashier</option><option value="owner">Owner</option></select>
<input class="f" name="pin" placeholder="PIN" style="max-width:80px">
<button class="btn btn-primary btn-sm">Add</button></form></div>
<div class="card" style="margin-top:16px"><table class="tbl"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr>
@foreach($staff as $s)<tr><td>{{ $s->name }}</td><td>{{ $s->email }}</td><td>{{ $s->role }}</td>
<td>{{ $s->is_active?'Active':'Disabled' }}</td>
<td><form method="post" action="/admin/staff/{{ $s->id }}/toggle">@csrf<button class="add-btn">{{ $s->is_active?'Disable':'Enable' }}</button></form></td></tr>@endforeach</table></div>
@endsection
