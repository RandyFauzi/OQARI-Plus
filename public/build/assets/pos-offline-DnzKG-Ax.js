var e=`snapshots`,t=`outbox`,n=new Map,r=new Map;function i(){return typeof indexedDB<`u`}function a(){return i()?new Promise((n,r)=>{let i=indexedDB.open(`oqari_pos_offline_v1`,1);i.onupgradeneeded=()=>{let n=i.result;n.objectStoreNames.contains(e)||n.createObjectStore(e,{keyPath:`scopeKey`}),n.objectStoreNames.contains(t)||n.createObjectStore(t,{keyPath:`request_id`}).createIndex(`scopeKey`,`scopeKey`,{unique:!1})},i.onsuccess=()=>n(i.result),i.onerror=()=>r(i.error)}):Promise.resolve(null)}async function o(e,t,n){let r=await a();return r?new Promise((i,a)=>{let o=r.transaction(e,t),s=o.objectStore(e),c;try{c=n(s,e=>{c=e})}catch(e){a(e);return}o.oncomplete=()=>i(c),o.onerror=()=>a(o.error),o.onabort=()=>a(o.error||Error(`IndexedDB transaction aborted`))}):n(null)}function s(e,t=null){return`${e||`default`}:${t||`main`}`}function c(e=new Date){return`OFF-${String(e.getHours()).padStart(2,`0`)}${String(e.getMinutes()).padStart(2,`0`)}-${Math.random().toString(36).slice(2,6).toUpperCase()}`}async function l(t,r){let a={scopeKey:t,savedAt:new Date().toISOString(),...r};return i()?(await o(e,`readwrite`,e=>{e.put(a)}),a):(n.set(t,a),a)}async function u(t){return i()?o(e,`readonly`,(e,n)=>{let r=e.get(t);r.onsuccess=()=>n(r.result||null)}):n.get(t)||null}async function d(e,{requestId:n,payload:a,summary:s={},receipt:l={}}){let u=new Date().toISOString(),d={request_id:n,scopeKey:e,local_receipt_no:c(),client_created_at:u,payload:a,summary:s,receipt:l,status:`pending`,attempts:0,last_error:null};return i()?(await o(t,`readwrite`,e=>{e.put(d)}),d):(r.set(n,d),d)}async function f(e){return i()?(await o(t,`readwrite`,t=>{t.put(e)}),e):(r.set(e.request_id,e),e)}async function p(e){i()?await o(t,`readwrite`,t=>{t.delete(e)}):r.delete(e)}async function m(e){let n=[];return n=i()?await o(t,`readonly`,(t,n)=>{let r=t.index(`scopeKey`).getAll(e);r.onsuccess=()=>n(r.result||[])}):Array.from(r.values()).filter(t=>t.scopeKey===e),n.sort((e,t)=>String(e.client_created_at).localeCompare(String(t.client_created_at)))}function h(e){if(typeof navigator<`u`&&navigator.onLine===!1)return!0;if(!e)return!1;if(e.name===`TypeError`||e.name===`AbortError`)return!0;let t=String(e.message||``).toLowerCase();return t.includes(`failed to fetch`)||t.includes(`networkerror`)||t.includes(`network request failed`)||t.includes(`load failed`)}async function g(e,t,{onProgress:n}={}){let r=await m(e),i={synced:0,failed:0,remaining:r.length,pausedForAuth:!1,networkInterrupted:!1,syncedOrders:[]};for(let e of r){let r={...e,status:`syncing`,attempts:(e.attempts||0)+1};await f(r),n&&n(r);try{let n=await t({...e.payload,request_id:e.request_id,offline_created_at:e.client_created_at,local_receipt_no:e.local_receipt_no,is_offline_sync:!0});if(n&&n.status===401||n?.status===419){await f({...r,status:`pending`,last_error:`Sesi berakhir. Silakan login ulang.`}),i.pausedForAuth=!0;break}if(n&&n.ok===!1){let e=n.message||`Gagal sinkronisasi pesanan.`;await f({...r,status:`failed`,last_error:e}),i.failed+=1;continue}await p(e.request_id),i.synced+=1,--i.remaining,i.syncedOrders.push({request_id:e.request_id,local_receipt_no:e.local_receipt_no,server_order_id:n?.order_id??null})}catch(e){if(e?.status===401||e?.status===419){await f({...r,status:`pending`,last_error:`Sesi berakhir. Silakan login ulang.`}),i.pausedForAuth=!0;break}if(h(e)){await f({...r,status:`pending`,last_error:null}),i.networkInterrupted=!0;break}await f({...r,status:`failed`,last_error:e?.message||`Validasi gagal di server.`}),i.failed+=1}}return i}function _(e){return String(e??``).replace(/&/g,`&amp;`).replace(/</g,`&lt;`).replace(/>/g,`&gt;`).replace(/"/g,`&quot;`).replace(/'/g,`&#39;`)}function v(e,t={},n=`customer`){let r=e=>`Rp `+Math.round(Number(e||0)).toLocaleString(`id-ID`),i=Array.isArray(e.items)?e.items:[],a=(e.created_at?new Date(e.created_at):new Date).toLocaleString(`id-ID`,{day:`2-digit`,month:`short`,year:`numeric`,hour:`2-digit`,minute:`2-digit`}),o=i.map(e=>{let t=Array.isArray(e.modifiers)&&e.modifiers.length?`<div class="meta">+ ${e.modifiers.map(e=>_(typeof e==`object`?e.name:e)).join(`, `)}</div>`:``,i=e.variant?` (${_(e.variant)})`:``,a=e.notes?`<div class="meta">Catatan: ${_(e.notes)}</div>`:``,o=n===`kitchen`?``:`<div class="line"><span>${e.qty} x ${r(e.unit_price)}</span><span>${r(e.subtotal)}</span></div>`;return`<div class="item">
            <div class="item-name">${e.qty}x ${_(e.name)}${i}</div>
            ${t}${a}${o}
        </div>`}).join(``),s=n===`kitchen`?``:`
        <hr>
        <div class="line"><span>Subtotal</span><span>${r(e.subtotal)}</span></div>
        ${Number(e.discount_amount||0)>0?`<div class="line"><span>Diskon</span><span>-${r(e.discount_amount)}</span></div>`:``}
        <div class="line total"><span>TOTAL</span><span>${r(e.grand_total)}</span></div>
        <div class="line"><span>Bayar (${_(e.payment_label||e.payment_method||`CASH`)})</span><span>${r(e.amount_paid)}</span></div>
        <div class="line"><span>Kembali</span><span>${r(e.change)}</span></div>
    `;return`<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Struk Offline ${_(e.local_receipt_no)}</title>
    <style>
        @page { margin: 4mm; size: 58mm auto; }
        body { font-family: monospace; font-size: 12px; width: 54mm; margin: 0 auto; color: #111; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .meta { font-size: 10px; color: #444; }
        .item { margin: 6px 0; }
        .item-name { font-weight: bold; }
        .line { display: flex; justify-content: space-between; gap: 8px; }
        .total { font-weight: bold; font-size: 13px; margin-top: 4px; }
        hr { border: 0; border-top: 1px dashed #666; margin: 8px 0; }
    </style></head><body>
        <div class="center">
            <div class="bold" style="font-size:14px;">${_(t.name||`OQARI CAFE`)}</div>
            ${t.address?`<div class="meta">${_(t.address)}</div>`:``}
            <div class="meta">${n===`kitchen`?`TIKET DAPUR (OFFLINE)`:`STRUK OFFLINE`}</div>
        </div>
        <hr>
        <div>No: <strong>${_(e.local_receipt_no||`OFFLINE`)}</strong></div>
        <div>Tgl: ${_(a)}</div>
        ${e.customer_name?`<div>Pelanggan: ${_(e.customer_name)}</div>`:``}
        ${e.merchant_label?`<div>Kanal: ${_(e.merchant_label)}${e.merchant_order_code?` · ${_(e.merchant_order_code)}`:``}</div>`:``}
        ${e.table?`<div>Meja: ${_(e.table)}</div>`:``}
        <hr>
        ${o}
        ${s}
        <hr>
        <div class="center meta">${_(t.receipt_footer||`Terima kasih! (Menunggu sinkronisasi)`)}</div>
    </body></html>`}typeof window<`u`&&(window.oqariPosOffline={buildScopeKey:s,saveCatalogSnapshot:l,loadCatalogSnapshot:u,queueOfflineOrder:d,updateOutboxOrder:f,removeOutboxOrder:p,listOutboxOrders:m,isLikelyNetworkError:h,syncOutboxOrders:g,buildOfflineReceiptHtml:v});