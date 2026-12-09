const $=id=>document.getElementById(id);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const pad=n=>String(n).padStart(2,'0');
const ts=()=>{const d=new Date();return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`};
function toast(m,t){const e=document.createElement('div');e.className='toast '+(t||'');e.textContent=m;$('toasts').appendChild(e);setTimeout(()=>e.remove(),3200)}
function tog(id){const e=$(id);e.style.display=e.style.display==='block'?'none':'block';if(id==='rec-f'||id==='bg-f')fillBgySelects()}

// Leaflet's stylesheet can't load from unpkg under the page's CSP, so the few rules it needs are inlined.


// ── DATA (loaded from PHP/MySQL by database.js) ──
const classify=p=>p>=70?'High':p>=40?'Moderate':'Low'; // 70%+ High · 40–69.99% Moderate · below 40% Low
const LC={High:'#a4322a',Moderate:'#c76b1f',Low:'#2f7d3c'},LK={High:'high',Moderate:'mod',Low:'vlow'};
const BARANGAYS=[];
let RECORDS=[],HOUSEHOLDS=[],ACCOUNTS=[],LOGS=[],NOTIFS=[];
let cur=null;
const isAdmin=()=>cur&&cur.role==='Administrator';
// Phone access is reserved for Brgy Staff; Administrator and Barangay accounts are computer-only.
const isPhone=()=>/Android.+Mobile|iPhone|iPod|Windows Phone/i.test(navigator.userAgent)||(matchMedia('(max-width:768px)').matches&&matchMedia('(pointer:coarse)').matches);
const PHONE_MSG='Phone access is only available to Brgy Staff accounts. Please log in on a computer.';

// Device + IP shown in System Logs. A browser can only read the device from its user-agent (it cannot tell a PC from a laptop,
// and iPhones do not expose the exact model). The IP comes from a public IP service; a PHP backend should record REMOTE_ADDR instead.
const CLIENT={device:'Unknown device',ip:'Detecting…'};
(function(){
 const ua=navigator.userAgent;
 const br=/Edg\//.test(ua)?'Edge':/OPR\//.test(ua)?'Opera':/Firefox\//.test(ua)?'Firefox':/Chrome\//.test(ua)?'Chrome':/Safari\//.test(ua)?'Safari':'Browser';
 let d='Unknown device';
 if(/iPhone/.test(ua))d='iPhone';
 else if(/iPad/.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1))d='iPad';
 else if(/Android/.test(ua)){const m=ua.match(/Android[^;]*;\s*([^;)]+)/),mod=m&&m[1].replace(/\s*Build.*/,'').trim();d='Android '+(/Mobile/.test(ua)?'phone':'tablet')+(mod&&mod!=='K'?' · '+mod:'')}
 else if(/Windows/.test(ua))d='Windows PC/Laptop';
 else if(/Macintosh/.test(ua))d='Mac';
 else if(/CrOS/.test(ua))d='Chromebook';
 else if(/Linux/.test(ua))d='Linux PC/Laptop';
 CLIENT.device=d+' · '+br;
 if(navigator.userAgentData&&navigator.userAgentData.getHighEntropyValues)navigator.userAgentData.getHighEntropyValues(['model']).then(v=>{if(v.model)CLIENT.device='Android · '+v.model+' · '+br}).catch(()=>{});
 CLIENT.ip='—';
})();
function logEvent(type,action){LOGS.unshift({t:ts(),user:cur?cur.username:'—',role:cur?cur.role:'—',type,action,device:CLIENT.device,ip:CLIENT.ip})}

const myHH=()=>isAdmin()?HOUSEHOLDS:HOUSEHOLDS.filter(h=>h.barangay===cur.barangay);
function hhPov(h){const pc=h.income/Math.max(1,h.members);return pc<2775?'Poor':pc<4163?'Near-poor':'Non-poor'} // illustrative per-capita monthly thresholds
const SC={Approved:'#2f7d3c','Under Review':'#c76b1f',Submitted:'#c9a227',Returned:'#a4322a',Draft:'#93a294'},SK={Approved:'vlow','Under Review':'mod',Submitted:'low',Returned:'high',Draft:'draft'};
const spill=s=>`<span class="pill ${SK[s]}">${s}</span>`;

// ── ROLES & NAV ──
const NAV={dashboard:['🏠','Dashboard','Municipal poverty overview'],'system-logs':['🧾','System Logs','Activity and user logs'],'ai-analysis':['🤖','AI Analysis','Forecasting and prediction'],'ai-reports':['📄','Reports','Tables of AI analysis'],'poverty-data':['📊','Poverty Data','Historical records and barangay indicators'],users:['👥','Users','Manage system accounts'],
forms:['📝','Forms','Household information records'],geotag:['📍','Geotagging','Tag household locations with live GPS'],
'brgy-dashboard':['🏠','Dashboard','Barangay progress and trend analysis'],'brgy-reports':['📄','Reports','Trends, review and action on staff submissions'],'map-view':['🗺️','GIS Map','Areas visited by staff'],notifications:['🔔','Notifications','Alerts on submitted forms'],profile:['👤','My Profile','Edit your name, details and password']};
const ROLE_VIEWS={Administrator:['dashboard','system-logs','ai-analysis','ai-reports','poverty-data','users','profile'],'Brgy Staff':['forms','geotag','profile'],Barangay:['brgy-dashboard','brgy-reports','map-view','notifications','profile']};
const canView=n=>!!cur&&ROLE_VIEWS[cur.role].includes(n);

function buildNav(){
 $('nav').innerHTML=ROLE_VIEWS[cur.role].map(v=>`<button class="nl" data-v="${v}" onclick="showView('${v}')"><span>${NAV[v][0]}</span>${NAV[v][1]}${v==='notifications'?'<span class="nb" id="nbadge" style="display:none"></span>':''}</button>`).join('');
 $('bnav').innerHTML=cur.role==='Brgy Staff'?ROLE_VIEWS[cur.role].map(v=>`<button class="bn" data-v="${v}" onclick="showView('${v}')"><span>${NAV[v][0]}</span>${NAV[v][1].replace('Geotagging','Geotag').replace('My Profile','Profile')}</button>`).join(''):'';
 badge();
}
function showView(n){
 if(cur&&cur.role!=='Brgy Staff'&&isPhone()){toast(PHONE_MSG);logout();$('lerr').textContent=PHONE_MSG;$('lerr').classList.add('show');return}
 if(!canView(n)){toast('You do not have access to that page.');return}
 if(n!=='geotag')stopLive(true); // stop GPS tracking when leaving the geotag page (saves battery)
 document.querySelectorAll('.view').forEach(v=>v.classList.remove('act'));$('view-'+n).classList.add('act');
 document.querySelectorAll('.nl,.bn').forEach(b=>b.classList.toggle('act',b.dataset.v===n));
 $('tt').textContent=NAV[n][1];$('ts').textContent=NAV[n][2];
 ({dashboard:renderAdminDash,'system-logs':renderLogs,'ai-analysis':renderAI,'ai-reports':renderAIReports,'poverty-data':renderPD,users:renderUsers,forms:renderForms,geotag:renderGeoList,'brgy-dashboard':renderBD,'brgy-reports':renderBR,notifications:renderNotifs,profile:renderProfile}[n]||(()=>{}))();
 if(innerWidth<=768&&$('sb').classList.contains('on'))toggleSb();
 setTimeout(refreshMaps,60);
}
function toggleSb(){$('sb').classList.toggle('on');$('ov').classList.toggle('on')}

// ── ADMIN: DASHBOARD ──
function renderAdminDash(){
 const c={High:0,Moderate:0,Low:0};BARANGAYS.forEach(b=>c[classify(b.pct)]++);
 $('s-high').textContent=c.High;$('s-mod').textContent=c.Moderate;$('s-low').textContent=c.Low;
 $('avg').textContent=(BARANGAYS.reduce((s,b)=>s+b.pct,0)/Math.max(1,BARANGAYS.length)).toFixed(2)+'%';
 $('top-body').innerHTML=[...BARANGAYS].sort((a,b)=>b.pct-a.pct).slice(0,5).map((b,i)=>`<tr><td>${i+1}</td><td>${esc(b.name)}</td><td><span class="pill ${LK[classify(b.pct)]}">${classify(b.pct)}</span></td><td>${b.pct}%</td></tr>`).join('');
 $('chip').textContent=`${BARANGAYS.length} Barangays Tracked`;
}

// ── ADMIN: SYSTEM LOGS ──
function renderLogs(){
 const q=$('lg-q').value.toLowerCase(),t=$('lg-t').value;
 $('lg-body').innerHTML=LOGS.filter(l=>(!t||l.type===t)&&(l.user+' '+l.action+' '+(l.device||'')+' '+(l.ip||'')).toLowerCase().includes(q)).map(l=>`<tr><td>${l.t}</td><td><span class="pill ${l.type==='User'?'low':'vlow'}">${l.type}</span></td><td>${esc(l.user)}</td><td>${esc(l.role)}</td><td>${esc(l.device||'—')}</td><td>${esc(l.ip||'—')}</td><td>${esc(l.action)}</td></tr>`).join('')||'<tr><td colspan="7" class="sub" style="text-align:center;padding:22px">No log entries.</td></tr>';
}

// ── LINEAR REGRESSION + SHARED TREND CHARTS ──
function regress(name){return regressPts(RECORDS.filter(r=>r.barangay===name&&r.hh>0).map(r=>({x:r.year,y:r.mag/r.hh*100})).sort((a,b)=>a.x-b.x))}
function regressPts(pts){
 const n=pts.length;if(n<2)return null;
 const mx=pts.reduce((s,p)=>s+p.x,0)/n,my=pts.reduce((s,p)=>s+p.y,0)/n;
 const sxx=pts.reduce((s,p)=>s+(p.x-mx)**2,0),sxy=pts.reduce((s,p)=>s+(p.x-mx)*(p.y-my),0);
 const slope=sxy/sxx,ic=my-slope*mx,sst=pts.reduce((s,p)=>s+(p.y-my)**2,0),sse=pts.reduce((s,p)=>s+(p.y-(ic+slope*p.x))**2,0);
 const lx=pts[n-1].x,cl=v=>Math.max(0,Math.min(100,v));
 return{pts,n,slope,r2:sst?1-sse/sst:null,fut:[1,2,3].map(i=>({x:lx+2*i,y:cl(ic+slope*(lx+2*i))}))};
}
function regressAll(){ // all barangays combined, only years where every barangay has a record
 const pts=[...new Set(RECORDS.map(r=>r.year))].sort().map(y=>{
  const rs=RECORDS.filter(r=>r.year===y&&BARANGAYS.some(b=>b.name===r.barangay));
  if(!BARANGAYS.length||rs.length!==BARANGAYS.length)return null;
  const hh=rs.reduce((s,r)=>s+r.hh,0),mag=rs.reduce((s,r)=>s+r.mag,0);
  return hh>0?{x:y,y:mag/hh*100}:null}).filter(Boolean);
 return regressPts(pts);
}
function trendSVG(r){
 const {pts,fut,n}=r,all=pts.concat(fut),W=560,H=240,L=40,R=16,T=14,B=30,x0=all[0].x,x1=all[all.length-1].x;
 const sx=x=>L+(x-x0)/(x1-x0)*(W-L-R),sy=y=>T+(1-y/100)*(H-T-B),P=a=>a.map((p,i)=>`${i?'L':'M'}${sx(p.x).toFixed(1)},${sy(p.y).toFixed(1)}`).join(' ');
 const grid=[0,25,50,75,100].map(v=>`<line class="gl" x1="${L}" x2="${W-R}" y1="${sy(v)}" y2="${sy(v)}"/><text class="tx" x="${L-6}" y="${sy(v)+4}" font-size="10" text-anchor="end">${v}%</text>`).join('');
 const dots=(a,c,h)=>a.map(p=>`<circle cx="${sx(p.x)}" cy="${sy(p.y)}" r="4.5" fill="${h?'var(--surface)':c}" stroke="${c}" stroke-width="2"/><text x="${sx(p.x)}" y="${sy(p.y)-9}" font-size="10" font-weight="600" text-anchor="middle" fill="${c}">${p.y.toFixed(1)}%</text><text class="tx2" x="${sx(p.x)}" y="${H-10}" font-size="10" text-anchor="middle">${p.x}</text>`).join('');
 return `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:auto;display:block">${grid}<rect x="${sx(pts[n-1].x)}" y="${T}" width="${W-R-sx(pts[n-1].x)}" height="${H-T-B}" fill="rgba(185,134,47,.1)"/><path d="${P(pts)}" fill="none" stroke="#1f6b34" stroke-width="2.5"/><path d="${P([pts[n-1]].concat(fut))}" fill="none" stroke="#b9862f" stroke-width="2.5" stroke-dasharray="6 5"/>${dots(pts,'#1f6b34')}${dots(fut,'#b9862f',1)}</svg><div class="lg"><span><b style="color:#1f6b34">━</b> Recorded</span><span><b style="color:#b9862f">╌</b> Forecast (shaded)</span></div>`;
}
const PAL=['#a4322a','#c76b1f','#1f6b34','#1a73e8','#7b1fa2','#00838f','#6d4c41','#455a64'];
function multiSVG(){
 const rs=BARANGAYS.map(b=>({n:b.name,r:regress(b.name)})).filter(x=>x.r);
 if(!rs.length)return '<div class="sub" style="padding:22px;text-align:center">Not enough survey years yet.</div>';
 const W=560,H=260,L=40,R=16,T=14,B=30,xs=[...new Set(rs.flatMap(x=>x.r.pts.concat(x.r.fut).map(p=>p.x)))].sort((a,b)=>a-b),x0=xs[0],x1=xs[xs.length-1];
 const sx=x=>L+(x-x0)/(x1-x0)*(W-L-R),sy=y=>T+(1-y/100)*(H-T-B),P=a=>a.map((p,i)=>`${i?'L':'M'}${sx(p.x).toFixed(1)},${sy(p.y).toFixed(1)}`).join(' ');
 const grid=[0,25,50,75,100].map(v=>`<line class="gl" x1="${L}" x2="${W-R}" y1="${sy(v)}" y2="${sy(v)}"/><text class="tx" x="${L-6}" y="${sy(v)+4}" font-size="10" text-anchor="end">${v}%</text>`).join('');
 const yrs=xs.map(x=>`<text class="tx2" x="${sx(x)}" y="${H-10}" font-size="10" text-anchor="middle">${x}</text>`).join('');
 const last=Math.max(...rs.map(x=>x.r.pts[x.r.n-1].x));
 const lines=rs.map((x,i)=>{const c=PAL[i%PAL.length],l=x.r.pts[x.r.n-1];
  return `<path d="${P(x.r.pts)}" fill="none" stroke="${c}" stroke-width="2.2"/><path d="${P([l].concat(x.r.fut))}" fill="none" stroke="${c}" stroke-width="2.2" stroke-dasharray="5 4"/>`+x.r.pts.concat(x.r.fut).map(p=>`<circle cx="${sx(p.x)}" cy="${sy(p.y)}" r="3" fill="${c}"/>`).join('')}).join('');
 return `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:auto;display:block">${grid}<rect x="${sx(last)}" y="${T}" width="${W-R-sx(last)}" height="${H-T-B}" fill="rgba(185,134,47,.1)"/>${yrs}${lines}</svg><div class="lg">${rs.map((x,i)=>`<span><b style="color:${PAL[i%PAL.length]}">●</b> ${esc(x.n)}</span>`).join('')}<span>╌ Forecast (shaded)</span></div>`;
}
function renderAll(){
 const o=regressAll(),c=$('all-chart');
 if(!o){c.innerHTML='<div class="sub" style="padding:22px;text-align:center">The overall prediction needs at least 2 survey years in which every barangay has a record.</div>';$('all-note').textContent=''}
 else{const d=dirTxt(o);c.innerHTML=trendSVG(o);
  $('all-note').innerHTML=`All ${BARANGAYS.length} barangays combined: <b class="${d[1]}">${d[0].slice(2).toLowerCase()}</b> at ${o.slope>=0?'+':''}${o.slope.toFixed(2)} pp per year over ${o.n} survey years (R² ${o.r2===null?'n/a':o.r2.toFixed(2)}). The next survey (${o.fut[0].x}) is projected at <b>${o.fut[0].y.toFixed(1)}%</b> — ${classify(o.fut[0].y)} poverty.`}
 $('multi-chart').innerHTML=multiSVG();
 const rows=BARANGAYS.map(b=>({n:b.name,r:regress(b.name)})).filter(x=>x.r).sort((a,b)=>b.r.fut[0].y-a.r.fut[0].y);
 if(o)rows.push({n:'ALL BARANGAYS',r:o,all:true});
 $('all-h').innerHTML=rows.length?'<th>#</th><th>Barangay</th><th>Latest %</th><th>Trend (pp/yr)</th><th>Direction</th>'+rows[0].r.fut.map(f=>`<th>${f.x} (forecast)</th>`).join('')+'<th>Predicted level</th>':'';
 $('all-body').innerHTML=rows.map((x,i)=>{const r=x.r,d=dirTxt(r);
  return `<tr${x.all?' style="background:var(--s2);font-weight:700"':''}><td>${x.all?'—':i+1}</td><td><b>${esc(x.n)}</b></td><td>${r.pts[r.n-1].y.toFixed(1)}%</td><td>${r.slope>=0?'+':''}${r.slope.toFixed(2)}</td><td><span class="${d[1]}">${d[0]}</span></td>${r.fut.map(f=>`<td>${f.y.toFixed(1)}%</td>`).join('')}<td><span class="pill ${LK[classify(r.fut[0].y)]}">${classify(r.fut[0].y)}</span></td></tr>`}).join('')||'<tr><td colspan="9" class="sub" style="text-align:center;padding:22px">Not enough survey years yet.</td></tr>';
}
function renderAI(){
 renderAll();
 const s=$('fc-b'),prev=s.value;s.innerHTML=BARANGAYS.map(b=>`<option>${esc(b.name)}</option>`).join('');if(BARANGAYS.some(b=>b.name===prev))s.value=prev;
 const r=regress(s.value),ch=$('fc-chart');
 if(!r){ch.innerHTML='<div class="sub" style="padding:22px;text-align:center">Add at least 2 survey years for this barangay to generate a forecast.</div>';$('fc-note').textContent='';return}
 ch.innerHTML=trendSVG(r);
 $('fc-note').textContent=`Trend: ${r.slope>=0?'+':''}${r.slope.toFixed(2)} percentage points per year across ${r.n} survey years (R² = ${r.r2===null?'n/a':r.r2.toFixed(2)}). Next survey (${r.fut[0].x}) is predicted at ${r.fut[0].y.toFixed(1)}% — ${classify(r.fut[0].y)} poverty.`;
}
function renderAIReports(){
 let a='',c='',hdr='';
 BARANGAYS.forEach(b=>{const r=regress(b.name);if(!r){a+=`<tr><td>${esc(b.name)}</td><td colspan="7" class="sub">Needs at least 2 survey years</td></tr>`;return}
  const dir=Math.abs(r.slope)<0.1?'→ Stable':r.slope>0?'↑ Worsening':'↓ Improving';
  a+=`<tr><td><b>${esc(b.name)}</b></td><td>${r.n}</td><td>${r.pts[r.n-1].y.toFixed(1)}%</td><td>${r.slope>=0?'+':''}${r.slope.toFixed(2)}</td><td>${r.r2===null?'—':r.r2.toFixed(2)}</td><td>${dir}</td><td>${r.fut[0].y.toFixed(1)}% (${r.fut[0].x})</td><td><span class="pill ${LK[classify(r.fut[0].y)]}">${classify(r.fut[0].y)}</span></td></tr>`;
  hdr=hdr||`<th>Barangay</th>`+r.fut.map(f=>`<th>${f.x} (forecast)</th>`).join('');
  c+=`<tr><td><b>${esc(b.name)}</b></td>${r.fut.map(f=>`<td>${f.y.toFixed(1)}%</td>`).join('')}</tr>`});
 $('ar1').innerHTML=a;$('ar2').innerHTML=c;$('ar2h').innerHTML=hdr;
 $('ar3').innerHTML=[...RECORDS].sort((p,q)=>p.barangay.localeCompare(q.barangay)||p.year-q.year).map(r=>`<tr><td>${esc(r.barangay)}</td><td>${r.year}</td><td>${r.hh}</td><td>${r.mag}</td><td>${(r.mag/r.hh*100).toFixed(2)}%</td></tr>`).join('');
}

