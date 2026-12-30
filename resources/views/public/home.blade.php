@extends('layouts.public')
@section('title', $page?->meta_title ?? 'Taste Mafiaa — Big flavour. No apologies.')
@section('meta', $page?->meta_description ?? 'Bold burgers, pizzas, momos and shakes.')
@section('content')
@php $hero = $sections->firstWhere('key','hero'); $heroDish = $bestsellers->first(); @endphp
<section class="hero" id="hero">
  <div class="hero-inner">
    <h1 id="hero-title">{{ $hero?->content['headline'] ?? 'Crunch Boss.' }}</h1>
    <p>{{ $hero?->content['sub'] ?? 'Signature crispy fried chicken, molten cheddar, house mafia sauce.' }}</p>
    <div style="display:flex;gap:14px;flex-wrap:wrap">
      <a href="/menu" class="btn btn-ghost" style="border-color:#fff;color:#fff">Explore menu</a>
      <a href="/order" class="pill-btn" id="hero-cta">Order now →</a>
    </div>
  </div>
  @if($heroDish?->imageUrl())<img class="hero-img" id="hero-img" src="{{ $heroDish->imageUrl() }}" alt="{{ $heroDish->name }}" fetchpriority="high">@endif
  <div class="hero-checker"></div>
</section>

<section class="section"><div class="container">
  <h2>Our menu</h2><p class="sub">Pick a lane.</p>
  <div class="chip-row">
    <span class="chip active">All</span>
    @foreach($categories as $c)<a class="chip" href="/menu#{{ $c->slug }}">{{ $c->name }}</a>@endforeach
  </div>
</div></section>

@if($bestsellers->count())
<section class="section" style="padding-top:0"><div class="container">
  <h2>Bestsellers</h2><p class="sub">The usual suspects.</p>
  <div class="grid-cards">
    @foreach($bestsellers as $p)
    <article class="food-card reveal">
      @if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@endif
      <span class="badge-tag">Bestseller</span>
      <div class="body"><h3><span class="diet-dot {{ $p->diet !== 'veg' ? 'nonveg' : '' }}"></span>{{ $p->name }}</h3>
        <div class="card-foot"><span class="price-badge">₹{{ number_format(($p->defaultVariant()?->price_paise ?? 0)/100, 0) }}</span>
        <a href="/order" class="add-btn">ADD +</a></div></div>
    </article>
    @endforeach
  </div>
</div></section>
@endif

@if($specials->count())
<section class="section" style="padding-top:0"><div class="container">
  <h2>Today's specials</h2>
  <div class="grid-cards">
    @foreach($specials as $p)
    <article class="food-card reveal">
      @if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@endif
      <span class="badge-tag" style="background:var(--mustard);color:var(--charcoal)">Special</span>
      <div class="body"><h3>{{ $p->name }}</h3>
        <div class="card-foot"><span class="price-badge">₹{{ number_format(($p->defaultVariant()?->price_paise ?? 0)/100, 0) }}</span>
        <a href="/order" class="add-btn">ADD +</a></div></div>
    </article>
    @endforeach
  </div>
</div></section>
@endif

@foreach($sections->whereNotIn('key',['hero']) as $s)
<section class="section" style="padding-top:0"><div class="container">
  @if($s->title)<h2>{{ $s->title }}</h2>@endif
  @if($s->type === 'story' || $s->type === 'content')<p style="max-width:640px">{{ $s->content['body'] ?? '' }}</p>@endif
  @if($s->type === 'cta' && ($s->content['url'] ?? null))<a class="btn btn-primary" href="{{ $s->content['url'] }}" style="margin-top:14px">{{ $s->content['label'] ?? 'Order now' }}</a>@endif
</div></section>
@endforeach

@if($reviews->count())
<section class="section" style="padding-top:0"><div class="container">
  <h2>What people say</h2>
  <div class="grid-cards">
    @foreach($reviews as $rev)
    <div class="card reveal"><div style="color:var(--mustard);font-size:1.2rem">@for($i=0;$i<$rev->rating;$i++)★@endfor</div>
      <p style="margin:8px 0;font-size:.95rem">{{ $rev->comment }}</p></div>
    @endforeach
  </div>
</div></section>
@endif

@if($brand['map_embed'])
<section class="section" style="padding-top:0"><div class="container">
  <h2>Find us</h2><div class="card" style="padding:0;overflow:hidden">{!! $brand['map_embed'] !!}</div>
</div></section>
@endif
@endsection
@push('scripts')
<script>
if (window.gsap && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
  gsap.from('#hero-title',{y:40,opacity:0,duration:.7,ease:'power3.out'});
  gsap.from('#hero-cta',{scale:.8,opacity:0,duration:.5,delay:.4,ease:'back.out(1.7)'});
  gsap.from('#hero-img',{x:60,opacity:0,duration:.9,delay:.2,ease:'power2.out'});
  const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){gsap.from(e.target,{y:26,opacity:0,duration:.5,ease:'power2.out'});io.unobserve(e.target)}}),{threshold:.12});
  document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
}
</script>
@endpush
