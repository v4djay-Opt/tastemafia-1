@extends('layouts.admin')
@section('title','POS')
@section('content')
@if(!$shift)<div class="err">No open shift — <a href="/admin/shifts">open one</a> before collecting payments.</div>@endif
<div class="pos-grid">
  <div class="pos-col">
    <div class="card" style="padding:12px;margin-bottom:12px">
      <b>Queue</b> <button class="btn btn-yellow btn-sm" style="float:right" onclick="enableSound()">🔔 Enable sound</button>
      <input class="f" style="margin-top:10px" placeholder="Search orders…" oninput="qFilter(this.value)">
    </div>
    <div id="queue">
      @foreach(['new'=>'New','accepted'=>'Accepted','ready'=>'Ready','done'=>'Done'] as $k=>$label)
        <h4 style="margin:10px 0 6px;color:var(--ink-soft)">{{ $label }}</h4>
        @foreach($queue[$k] as $o)
        <div class="queue-item {{ $k==='new'?'pending':'' }}" data-name="{{ strtolower($o->reference.' '.($o->visit->table->name ?? '').' '.$o->pickup_name) }}">
          <b>{{ $o->reference }}</b> <span class="status-pill {{ $o->status }}">{{ $o->status }}</span>
          <div style="font-size:.82rem;color:var(--ink-soft)">{{ $o->channel }} @if($o->visit)· {{ $o->visit->table?->name }}@endif @if($o->pickup_name)· {{ $o->pickup_name }}@endif · {{ $o->created_at->diffForHumans(null,true) }} · ₹{{ number_format($o->total_paise/100,0) }}</div>
          @if($o->status==='pending')
          <div style="display:flex;gap:6px;margin-top:8px">
            <button class="btn btn-primary btn-sm" onclick="decide({{ $o->id }},'accept',{{ $o->version }})">Accept</button>
            <button class="btn btn-ghost btn-sm" onclick="rejectOrder({{ $o->id }},{{ $o->version }})">Reject</button>
          </div>
          @elseif(in_array($o->status,['accepted','preparing','ready']))
          <div style="display:flex;gap:6px;margin-top:8px">
            @if($o->status==='accepted')<button class="btn btn-yellow btn-sm" onclick="adv({{ $o->id }},'preparing')">Preparing</button>@endif
            @if($o->status==='preparing')<button class="btn btn-yellow btn-sm" onclick="adv({{ $o->id }},'ready')">Ready</button>@endif
            @if($o->status==='ready')<button class="btn btn-primary btn-sm" onclick="adv({{ $o->id }},'served')">Served</button>@endif
          </div>
          @endif
        </div>
        @endforeach
      @endforeach
    </div>
  </div>
  <div class="pos-col">
    <div class="card" style="padding:12px;margin-bottom:12px"><b>Quick order</b>
      <input class="f" id="pq" style="margin-top:8px" placeholder="Search products… (press /)" oninput="pFilter(this.value)">
    </div>
    <div id="pgrid">
      @foreach($categories as $c)
      <h4 style="margin:8px 0 6px;color:var(--ink-soft)">{{ $c->name }}</h4>
      @foreach($products->where('category_id',$c->id) as $p)
        @foreach($p->variants as $v)
        <div class="queue-item" data-name="{{ strtolower($p->name.' '.$v->name) }}" style="display:flex;justify-content:space-between;align-items:center">
          <div><b>{{ $p->name }}</b> <small>{{ $v->name }}</small> <span class="diet-dot {{ $p->diet!=='veg'?'nonveg':'' }}"></span>
          @if($p->is_sold_out||$v->is_sold_out)<span class="status-pill rejected">sold out</span>@endif</div>
          <button class="add-btn" onclick="addLine({{ $v->id }},'{{ addslashes($p->name) }}','{{ addslashes($v->name) }}',{{ $v->price_paise }})">+ ₹{{ number_format($v->price_paise/100,0) }}</button>
        </div>
        @endforeach
      @endforeach
      @endforeach
    </div>
  </div>
  <div class="pos-col">
    <div class="card" style="margin-bottom:12px"><b>Tables</b>
      <div id="tgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px">
        @foreach($tables as $t)
        <button class="tool-btn" style="{{ $t->activeVisit?'border-color:var(--scarlet);':'' }}" onclick="selectTable({{ $t->id }},'{{ $t->name }}',{{ $t->activeVisit?->id ?? 'null' }},{{ $t->activeVisit?->bill?->id ?? 'null' }})">
          {{ $t->name }}<br><small>{{ $t->state() }}@if($t->activeVisit?->bill) · ₹{{ number_format($t->activeVisit->bill->total_paise/100,0) }}@endif</small>
        </button>
        @endforeach
      </div>
    </div>
    <div class="card" id="sel-panel"><b>Order summary</b>
      <div id="sel-info" style="color:var(--ink-soft);font-size:.85rem;margin:8px 0">Select a table or build a counter order.</div>
      <div id="mlines"></div>
      <div id="mtot" class="tot-row grand" style="display:none"><span>Total</span><span class="price-badge" id="mtotv">₹0</span></div>
      <div style="display:flex;gap:8px;margin-top:10px">
        <button class="btn btn-primary btn-sm" onclick="sendOrder('counter')">Counter order</button>
        <button class="btn btn-yellow btn-sm" id="addToTable" style="display:none" onclick="sendOrder('dinein')">Add to table</button>
      </div>
      <hr style="margin:14px 0;border:none;border-top:1px dashed var(--line)">
      <div id="bill-panel"></div>
    </div>
    @if($requests->count())
    <div class="card" style="margin-top:12px"><b>Service requests</b>
      @foreach($requests as $s)
      <div class="tot-row"><span>{{ ucfirst($s->type) }} — {{ $s->visit->table?->name }}</span>
        <form method="post" action="/admin/requests/{{ $s->id }}/{{ $s->status==='open'?'ack':'resolve' }}" style="display:inline">@csrf<button class="add-btn">{{ $s->status==='open'?'Ack':'Resolve' }}</button></form></div>
      @endforeach
    </div>
    @endif
    @if($printIssues->count())
    <div class="card" style="margin-top:12px;border-left:4px solid var(--scarlet)"><b>Printer issues</b>
      @foreach($printIssues as $j)<div class="tot-row"><span>Job #{{ $j->id }} {{ $j->kind }}</span><span class="status-pill rejected">{{ $j->status }}</span></div>@endforeach
      <a href="/admin/printers">Manage printers →</a>
    </div>
    @endif
  </div>
