@extends('layouts.admin')
@section('title','Catalogue')
@section('content')
<div class="pos-grid" style="height:auto;grid-template-columns:1fr 2fr">
<div>
  <div class="card"><h3>Categories</h3>
    <form method="post" action="/admin/categories" style="display:flex;gap:8px;margin:10px 0">@csrf
      <input class="f" name="name" placeholder="New category" required><button class="btn btn-primary btn-sm">Add</button></form>
    @foreach($categories as $c)
      <div class="tot-row"><span>{{ $c->name }} ({{ $c->products_count }}) @if($c->paused_at)<span class="status-pill rejected">paused</span>@endif</span>
        <form method="post" action="/admin/categories/{{ $c->id }}/pause">@csrf<button class="add-btn">{{ $c->paused_at?'Resume':'Pause' }}</button></form></div>
    @endforeach
  </div>
  <div class="card" style="margin-top:14px"><h3>Modifier groups</h3>
    <form method="post" action="/admin/modifier-groups" style="display:flex;gap:6px;margin:10px 0;flex-wrap:wrap">@csrf
      <input class="f" name="name" placeholder="Extras" style="max-width:120px" required>
      <input class="f" name="min_select" type="number" value="0" style="max-width:60px" title="min">
      <input class="f" name="max_select" type="number" value="1" style="max-width:60px" title="max">
      <button class="btn btn-primary btn-sm">Add</button></form>
    @foreach($modifierGroups as $g)
      <div style="margin-bottom:10px"><b>{{ $g->name }}</b> <small>({{ $g->min_select }}–{{ $g->max_select }})</small>
        @foreach($g->modifiers as $m)<div class="tot-row"><span>{{ $m->name }}</span><b>+₹{{ number_format($m->price_paise/100,0) }}</b></div>@endforeach
        <form method="post" action="/admin/modifier-groups/{{ $g->id }}/options" style="display:flex;gap:6px">@csrf
          <input class="f" name="name" placeholder="Option" style="max-width:110px;padding:6px" required>
          <input class="f" name="price" type="number" step="0.01" placeholder="₹" style="max-width:70px;padding:6px" required>
          <button class="add-btn">+</button></form></div>
    @endforeach
  </div>
</div>
<div>
  <div class="card"><h3>Add product</h3>
    <form method="post" action="/admin/products" enctype="multipart/form-data">@csrf
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <select class="f" name="category_id" style="max-width:150px">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <input class="f" name="name" placeholder="Dish name" style="flex:1" required>
        <select class="f" name="diet" style="max-width:110px"><option value="veg">Veg</option><option value="nonveg">Non-veg</option><option value="egg">Egg</option></select>
      </div>
      <textarea class="f" name="description" placeholder="Description" style="margin-top:8px"></textarea>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;align-items:center">
        <input class="f" name="variants[0][name]" placeholder="Variant (e.g. Regular)" style="max-width:150px" required>
        <input class="f" name="variants[0][price]" type="number" step="0.01" placeholder="₹ Price" style="max-width:100px" required>
        <input class="f" type="file" name="image" accept="image/*" style="max-width:200px">
        @foreach(['bestseller','recommended','spicy','special'] as $b)<label style="font-size:.85rem"><input type="checkbox" name="badges[]" value="{{ $b }}"> {{ ucfirst($b) }}</label>@endforeach
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:10px">Add product</button>
    </form>
  </div>
  <div class="card" style="margin-top:14px"><h3>Products</h3>
    <table class="tbl"><tr><th>Dish</th><th>Category</th><th>Price</th><th>Badges</th><th></th></tr>
    @foreach($products as $p)
      <tr><td><span class="diet-dot {{ $p->diet!=='veg'?'nonveg':'' }}"></span>{{ $p->name }}</td>
        <td>{{ $p->category->name }}</td>
        <td>{{ $p->variants->map(fn($v)=>$v->name.' ₹'.number_format($v->price_paise/100,0))->join(', ') }}</td>
        <td>@foreach($p->badges??[] as $b)<span class="badge-tag" style="position:static">{{ $b }}</span>@endforeach</td>
        <td><form method="post" action="/admin/products/{{ $p->id }}/soldout">@csrf<button class="add-btn">{{ $p->is_sold_out?'Restock':'Sold out' }}</button></form>
          <form method="post" action="/admin/products/{{ $p->id }}/attach-group" style="display:inline-flex;gap:4px;margin-top:4px">@csrf
            <select name="group_id" class="f" style="padding:4px;font-size:.8rem">@foreach($modifierGroups as $g)<option value="{{ $g->id }}">+{{ $g->name }}</option>@endforeach</select><button class="add-btn">＋</button></form>
        </td></tr>
    @endforeach</table>
  </div>
</div>
@endsection
