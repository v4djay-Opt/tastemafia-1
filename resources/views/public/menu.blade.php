@extends('layouts.public')
@section('title','Menu — Taste Mafiaa')
@section('content')
<section class="section"><div class="container">
  <h2>Our menu</h2><p class="sub">Everything on one catalogue — same prices as checkout.</p>
  <div class="g-search" style="max-width:420px;margin:0 0 22px"><input id="q" type="search" placeholder="Search menu" oninput="filterMenu(this.value)" aria-label="Search menu"></div>
  @foreach($categories as $c)
    <div id="{{ $c->slug }}" style="margin-bottom:34px">
      <h3 style="font-size:1.6rem;font-style:italic;text-transform:uppercase">{{ $c->name }}</h3>
      <div class="grid-cards" style="margin-top:14px">
        @foreach($c->products as $p)
        <article class="food-card menu-item" data-name="{{ strtolower($p->name) }}">
          @if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@endif
          @if($p->is_sold_out)<span class="sold-out">Sold out</span>@endif
          @foreach($p->badges ?? [] as $b)<span class="badge-tag">{{ ucfirst($b) }}</span>@endforeach
          <div class="body"><h3><span class="diet-dot {{ $p->diet !== 'veg' ? 'nonveg' : '' }}"></span>{{ $p->name }}</h3>
            @if($p->description)<p style="font-size:.85rem;color:var(--ink-soft);margin-top:4px">{{ Str::limit($p->description, 80) }}</p>@endif
            <div class="card-foot">
              <span class="price-badge">₹{{ number_format(($p->defaultVariant()?->price_paise ?? 0)/100, 0) }}</span>
              @if($p->isAvailable())<a href="/order" class="add-btn">ADD +</a>@endif
            </div></div>
        </article>
        @endforeach
      </div>
    </div>
  @endforeach
</div></section>
<script>function filterMenu(q){q=q.toLowerCase();document.querySelectorAll('.menu-item').forEach(el=>el.style.display=el.dataset.name.includes(q)?'':'none')}</script>
@endsection
