#!/usr/bin/env node
/**
 * Taste Mafiaa — paired local print connector (counter machine).
 * Polls the Laravel app for authorised print jobs and routes them to devices.
 *
 * Setup:
 *   node connector.mjs --url https://your-site.test --token <PRINT_CONNECTOR_TOKEN> [--kind kitchen]
 * Env: TM_URL, TM_TOKEN, TM_KIND, TM_PRINTER_ID, TM_MOCK=1 (mock printer)
 *
 * ESC/POS output: writes bytes to the destination configured per printer
 * (file path, /dev/usb/lp0, or TCP host:port). Mock mode writes ./out/*.txt.
 */
import fs from 'node:fs';
import net from 'node:net';
import path from 'node:path';

const args = Object.fromEntries(process.argv.slice(2).map(a=>a.replace(/^--/,'').split('=')));
const BASE = (args.url||process.env.TM_URL||'http://localhost:8000').replace(/\/$/,'');
const TOKEN = args.token||process.env.TM_TOKEN||'';
const KIND = args.kind||process.env.TM_KIND||'';
const MOCK = !!(args.mock||process.env.TM_MOCK);
const POLL = +(args.interval||3000);
if(!TOKEN){console.error('Missing --token');process.exit(1)}
fs.mkdirSync('out',{recursive:true});

const H = {Authorization:`Bearer ${TOKEN}`,'Content-Type':'application/json'};
const money = p => 'Rs.'+(p/100).toFixed(2);

function escpos(job){
  // minimal ESC/POS: init, bold centre header, lines, cut
  const L=[];
  const esc=s=>Buffer.from(s);
  L.push(esc('\x1B\x40\x1B\x61\x01\x1B\x45\x01')); // init, centre, bold
  const p=job.payload;
  L.push(esc(`*** ${p.type||'KOT'} ${p.kot_no||''} ***\n`));
  L.push(esc('\x1B\x45\x00\x1B\x61\x00'));
  L.push(esc(`Table/Pickup: ${p.table||p.pickup||'-'}  Time:${p.time||''}\n`));
  L.push(esc(`Ref: ${p.reference||''}\n--------------------------------\n`));
  if(job.kind==='kot'){
    for(const l of p.lines||[]){
      L.push(esc(`\x1B\x45\x01${l.qty}x ${l.name}${l.variant?' ('+l.variant+')':''}\x1B\x45\x00\n`));
      (l.options||[]).forEach(o=>L.push(esc(`   + ${o}\n`)));
      if(l.instructions)L.push(esc(`   NOTE: ${l.instructions}\n`));
    }
  } else {
    (p.lines||[]).forEach(l=>L.push(esc(`${l.label} x${l.qty}  ${money(l.total)}\n`)));
    L.push(esc(`--------------------------------\nTOTAL ${money(p.total_paise||0)}\n`));
    (p.payments||[]).forEach(pm=>L.push(esc(`${pm.method}: ${money(pm.amount)}\n`)));
  }
  if(job.reprint)L.push(esc('\n** REPRINT **\n'));
  L.push(esc('\n\n\x1D\x56\x41\x03')); // feed + cut
  return Buffer.concat(L);
}

async function writeToPrinter(buf, dest){
  if(MOCK||!dest||dest==='mock'){
    const f=`out/job-${Date.now()}.txt`;
    fs.writeFileSync(f,buf.toString('utf8').replace(/[\x00-\x08\x0b-\x1f]/g,''));
    return {ok:true,dest:f};
  }
  if(dest.includes(':')){ // TCP host:port
    const [h,pt]=dest.split(':');
    await new Promise((res,rej)=>{const s=net.createConnection(+pt,h,()=>{s.write(buf,()=>{s.end();res()})});s.on('error',rej);setTimeout(()=>rej(new Error('timeout')),5000)});
    return{ok:true};
  }
  fs.writeFileSync(dest,buf); // device path
  return{ok:true};
}

async function tick(){
  try{
    const r=await fetch(`${BASE}/api/print/claim`,{method:'POST',headers:H,body:JSON.stringify({kind:KIND||undefined})});
    const {job}=await r.json();
    if(!job)return;
    const buf=escpos(job);
    try{
      const res=await writeToPrinter(buf, job.printer_destination||'mock');
      await fetch(`${BASE}/api/print/${job.id}/ack`,{method:'POST',headers:H,body:JSON.stringify({claim_token:job.claim_token,ok:true})});
      console.log(`printed job ${job.id}`);
    }catch(e){
      // output uncertain — paper may have printed before failure
      await fetch(`${BASE}/api/print/${job.id}/ack`,{method:'POST',headers:H,body:JSON.stringify({claim_token:job.claim_token,ok:false,uncertain:true,error:String(e)})});
      console.error(`uncertain job ${job.id}:`,e.message);
    }
  }catch(e){console.error('poll error:',e.message)}
}
setInterval(async()=>{await fetch(`${BASE}/api/print/heartbeat`,{method:'POST',headers:H,body:'{}'}).catch(()=>{})},15000);
console.log(`connector → ${BASE} kind=${KIND||'any'} mock=${MOCK}`);
setInterval(tick,POLL);tick();
