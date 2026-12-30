@extends('layouts.public')
@section('title','Receipt '.$bill->invoice_no)
@section('content')
<div class="g-wrap" style="padding:30px 20px">
  <h1 style="font-style:italic;text-transform:uppercase">Receipt</h1>
  <p><b>{{ $bill->invoice_no }}</b> · {{ $bill->paid_at?->setTimezone('Asia/Kolkata')->format('d M Y, g:i A') }}</p>
  <div class="card" style="margin-top:16px">
    @foreach($bill->lines as $l)<div class="tot-row"><span>{{ $l->label }} × {{ $l->qty }}</span><b>₹{{ number_format($l->total_paise/100,2) }}</b></div>@endforeach
    <div class="tot-row"><span>Subtotal</span><b>₹{{ number_format($bill->subtotal_paise/100,2) }}</b></div>
    @if($bill->discount_paise)<div class="tot-row"><span>Discount</span><b>−₹{{ number_format($bill->discount_paise/100,2) }}</b></div>@endif
    @if($bill->charges_paise)<div class="tot-row"><span>Charges</span><b>₹{{ number_format($bill->charges_paise/100,2) }}</b></div>@endif
    @if($bill->tax_paise)<div class="tot-row"><span>Taxes</span><b>₹{{ number_format($bill->tax_paise/100,2) }}</b></div>@endif
    @if($bill->rounding_paise)<div class="tot-row"><span>Rounding</span><b>₹{{ number_format($bill->rounding_paise/100,2) }}</b></div>@endif
    <div class="tot-row grand"><span>Total</span><span class="price-badge">₹{{ number_format($bill->total_paise/100,2) }}</span></div>
    <div style="margin-top:10px;font-size:.85rem">Paid via: {{ $bill->confirmedPayments->map(fn($p)=>$p->method.' ₹'.number_format($p->amount_paise/100,0))->join(' + ') }}</div>
  </div>
  <div style="display:flex;gap:10px;margin-top:18px">
    <a class="btn btn-primary btn-sm" href="/receipt/{{ $bill->receipt_token }}/pdf">Download PDF</a>
    <a class="btn btn-yellow btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode('Taste Mafiaa receipt '.$bill->invoice_no.' — '.url('/receipt/'.$bill->receipt_token)) }}">Share on WhatsApp</a>
  </div>
</div>
@endsection
