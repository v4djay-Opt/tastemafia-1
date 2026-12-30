<!doctype html><html><head><style>body{font-family:DejaVu Sans;font-size:11px}table{width:100%;border-collapse:collapse}td,th{padding:4px;border-bottom:1px solid #eee}.r{text-align:right}</style></head><body>
<h2>Taste Mafiaa — Sales report</h2><p>{{ $from }} → {{ $to }} · generated {{ now()->setTimezone('Asia/Kolkata')->format('d M Y H:i') }} IST</p>
<table><tr><th align="left">Invoice</th><th>Paid at</th><th>Methods</th><th class="r">Total</th></tr>
@foreach($bills as $b)<tr><td>{{ $b->invoice_no }}</td><td>{{ $b->paid_at->setTimezone('Asia/Kolkata')->format('d M H:i') }}</td>
<td>{{ $b->confirmedPayments->pluck('method')->unique()->join('+') }}</td><td class="r">₹{{ number_format($b->total_paise/100,2) }}</td></tr>@endforeach
<tr><td colspan="3"><b>Total</b></td><td class="r"><b>₹{{ number_format($bills->sum('total_paise')/100,2) }}</b></td></tr></table>
</body></html>