// ── BARANGAY TREND HELPERS ──
const NOREC='<div class="sub" style="padding:22px;text-align:center">Needs at least 2 survey years of records for this barangay (add them under Poverty Data).</div>';
function dirTxt(r){return Math.abs(r.slope)<0.1?['→ Stable','fl']:r.slope>0?['↑ Worsening','up']:['↓ Improving','dn']}
function trendSummary(name){
 const r=regress(name);if(!r)return '';const d=dirTxt(r);
 return `Poverty incidence in Brgy. ${esc(name)} is <b class="${d[1]}">${d[0].slice(2).toLowerCase()}</b> at ${r.slope>=0?'+':''}${r.slope.toFixed(2)} pp per year over ${r.n} surveys (R² ${r.r2===null?'n/a':r.r2.toFixed(2)}). The next survey (${r.fut[0].x}) is projected at <b>${r.fut[0].y.toFixed(1)}%</b> — ${classify(r.fut[0].y)}.`;
}
function povTrendTable(name){
 const rs=RECORDS.filter(r=>r.barangay===name&&r.hh>0).sort((a,b)=>a.year-b.year),r=regress(name);
 if(!rs.length)return '';
 const rows=rs.map((x,i)=>{const p=x.mag/x.hh*100,pr=i?rs[i-1].mag/rs[i-1].hh*100:null,d=pr===null?null:p-pr;
  return `<tr><td>${x.year}</td><td>${x.hh}</td><td>${x.mag}</td><td>${p.toFixed(2)}%</td><td>${d===null?'—':`<span class="${Math.abs(d)<.1?'fl':d>0?'up':'dn'}">${d>0?'↑ +':d<0?'↓ ':'→ '}${d.toFixed(2)} pp</span>`}</td><td>Recorded</td></tr>`}).join('');
 const fr=r?r.fut.map(f=>`<tr><td>${f.x}</td><td>—</td><td>—</td><td>${f.y.toFixed(2)}%</td><td>—</td><td><span class="pill ${LK[classify(f.y)]}">Forecast · ${classify(f.y)}</span></td></tr>`).join(''):'';
 return `<div class="tw"><table><thead><tr><th>Year</th><th>No. of HH</th><th>Poor HH</th><th>Poor HH %</th><th>Change vs prior</th><th>Type</th></tr></thead><tbody>${rows}${fr}</tbody></table></div>`;
}
function subDays(){ // submission activity grouped by date
 const days={};myHH().filter(h=>h.status!=='Draft').forEach(h=>{const d=days[h.date]=days[h.date]||{Submitted:0,'Under Review':0,Approved:0,Returned:0};d[h.status]++});
 return Object.keys(days).sort().map(k=>({d:k,...days[k],t:days[k].Submitted+days[k]['Under Review']+days[k].Approved+days[k].Returned}));
}
function subSVG(ds){
 if(!ds.length)return '<div class="sub" style="padding:22px;text-align:center">No submissions yet.</div>';
 const W=560,H=240,L=34,R=14,T=14,B=34,mx=Math.max(...ds.map(d=>d.t),1),bw=Math.min(54,(W-L-R)/ds.length*.6),st=(W-L-R)/ds.length,sy=v=>T+(1-v/mx)*(H-T-B);
 const ticks=[...new Set([0,Math.ceil(mx/2),mx])].map(v=>`<line class="gl" x1="${L}" x2="${W-R}" y1="${sy(v)}" y2="${sy(v)}"/><text class="tx" x="${L-6}" y="${sy(v)+4}" font-size="10" text-anchor="end">${v}</text>`).join('');
 const bars=ds.map((d,i)=>{let y0=H-B;const x=L+i*st+(st-bw)/2;let s='';
  ['Approved','Under Review','Submitted','Returned'].forEach(k=>{if(!d[k])return;const h=d[k]/mx*(H-T-B);y0-=h;s+=`<rect x="${x}" y="${y0}" width="${bw}" height="${h}" fill="${SC[k]}"/>`});
  return s+`<text x="${x+bw/2}" y="${y0-5}" font-size="10" font-weight="600" text-anchor="middle" class="tx2">${d.t}</text><text class="tx2" x="${x+bw/2}" y="${H-14}" font-size="10" text-anchor="middle">${d.d.slice(5)}</text>`}).join('');
 return `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:auto;display:block">${ticks}${bars}</svg><div class="lg">${['Approved','Under Review','Submitted','Returned'].map(k=>`<span><b style="color:${SC[k]}">■</b> ${k}</span>`).join('')}</div>`;
}
function subTable(ds){
 return `<div class="tw"><table><thead><tr><th>Date</th><th>Total submitted</th><th>Approved</th><th>Under review</th><th>Pending</th><th>Returned</th></tr></thead><tbody>${ds.map(d=>`<tr><td>${d.d}</td><td><b>${d.t}</b></td><td>${d.Approved}</td><td>${d['Under Review']}</td><td>${d.Submitted}</td><td>${d.Returned}</td></tr>`).join('')||'<tr><td colspan="6" class="sub" style="text-align:center;padding:18px">No submissions yet.</td></tr>'}</tbody></table></div>`;
}

