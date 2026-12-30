<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title', 'Taste Mafiaa')</title>
<meta name="description" content="@yield('meta', 'Taste Mafiaa — bold burgers, pizzas, momos and shakes. Dine in or order pickup.')">
<link rel="canonical" href="{{ url()->current() }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,600;1,700;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css','resources/js/app.js'])
<script type="application/ld+json">@verbatim{"@context":"https://schema.org","@type":"Restaurant","name":"Taste Mafiaa","servesCuisine":["Fast Food","North Indian","Pizza"],"priceRange":"₹"@endverbatim,"telephone":"{{ $brand['phone'] ?? '' }}","address":{"@type":"PostalAddress","streetAddress":"{{ $brand['address'] ?? '' }}"}}</script>
@stack('head')
</head>
<body>
<nav class="nav">
  <div class="nav-inner">
    <a href="/" class="wordmark tight"><span>Taste</span><span>Mafiaa</span></a>
    <button class="hamburger" onclick="document.getElementById('navlinks').classList.toggle('open')" aria-label="Menu">☰</button>
    <ul class="nav-links" id="navlinks">
      <li><a href="/">Home</a></li><li><a href="/menu">Our Menu</a></li><li><a href="/about">About Us</a></li>
      <li><a href="/offers">Offers</a></li><li><a href="/gallery">Gallery</a></li><li><a href="/contact">Contact</a></li>
      <li><a class="btn btn-primary btn-sm" href="/order">Order Now</a></li>
    </ul>
    <span class="nav-status {{ $hours['state'] }}">{{ $hours['label'] }}</span>
  </div>
</nav>
@yield('content')
<footer style="background:var(--charcoal);color:#cdc7ba;margin-top:60px">
  <div class="container" style="padding:44px 20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:28px">
    <div><span class="wordmark" style="color:var(--mustard)">Taste Mafiaa</span><p style="margin-top:10px;font-size:.9rem">Big flavour. No apologies.</p></div>
    <div><h4 style="color:#fff;margin-bottom:10px">Visit us</h4><p style="font-size:.9rem">{{ $brand['address'] }}</p><p style="font-size:.9rem">{{ $brand['phone'] }}</p></div>
    <div><h4 style="color:#fff;margin-bottom:10px">Hours</h4><p style="font-size:.9rem">{{ $hours['label'] }}</p></div>
    <div><h4 style="color:#fff;margin-bottom:10px">Links</h4>
      <p style="font-size:.9rem"><a href="/privacy">Privacy</a> · <a href="/terms">Terms</a> · <a href="/refund-policy">Refund policy</a></p>
      @if($brand['instagram'])<p style="font-size:.9rem;margin-top:6px"><a href="{{ $brand['instagram'] }}" rel="noopener">Instagram</a></p>@endif
    </div>
  </div>
</footer>
@stack('scripts')
</body>
</html>
