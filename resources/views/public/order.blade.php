@extends('layouts.public')
@section('title','Order pickup — Taste Mafiaa')
@section('content')
<div class="g-wrap" style="padding-top:10px">
  <div style="padding:14px 16px;display:flex;justify-content:space-between;align-items:center">
    <h1 style="font-style:italic;text-transform:uppercase;font-size:2rem">Pickup order</h1>
    <span class="table-badge">Takeaway</span>
  </div>
  <div class="g-search"><input id="q" type="search" placeholder="Search menu" oninput="gFilter(this.value)"></div>
  <div class="g-pills">
    <button class="g-pill active" data-cat="all" onclick="setCat(this,'all')">All</button>
    <button class="g-pill" onclick="setDiet(this,'veg')">Veg</button>
    <button class="g-pill" onclick="setDiet(this,'nonveg')">Non-veg</button>
    @foreach($categories as $c)<button class="g-pill" data-cat="{{ $c->id }}" onclick="setCat(this,{{ $c->id }})">{{ $c->name }}</button>@endforeach
  </div>
  <div class="g-grid" id="grid">
    @foreach($categories as $c)
      @foreach($c->products as $p)
      <div class="g-card" data-cat="{{ $c->id }}" data-diet="{{ $p->diet }}" data-name="{{ strtolower($p->name) }}" onclick="openDish(DISHES[{{ $p->id }}])">
        @if($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@endif
        <div class="b"><h4><span class="diet-dot {{ $p->diet!=='veg'?'nonveg':'' }}"></span>{{ $p->name }}</h4>
          <div class="g-foot"><span class="g-price">₹{{ number_format(($p->defaultVariant()?->price_paise ?? 0)/100,0) }}</span>
          <button class="g-add" {{ $p->is_sold_out?'disabled':'' }}>{{ $p->is_sold_out?'Sold out':'ADD +' }}</button></div></div>
      </div>
      @endforeach
    @endforeach
  </div>
</div>
<a class="cart-bar" id="cartbar" style="display:none" onclick="openCart()"><span>🛒 View cart · <b id="cart-total">₹0</b></span><span class="arr">→</span></a>

<div class="sheet-back" id="back" onclick="closeSheets()"></div>
<div class="sheet" id="dish-sheet"><div class="grab"></div><div class="sheet-body" id="dish-body"></div></div>
<div class="sheet" id="cart-sheet"><div class="grab"></div><div class="sheet-body" id="cart-body"></div></div>
@endsection
@push('scripts')
<script>
const CSRF='{{ csrf_token() }}';const DISHES=JSON.parse('{!! addslashes($dishesJson) !!}');
const fmt=p=>'₹'+(p/100).toFixed(0);
async function api(url,body){const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify(body)});const j=await r.json();if(!r.ok){alert(j.message||j.error||'Error');throw r}return j}
function gFilter(q){q=q.toLowerCase();document.querySelectorAll('#grid .g-card').forEach(el=>el.style.display=el.dataset.name.includes(q)?'':'none')}
function setCat(el,id){document.querySelectorAll('.g-pill').forEach(p=>p.classList.remove('active'));el.classList.add('active');document.querySelectorAll('#grid .g-card').forEach(el=>el.style.display=(id==='all'||el.dataset.cat==id)?'':'none')}
let dietF=null;
function setDiet(el,d){dietF=dietF===d?null:d;document.querySelectorAll('#grid .g-card').forEach(el=>el.style.display=(!dietF||el.dataset.diet===dietF)?'':'none')}
function closeSheets(){document.querySelectorAll('.sheet,.sheet-back').forEach(e=>e.classList.remove('open'))}
function openDish(p){
  if(p.is_sold_out)return alert('Sold out');
  let h=`<img class="sheet-img" src="${p.image_path?'/storage/'+p.image_path:''}" onerror="this.style.display='none'">
  <h2 style="margin-top:14px">${p.name}</h2><p style="color:var(--ink-soft);font-size:.9rem;margin:6px 0 14px">${p.description||''}</p>`;
  if(p.variants.length>1){h+=`<h4 style="margin:10px 0 6px">Choose size</h4>`;
    p.variants.forEach((v,i)=>{h+=`<div class="opt-row"><label><input type="radio" name="v" value="${v.id}" ${i===0?'checked':''} ${v.is_sold_out?'disabled':''} data-price="${v.price_paise}" onchange="updDish()"> ${v.name}</label><b>${fmt(v.price_paise)}</b></div>`});
  } else h+=`<input type="hidden" name="v" value="${p.variants[0]?.id}">`;
  (p.modifier_groups||[]).forEach(g=>{h+=`<h4 style="margin:14px 0 6px">${g.name}${g.is_required?' *':''}</h4>`;
    g.options.forEach(m=>{h+=`<div class="opt-row"><label><input type="${g.max_select===1?'radio':'checkbox'}" name="m${g.id}" value="${m.id}" data-price="${m.price_paise}" onchange="updDish()"> ${m.name}</label><b>+${fmt(m.price_paise)}</b></div>`})});
  h+=`<label class="lbl">Cooking instructions</label><input class="f" id="ins" maxlength="200" placeholder="e.g. extra crispy">
  <div class="sticky-cta" style="margin:14px -20px -20px"><div style="display:flex;justify-content:space-between;align-items:center">
  <span class="qty-ctl"><button onclick="qty(-1)">−</button><span id="q">1</span><button onclick="qty(1)">+</button></span>
  <button class="btn btn-primary" style="flex:1;margin-left:14px" onclick="addDish()">Add to cart · <b id="dish-total"></b></button></div></div>`;
  document.getElementById('dish-body').innerHTML=h;
  window._dish=p;updDish();
  document.getElementById('back').classList.add('open');document.getElementById('dish-sheet').classList.add('open');
}
function qty(d){const q=document.getElementById('q');q.textContent=Math.max(1,+q.textContent+d);updDish()}
function dishPrice(){const v=document.querySelector('#dish-body [name=v]:checked,[name=v][type=hidden]');let u=+(v?.dataset.price||0);document.querySelectorAll('#dish-body [name^=m]:checked').forEach(m=>u+=+m.dataset.price);return u*+document.getElementById('q').textContent}
function updDish(){document.getElementById('dish-total').textContent=fmt(dishPrice())}
async function addDish(){
  const v=document.querySelector('#dish-body [name=v]:checked,[name=v][type=hidden]');
  const mods=[...document.querySelectorAll('#dish-body [name^=m]:checked')].map(m=>+m.value);
  await api('/order/cart/add',{product_id:window._dish.id,variant_id:v?+v.value:null,qty:+document.getElementById('q').textContent,modifier_ids:mods,instructions:document.getElementById('ins').value});
  closeSheets();renderCart();
}
async function renderCart(){
  const j=await (await fetch('/order/cart')).json();const c=j.cart;
  document.getElementById('cartbar').style.display=c.items.length?'flex':'none';
  document.getElementById('cart-total').textContent=fmt(c.total);
  let h=`<h2>Your cart</h2><span class="table-badge" style="margin:10px 0">Takeaway</span>`;
  c.items.forEach(i=>{h+=`<div class="cart-line"><div style="flex:1"><b>${i.name}</b>${i.variant?` <small>(${i.variant})</small>`:''}<div style="font-size:.85rem;color:var(--ink-soft)">${fmt(i.unit_paise)}</div></div>
    <span class="qty-ctl"><button onclick="setQty(${i.id},${i.qty-1})">−</button><span>${i.qty}</span><button onclick="setQty(${i.id},${i.qty+1})">+</button></span></div>`});
  h+=`<div class="tot-row"><span>Item total (${c.items.length} items)</span><b>${fmt(c.subtotal)}</b></div>`;
  if(c.discount)h+=`<div class="tot-row" style="color:#137a2a"><span>Discount</span><b>−${fmt(c.discount)}</b></div>`;
  if(c.charges)h+=`<div class="tot-row"><span>Packaging</span><b>${fmt(c.charges)}</b></div>`;
  if(c.tax)h+=`<div class="tot-row"><span>Taxes</span><b>${fmt(c.tax)}</b></div>`;
  if(c.rounding)h+=`<div class="tot-row"><span>Rounding</span><b>${fmt(c.rounding)}</b></div>`;
  h+=`<div class="tot-row grand"><span>Total</span><span class="price-badge">${fmt(c.total)}</span></div>
  <div style="margin-top:14px"><input class="f" id="offer" placeholder="Coupon code" style="margin-bottom:8px"><button class="btn btn-yellow btn-sm" onclick="applyOffer()">Apply</button>
  ${c.offer_error?`<div class="err" style="margin-top:8px">${c.offer_error}</div>`:''}</div>
  <div style="margin-top:16px"><label class="lbl">Your name</label><input class="f" id="nm" required>
  <label class="lbl">Mobile</label><input class="f" id="ph" inputmode="tel" required>
  <label class="pay-opt" style="margin-top:14px"><input type="radio" name="pm" value="counter" checked><span><b>Pay at counter</b><small>Pay the total amount at the counter.</small></span></label>
  <label class="pay-opt"><input type="radio" name="pm" value="online"><span><b>Pay online</b><small>UPI, cards and more.</small></span></label></div>
  <div class="sticky-cta" style="margin:14px -20px -20px"><button class="btn btn-primary" style="width:100%" onclick="placeOrder()">Place order</button></div>`;
  document.getElementById('cart-body').innerHTML=h;
}
async function setQty(id,q){await api('/order/cart/'+id,{qty:q});renderCart()}
async function applyOffer(){await api('/order/cart/offer',{code:document.getElementById('offer').value});renderCart()}
function openCart(){renderCart();document.getElementById('back').classList.add('open');document.getElementById('cart-sheet').classList.add('open')}
async function placeOrder(){
  const pm=document.querySelector('[name=pm]:checked').value;
  try{
    const j=await api('/order/submit',{name:document.getElementById('nm').value,phone:document.getElementById('ph').value,request_key:crypto.randomUUID(),payment_mode:pm});
    closeSheets();
    document.body.insertAdjacentHTML('beforeend',`<div class="sheet open" style="text-align:center"><div class="sheet-body"><h2 style="font-style:italic">Order placed!</h2><p style="margin:14px 0;font-size:1.1rem">Reference <b>${j.order.reference}</b> · ${fmt(j.order.total)}</p><p style="color:var(--ink-soft)">${pm==='online'?'Pay online after the counter accepts.':''}</p><a class="btn btn-primary" style="margin-top:16px" href="${j.order.track}">Track order</a></div></div>`);
    renderCart();
  }catch(e){}
}
renderCart();
</script>
@endpush