// ── ADMIN: POVERTY DATA ──
function fillBgySelects(){const o=BARANGAYS.map(b=>`<option>${esc(b.name)}</option>`).join('');$('rb').innerHTML=o;$('ab').innerHTML=o}
function clearRecFilter(){$('rec-q').value='';$('rec-b').value='';$('rec-y').value='';renderPD()}
function renderPD(){
 const bs=$('rec-b'),prev=bs.value;bs.innerHTML='<option value="">All barangays</option>'+BARANGAYS.map(b=>`<option>${esc(b.name)}</option>`).join('');if(BARANGAYS.some(b=>b.name===prev))bs.value=prev;
 const q=$('rec-q').value.trim().toLowerCase(),fb=bs.value,fy=$('rec-y').value;
 const all=[...RECORDS].sort((a,b)=>a.barangay.localeCompare(b.barangay)||a.year-b.year);
 const rows=all.filter(r=>(!fb||r.barangay===fb)&&(!fy||String(r.year)===fy)&&(!q||(r.barangay+' '+r.year).toLowerCase().includes(q)));
 $('rec-count').textContent=`Showing ${rows.length} of ${all.length} records`;
 $('rec-body').innerHTML=rows.map(r=>`<tr><td><b>${esc(r.barangay)}</b></td><td>${r.year}</td><td>${r.hh}</td><td>${r.mag}</td><td>${(r.mag/r.hh*100).toFixed(2)}%</td><td><button class="ib d" onclick="delRec(${RECORDS.indexOf(r)})" aria-label="Delete record">🗑</button></td></tr>`).join('')||'<tr><td colspan="6" class="sub" style="text-align:center;padding:22px">No records match your search.</td></tr>';
 $('bg-body').innerHTML=BARANGAYS.map(b=>`<tr><td><b>${esc(b.name)}</b></td><td>${b.hh}</td><td><span class="pill ${LK[classify(b.pct)]}">${classify(b.pct)}</span></td><td>${b.pct}%</td><td><button class="ib d" onclick="delBgy('${esc(b.name)}')" aria-label="Remove barangay">🗑</button></td></tr>`).join('');
}
function saveRec(){
 const barangay=$('rb').value,year=+$('ry').value,hh=parseFloat($('rh').value),mag=parseFloat($('rm').value);
 if(!(hh>0)||isNaN(mag)){toast('Households and poor HH magnitude are required.');return}
 if(mag>hh){toast('Magnitude cannot exceed number of households.');return}
 const e=RECORDS.find(r=>r.barangay===barangay&&r.year===year);if(e){e.hh=hh;e.mag=mag}else RECORDS.push({barangay,year,hh,mag});
 logEvent('Activity',`Saved poverty record ${barangay} ${year}`);$('rh').value=$('rm').value='';tog('rec-f');renderPD();toast('Record saved.','ok');
}
function delRec(i){RECORDS.splice(i,1);logEvent('Activity','Deleted a poverty record');renderPD();toast('Record removed.','ok')}
function saveBgy(){
 const name=$('bn').value.trim(),pct=parseFloat($('bp').value),hh=parseInt($('bh').value,10),lat=parseFloat($('bla').value),lng=parseFloat($('blo').value);
 if(!name||[pct,hh,lat,lng].some(isNaN)){toast('All fields are required.');return}
 if(BARANGAYS.some(b=>b.name.toLowerCase()===name.toLowerCase())){toast('That barangay is already tracked.');return}
 BARANGAYS.push({name,pct,hh,lat,lng});logEvent('Activity','Added barangay '+name);['bn','bp','bh','bla','blo'].forEach(i=>$(i).value='');tog('bg-f');renderPD();toast('Barangay added.','ok');
}
function delBgy(n){if(!confirm('Remove '+n+' from the system?'))return;const i=BARANGAYS.findIndex(b=>b.name===n);BARANGAYS.splice(i,1);RECORDS=RECORDS.filter(r=>r.barangay!==n);logEvent('Activity','Removed barangay '+n);renderPD();toast('Barangay removed.','ok')}

