<!doctype html><html><head><style>body{font-family:DejaVu Sans;font-size:12px}table{width:100%;border-collapse:collapse}td,th{padding:4px;border-bottom:1px solid #eee}.r{text-align:right}</style></head><body>
<h2>Taste Mafiaa</h2><p>Invoice {{ $bill->invoice_no }} · {{ $bill->paid_at?->format('d M Y H:i') }}</p>
<table><tr><th align="left">Item</th><th>Qty</th><th class="r">Amount</th></tr>
@foreach($bill->lines as $l)<tr><td>{{ $l->label }}</td><td align="center">{{ $l->qty }}</td><td class="r">₹{{ number_format($l->total_paise/100,2) }}</td></tr>@endforeach
<tr><td>Subtotal</td><td></td><td class="r">₹{{ number_format($bill->subtotal_paise/100,2) }}</td></tr>
@if($bill->discount_paise)<tr><td>Discount</td><td></td><td class="r">−₹{{ number_format($bill->discount_paise/100,2) }}</td></tr>@endif
@if($bill->tax_paise)<tr><td>Taxes</td><td></td><td class="r">₹{{ number_format($bill->tax_paise/100,2) }}</td></tr>@endif
<tr><td><b>Total</b></td><td></td><td class="r"><b>₹{{ number_format($bill->total_paise/100,2) }}</b></td></tr></table>
<p>@foreach($bill->confirmedPayments as $p){{ ucfirst($p->method) }} ₹{{ number_format($p->amount_paise/100,2) }} @endforeach</p>
</body></html>
