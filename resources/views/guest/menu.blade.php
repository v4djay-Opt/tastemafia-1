<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<title>Taste Mafiaa — {{ $table->name }}</title>
<link rel="manifest" href="/manifest.webmanifest">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,700;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css','resources/js/app.js'])
</head><body>
<div class="g-wrap">
  <div class="g-top">
    <a class="wordmark tight" href="#"><span>Taste</span><span>Mafiaa</span></a>
    <span class="table-badge">🪑 {{ $table->name }} · Dine-in</span>
  </div>
  @if(!$visit)
    <div style="padding:40px 20px;text-align:center"><h2>Table closed</h2><p style="color:var(--ink-soft);margin-top:8px">This table isn't open yet — please ask the counter to start your visit.</p></div>
  @elseif(!$device || !$device->isUsable())
    <div class="g-hero"><h2>Join table {{ $table->name }}</h2></div>
    <div style="padding:0 20px" class="card">
      <p style="margin-bottom:10px">Enter the 4-letter visit code from your counter screen, or wait for approval.</p>
      <input class="f" id="join-code" maxlength="4" placeholder="Visit code" style="text-transform:uppercase;font-size:1.3rem;letter-spacing:6px;text-align:center">
      <button class="btn btn-primary" style="width:100%;margin-top:12px" onclick="join()">Join</button>
      <div id="join-msg" style="margin-top:10px;color:var(--ink-soft)"></div>
    </div>
  @else
  @php $featured = $categories->flatMap->products->firstWhere(fn($p)=>in_array('special',$p->badges??[])||in_array('bestseller',$p->badges??[])) ?? $categories->flatMap->products->first(); @endphp
  <div class="g-hero">
    <h2 id="feat-name">{{ $featured?->name ?? 'Fresh & hot' }}</h2>
    <p style="margin:6px 0 12px;font-size:.85rem;max-width:55%">{{ Str::limit($featured?->description ?? 'Today\'s pick, straight off the line.', 70) }}</p>
    <button class="pill-btn" style="align-self:flex-start" onclick="document.getElementById('grid').scrollIntoView({behavior:'smooth'})">Order now →</button>
    @if($featured?->imageUrl())<img src="{{ $featured->imageUrl() }}" alt="{{ $featured->name }}">@endif
  </div>
  <div class="g-search"><span>🔍</span><input id="q" type="search" placeholder="Search menu" oninput="gFilter()"></div>
  <div class="g-pills">
    <button class="g-pill active" data-cat="all">All</button>
    <button class="g-pill" data-diet="veg">🟢 Veg</button>
    <button class="g-pill" data-diet="nonveg">🔴 Non-veg</button>
    @foreach($categories as $c)<button class="g-pill" data-cat="{{ $c->id }}">{{ $c->name }}</button>@endforeach
  </div>
  <div class="g-grid" id="grid">
    @foreach($categories as $c)
      @foreach($c->products as $p)
      <div class="g-card" data-cat="{{ $c->id }}" data-diet="{{ $p->diet }}" data-name="{{ strtolower($p->name) }}"
        onclick="openDish(DISHES[{{ $p->id }}])">
        @if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@endif
        <div class="b"><h4><span class="diet-dot {{ $p->diet!=='veg'?'nonveg':'' }}"></span>{{ $p->name }}</h4>
          <div class="g-foot"><span class="g-price">₹{{ number_format(($p->defaultVariant()?->price_paise ?? 0)/100,0) }}</span>
          <button class="g-add" {{ $p->is_sold_out?'disabled':'' }}>{{ $p->is_sold_out?'Sold out':'ADD +' }}</button></div></div>
      </div>
      @endforeach
    @endforeach
  </div>
  <div class="tool-row">
    <button class="tool-btn" onclick="svc('waiter')">🔔 Call waiter</button>
    <button class="tool-btn" onclick="svc('water')">💧 Water</button>
    <button class="tool-btn" onclick="svc('bill')">🧾 Bill</button>
  </div>
  <div id="req-msg" style="padding:0 16px;font-size:.85rem;color:var(--ink-soft)"></div>
  @endif
</div>

<a class="cart-bar" id="cartbar" style="display:none" onclick="openCart()"><span>🛒 View cart · <b id="cart-total">₹0</b></span><span class="arr">→</span></a>
<button class="cart-bar" id="statusbar" style="bottom:80px;background:#fff;color:var(--charcoal);border:1.5px solid var(--line);display:none" onclick="openStatus()"><span>📋 My orders</span><span class="arr">→</span></button>
<div class="sheet-back" id="back" onclick="closeSheets()"></div>
<div class="sheet" id="dish-sheet"><div class="grab"></div><div class="sheet-body" id="dish-body"></div></div>
<div class="sheet" id="cart-sheet"><div class="grab"></div><div class="sheet-body" id="cart-body"></div></div>
<div class="sheet" id="status-sheet"><div class="grab"></div><div class="sheet-body" id="status-body"></div></div>