// ── MY PROFILE ──
const initials=n=>(n||'?').trim().split(/\s+/).slice(0,2).map(w=>w[0]).join('').toUpperCase()||'?';
function updateUserUI(){$('un').textContent=cur.fullName||cur.username;$('ur').textContent=cur.role}
function renderProfile(){
 const a=cur;
 $('pf-name').value=a.fullName||'';$('pf-pos').value=a.position||'';$('pf-mail').value=a.email||'';$('pf-tel').value=a.phone||'';$('pf-addr').value=a.address||'';
 $('pf-user').value=a.username;$('pf-role').value=a.role;$('pf-brgy').value=a.barangay;
 ['pw-cur','pw-new','pw-cf'].forEach(i=>$(i).value='');
 $('p-av').textContent=initials(a.fullName||a.username);$('p-title').textContent=a.fullName||a.username;$('p-sub').textContent=a.role+' · '+a.barangay+(a.position?' · '+a.position:'');
}
function saveProfile(){
 const n=$('pf-name').value.trim(),m=$('pf-mail').value.trim(),t=$('pf-tel').value.trim();
 if(n.length<2){toast('Please enter your full name.');return}
 if(m&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m)){toast('Enter a valid email address.');return}
 if(t&&!/^[0-9+()\-\s]{7,15}$/.test(t)){toast('Enter a valid contact number.');return}
 Object.assign(cur,{fullName:n,position:$('pf-pos').value.trim(),email:m,phone:t,address:$('pf-addr').value.trim()});
 logEvent('User','Updated profile details');updateUserUI();renderProfile();toast('Profile updated.','ok');
}
// ── ADMIN: USERS ──
function toggleAcc(){fillBgySelects();const e=$('acc-f');e.style.display=e.style.display==='block'?'none':'block'}
function renderUsers(){
 $('us-body').innerHTML=ACCOUNTS.map(a=>`<tr><td><b>${esc(a.username)}</b>${a===cur?' <span class="sub">· YOU</span>':''}${a.fullName?`<div class="sub">${esc(a.fullName)}</div>`:''}</td><td>${a.role}</td><td>${esc(a.barangay)}</td><td><span class="pill ${a.status==='Active'?'vlow':'high'}">${a.status}</span></td><td>${a===cur?'—':`<button class="ib" onclick="toggleAcct('${esc(a.username)}')" aria-label="Suspend or activate">${a.status==='Active'?'⏸':'▶'}</button><button class="ib d" onclick="delAcct('${esc(a.username)}')" aria-label="Delete account">🗑</button>`}</td></tr>`).join('');
}
function createAcc(){
 const username=$('au').value.trim(),password=$('ap').value.trim();
 if(!username||!password){toast('Username and password are required.');return}
 if(ACCOUNTS.some(a=>a.username.toLowerCase()===username.toLowerCase())){toast('That username already exists.');return}
 ACCOUNTS.push({username,password,role:$('ar').value,barangay:$('ab').value,status:'Active'});logEvent('User','Created account '+username);$('au').value=$('ap').value='';toggleAcc();renderUsers();toast('Account created.','ok');
}
function toggleAcct(u){const a=ACCOUNTS.find(x=>x.username===u);a.status=a.status==='Active'?'Suspended':'Active';logEvent('User',`${a.status==='Active'?'Activated':'Suspended'} account ${u}`);renderUsers()}
function delAcct(u){if(!confirm('Delete account '+u+'?'))return;ACCOUNTS=ACCOUNTS.filter(a=>a.username!==u);logEvent('User','Deleted account '+u);renderUsers()}

