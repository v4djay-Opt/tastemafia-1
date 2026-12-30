@extends('layouts.public')
@section('title', ($page?->meta_title ?? ucfirst($slug)).' — Taste Mafiaa')
@section('content')
<section class="section"><div class="container">
  <h2>{{ $page?->title ?? ucfirst(str_replace('-',' ',$slug)) }}</h2>
  @forelse($sections as $s)
    <div class="card" style="margin-bottom:18px">
      @if($s->title)<h3 style="margin-bottom:8px">{{ $s->title }}</h3>@endif
      <p>{{ $s->content['body'] ?? '' }}</p>
      @if($s->content['image'] ?? null)<img src="{{ asset('storage/'.$s->content['image']) }}" alt="{{ $s->title }}" style="margin-top:12px;border-radius:12px">@endif
    </div>
  @empty
    @if($slug==='offers')
      @forelse($offers as $o)
        <div class="card" style="margin-bottom:14px"><h3>{{ $o->name }}</h3>
          <p>{{ $o->type==='percentage' ? $o->value.'% off' : '₹'.number_format($o->value/100,0).' off' }}
          @if($o->coupon_code) — use code <b>{{ $o->coupon_code }}</b>@endif</p>
          @if($o->ends_at)<p style="font-size:.85rem;color:var(--ink-soft)">Until {{ $o->ends_at->format('d M Y') }}</p>@endif
        </div>
      @empty<p>No offers right now — check back soon.</p>@endforelse
    @elseif($slug==='contact')
      <div class="card"><p><b>Address:</b> {{ $brand['address'] }}</p><p><b>Phone:</b> {{ $brand['phone'] }}</p>
      @if($brand['whatsapp'])<p><a class="btn btn-yellow btn-sm" href="https://wa.me/{{ preg_replace('/\D/','',$brand['whatsapp']) }}" rel="noopener">WhatsApp us</a></p>@endif</div>
      @if($brand['map_embed'])<div class="card" style="padding:0;overflow:hidden;margin-top:16px">{!! $brand['map_embed'] !!}</div>@endif
    @else
      <p>Content coming soon.</p>
    @endif
  @endforelse
</div></section>
@endsection
