@extends('layouts.admin')
@section('title','Customers')
@section('content')
<div class="card"><h3>Customers</h3>
<table class="tbl"><tr><th>Name</th><th>Phone</th><th>Marketing consent</th></tr>
@foreach($customers as $c)<tr><td>{{ $c->name }}</td><td>{{ $c->phone }}</td><td>{{ $c->consent_marketing?'Yes':'No' }}</td></tr>@endforeach
</table>{{ $customers->links() }}</div>
<div class="card" style="margin-top:16px"><h3>Recent feedback</h3>
@foreach($feedback as $f)<div class="tot-row"><span>{{ str_repeat('★',$f->rating) }} {{ $f->comment }}</span><small>{{ $f->created_at->diffForHumans() }}</small></div>@endforeach</div>
@endsection