// ── STAFF: FORMS (view / remove here; add & modify use the survey pop-up from serve.js) ──
const editable=h=>h.status==='Draft'||h.status==='Returned';
function renderForms(){
 const q=$('f-q').value.toLowerCase();
 $('f-body').innerHTML=myHH().filter(h=>(h.head+h.id).toLowerCase().includes(q)).map(h=>`<tr><td><b>${esc(h.head)}</b><div class="sub">${h.id} · ${esc(h.address)}</div></td><td data-l="Members">${h.members}</td><td data-l="Poverty">${hhPov(h)}</td><td data-l="Form">${spill(h.status)}</td><td data-l="Geotag">${h.lat?'📍 Tagged':'<span class="sub">—</span>'}</td>
 <td><button class="ib" onclick="viewHH('${h.id}')" title="View" aria-label="View">👁</button><button class="ib" onclick="openHH('${h.id}')" title="Modify" aria-label="Modify" ${editable(h)?'':'disabled'}>✏️</button><button class="ib d" onclick="delHH('${h.id}')" title="Remove" aria-label="Remove" ${editable(h)?'':'disabled'}>🗑</button></td></tr>`).join('')||'<tr><td colspan="6" class="sub" style="text-align:center;padding:22px">No household records yet.</td></tr>';
}
function openHH(){toast('Survey form is not loaded. Check that assets/js/serve.js is loaded.')} // replaced by serve.js
function delHH(id){if(!confirm('Remove household '+id+'?'))return;HOUSEHOLDS=HOUSEHOLDS.filter(h=>h.id!==id);logEvent('Activity','Removed household '+id);renderForms();toast('Household removed.','ok')}
function viewHH(id){
 const h=HOUSEHOLDS.find(x=>x.id===id),r=(k,v)=>`<dt>${k}</dt><dd>${esc(v)}</dd>`;
 $('mc').innerHTML=`<h3>${esc(h.head)}</h3><div class="sub">${h.id} · Brgy. ${esc(h.barangay)}</div><dl>${r('Address',h.address)}${r('Members',h.members)}${r('Monthly income','₱'+Number(h.income).toLocaleString())}${r('Occupation',h.occupation)}${r('Education',h.education)}${r('Housing',h.housing)}${r('Services',h.services)}${r('Poverty status',hhPov(h))}${r('Form status',h.status)}${r('Geotag',h.lat?h.lat.toFixed(5)+', '+h.lng.toFixed(5):'Not tagged')}${h.geoSrc?r('Geotag method',h.geoSrc):''}${h.geoAt?r('Tagged at',h.geoAt):''}${h.remarks?r('Remarks',h.remarks):''}</dl><button class="btn" onclick="$('modal').classList.remove('on')">Close</button>`;
 $('modal').classList.add('on');
}
function submitDrafts(){
 const d=myHH().filter(editable);if(!d.length){toast('No drafts or returned forms to submit.');return}
 d.forEach(h=>{h.status='Submitted';h.by=cur.username;h.date=ts().slice(0,10);h.remarks=''});
 const m=`Brgy Staff (${cur.username}) submitted ${d.length} household form${d.length>1?'s':''} for review.`;
 NOTIFS.unshift({brgy:cur.barangay,text:m,time:ts(),read:false});logEvent('Activity',`Submitted ${d.length} household form(s) to Barangay`);
 renderForms();toast('Submitted to Barangay.','ok');
}

