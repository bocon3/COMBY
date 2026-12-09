/* PHP/MySQL bridge for the existing ComBaTy UI.
   All visual renderers remain in app.js and serve.js. */
(() => {
  const cfg=window.COMBATY;
  let csrf='',busy=false,activePage='',navigationReady=false;
  const loginPath=cfg.base+'index.php';
  const snapshot=()=>JSON.parse(JSON.stringify({barangays:BARANGAYS,records:RECORDS,households:HOUSEHOLDS,accounts:ACCOUNTS,logs:LOGS,notifs:NOTIFS,reports:REPORTS,user:cur}));
  const assignState=s=>{
    BARANGAYS.splice(0,BARANGAYS.length,...s.barangays);
    RECORDS=s.records;HOUSEHOLDS=s.households;ACCOUNTS=s.accounts;LOGS=s.logs;NOTIFS=s.notifs;window.REPORTS=s.reports;
    cur=ACCOUNTS.find(a=>a.username===s.user.username)||s.user;
    if(s.csrf)csrf=s.csrf;
    if(s.nextHH)window.nextHouseholdNumber=s.nextHH;
    if(s.nextRP)window.nextReportNumber=s.nextRP;
  };
  async function api(op,data={},logs=[]){
    const response=await fetch(cfg.base+'api/index.php',{
      method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},
      body:JSON.stringify({op,data,csrf,device:CLIENT.device,logs})
    });
    let json;try{json=await response.json()}catch(e){throw new Error('The PHP server returned an invalid response. Check XAMPP and the database configuration.')}
    if(!response.ok||json.error)throw new Error(json.error||'Request failed.');
    return json;
  }
  const originalShow=window.showView;
  window.showView=function(n){
    if(!canView(n)){toast('You do not have access to that page.');return}
    originalShow(n);
    if(!cur)return;
    activePage=n;
    const target=cfg.base+cfg.routes[n];
    if(navigationReady&&location.pathname!==target)history.pushState({page:n},'',target);
  };
  addEventListener('popstate',()=>{
    if(!cur)return;
    const name=Object.keys(cfg.routes).find(k=>location.pathname===cfg.base+cfg.routes[k]);
    if(name&&canView(name)){navigationReady=false;showView(name);navigationReady=true}
    else {navigationReady=false;showView(ROLE_VIEWS[cur.role][0]);history.replaceState({},'',cfg.base+cfg.routes[activePage]);navigationReady=true}
  });
  function openApp(state,requested){
    assignState(state);
    document.body.classList.toggle('staff',cur.role==='Brgy Staff');
    updateUserUI();$('chip').textContent=isAdmin()?`${BARANGAYS.length} Barangays Tracked`:'Brgy. '+cur.barangay;
    $('login').style.display='none';$('app').classList.add('on');
    buildNav();navigationReady=false;showView(canView(requested)?requested:ROLE_VIEWS[cur.role][0]);
    if(cur){history.replaceState({page:activePage},'',cfg.base+cfg.routes[activePage]);navigationReady=true}
  }
  window.login=async function(){
    if(busy)return;
    const u=$('lu').value.trim(),p=$('lp').value,e=$('lerr');
    const fail=m=>{e.textContent=m;e.classList.add('show')};
    if(!u||!p)return fail('Please enter both a username and password.');
    busy=true;
    try{const s=await api('login',{username:u,password:p,phone:isPhone()});e.classList.remove('show');$('lp').value='';openApp(s,cfg.page)}
    catch(err){fail(err.message)}finally{busy=false}
  };
  window.logout=async function(){
    if(busy)return;
    busy=true;
    try{await api('logout');stopLive(true);location.replace(loginPath)}
    catch(err){toast(err.message)}finally{busy=false}
  };
  window.savePassword=async function(){
    if(busy)return;
    const c=$('pw-cur').value,n=$('pw-new').value,f=$('pw-cf').value;
    if(!c||!n||!f)return toast('Fill in all password fields.');
    if(n.length<6)return toast('New password must be at least 6 characters.');
    if(n===c)return toast('New password must be different from the current one.');
    if(n!==f)return toast('New passwords do not match.');
    busy=true;
    try{assignState(await api('savePassword',{current:c,new:n}));['pw-cur','pw-new','pw-cf'].forEach(i=>$(i).value='');toast('Password updated.','ok')}
    catch(err){toast(err.message)}finally{busy=false}
  };
  const keyRec=r=>r.barangay+'|'+r.year;
  const changed=(before,after,key)=>after.find(a=>!before.some(b=>key(a)===key(b)&&JSON.stringify(a)===JSON.stringify(b)));
  const added=(before,after,key)=>after.find(a=>!before.some(b=>key(a)===key(b)));
  const removed=(before,after,key)=>before.find(a=>!after.some(b=>key(a)===key(b)));
  const id=x=>x.id, username=x=>x.username, name=x=>x.name;
  const hhChange=(b,a)=>changed(b.households,a.households,id);
  const selectors={
    saveRec:(b,a)=>changed(b.records,a.records,keyRec),
    delRec:(b,a)=>removed(b.records,a.records,keyRec),
    saveBgy:(b,a)=>added(b.barangays,a.barangays,name),
    delBgy:(b,a)=>removed(b.barangays,a.barangays,name),
    saveProfile:(b,a)=>JSON.stringify(b.user)!==JSON.stringify(a.user)?a.user:null,
    createAcc:(b,a)=>added(b.accounts,a.accounts,username),
    toggleAcct:(b,a)=>changed(b.accounts,a.accounts,username),
    delAcct:(b,a)=>removed(b.accounts,a.accounts,username),
    wzDraft:(b,a)=>{const h=hhChange(b,a);return h?{household:h,new:!b.households.some(x=>x.id===h.id)}:null},
    wzSubmit:(b,a)=>{const h=hhChange(b,a);return h?{household:h,new:!b.households.some(x=>x.id===h.id)}:null},
    delHH:(b,a)=>removed(b.households,a.households,id),
    submitDrafts:(b,a)=>{const ids=a.households.filter(h=>h.status==='Submitted'&&b.households.some(x=>x.id===h.id&&editable(x))).map(h=>h.id);return ids.length?{ids}:null},
    saveGeo:hhChange,decide:hhChange,
    readAll:(b,a)=>b.notifs.some(n=>!n.read)&&a.notifs.every(n=>n.read)?{}:null,
    genReport:()=>({}),
    submitReport:(b,a)=>added(b.reports,a.reports,id),
    receiveReport:(b,a)=>changed(b.reports,a.reports,id)
  };
  function refreshCurrent(){
    if(!cur||!canView(activePage))return;
    updateUserUI();buildNav();$('chip').textContent=isAdmin()?`${BARANGAYS.length} Barangays Tracked`:'Brgy. '+cur.barangay;
    // Keep report output, search fields, and current form view in place.
    const f={dashboard:renderAdminDash,'system-logs':renderLogs,'ai-analysis':renderAI,'ai-reports':renderAIReports,'brgy-submissions':renderSubs,'poverty-data':renderPD,users:renderUsers,forms:renderForms,geotag:renderGeoList,'brgy-dashboard':renderBD,'brgy-reports':renderBR,notifications:renderNotifs,profile:renderProfile}[activePage];
    if(f)f();refreshMaps();
  }
  for(const [op,select] of Object.entries(selectors)){
    const original=window[op];
    if(typeof original!=='function')continue;
    window[op]=async function(...args){
      if(busy){toast('A database request is already in progress.');return}
      if(!cur)return;
      busy=true;
      const before=snapshot(),messages=[],oldToast=window.toast;
      window.toast=(m,t)=>{if(t==='ok')messages.push([m,t]);else oldToast(m,t)};
      try{
        original.apply(this,args);
        const after=snapshot(),data=select(before,after);
        window.toast=oldToast;
        if(data===null||data===undefined){messages.forEach(x=>oldToast(...x));return}
        const addedLogs=after.logs.slice(0,Math.max(0,after.logs.length-before.logs.length));
        const state=await api(op,data,addedLogs);
        assignState(state);refreshCurrent();messages.forEach(x=>oldToast(...x));
      }catch(err){
        window.toast=oldToast;
        assignState(before);refreshCurrent();oldToast(err.message||'Could not save the changes.');
        // Re-fetch the authoritative records if the previous request conflicted.
        try{assignState(await api('state'));refreshCurrent()}catch(e){}
      }finally{window.toast=oldToast;busy=false}
    };
  }
  api('state').then(s=>openApp(s,cfg.page)).catch(err=>{
    if(cfg.page!=='login')location.replace(loginPath);
    else if(err.message!=='Please log in.'){$('lerr').textContent=err.message;$('lerr').classList.add('show')}
  });
})();
