<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title','Staff') — Taste Mafiaa</title>
<link rel="manifest" href="/manifest.webmanifest">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,700;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css','resources/js/app.js'])
</head><body>
<div class="admin">
  <aside class="admin-side">
    <a class="wordmark" href="/admin">Taste Mafiaa</a>
    <a href="/admin" class="{{ request()->is('admin')?'active':'' }}">📊 <span>Dashboard</span></a>
    <a href="/admin/pos" class="{{ request()->is('admin/pos')?'active':'' }}">🧾 <span>POS</span></a>
    <a href="/admin/tables" class="{{ request()->is('admin/tables')?'active':'' }}">🪑 <span>Tables</span></a>
    <a href="/admin/catalogue" class="{{ request()->is('admin/catalogue')?'active':'' }}">🍔 <span>Catalogue</span></a>
    <a href="/admin/offers" class="{{ request()->is('admin/offers')?'active':'' }}">🏷️ <span>Offers</span></a>
    <a href="/admin/expenses" class="{{ request()->is('admin/expenses')?'active':'' }}">💸 <span>Expenses</span></a>
    <a href="/admin/shifts" class="{{ request()->is('admin/shifts')?'active':'' }}">⏱️ <span>Shifts</span></a>
    <a href="/admin/customers" class="{{ request()->is('admin/customers')?'active':'' }}">👥 <span>Customers</span></a>
    <a href="/admin/approvals" class="{{ request()->is('admin/approvals')?'active':'' }}">✅ <span>Approvals</span></a>
    <a href="/admin/printers" class="{{ request()->is('admin/printers')?'active':'' }}">🖨️ <span>Printers</span></a>
    <a href="/admin/reports" class="{{ request()->is('admin/reports')?'active':'' }}">📈 <span>Reports</span></a>
    @if(auth()->user()?->isOwner())
    <a href="/admin/cms" class="{{ request()->is('admin/cms')?'active':'' }}">🎨 <span>Website/CMS</span></a>
    <a href="/admin/staff" class="{{ request()->is('admin/staff')?'active':'' }}">🔑 <span>Staff</span></a>
    @endif
    <form method="post" action="{{ route('admin.logout') }}" style="margin-top:20px">@csrf<button class="btn btn-ghost btn-sm" style="color:#fff;border-color:#555;width:100%">Logout</button></form>
  </aside>
  <main class="admin-main">
    <div class="admin-top">
      <h1 style="font-size:1.8rem;font-style:italic;text-transform:uppercase">@yield('title')</h1>
      <div style="font-size:.85rem;color:var(--ink-soft)"><span class="conn-dot" id="conn"></span><span id="conn-t">online</span> · {{ auth()->user()->name }} ({{ auth()->user()->role }}) · <span id="clock"></span></div>
    </div>
    @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>
</div>
<script>
setInterval(()=>{document.getElementById('clock').textContent=new Date().toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata'})},1000);
const c=()=>{document.getElementById('conn').className='conn-dot'+(navigator.onLine?'':' off');document.getElementById('conn-t').textContent=navigator.onLine?'online':'OFFLINE'};
addEventListener('online',c);addEventListener('offline',c);c();
if('serviceWorker'in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
</script>
@stack('scripts')
</body></html>