// ── BARANGAY: DASHBOARD / REPORTS / NOTIFICATIONS ──
function pie(items){
 const tot=items.reduce((s,i)=>s+i.n,0);if(!tot)return '<div class="sub">No household data yet.</div>';
 let a=-Math.PI/2,sl='';const c=80,r=76;
 items.filter(i=>i.n).forEach(i=>{const f=i.n/tot;if(f===1){sl+=`<circle cx="${c}" cy="${c}" r="${r}" fill="${i.c}"/>`;return}
  const b=a+f*2*Math.PI,p=t=>[c+r*Math.cos(t),c+r*Math.sin(t)];sl+=`<path d="M${c} ${c}L${p(a)}A${r} ${r} 0 ${f>.5?1:0} 1 ${p(b)}Z" fill="${i.c}" stroke="var(--surface)" stroke-width="2"/>`;a=b});
 return `<div class="pie"><svg width="160" height="160" viewBox="0 0 160 160">${sl}</svg><div class="l">${items.map(i=>`<div><i style="background:${i.c}"></i>${i.l}: <b>${i.n}</b> (${(i.n/tot*100).toFixed(0)}%)</div>`).join('')}</div></div>`;
}
function renderBD(){
 const hs=myHH(),tgt=(BARANGAYS.find(b=>b.name===cur.barangay)||{}).hh||0,rec=hs.filter(h=>h.status!=='Draft').length,ok=hs.filter(h=>h.status==='Approved').length,pend=hs.filter(h=>h.status==='Submitted'||h.status==='Under Review').length;
 const pct=tgt?Math.min(100,rec/tgt*100):0,pv=['Poor','Near-poor','Non-poor'].map((l,i)=>({l,c:['#a4322a','#c9a227','#2f7d3c'][i],n:hs.filter(h=>hhPov(h)===l).length}));
 const r=regress(cur.barangay);
 $('bd').innerHTML=`<div class="stats"><div class="sc gold"><small>Survey progress</small><b>${pct.toFixed(1)}%</b><span>${rec} of ${tgt} households recorded</span></div>
 <div class="sc vlow"><small>Households in area</small><b>${tgt}</b><span>${hs.length} on file in system</span></div>
 <div class="sc mod"><small>Awaiting action</small><b>${pend}</b><span>Submitted or under review</span></div>
 <div class="sc low"><small>Approved forms</small><b>${ok}</b><span>Action completed</span></div></div>
 <div class="grid2"><div class="box"><div class="bh"><div><h3>Poverty Cases</h3><small>Households by poverty status</small></div></div><div class="bb">${pie(pv)}</div></div>
 <div class="box"><div class="bh"><div><h3>Progress Report</h3><small>Brgy. ${esc(cur.barangay)}</small></div></div><div class="bb"><div class="bar"><i style="width:${pct}%"></i></div><p class="sub">${pct.toFixed(1)}% of the target household survey has been submitted by Brgy Staff.</p></div></div></div>
 <div class="grid3"><div class="box"><div class="bh"><div><h3>📈 Poverty Trend Analysis</h3><small>Poor household proportion per survey year, with forecast</small></div></div><div class="bb">${r?trendSVG(r)+`<p class="sub" style="margin-top:8px;line-height:1.5">${trendSummary(cur.barangay)}</p>`:NOREC}</div></div>
 <div class="box"><div class="bh"><div><h3>📊 Survey Submission Trend</h3><small>Forms submitted per day, by review status</small></div></div><div class="bb">${subSVG(subDays())}</div></div></div>`;
}
function renderBR(){
 const f=$('br-f').value,r=regress(cur.barangay),ds=subDays();
 $('brt-sub').textContent='Brgy. '+cur.barangay+' · poverty trend and survey submission trend';
 $('br-trend').innerHTML=`<div class="grid3"><div><h3 style="font-size:13.5px;margin-bottom:6px">Poverty incidence trend</h3>${r?trendSVG(r):NOREC}</div><div><h3 style="font-size:13.5px;margin-bottom:6px">Submission trend</h3>${subSVG(ds)}</div></div>
 ${r?`<p class="sub" style="margin:10px 0;line-height:1.5">${trendSummary(cur.barangay)}</p>`:''}${povTrendTable(cur.barangay)}<div style="height:12px"></div>${subTable(ds)}`;
 $('br-body').innerHTML=myHH().filter(h=>h.status!=='Draft'&&(!f||h.status===f)).map(h=>`<tr><td><b>${esc(h.head)}</b><div class="sub">${h.id} · ${esc(h.address)}</div></td><td>${esc(h.by)}<div class="sub">${h.date}</div></td><td>${hhPov(h)}</td><td>${spill(h.status)}</td><td class="sub">${esc(h.remarks)||'—'}</td>
 <td><button class="ib" onclick="viewHH('${h.id}')" aria-label="View">👁</button><button class="ib" onclick="decide('${h.id}','Approved')" title="Approve" aria-label="Approve">✔</button><button class="ib" onclick="decide('${h.id}','Under Review')" title="Review" aria-label="Mark for review">🔍</button><button class="ib d" onclick="decide('${h.id}','Returned')" title="Return" aria-label="Return to staff">↩</button></td></tr>`).join('')||'<tr><td colspan="6" class="sub" style="text-align:center;padding:22px">No submitted forms.</td></tr>';
}
function decide(id,st){
 const h=HOUSEHOLDS.find(x=>x.id===id);
 if(st==='Returned'){const r=prompt('Reason for returning this form to staff:');if(r===null)return;h.remarks=r.trim()}
 h.status=st;h.actedBy=cur.username;h.actedOn=ts();logEvent('Activity',`${st} household form ${id}`);renderBR();toast('Form marked '+st+'.','ok');
}
function genReport(){
 const hs=myHH().filter(h=>h.status!=='Draft'),n=s=>hs.filter(h=>h.status===s).length,r=regress(cur.barangay);
 $('rep-out').innerHTML=`<div class="box"><div class="bh"><div><h3>Action Taken Report — Brgy. ${esc(cur.barangay)}</h3><small>Generated ${ts()} by ${esc(cur.username)}</small></div><button class="btn" onclick="window.print()">🖨 Print</button></div>
 <div class="bb"><p style="font-size:13px;margin-bottom:12px">Total submissions: <b>${hs.length}</b> · Approved: <b>${n('Approved')}</b> · Under review: <b>${n('Under Review')}</b> · Returned: <b>${n('Returned')}</b> · Pending: <b>${n('Submitted')}</b></p>
 <div class="tw"><table><thead><tr><th>Household</th><th>Submitted by</th><th>Action taken</th><th>Remarks</th></tr></thead><tbody>${hs.map(h=>`<tr><td>${esc(h.head)} <span class="sub">${h.id}</span></td><td>${esc(h.by)}</td><td>${h.status}</td><td class="sub">${esc(h.remarks)||'—'}</td></tr>`).join('')}</tbody></table></div>
 <h3 style="font-size:14px;margin:18px 0 8px">Trend summary</h3>${r?`<p style="font-size:13px;line-height:1.6;margin-bottom:10px">${trendSummary(cur.barangay)}</p>`:''}${povTrendTable(cur.barangay)||NOREC}<div style="height:12px"></div>${subTable(subDays())}</div></div>`;
 logEvent('Activity','Generated action taken report');
}
const myNotifs=()=>NOTIFS.filter(n=>cur&&n.brgy===cur.barangay);
function badge(){const e=$('nbadge');if(!e)return;const c=cur.role==='Barangay'?myNotifs().filter(n=>!n.read).length:0;e.textContent=c;e.style.display=c?'inline-block':'none'}
function renderNotifs(){$('nt-body').innerHTML=myNotifs().map(n=>`<div class="nt ${n.read?'rd':''}"><i></i><div>${esc(n.text)}<div class="sub">${n.time}</div></div></div>`).join('')||'<div class="sub">No notifications.</div>';badge()}
function readAll(){myNotifs().forEach(n=>n.read=true);renderNotifs()}