</div>
@endsection
@push('scripts')
<script>
const CSRF='{{ csrf_token() }}';const fmt=p=>'₹'+(p/100).toFixed(0);
let mlines=[],selTable=null,selVisit=null,selBill=null;
async function api(u,b){const r=await fetch(u,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify(b)});const j=await r.json();if(!r.ok)alert(j.message||'Error');return{ok:r.ok,j}}
async function decide(id,act,ver){const r=await api(`/admin/pos/orders/${id}/${act}`,{version:ver});if(r.ok)poll()}
async function rejectOrder(id,ver){const reason=prompt('Reject reason:');if(reason){await api(`/admin/pos/orders/${id}/reject`,{version:ver,reason});poll()}}
async function adv(id,to){await api(`/admin/pos/orders/${id}/advance`,{to});poll()}
function addLine(vid,name,vn,price){const f=mlines.find(l=>l.variant_id===vid);f?f.qty++:mlines.push({variant_id:vid,qty:1,name,vn,price});drawM()}
function drawM(){const el=document.getElementById('mlines');el.innerHTML=mlines.map((l,i)=>`<div class="tot-row"><span>${l.name} ${l.vn} × ${l.qty}</span><span><button class="add-btn" onclick="mlines[${i}].qty--;if(mlines[${i}].qty<1)mlines.splice(${i},1);drawM()">−</button></span></div>`).join('');
 const t=mlines.reduce((s,l)=>s+l.price*l.qty,0);document.getElementById('mtot').style.display=t?'flex':'none';document.getElementById('mtotv').textContent=fmt(t)}