<script>
const TOKEN='{{ $token }}', CSRF='{{ csrf_token() }}', BASE='/t/'+TOKEN;
const DISHES=JSON.parse('{!! addslashes($dishesJson) !!}');
const fmt=p=>'₹'+(p/100).toFixed(0);
async function api(path,body,m='POST'){const r=await fetch(BASE+path,{method:m,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},body:body?JSON.stringify(body):null,credentials:'same-origin'});const j=await r.json();if(!r.ok){alert(j.message||j.error||'Error');throw r}return j}
async function join(){
  const j=await api('/join',{code:document.getElementById('join-code').value});
  document.getElementById('join-msg').textContent=j.message;
  if(j.approved)location.reload();else pollApproval();
}
async function pollApproval(){const t=setInterval(async()=>{try{const r=await fetch(BASE+'/status');if(r.ok){clearInterval(t);location.reload()}}catch(e){}},4000)}
function gFilter(){const q=document.getElementById('q').value.toLowerCase();document.querySelectorAll('#grid .g-card').forEach(el=>el.style.display=el.dataset.name.includes(q)?'':'none')}
let catF='all',dietF=null;
document.querySelectorAll('.g-pill').forEach(p=>p.onclick=()=>{
  if(p.dataset.cat){catF=p.dataset.cat;dietF=null}else{dietF=dietF===p.dataset.diet?null:p.dataset.diet}
  document.querySelectorAll('.g-pill').forEach(x=>x.classList.remove('active'));if(catF!=='all'||!dietF)p.classList.add('active');
  document.querySelectorAll('#grid .g-card').forEach(el=>el.style.display=((catF==='all'||el.dataset.cat===catF)&&(!dietF||el.dataset.diet===dietF))?'':'none');
});
function closeSheets(){document.querySelectorAll('.sheet,.sheet-back').forEach(e=>e.classList.remove('open'))}
function openSheet(id){document.getElementById('back').classList.add('open');document.getElementById(id).classList.add('open')}
let dish=null;
function openDish(el){
  dish=JSON.parse(el.dataset.dish);if(dish.is_sold_out)return alert('Sold out');
  let h=`<img class="sheet-img" src="${dish.image_path?'/storage/'+dish.image_path:''}" onerror="this.style.display='none'">
  <h2 style="margin-top:12px">${dish.name}</h2><p style="color:var(--ink-soft);font-size:.9rem;margin:6px 0 12px">${dish.description||''}</p>`;
  if(dish.variants.length>1){h+=`<h4>Choose size</h4>`;dish.variants.forEach((v,i)=>{h+=`<div class="opt-row"><label><input type="radio" name="v" value="${v.id}" data-price="${v.price_paise}" ${i===0?'checked':''} ${v.is_sold_out?'disabled':''} onchange="updDish()"> ${v.name}</label><b>${fmt(v.price_paise)}</b></div>`})}
  else h+=`<input type="hidden" name="v" value="${dish.variants[0]?.id}" data-price="${dish.variants[0]?.price_paise||0}">`;
  (dish.modifier_groups||[]).forEach(g=>{h+=`<h4 style="margin-top:12px">${g.name}${g.required?' *':''}</h4>`;g.options.forEach(m=>{h+=`<div class="opt-row"><label><input type="${g.max_select===1?'radio':'checkbox'}" name="m${g.id}" value="${m.id}" data-price="${m.price_paise}" onchange="updDish()"> ${m.name}</label><b>+${fmt(m.price_paise)}</b></div>`})});
  h+=`<label class="lbl">Cooking instructions</label><input class="f" id="ins" maxlength="200" placeholder="e.g. Serve hot & extra crispy">
  <div class="sticky-cta" style="margin:14px -20px -20px"><div style="display:flex;justify-content:space-between;align-items:center">
  <span class="qty-ctl"><button onclick="q(-1)">−</button><span id="q2">1</span><button onclick="q(1)">+</button></span>
  <button class="btn btn-primary" style="flex:1;margin-left:14px" onclick="addDish()">Add to cart · <b id="dish-total"></b></button></div></div>`;
  document.getElementById('dish-body').innerHTML=h;updDish();openSheet('dish-sheet');
}
function q(d){const e=document.getElementById('q2');e.textContent=Math.max(1,+e.textContent+d);updDish()}
function updDish(){const v=document.querySelector('#dish-body [name=v]:checked,[name=v][type=hidden]');let u=+(v?.dataset.price||0);document.querySelectorAll('#dish-body [name^=m]:checked').forEach(m=>u+=+m.dataset.price);document.getElementById('dish-total').textContent=fmt(u*+document.getElementById('q2').textContent)}
async function addDish(){
  const v=document.querySelector('#dish-body [name=v]:checked,[name=v][type=hidden]');
  const mods=[...document.querySelectorAll('#dish-body [name^=m]:checked')].map(m=>+m.value);
  const j=await api('/cart/add',{product_id:dish.id,variant_id:v?+v.value:null,qty:+document.getElementById('q2').textContent,modifier_ids:mods,instructions:document.getElementById('ins').value});
  closeSheets();showCart(j.cart);if(window.gsap&&!matchMedia('(prefers-reduced-motion: reduce)').matches)gsap.fromTo('#cartbar',{y:20,scale:.95},{y:0,scale:1,duration:.25,ease:'back.out(2)'});
}
function showCart(c){
  document.getElementById('cartbar').style.display=c.items.length?'flex':'none';
  document.getElementById('cart-total').textContent=fmt(c.total);
  let h=`<h2>Your cart</h2><span class="table-badge" style="margin:10px 0">🪑 {{ $table->name }} · Dine-in</span>`;
  c.items.forEach(i=>{h+=`<div class="cart-line">${i.image?`<img src="${i.image}">`:''}<div style="flex:1"><b>${i.name}</b>${i.variant?` <small>(${i.variant})</small>`:''}${i.instructions?`<div style="font-size:.78rem;color:var(--ink-soft)">📝 ${i.instructions}</div>`:''}<div style="font-size:.85rem">${fmt(i.unit_paise)}</div></div>
    <span class="qty-ctl"><button onclick="setQty(${i.id},${i.qty-1})">−</button><span>${i.qty}</span><button onclick="setQty(${i.id},${i.qty+1})">+</button></span></div>`});
  h+=`<button class="tool-btn" style="width:100%;margin:10px 0" onclick="closeSheets()">+ Add more items</button>
  <div class="tot-row"><span>Item total (${c.items.length} items)</span><b>${fmt(c.subtotal)}</b></div>`;
  if(c.discount)h+=`<div class="tot-row" style="color:#137a2a"><span>Discount</span><b>−${fmt(c.discount)}</b></div>`;
  if(c.tax)h+=`<div class="tot-row"><span>Taxes (GST)</span><b>${fmt(c.tax)}</b></div>`;
  if(c.rounding)h+=`<div class="tot-row"><span>Rounding</span><b>${fmt(c.rounding)}</b></div>`;
  h+=`<div class="tot-row grand"><span>Total</span><span class="price-badge">${fmt(c.total)}</span></div>
  <div style="margin-top:14px"><label class="pay-opt"><input type="radio" name="pm" value="counter" checked><span><b>Pay at counter</b><small>Pay the total amount at the counter.</small></span></label></div>
  <div class="sticky-cta" style="margin:14px -20px -20px"><button class="btn btn-primary" style="width:100%" id="po" onclick="placeOrder()">Place order</button></div>`;
  document.getElementById('cart-body').innerHTML=h;
}
async function setQty(id,qt){const j=await api('/cart/'+id,{qty:qt});showCart(j.cart)}
async function openCart(){const j=await api('/cart',null,'GET');showCart(j.cart);openSheet('cart-sheet')}
let placing=false;
async function placeOrder(){
  if(placing)return;placing=true;document.getElementById('po').textContent='Placing…';
  try{const j=await api('/orders',{request_key:sessionStorage.getItem('rk')||(()=>{const k=crypto.randomUUID();sessionStorage.setItem('rk',k);return k})()});
    sessionStorage.removeItem('rk');closeSheets();renderCart();openStatus();
  }finally{placing=false}
}
async function svc(t){const j=await api('/service-request',{type:t});document.getElementById('req-msg').textContent='Sent — the counter has been notified.'}
async function openStatus(){
  const j=await api('/status',null,'GET');
  let h=`<h2>My orders</h2>`;
  (j.orders||[]).forEach(o=>{h+=`<div class="card" style="margin:12px 0;padding:14px"><div style="display:flex;justify-content:space-between"><b>${o.reference}</b><span class="status-pill ${o.status}">${o.status}</span></div>
  ${o.reject_reason?`<div class="err" style="margin-top:8px">${o.reject_reason}</div>`:''}
  ${o.lines.map(l=>`<div class="tot-row"><span>${l.name}${l.variant?` (${l.variant})`:''} × ${l.qty}</span></div>`).join('')}</div>`});
  if(j.bill&&j.bill.lines.length){h+=`<h3 style="margin-top:16px">Running bill</h3><div class="card" style="margin-top:8px;padding:14px">
  ${j.bill.lines.map(l=>`<div class="tot-row"><span>${l.label} × ${l.qty}</span><b>${fmt(l.total)}</b></div>`).join('')}
  <div class="tot-row grand"><span>Bill total</span><span class="price-badge">${fmt(j.bill.total)}</span></div>
  <div class="tot-row"><span>Balance due</span><b>${fmt(j.bill.due)}</b></div></div>`}
  (j.requests||[]).forEach(r=>{h+=`<div class="tot-row"><span>${r.type} request</span><span class="status-pill ${r.status}">${r.status}</span></div>`});
  document.getElementById('status-body').innerHTML=h;openSheet('status-sheet');
}
async function renderCart(){try{const j=await api('/cart',null,'GET');showCart(j.cart)}catch(e){}}
renderCart();
setInterval(()=>{fetch(BASE+'/status').then(r=>{if(r.status===403){document.body.innerHTML='<div style="padding:60px 24px;text-align:center"><h2>Visit closed</h2><p>Thanks for dining with us!</p></div>'}})},8000);
if('serviceWorker'in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
</script>
</body></html>