// ── MAPS ──
const MAPS={},CENTER=[8.3659,124.8637];
function getMap(id,zoom){
 const el=$(id);if(!el||!el.clientWidth||!el.clientHeight||typeof L==='undefined')return null;
 if(!MAPS[id]){const map=L.map(id,{center:CENTER,zoom:zoom||11});
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',{maxZoom:19,attribution:'Tiles &copy; Esri &mdash; Esri, HERE, Garmin, OpenStreetMap contributors'}).addTo(map);
  MAPS[id]={map,layer:L.layerGroup().addTo(map)};if(window.ResizeObserver)new ResizeObserver(()=>map.invalidateSize()).observe(el)}
 MAPS[id].map.invalidateSize();return MAPS[id];
}
// Pin-shaped marker (inline SVG, so no image files are needed). The tip of the pin sits on the coordinate.
function pinIcon(color,h){
 const w=Math.round(h*.75);
 return L.divIcon({className:'',iconSize:[w,h],iconAnchor:[w/2,h],popupAnchor:[0,-h+4],tooltipAnchor:[0,-h+6],
  html:`<svg viewBox="0 0 24 32" width="${w}" height="${h}" style="display:block;filter:drop-shadow(0 2px 2px rgba(0,0,0,.35))"><path d="M12 1C5.9 1 1 5.9 1 12c0 8.2 11 19 11 19s11-10.8 11-19C23 5.9 18.1 1 12 1z" fill="${color}" stroke="#fff" stroke-width="1.6"/><circle cx="12" cy="12" r="4.2" fill="#fff"/></svg>`});
}
function refreshMaps(){
 if(!cur)return;
 if(isAdmin()){const m=getMap('dash-map');if(m){m.layer.clearLayers();const pts=BARANGAYS.map(b=>{L.marker([b.lat,b.lng],{icon:pinIcon(LC[classify(b.pct)],34)}).bindPopup(`<b>${esc(b.name)}</b><br>Poverty incidence: ${b.pct.toFixed(2)}%<br>${classify(b.pct)} · ${b.hh} households`).bindTooltip(esc(b.name)).addTo(m.layer);return[b.lat,b.lng]});if(pts.length>1)m.map.fitBounds(pts,{padding:[40,40],maxZoom:12})}}
 if(cur.role==='Barangay')renderCoverage();
 if(cur.role==='Brgy Staff')renderGeo();
}
function renderCoverage(){
 const m=getMap('full-map',14);if(!m)return;m.layer.clearLayers();
 const b=BARANGAYS.find(x=>x.name===cur.barangay),pts=[];
 if(b){L.circle([b.lat,b.lng],{radius:1500,color:'#1f6b34',weight:2,dashArray:'6 6',fillOpacity:.05}).bindTooltip('Brgy. '+esc(b.name)+' coverage (approx.)').addTo(m.layer);L.marker([b.lat,b.lng],{icon:pinIcon('#0d3b1e',40),zIndexOffset:500}).bindTooltip('Brgy. '+esc(b.name)+' (center)',{permanent:true,direction:'right',offset:[10,-20]}).addTo(m.layer)}
 myHH().filter(h=>h.lat).forEach(h=>{L.marker([h.lat,h.lng],{icon:pinIcon(SC[h.status],32)}).bindPopup(`<b>${esc(h.head)}</b><br>${esc(h.address)}<br>Status: ${h.status}<br>Visited by: ${esc(h.by)}`).addTo(m.layer);pts.push([h.lat,h.lng])});
 if(pts.length)m.map.fitBounds(pts,{padding:[60,60],maxZoom:16});else if(b)m.map.setView([b.lat,b.lng],14);
}