function selectTable(id,name,visit,bill){selTable=id;selVisit=visit;selBill=bill;document.getElementById('sel-info').textContent='Selected: '+name+(visit?' (visit open)':' (available)');document.getElementById('addToTable').style.display=visit?'':'none';drawBill()}
async function sendOrder(ch){
  if(!mlines.length)return alert('Add items first');
  if(ch==='dinein'&&!selVisit)return alert('No open visit on this table');
  const r=await api('/admin/pos/orders/manual',{channel:ch,visit_id:selVisit,items:mlines,request_key:crypto.randomUUID(),pickup_name:ch==='counter'?(prompt('Pickup name (optional)')||'Counter'):null});
  if(r.ok){mlines=[];drawM();poll()}
}
async function drawBill(){
  if(!selBill){document.getElementById('bill-panel').innerHTML='';return}
  const t=await (await fetch('/admin/pos/tables')).json();const tb=t.tables.find(x=>x.id===selTable);
  if(!tb||!tb.visit){document.getElementById('bill-panel').innerHTML='';return}
  const due=tb.visit.bill_due,total=tb.visit.bill_total;
  document.getElementById('bill-panel').innerHTML=`<b>Bill</b> <span class="status-pill ${tb.visit.bill_status==='paid'?'paid':'pending'}">${tb.visit.bill_status}</span>
   <div class="tot-row"><span>Total</span><b>${fmt(total)}</b></div><div class="tot-row grand"><span>Due</span><b>${fmt(due)}</b></div>
   ${due>0?`<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
    <button class="btn btn-primary btn-sm" onclick="settle('cash')">Cash</button>
    <button class="btn btn-yellow btn-sm" onclick="settle('upi')">UPI ✓</button>
    <button class="btn btn-ghost btn-sm" onclick="settle('card')">Card</button>
    <button class="btn btn-ghost btn-sm" onclick="splitSettle()">Split</button></div>`:'<div class="flash" style="margin-top:8px">Paid ✓</div>'}
   ${tb.visit.code?`<div style="font-size:.8rem;color:var(--ink-soft);margin-top:6px">Visit code: <b>${tb.visit.code}</b></div>`:''}`;
}
async function settle(method){const t=await (await fetch('/admin/pos/tables')).json();const tb=t.tables.find(x=>x.id===selTable);const due=tb.visit.bill_due;
  let tendered=null;if(method==='cash'){const tn=prompt('Tendered ₹',(due/100).toFixed(0));tendered=tn?Math.round(+tn*100):null}
  const r=await api(`/admin/pos/bills/${tb.visit_id||selBill}/settle`,{payments:[{method,amount:due,tendered}]});if(r.ok){if(r.j.receipt)alert('Paid — invoice '+r.j.invoice);poll();drawBill()}}
async function splitSettle(){const a=prompt('Amount for this payment (₹):');if(!a)return;const t=await (await fetch('/admin/pos/tables')).json();const tb=t.tables.find(x=>x.id===selTable);
  const m=prompt('Method: cash / upi / card','cash');
  const r=await api(`/admin/pos/bills/${selBill}/settle`,{payments:[{method:m,amount:Math.round(+a*100)}]});if(r.ok){poll();drawBill()}}
function qFilter(q){q=q.toLowerCase();document.querySelectorAll('#queue .queue-item').forEach(e=>e.style.display=e.dataset.name.includes(q)?'':'none')}
function pFilter(q){q=q.toLowerCase();document.querySelectorAll('#pgrid .queue-item').forEach(e=>e.style.display=e.dataset.name.includes(q)?'':'none')}
let soundOn=false,audio=null;function enableSound(){soundOn=true;audio=new Audio('data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQ');alert('Sound alerts enabled')}
document.addEventListener('keydown',e=>{if(e.key==='/'){e.preventDefault();document.getElementById('pq').focus()}});
let lastCount={{ $queue['new']->count() }};
async function poll(){try{const r=await fetch(location.href);const html=await r.text();const doc=new DOMParser().parseFromString(html,'text/html');
  const nq=doc.getElementById('queue');if(nq){const nc=nq.querySelectorAll('.queue-item.pending').length;if(soundOn&&nc>lastCount)try{new Audio('data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEAIlYAAESsAAACABAAZGF0YQAAAAA=').play()}catch(e){}lastCount=nc}
  document.getElementById('queue').innerHTML=nq.innerHTML;document.getElementById('tgrid').innerHTML=doc.getElementById('tgrid').innerHTML;
}catch(e){}}
setInterval(()=>{if(!document.hidden)poll()},4000);
document.addEventListener('visibilitychange',()=>{if(!document.hidden)poll()});
</script>
@endpush
