@extends('layouts.public')
@section('title','Order '.$order->reference)
@section('content')
<div class="g-wrap" style="padding:30px 20px">
  <h1 style="font-style:italic;text-transform:uppercase">Order {{ $order->reference }}</h1>
  <p style="margin:8px 0"><span class="status-pill {{ $order->status }}">{{ ucfirst(str_replace('_',' ',$order->status)) }}</span></p>
  @if($order->status==='rejected')<div class="err">Rejected: {{ $order->reject_reason }}</div>@endif
  @if($order->pickup_at)<p style="color:var(--ink-soft)">Estimated pickup: {{ $order->pickup_at->setTimezone('Asia/Kolkata')->format('g:i A') }}</p>@endif
  <div class="card" style="margin-top:18px">
    @foreach($order->lines as $l)
      <div class="tot-row"><span>{{ $l->name }}@if($l->variant_name) ({{ $l->variant_name }})@endif × {{ $l->qty }}</span><b>₹{{ number_format($l->line_total_paise/100,0) }}</b></div>
    @endforeach
    <div class="tot-row grand"><span>Total</span><span class="price-badge">₹{{ number_format($order->total_paise/100,0) }}</span></div>
  </div>
  <p style="font-size:.82rem;color:var(--ink-soft);margin-top:14px">Keep this link private — it shows your order.</p>
@if($order->payment_mode==='online' && in_array($order->status,['accepted','awaiting_payment']) && ($order->bill?->due_paise ?? 0) > 0)
  <button class="btn btn-primary" style="margin-top:16px" onclick="payOnline()">Pay online — ₹{{ number_format($order->bill->due_paise/100,0) }}</button>
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <script>
  async function payOnline(){
    const r=await fetch('/api/guest-pay/{{ hash('sha256',$order->request_key) }}/start',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}});
    const j=await r.json();if(!r.ok)return alert(j.message||'Payment unavailable');
    const rzp=new Razorpay({key:j.key_id,amount:j.amount,currency:j.currency,order_id:j.razorpay_order_id,name:'Taste Mafiaa',
      handler:()=>{document.body.innerHTML='<p style="padding:40px;text-align:center">Verifying payment…</p>';setTimeout(()=>location.reload(),4000)}});
    rzp.open();
  }
  </script>
  @endif
</div>
<script>setInterval(()=>fetch(location.href).then(r=>{if(r.ok)location.reload()}).catch(()=>{}),12000)</script>
@endsection
