const CACHE='tm-v1';
const ASSETS=['/build/assets/app.css'];
self.addEventListener('install',e=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(clients.claim()));
// Network-first for app pages & API (never cache staff/payment responses publicly); cache-only for built assets
self.addEventListener('fetch',e=>{
  const u=new URL(e.request.url);
  if(e.request.method!=='GET')return;
  if(u.pathname.startsWith('/build/')||u.pathname.startsWith('/storage/')||u.pathname.startsWith('/icons/')){
    e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request).then(res=>{const c=res.clone();caches.open(CACHE).then(cc=>cc.put(e.request,c));return res})));
    return;
  }
  if(u.pathname.startsWith('/admin')||u.pathname.startsWith('/t/')||u.pathname==='/'){
    e.respondWith(fetch(e.request).catch(()=>caches.match(e.request)));
  }
});