// ── STAFF: GEOTAGGING WITH LIVE LOCATION ──
const GEO={sel:null,pending:null,src:'',fit:false};
const LIVE={id:null,pos:null,acc:null,t:'',follow:true};
function renderGeoList(){
 $('g-list').innerHTML=myHH().map(h=>`<div class="nt" style="align-items:center"><div style="flex:1"><b>${esc(h.head)}</b><div class="sub">${h.id} · ${h.lat?'📍 tagged'+(h.geoSrc?' ('+esc(h.geoSrc)+')':''):'not tagged'}</div></div><button class="ib ${GEO.sel===h.id?'':'o'}" style="width:auto;padding:0 10px;${GEO.sel===h.id?'background:var(--forest);color:#fff':''}" onclick="selGeo('${h.id}')">${h.lat?'Retag':'Tag'}</button></div>`).join('')||'<div class="sub">No households yet. Add some in Forms.</div>';
}
function selGeo(id){GEO.sel=id;GEO.pending=null;const h=HOUSEHOLDS.find(x=>x.id===id);$('g-info').textContent='Selected: '+h.head+(LIVE.id!==null?' — tap “Tag at my location” or tap the map.':' — start live location or tap the map to place the pin.');renderGeoList();renderGeo()}
function renderGeo(){
 const m=getMap('geo-map',15);if(!m)return;
 if(!m.map._b){m.map._b=1;m.map.on('click',e=>setPending(e.latlng.lat,e.latlng.lng,'Map pin'));m.map.on('dragstart',()=>{LIVE.follow=false})}
 m.layer.clearLayers();const pts=[];
 myHH().filter(h=>h.lat).forEach(h=>{L.marker([h.lat,h.lng],{icon:pinIcon(SC[h.status],30)}).bindTooltip(esc(h.head)).addTo(m.layer);pts.push([h.lat,h.lng])});
 if(GEO.pending)L.marker(GEO.pending,{icon:pinIcon('#7b1fa2',38),zIndexOffset:900}).addTo(m.layer);
 if(LIVE.pos){ // live position: blue pin + accuracy circle
  L.circle(LIVE.pos,{radius:LIVE.acc||10,color:'#1a73e8',weight:1,fillColor:'#1a73e8',fillOpacity:.12,interactive:false}).addTo(m.layer);
  L.marker(LIVE.pos,{icon:pinIcon('#1a73e8',40),zIndexOffset:1000}).bindTooltip('You are here').addTo(m.layer);
 }
 if(!GEO.fit&&!LIVE.pos){GEO.fit=true;const b=BARANGAYS.find(x=>x.name===cur.barangay);if(pts.length)m.map.fitBounds(pts,{padding:[50,50],maxZoom:16});else if(b)m.map.setView([b.lat,b.lng],15)}
}
function setPending(la,lo,src){if(!GEO.sel){toast('Select a household first.');return}GEO.pending=[la,lo];GEO.src=src||'Map pin';$('g-info').textContent=`Pin: ${la.toFixed(5)}, ${lo.toFixed(5)} (${GEO.src}) — press Save geotag.`;renderGeo()}
function setLiveUI(){
 const b=$('live-btn');if(!b)return;const on=LIVE.id!==null;
 b.textContent=on?'⏹ Stop live location':'📡 Start live location';b.classList.toggle('stop',on);b.classList.toggle('live',!on);
 if(!on)$('live-st').textContent='⚪ Live location is off.';
}
function toggleLive(){LIVE.id!==null?stopLive():startLive()}
function startLive(){
 if(!navigator.geolocation){toast('GPS is not available on this device.');return}
 LIVE.follow=true;LIVE.pos=null;
 $('live-st').textContent='🟡 Waiting for GPS signal…';
 LIVE.id=navigator.geolocation.watchPosition(p=>{
  const first=!LIVE.pos;LIVE.pos=[p.coords.latitude,p.coords.longitude];LIVE.acc=p.coords.accuracy;LIVE.t=ts();
  const a=Math.round(LIVE.acc);$('live-st').innerHTML=`🟢 <b>Live</b> · ${LIVE.pos[0].toFixed(5)}, ${LIVE.pos[1].toFixed(5)} · accuracy ±${a} m${a>50?' <span style="color:var(--high)">(weak — move to open sky)</span>':''}`;
  renderGeo();const m=MAPS['geo-map'];if(m&&(first||LIVE.follow))m.map.setView(LIVE.pos,first?17:m.map.getZoom());
  if(first)logEvent('Activity','Started live location tracking');
 },err=>{
  const msg=err.code===1?'Location permission was denied. Allow location access in your browser settings.':err.code===2?'Location unavailable. Check that GPS is on.':'Location request timed out. Trying again…';
  toast(msg);if(err.code===1)stopLive(true);else $('live-st').textContent='🟠 '+msg;
 },{enableHighAccuracy:true,maximumAge:0,timeout:20000});
 setLiveUI();
}
function stopLive(silent){
 if(LIVE.id!==null){navigator.geolocation.clearWatch(LIVE.id);LIVE.id=null}
 LIVE.pos=null;LIVE.acc=null;setLiveUI();
 if(!silent&&MAPS['geo-map'])renderGeo();
}
function tagHere(){
 if(!GEO.sel){toast('Select a household first.');return}
 if(!LIVE.pos){toast('Start live location first and wait for a GPS fix.');return}
 LIVE.follow=true;setPending(LIVE.pos[0],LIVE.pos[1],`Live GPS ±${Math.round(LIVE.acc)} m`);
 const m=MAPS['geo-map'];if(m)m.map.setView(LIVE.pos,17);
 if(LIVE.acc>50)toast('GPS accuracy is low (±'+Math.round(LIVE.acc)+' m). Consider waiting for a better fix.');
}
function saveGeo(){
 if(!GEO.sel||!GEO.pending){toast('Select a household and place a pin first.');return}
 const h=HOUSEHOLDS.find(x=>x.id===GEO.sel);h.lat=GEO.pending[0];h.lng=GEO.pending[1];h.geoSrc=GEO.src;h.geoAt=ts();
 logEvent('Activity',`Geotagged household ${h.id} (${GEO.src})`);GEO.pending=null;$('g-info').textContent='Geotag saved for '+h.head+'.';renderGeoList();renderGeo();toast('Geotag saved.','ok');
}
addEventListener('resize',()=>Object.values(MAPS).forEach(m=>m.map.invalidateSize()));
