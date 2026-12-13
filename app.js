'use strict';

const $=(s,r=document)=>r.querySelector(s);
window.addEventListener('error',e=>{try{const d=document.createElement('pre');d.style.cssText='position:fixed;inset:0;z-index:999999;overflow:auto;background:#fff;color:#900;padding:16px;font:12px/1.4 monospace;white-space:pre-wrap';d.textContent='JS Error: '+(e.message||e.error)+'\n'+(e.filename||'')+':'+(e.lineno||'')+':'+(e.colno||'')+'\n'+(e.error&&e.error.stack||'');(document.body||document.documentElement).appendChild(d);}catch(_){}});
window.addEventListener('unhandledrejection',e=>{try{const d=document.createElement('pre');d.style.cssText='position:fixed;inset:0;z-index:999999;overflow:auto;background:#fff;color:#900;padding:16px;font:12px/1.4 monospace;white-space:pre-wrap';d.textContent='Promise Rejection: '+(e.reason&&(e.reason.stack||e.reason.message||e.reason)||e.reason);(document.body||document.documentElement).appendChild(d);}catch(_){}});


const esc = value => String(value ?? '').replace(/[&<>"']/g, character => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
}[character]));
const T={
 danger:{n:'Danger',c:'#C83B32',i:'bi-exclamation-triangle-fill'},
 needed:{n:"You're Needed",c:'#2878B8',i:'bi-bell-fill'},
 announcement:{n:'Announcement',c:'#B18416',i:'bi-megaphone-fill'},
 social:{n:'Social',c:'#34834A',i:'bi-chat-heart-fill'},
 status:{n:'Status',c:'#7852A0',i:'bi-cpu-fill'}};
const DIRECTION_LABEL={front:'In front',behind:'Behind',left:'Left',right:'Right'};
const SOURCE_LABEL={trusted:'Trusted contact',campus:'Campus member',service_station:'Service counter',venue:'Venue announcement',device_test:'Device test',legacy:'Legacy alert'};
const LEGACY={
 calling:{n:'Someone Calling',c:'#C99A3E',i:'bi-telephone-fill'},
 assistance:{n:'Assistance',c:'#34834A',i:'bi-hand-thumbs-up-fill'},
 class:{n:'Class / Meeting',c:'#2878B8',i:'bi-people-fill'},
 medical:{n:'Medical Help',c:'#15969C',i:'bi-heart-pulse-fill'},
 evacuate:{n:'Evacuation',c:'#A642A8',i:'bi-person-walking'}};
const ALERT_MESSAGES={
 danger:'Please check on me now.',
 needed:'I need your attention.',
 announcement:'Important announcement.',
 social:'Please contact me.',
 status:'Device status update.'};
const S={user:null,csrf:$('meta[name=csrf]').content,mode:'welcome',entryPortal:'student',department:'Restaurant',contacts:[],pending:[],pendingIncoming:[],pendingOutgoing:[],latest:null,device:null,campus:null,campusPending:[],directory:[],unread:0,view:'views',portal:'individual',tab:'activity',individualTab:'contacts',sel:{to:null,type:null,direction:'',target:'trusted'},timers:[],busy:false,track:null};
const dlg=$('#dlg');
const category=k=>T[k]||LEGACY[k]||{n:'Unknown alert',c:'#6B625A',i:'bi-bell'};

async function api(path,data,retryCsrf=true){
 const o={credentials:'same-origin',headers:{'X-CSRF-Token':S.csrf}};
 if(data!==undefined){o.method='POST';o.headers['Content-Type']='application/json';o.body=JSON.stringify(data);}
 let r,j;try{r=await fetch('api/'+path,o);j=await r.json();}catch(e){throw new Error('Cannot reach the server. Check your connection.');}
 if(data!==undefined&&retryCsrf&&r.status===403&&j.error==='Security check failed. Refresh the page.'){
  S.csrf=(await api('auth/session.php')).csrf;
  return api(path,data,false);
 }
 if(!r.ok||j.ok===false){if(r.status===401&&S.user){S.user=null;render();}const error=new Error(j.error||'Something went wrong.');error.status=r.status;throw error;}
 return j;
}
function toast(m,bad){const t=document.createElement('div');t.className='toast'+(bad?' bad':'');t.textContent=m;$('#toasts').append(t);setTimeout(()=>t.remove(),4000);}
function modal(html,onclose){dlg.innerHTML=html;dlg.onclose=()=>onclose&&onclose();if(!dlg.open)dlg.showModal();}
const closeModal=()=>dlg.open&&dlg.close();
dlg.addEventListener('click',e=>{if(e.target===dlg)closeModal();});
const fmt=ts=>ts?new Date(ts*1000).toLocaleString([],{dateStyle:'medium',timeStyle:'short'}):'—';
const ago=ts=>{const s=Math.max(0,Math.floor(Date.now()/1000)-ts);return s<60?'just now':s<3600?Math.floor(s/60)+' min ago':s<86400?Math.floor(s/3600)+' h ago':Math.floor(s/86400)+' d ago';};
const stLabel=(s,hd)=>({queued:hd?'Waiting for device':'In-app only (no device)',received:'Device received',acknowledged:'User acknowledged',expired:'Expired — device offline',failed:'Failed'}[s]||s);
const empty=(i,t,s)=>`<div class="empty"><i class="bi ${i}"></i><b>${t}</b><div>${s}</div></div>`;
const pill=c=>c.online?'<span class="pill on"><i></i>Online</span>':!c.has_device?'<span class="pill"><i></i>No device</span>':`<span class="pill"><i></i>${c.last_seen?'Last seen '+ago(c.last_seen):'Offline'}</span>`;
const MAIN_NAV=[['home','bi-house-door','Home'],['send','bi-send','Send Alert'],['activity','bi-clock-history','Activity']];
const PORTAL_STORAGE_KEY='hapticsense.portal';
let stopServiceDictation=null;
const INDIVIDUAL_TEMPLATES={
 needed:['I need your attention.','Where are you now?','Can you meet me?'],
 danger:['Car behind you','Look behind you','Stop. Wait there.'],
 announcement:['Come to class.','The class location has changed.','Please check the class update.']
};
let individualConversation=null, individualAlert=null;
const screenHistory=[];
let currentScreen=null;
let returningToScreen=false;
const INDIVIDUAL_REPLY_WAIT=120000;
const alertClock=timestamp=>new Date(timestamp*1000).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
function alertDay(timestamp){
 const date=new Date(timestamp*1000),now=new Date(),yesterday=new Date();
 yesterday.setDate(now.getDate()-1);
 if(date.toDateString()===now.toDateString())return 'Today';
 if(date.toDateString()===yesterday.toDateString())return 'Yesterday';
 return date.toLocaleDateString([],{dateStyle:'medium'});
}

/* ---------- render ---------- */
function rememberScreen(){
 const screen={
  signedIn:!!S.user,mode:S.mode,entryPortal:S.entryPortal,portal:S.portal,view:S.view,tab:S.tab,
  individualTab:S.individualTab,selection:{...S.sel},conversation:individualConversation
 };
 const key=screen.signedIn
  ?[screen.portal,screen.view,screen.view==='activity'?screen.tab:'',
    screen.portal==='individual'&&screen.view==='views'?screen.individualTab:'',
    screen.view==='send'?screen.selection.to:'',screen.view==='send'?screen.selection.target:'',
    screen.individualTab==='conversation'?screen.conversation?.uid:''].join('|')
  :[screen.mode,screen.mode==='welcome'?'':screen.entryPortal].join('|');
 if(!currentScreen||currentScreen.signedIn!==screen.signedIn)screenHistory.length=0;
 else if(!returningToScreen&&currentScreen.key!==key){
  if(screen.portal==='individual'&&screen.signedIn&&screen.view==='views'&&screen.individualTab==='delivery'){
   screenHistory.length=0;
   screenHistory.push({...screen,individualTab:'contacts'});
  }else{
   screenHistory.push(currentScreen);
   if(screenHistory.length>16)screenHistory.shift();
  }
 }
 currentScreen={...screen,key};
}
function backControl(){
 if(!screenHistory.length&&(S.user||S.mode==='welcome'))return '';
 return '<div class="app-backbar"><button class="btn app-back-btn" type="button" data-app-back><i class="bi bi-arrow-left" aria-hidden="true"></i> Back</button></div>';
}
$('#app').addEventListener('click',event=>{
 if(!event.target.closest('[data-app-back]'))return;
 const previous=screenHistory.pop();
 if(previous){
  Object.assign(S,{mode:previous.mode,entryPortal:previous.entryPortal,portal:previous.portal,view:previous.view,tab:previous.tab,individualTab:previous.individualTab,sel:previous.selection});
  individualConversation=previous.conversation;
 }else if(!S.user){
  S.mode='welcome';
  const url=new URL(location.href);
  url.searchParams.delete('portal');
  history.replaceState(null,'',url);
 }
 returningToScreen=true;
 try{render();}finally{returningToScreen=false;}
 const main=$('#view')||$('#app main');
 if(main){main.setAttribute('tabindex','-1');main.focus({preventScroll:true});}
});
function render(){
 rememberScreen();
 stopServiceDictation?.();
 S.timers.forEach(clearInterval);S.timers=[];const a=$('#app');
 document.body.classList.toggle('auth-page',!S.user);
 document.body.classList.toggle('welcome-page',!S.user&&S.mode==='welcome');
 const inIndividual=!!(S.user && S.portal==='individual' && ['views','send'].includes(S.view));
 document.body.classList.toggle('individual-figma', inIndividual);
 if(!S.user){
  a.innerHTML=authView();
  a.firstElementChild?.insertAdjacentHTML('afterbegin',backControl());
  bindAuth();
  return;
 }
 if(S.view==='views'){
  sessionStorage.setItem(PORTAL_STORAGE_KEY,S.portal);
  localStorage.setItem(PORTAL_STORAGE_KEY,S.portal);
 }
 if(inIndividual){
  if(S.view==='send'){
   a.innerHTML=`<div class="individual-portal-app">${backControl()}<main class="ind-content" id="view"></main>${individualPortalFooter('send')}</div>`;
   bindIndividualNavigation();
   renderIndividualComposer($('#view'));
   return;
  }
  renderIndividualPortalShell();
  return;
 }
 const roleNav=S.portal==='student'||S.portal==='service';
 const nav=S.portal==='student'?MAIN_NAV.filter(([view])=>view!=='send'):MAIN_NAV;
 const currentView=['views','studentContacts'].includes(S.view)?'home':S.view;
 a.innerHTML=`<div class="layout"><nav class="nav${roleNav?' role-nav':''}" aria-label="Main">${nav.map(n=>`<button data-v="${n[0]}" ${currentView===n[0]?'aria-current="page"':''}><i class="bi ${n[1]}" aria-hidden="true"></i>${n[2]}</button>`).join('')}</nav>
 <header class="top"><b>HapticSense</b>
 <button class="icon" id="bell" aria-label="Notifications${S.unread?' ('+S.unread+' unacknowledged)':''}"><i class="bi bi-bell"></i>${S.unread?'<span class="dot"></span>':''}</button>
 <button class="icon" id="prof" aria-label="Profile menu"><i class="bi bi-person-fill"></i></button></header>
 <div class="main">${backControl()}<main id="view" tabindex="-1"></main></div></div>`;
 document.querySelectorAll('.nav button').forEach(b=>b.onclick=()=>{
  const view=b.dataset.v;
  S.view=view==='home'?'views':view;
  if(view==='activity')S.tab='activity';
  render();
 });
 $('#bell').onclick=()=>{S.view='activity';S.tab='activity';render();};$('#prof').onclick=profile;
 if(S.portal==='service'){
  ({views:viewServicePortal,send:viewServiceCompose,activity:viewServiceHistory})[S.view]();
  return;
 }
 ({home:viewHome,views:viewRoleHome,studentContacts:viewStudentContacts,send:viewSend,activity:viewActivity})[S.view]();
}

async function renderIndividualPortalShell(){
 const a=$('#app');
 document.body.classList.add('individual-figma');
 a.innerHTML=`<div class="individual-portal-app">${backControl()}<main class="ind-content" id="view"><p class="mute sm">Loading…</p></main></div>`;
 const root=a.firstElementChild;
 const panel=$('#view',root);
 const tab=S.individualTab||'contacts';
 if(tab==='delivery'){
  renderIndividualDelivery(panel);
  return;
 }
 const loaded=await loadHome(true);
 if(!root.isConnected) return;
 if(!S.user){ panel.innerHTML='<p class="mute">Session expired. Please sign in again.</p>'; return; }
 if(tab==='connect'){
  root.insertAdjacentHTML('beforeend',individualPortalFooter('contacts'));
  bindIndividualNavigation();
  renderIndividualConnect(panel,loaded);
  return;
 }
 root.insertAdjacentHTML('beforeend',individualPortalFooter(tab));
 if(tab==='history'||tab==='conversation'){
  panel.innerHTML=individualPortalHeader(tab==='history'?'Alert activity':individualConversation.name,tab==='history'?'See delivery updates and replies.':'Alerts and replies with this contact.')+`<section class="dashboard-card ind-activity-panel"><div id="indHistory"><p class="mute sm" role="status">Loading history…</p></div></section>`;
  bindIndividualPortalShell(tab);
  loadIndividualHistory(tab==='conversation'?individualConversation:null);
  return;
 }
 const content=loaded?trustedContactsContent():`<p class="err" role="alert">Could not load your contacts.</p><button class="btn" id="indRetry" type="button">Try again</button>`;
 panel.innerHTML=individualPortalHeader()+content;
 $('#indRetry')?.addEventListener('click',render);
 bindIndividualPortalShell(tab);
}

function individualPortalHeader(title='Hi, '+(S.user?.nickname||''),description='Reach a student you know.'){
 return `<header class="welcome-hero ind-head"><div class="welcome-copy"><span class="eyebrow">Individual portal</span><h1>${esc(title)}</h1><p>${esc(description)}</p></div><button class="btn ind-signout" id="indSignOut" type="button">Sign out</button></header>`;
}
function trustedContactsContent(wearer=false){
 const statusText=c=>wearer?'Can send you alerts':c.online?'Online · Tap to send an alert':(c.has_device?'Wearable paired · Tap to send an alert':'No active wearable');
 const contacts=S.contacts||[];
 const outgoing=S.pendingOutgoing||[];
 const incoming=S.pendingIncoming||[];
 const contactsHtml=contacts.length?contacts.map(c=>`<button type="button" class="ind-contact" data-ind-contact="${c.uid}"><span class="ind-avatar" aria-hidden="true">${initials(c.alias)}</span><span class="ind-contact-copy"><b>${esc(c.alias)}</b><small>${esc(statusText(c))}</small></span></button>`).join(''):`<p class="mute sm">No accepted contacts yet. Request to connect when you know a student.</p>`;
 const pendingHtml=outgoing.length?outgoing.map(p=>`<div class="ind-pending"><span class="ind-avatar muted">${initials(p.nickname)}</span><span class="ind-contact-copy"><b>${esc(p.nickname)}</b><small>Request sent — waiting for them to accept</small></span></div>`).join(''):`<p class="mute sm">No pending requests.</p>`;
 const incomingHtml=incoming.length?`<section class="ind-section"><h2 class="ind-section-title">REQUESTS TO APPROVE</h2>${incoming.map(p=>`<div class="ind-pending incoming"><span class="ind-avatar muted">${initials(p.nickname)}</span><span class="ind-contact-copy"><b>${esc(p.nickname)}</b><small>Wants to connect with you</small></span><span class="ind-inline-actions"><button class="btn sm primary" data-ind-approve="${p.id}" type="button">Approve</button> <button class="btn sm" data-ind-decline="${p.id}" type="button">Decline</button></span></div>`).join('')}</section>`:'';
 return `<section class="dashboard-card contacts-panel ind-contacts-panel" aria-labelledby="indContactsTitle">
  <div class="panel-heading"><span class="panel-icon" aria-hidden="true"><i class="bi bi-people"></i></span><h2 id="indContactsTitle">My contacts</h2></div>
  <div class="ind-contact-list">${contactsHtml}</div>
  ${incomingHtml}
  <section class="ind-section ind-pending-section"><h3 class="ind-section-title">Pending requests</h3><div class="ind-pending-list">${pendingHtml}</div></section>
  <button class="btn primary big ind-request" id="indRequest" type="button">Request to connect</button>
  <p class="mute sm ind-footnote">${wearer?'You can remove a trusted contact at any time.':'You can send alerts only after a student accepts you. They can remove you at any time.'}</p>
  </section>`;
}
function initials(name){
 return esc((name||'?').trim().split(/\s+/).map(part=>part[0]).join('').slice(0,2).toUpperCase());
}
function renderIndividualConnect(panel,loaded){
 const searchable=loaded&&S.campus?.status==='approved'&&S.campus?.has_device;
 const directoryMessage=!loaded?'The campus directory could not be loaded.':S.campus?.status==='pending'?'Your directory access request is awaiting approval.':'Search is available to approved campus members with a paired wearable.';
 panel.innerHTML=`<header class="welcome-hero ind-head"><div class="welcome-copy"><span class="eyebrow">Individual portal</span><h1>Request to connect</h1><p>Find a student you know and ask to connect.</p></div></header>
 <section class="dashboard-card contacts-panel ind-connect-panel" aria-label="Find a student">
 ${searchable?`<label for="indSearch">Search by name</label><input class="t" id="indSearch" type="search" autocomplete="off" placeholder="Enter a name">
 <p class="sm mute ind-search-count" id="indSearchCount" role="status"></p><div class="ind-contact-list" id="indResults"></div>`:
 `<div class="ind-directory-notice"><span class="panel-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span><div><strong>Campus directory access</strong><p class="mute sm">${directoryMessage}</p></div></div>`}
 <div class="ind-connect-status" id="indConnectStatus" role="status" hidden></div>
 <p class="err" id="indConnectError" role="alert"></p>
 <button class="btn ${searchable?'':'primary'}" id="indUseCode" type="button"><i class="bi bi-key" aria-hidden="true"></i> Use a pairing code</button>
 ${loaded&&!searchable&&S.campus?.enabled?`<button class="btn" id="indDirectoryAccess" type="button">Manage directory access</button>`:''}
 </section>
 <section class="ind-connect-privacy"><h2>Why a request?</h2><p>Students decide who can contact them. You can send alerts only after they accept your request.</p></section>`;
 $('#indUseCode',panel).onclick=()=>addContact(()=>{if(panel.isConnected)render();},false);
 $('#indDirectoryAccess',panel)?.addEventListener('click',manageCampus);
 if(!searchable)return;
 const search=$('#indSearch',panel),count=$('#indSearchCount',panel),results=$('#indResults',panel);
 const feedback=$('#indConnectStatus',panel),error=$('#indConnectError',panel);
 const pending=new Map(S.pendingOutgoing.map(request=>[+request.uid,request.nickname]));
 const incoming=new Set(S.pendingIncoming.map(request=>+request.uid));
 const contacts=new Set(S.contacts.map(contact=>contact.uid));
 const sending=new Set();
 function showWaiting(name){
  feedback.innerHTML=`<strong>Waiting for ${esc(name)} to accept</strong><p>You can send alerts after they accept your request.</p>`;
  feedback.hidden=false;
 }
 function paintResults(){
  const query=search.value.trim().toLowerCase();
  const matches=query?S.directory.filter(member=>member.display_name.toLowerCase().includes(query)):[];
  count.textContent=query?`${matches.length} ${matches.length===1?'result':'results'}`:'Enter a name to search the campus directory.';
  results.innerHTML=matches.map(member=>{
   const label=contacts.has(member.uid)?'Already connected':pending.has(member.uid)?'Request sent':incoming.has(member.uid)?'Review request in Contacts':sending.has(member.uid)?'Sending…':'Send request';
   return `<article class="ind-connect-result"><div class="row"><span class="ind-avatar" aria-hidden="true">${initials(member.display_name)}</span><strong>${esc(member.display_name)}</strong></div>
   <button class="btn primary" type="button" data-connect-member="${member.uid}" ${label==='Send request'?'':'disabled'}>${label}</button></article>`;
  }).join('');
  const waiting=matches.find(member=>pending.has(member.uid));
  if(waiting)showWaiting(waiting.display_name);
  else feedback.hidden=true;
 }
 search.addEventListener('input',()=>{error.textContent='';paintResults();});
 results.addEventListener('click',async event=>{
  const button=event.target.closest('[data-connect-member]');
  if(!button||button.disabled)return;
  const uid=+button.dataset.connectMember;
  const member=S.directory.find(entry=>entry.uid===uid);
  if(!member)return;
  sending.add(uid);
  error.textContent='';
  button.disabled=true;
  button.textContent='Sending…';
  try{
   await api('campus/trusted-request.php',{user_id:uid});
   pending.set(uid,member.display_name);
  }catch(e){
   error.textContent=e.message;
  }finally{
   sending.delete(uid);
   if(panel.isConnected)paintResults();
  }
 });
 paintResults();
}
function individualPortalFooter(active){
 const current={contacts:'home',history:'activity',conversation:'activity',send:'send'}[active];
 return `<nav class="ind-tabs" aria-label="Individual portal">${MAIN_NAV.map(([view,icon,label])=>`<button type="button" class="ind-tab" data-ind-view="${view}" ${current===view?'aria-current="page"':''}><i class="bi ${icon}" aria-hidden="true"></i>${label}</button>`).join('')}</nav>`;
}
function bindIndividualNavigation(){
 document.querySelectorAll('[data-ind-view]').forEach(button=>button.onclick=()=>{
  const view=button.dataset.indView;
  S.view=view==='send'?'send':'views';
  if(view==='home'||view==='activity')S.individualTab=view==='home'?'contacts':'history';
  if(view==='send'&&S.sel.target!=='trusted')S.sel={to:null,type:null,direction:'',target:'trusted'};
  render();
 });
}
function bindIndividualSignOut(){
 $('#indSignOut')?.addEventListener('click',signOut);
}
async function signOut(event){
 const button=event.currentTarget;
 button.disabled=true;
 try{
  await api('auth/logout.php',{});
  sessionStorage.removeItem(PORTAL_STORAGE_KEY);
  localStorage.removeItem(PORTAL_STORAGE_KEY);
  const url=new URL(location.href);
  url.searchParams.delete('portal');
  location.replace(url);
 }catch(e){
  toast(e.message,1);
  button.disabled=false;
 }
}
function bindIndividualPortalShell(tab){
 bindIndividualSignOut();
 bindIndividualNavigation();
 if(tab==='contacts'){
  $('#indRequest')?.addEventListener('click',()=>{S.individualTab='connect';render();});
  bindContactActions($('#view'));
 }
}
function bindContactActions(panel,wearer=false){
 panel.querySelectorAll('[data-ind-contact]').forEach(button=>button.onclick=()=>{
  const uid=+button.dataset.indContact;
  if(wearer){
   const contact=S.contacts.find(entry=>entry.uid===uid);
   if(contact)manage(contact);
  }else openPortalRecipient('trusted',uid);
 });
 panel.querySelectorAll('[data-ind-approve],[data-ind-decline]').forEach(button=>button.onclick=async()=>{
  const approve=!!button.dataset.indApprove;
  button.disabled=true;
  try{
   await api('pairing/approve.php',{id:+(button.dataset.indApprove||button.dataset.indDecline),approve});
   toast(approve?'Contact approved.':'Request declined.');
   if(panel.isConnected)render();
  }catch(e){toast(e.message,1);button.disabled=false;}
 });
}
function openIndividualScreen(tab){
 S.view='views';
 S.portal='individual';
 S.individualTab=tab;
 render();
}
function openIndividualConversation(uid,name){
 individualConversation={uid,name};
 openIndividualScreen('conversation');
}
async function loadIndividualHistory(conversation){
 const panel=$('#indHistory'); if(!panel) return;
 try{
  const alerts=(await api('alerts/history.php'+(conversation?'?contact='+conversation.uid:''))).alerts||[];
  if(!panel.isConnected) return;
  if(conversation){
   let lastDay='';
   const messages=alerts.slice().reverse().map(alert=>{
    const day=alertDay(alert.ts),newDay=day!==lastDay;
    lastDay=day;
    return `<li class="${alert.sent?'ind-thread-sent':''}">
     ${newDay?`<p class="ind-thread-day">${esc(day)}</p>`:''}
     <div class="ind-bubble" style="--thread-color:${category(alert.alert_type).c}"><strong>${esc(category(alert.alert_type).n)}</strong><p>${esc(alert.message)}</p><small>${esc(alertClock(alert.ts))} · ${esc(stLabel(alert.status,alert.has_device))}</small></div>
     ${alert.response_text?`<div class="ind-bubble ind-thread-reply"><small>${alert.sent?'Their reply':'Your reply'}${alert.ack_ts?' · '+esc(alertClock(alert.ack_ts)):''}</small><p>${esc(alert.response_text)}</p></div>`:''}
    </li>`;
   });
   panel.innerHTML=messages.length?`<ol class="ind-thread">${messages.join('')}</ol>`:empty('bi-chat','No alerts yet','New alerts and replies will appear here.');
   if(S.contacts.some(contact=>contact.uid===conversation.uid)){
    panel.insertAdjacentHTML('beforeend','<button class="btn primary ind-new-alert" type="button">Send another alert</button>');
    $('.ind-new-alert',panel).onclick=()=>openPortalRecipient('trusted',conversation.uid);
   }
   return;
  }
  const threads=new Map();
  alerts.forEach(alert=>{if(['trusted','campus'].includes(alert.source)&&alert.other_uid&&!threads.has(+alert.other_uid))threads.set(+alert.other_uid,alert);});
  panel.innerHTML=threads.size?`<div class="ind-contact-list">${[...threads].map(([uid,alert])=>`<button type="button" class="ind-contact" data-conversation="${uid}"><span class="ind-avatar" aria-hidden="true">${initials(alert.other)}</span><span class="ind-contact-copy"><b>${esc(alert.other)}</b><small>${esc(alert.response_text||alert.message)}</small><small>${esc(fmt(alert.ts))}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></button>`).join('')}</div>`:empty('bi-clock-history','No conversations yet','Alerts with your trusted contacts will appear here.');
  panel.querySelectorAll('[data-conversation]').forEach(button=>button.onclick=()=>{
   const uid=+button.dataset.conversation;
   openIndividualConversation(uid,threads.get(uid).other);
  });
 }catch(e){ if(panel.isConnected) panel.innerHTML=`<p class="err">${esc(e.message)}</p>`; }
}
function renderIndividualComposer(panel){
 const directoryAllowed=S.campus?.status==='approved'&&S.campus?.has_device;
 const campus=directoryAllowed&&S.sel.target==='campus';
 const recipients=campus?S.directory.map(member=>({uid:member.uid,alias:member.display_name})):S.contacts;
 const choice=campus?'danger':Object.keys(INDIVIDUAL_TEMPLATES).includes(S.sel.type)?S.sel.type:'needed';
 const labels=campus?{danger:'Danger'}:{needed:'Message',danger:'Danger',announcement:'Announcement'};
 panel.innerHTML=individualPortalHeader('Send an alert',campus?'Send a Danger alert to a wearer in the approved directory.':'Choose a contact, then preview your message.')+`
 <form id="indCompose" class="dashboard-card ind-compose">
  <div class="ind-compose-main">
   ${directoryAllowed?`<div class="seg" aria-label="Recipient group"><button type="button" data-ind-target="trusted" aria-selected="${!campus}">Trusted contacts</button><button type="button" data-ind-target="campus" aria-selected="${campus}">Campus Danger</button></div>`:''}
   ${campus&&!recipients.length?'<p class="mute sm">No approved campus wearers are available.</p>':''}
   <div class="ind-compose-recipient">
    <span class="ind-avatar" id="indRecipientAvatar" aria-hidden="true"><i class="bi bi-person"></i></span>
    <div><label for="indRecipient">Send to</label><select id="indRecipient" required><option value="">Choose ${campus?'a campus wearer':'a trusted contact'}</option>${recipients.map(contact=>`<option value="${contact.uid}" ${S.sel.to===contact.uid?'selected':''}>${esc(contact.alias)}</option>`).join('')}</select></div>
   </div>
   <fieldset><legend>Alert category</legend><div class="ind-compose-categories">${Object.entries(labels).map(([type,label])=>`<label class="ind-category-${type}"><input type="radio" name="indCategory" value="${type}" ${type===choice?'checked':''}><i class="bi ${T[type].i}" aria-hidden="true"></i><span>${label}</span></label>`).join('')}</div></fieldset>
   <div><strong class="sm">Quick messages</strong><div id="indTemplates" class="ind-templates"></div></div>
   <div class="ind-compose-field"><label for="indMessage">Message</label><textarea id="indMessage" rows="3" maxlength="280" required></textarea></div>
   <div class="ind-compose-field"><label for="indDirection">Direction</label><select id="indDirection" required><option value="">Choose direction</option>${Object.entries(DIRECTION_LABEL).map(([value,label])=>`<option value="${value}" ${S.sel.direction===value?'selected':''}>${label}</option>`).join('')}</select></div>
  </div>
  <section class="ind-compose-review" aria-labelledby="indPreviewTitle">
   <h2 id="indPreviewTitle"><i class="bi bi-watch" aria-hidden="true"></i> Watch preview</h2>
   <div class="ind-watch-preview"><span id="indPreviewCategory"></span><p id="indMessagePreview"></p></div>
   <p class="err" id="indComposeError" role="alert"></p>
   <button class="btn primary big" id="indSend" type="submit"><i class="bi bi-send" aria-hidden="true"></i> <span>Send alert</span></button>
  </section>
 </form>`;
 bindIndividualSignOut();
 const form=$('#indCompose',panel), recipient=$('#indRecipient',panel), message=$('#indMessage',panel);
 const direction=$('#indDirection',panel), send=$('#indSend',panel), error=$('#indComposeError',panel);
 const templates=$('#indTemplates',panel), preview=$('#indMessagePreview',panel);
 const avatar=$('#indRecipientAvatar',panel),previewCategory=$('#indPreviewCategory',panel),sendLabel=$('span',send);
 form.querySelectorAll('[data-ind-target]').forEach(button=>button.onclick=()=>{
  if(button.dataset.indTarget===(campus?'campus':'trusted'))return;
  S.sel={to:null,type:null,direction:'',target:button.dataset.indTarget};
  render();
 });
 const activeType=()=>form.elements.indCategory.value;
 const draft=()=>message.value.trim();
 const messageLength=()=>new TextEncoder().encode(draft()).length;
 function update(){
  const text=draft(),type=activeType();
  const contact=recipients.find(entry=>entry.uid===+recipient.value);
  avatar.innerHTML=contact?initials(contact.alias):'<i class="bi bi-person"></i>';
  previewCategory.textContent=labels[type];
  preview.textContent=text||'Your message will appear here.';
  preview.parentElement.classList.toggle('ind-danger',type==='danger');
  templates.querySelectorAll('[data-ind-template]').forEach(button=>button.setAttribute('aria-pressed',String(INDIVIDUAL_TEMPLATES[type][+button.dataset.indTemplate]===text)));
  error.textContent=messageLength()>280?'This message is too long. Shorten it to send.':'';
  sendLabel.textContent=type==='danger'?'Send danger alert':'Send alert';
  send.classList.toggle('ind-danger',type==='danger');
  send.disabled=!recipient.value||!text||!direction.value||messageLength()>280||S.busy;
 }
 function setTemplates(text){
  const choices=INDIVIDUAL_TEMPLATES[activeType()];
  templates.innerHTML=choices.map((item,index)=>`<button type="button" class="btn" data-ind-template="${index}">${esc(item)}</button>`).join('');
  message.value=text||choices[0];
  update();
 }
 templates.onclick=event=>{
  const button=event.target.closest('[data-ind-template]');
  if(button){message.value=INDIVIDUAL_TEMPLATES[activeType()][+button.dataset.indTemplate];update();}
 };
 form.addEventListener('change',event=>{
  if(event.target.name==='indCategory')setTemplates();
  else update();
 });
 message.addEventListener('input',update);
 setTemplates(S.sel.message);
 form.onsubmit=async event=>{
  event.preventDefault();
  if(send.disabled||S.busy)return;
  const contact=recipients.find(entry=>entry.uid===+recipient.value);
  if(!contact)return;
  const draftAlert={to:contact.uid,type:activeType(),direction:direction.value,message:draft(),target:campus?'campus':'trusted'};
  S.busy=true;
  update();
  form.querySelectorAll('input, select, textarea, button').forEach(input=>input.disabled=true);
  try{
   const result=await api('alerts/send.php',{contact_user_id:contact.uid,alert_type:draftAlert.type,direction:draftAlert.direction,message:draftAlert.message,target_type:draftAlert.target});
   individualAlert={id:result.id,contact,draft:draftAlert,state:result,sentAt:Date.now()};
   S.sel={to:null,type:null,direction:'',target:'trusted'};
   if(panel.isConnected)openIndividualScreen('delivery');
   else toast('Alert sent. Open Activity for delivery updates.');
  }catch(e){
   form.querySelectorAll('input, select, textarea, button').forEach(input=>input.disabled=false);
   error.textContent=e.message;
  }finally{
   S.busy=false;
   if(panel.isConnected)send.disabled=false;
  }
 };
}
function renderIndividualDelivery(panel){
 const alert=individualAlert;
 if(!alert){openIndividualScreen('contacts');return;}
 panel.innerHTML=`<header class="welcome-hero ind-head ${alert.draft.type==='danger'?'ind-danger-hero':''}"><div class="welcome-copy"><span class="eyebrow">${esc(category(alert.draft.type).n)} alert</span><h1 id="indDeliveryTitle">Alert sent</h1><p>${esc(alert.draft.message)}</p><p>To ${esc(alert.contact.alias)} · ${esc(alertClock(alert.sentAt/1000))}</p></div></header>
 <section class="dashboard-card ind-activity-panel"><h2>Delivery status</h2><div id="indDeliveryStatus" role="status"></div><p class="err" id="indDeliveryError" role="alert"></p></section>
 <div class="ind-delivery-actions"><button class="btn" id="indConversation" type="button">Conversation history</button><button class="btn" id="indRetryAlert" type="button" hidden>Prepare another alert</button><button class="btn primary" id="indDeliveryDone" type="button">Done</button></div>`;
 $('#indDeliveryDone',panel).onclick=()=>openIndividualScreen('contacts');
 $('#indConversation',panel).onclick=()=>openIndividualConversation(alert.contact.uid,alert.contact.alias);
 $('#indRetryAlert',panel).onclick=()=>{S.sel={...alert.draft};S.view='send';render();};
 const title=$('#indDeliveryTitle',panel), status=$('#indDeliveryStatus',panel), error=$('#indDeliveryError',panel);
 const retry=$('#indRetryAlert',panel);
 let inFlight=false;
 function paint(){
  const state=alert.state;
  const acknowledged=state.status==='acknowledged';
  const delivered=!state.has_device||!!state.delivered_at||state.status==='received';
  const failed=state.status==='failed';
  const expired=state.status==='expired';
  const delayed=!acknowledged&&(failed||expired||Date.now()-alert.sentAt>=INDIVIDUAL_REPLY_WAIT);
  title.textContent=acknowledged?'Alert acknowledged':failed?'Delivery failed':expired?'Delivery expired':delayed?'Not yet seen':'Alert sent';
  const steps=[
   ['Sent',true,alert.sentAt/1000],
   [state.has_device?'Delivered to wearable':'Available in student inbox',delivered,state.delivered_at],
   ['Acknowledged',acknowledged,state.acknowledged_at],
   ['Replied',!!state.response_text,state.response_text?state.acknowledged_at:null]
  ];
  status.innerHTML=`<ol class="ind-delivery-steps">${steps.map(([label,complete,time])=>`<li class="${complete?'complete':''}"><i class="bi ${complete?'bi-check-circle-fill':'bi-circle'}" aria-hidden="true"></i><span>${label}</span>${time?`<time datetime="${new Date(time*1000).toISOString()}">${esc(alertClock(time))}</time>`:''}</li>`).join('')}</ol>
  ${state.response_text?`<div class="ind-connect-status"><strong>Reply from ${esc(alert.contact.alias)}</strong><p>${esc(state.response_text)}</p></div>`:''}
  ${delayed?`<div class="ind-delivery-notice"><strong>${failed?'Wearable delivery failed':expired?'Delivery expired':'No acknowledgement yet'}</strong><p>${failed?'The wearable did not confirm receipt.':expired?'The alert expired before the wearable confirmed receipt.':'The student may be away or their wearable may be offline.'}</p><p>If this is urgent, check on them in person if it’s safe or contact campus security.</p></div>`:''}`;
  retry.hidden=!delayed;
  return failed||expired||acknowledged;
 }
 const timer=setInterval(refresh,2000);
 S.timers.push(timer);
 async function refresh(){
  if(!panel.isConnected||inFlight)return;
  inFlight=true;
  try{
   const state=await api('alerts/status.php?id='+alert.id);
   if(!panel.isConnected)return;
   alert.state=state;
   error.textContent='';
   if(paint())clearInterval(timer);
  }catch(e){
   if(panel.isConnected){error.textContent=e.message;paint();}
  }finally{inFlight=false;}
 }
 paint();
 refresh();
}
/* ---------- auth ---------- */
function field(id,l,t,ac){return `<label for="${id}">${l}</label><input id="${id}" name="${id}" type="${t}" autocomplete="${ac}" required>`;}
function pw(id,l,ac){return `<label for="${id}">${l}</label><div class="pwrap"><input id="${id}" type="password" autocomplete="${ac}" required><button type="button" data-pw="${id}" aria-label="Show password"><i class="bi bi-eye"></i></button></div>`;}
function authView(){
 if(S.mode==='welcome')return `<main class="welcome-screen" aria-labelledby="welcomeTitle">
  <header class="welcome-brand">
   <span class="welcome-logo" aria-hidden="true"><i class="bi bi-ear-fill"></i></span>
   <h1 id="welcomeTitle">HapticSense</h1>
   <p>Hear with your wrist.</p>
  </header>
  <section class="welcome-panel" aria-labelledby="welcomeRole">
  <h2 id="welcomeRole">Choose how to continue</h2>
  <p class="welcome-label">Use your Ashesi account to sign in.</p>
  <div class="welcome-options">
   <button class="welcome-option" type="button" data-entry="service"><span class="welcome-option-icon" aria-hidden="true"><i class="bi bi-building"></i></span><span class="welcome-option-copy"><b>Service department</b><small>Send alerts from a campus service</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
   <button class="welcome-option" type="button" data-entry="individual"><span class="welcome-option-icon ind" aria-hidden="true"><i class="bi bi-person"></i></span><span class="welcome-option-copy"><b>Individual</b><small>Send alerts to a trusted contact</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
   <button class="welcome-option" type="button" data-entry="student"><span class="welcome-option-icon stu" aria-hidden="true"><i class="bi bi-watch"></i></span><span class="welcome-option-copy"><b>Wearer</b><small>Receive alerts and manage your wearable</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
  </div>
  <button class="welcome-register" type="button" data-entry="register">Register and pair a watch <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
  <aside class="welcome-note" aria-label="Privacy"><i class="bi bi-shield-check" aria-hidden="true"></i><p>Joining the campus directory is optional.</p></aside>
  </section>
 </main>`;
 if(S.mode==='department')return `<main class="auth department-auth">
  <header class="account-auth-header"><a class="brand" href="./" aria-label="HapticSense welcome"><span class="logo" aria-hidden="true"><i class="bi bi-ear-fill"></i></span><h1>HapticSense</h1></a></header>
  <form id="departmentForm" class="card auth-form service-entry" novalidate>
   <div class="service-entry-heading"><span class="auth-kicker">Service portal</span><h1>Department sign-in</h1></div>
   <label for="department">Department</label>
   <div class="service-control"><i class="bi bi-building service-control-icon" aria-hidden="true"></i><select id="department" required><option value="Restaurant"${S.department==='Restaurant'?' selected':''}>Restaurant</option><option${S.department==='Health Centre'?' selected':''}>Health Centre</option><option${S.department==='Security'?' selected':''}>Security</option><option${S.department==='Registry'?' selected':''}>Registry</option><option${S.department==='Library'?' selected':''}>Library</option></select></div>
   <label for="deptEmail">Staff email</label>
   <div class="service-control"><i class="bi bi-envelope service-control-icon" aria-hidden="true"></i><input id="deptEmail" type="email" placeholder="staff@ashesi.edu.gh" autocomplete="username" required></div>
   <label for="deptPassword">Password</label>
   <div class="service-control pwrap"><i class="bi bi-lock service-control-icon" aria-hidden="true"></i><input id="deptPassword" type="password" autocomplete="current-password" required><button type="button" data-pw="deptPassword" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
   <p class="service-sender-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Alerts appear as <strong id="departmentSender">From: ${esc(S.department)}</strong>.</span></p>
   <p class="err" id="departmentError" role="alert"></p>
   <button class="btn primary" type="submit">Sign in <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
  </form>
 </main>`;
 const r=S.mode==='reg';
 return `<main class="auth account-auth${r?'':' account-sign-in'}">
 <header class="account-auth-header">
  <a class="brand" href="./" aria-label="HapticSense welcome"><span class="logo" aria-hidden="true"><i class="bi bi-ear-fill"></i></span><h1>HapticSense</h1></a>
 </header>
 <div class="card"><div class="seg" role="tablist" aria-label="Account"><button role="tab" aria-selected="${!r}" data-m="login">Sign in</button><button role="tab" aria-selected="${r}" data-m="reg">Register</button></div>
 <form id="af" novalidate>${r?field('nickname','Private display nickname','text','nickname'):''}${field('email','Email','email','email')}${pw('password','Password',r?'new-password':'current-password')}${r?pw('confirm','Confirm password','new-password'):''}
 <p class="err" id="ae" role="alert"></p><button class="btn primary" id="ab" type="submit">${r?'Create account':'Sign in'} <i class="bi bi-arrow-right" aria-hidden="true"></i></button></form></div>
 </main>`;
}
function bindAuth(){
 if(S.mode==='welcome'){
  document.querySelectorAll('[data-entry]').forEach(button=>button.onclick=()=>{
   const entry=button.dataset.entry;
   if(entry==='service'){S.mode='department';render();return;}
   if(entry==='register'){S.entryPortal='student';S.mode='reg';render();return;}
   S.entryPortal=entry;
   S.mode='login';render();
  });
  return;
 }
 if(S.mode==='department'){
  $('#department').onchange=event=>{
   S.department=event.target.value;
   $('#departmentSender').textContent='From: '+S.department;
  };
  $('#departmentForm [data-pw]').onclick=event=>{
   const button=event.currentTarget,input=$('#deptPassword');
   const show=input.type==='password';
   input.type=show?'text':'password';
   button.setAttribute('aria-label',show?'Hide password':'Show password');
   button.firstElementChild.className=show?'bi bi-eye-slash':'bi bi-eye';
  };
  $('#departmentForm').onsubmit=async e=>{
   e.preventDefault();
   const form=e.currentTarget,error=$('#departmentError'),button=$('button[type=submit]',form);
   if(button.disabled||!form.reportValidity())return;
   error.textContent='';
   button.disabled=true;
   try{
    const account=await api('auth/login.php',{email:$('#deptEmail').value,password:$('#deptPassword').value,department:$('#department').value});
    S.csrf=account.csrf;
    S.user={nickname:account.nickname};
    S.department=account.department;
    S.portal='service';
    S.view='views';
    render();
   }catch(e){error.textContent=e.message;button.disabled=false;}
  };
  return;
 }
 document.querySelectorAll('[data-m]').forEach(b=>b.onclick=()=>{S.mode=b.dataset.m;render();});
 document.querySelectorAll('[data-pw]').forEach(b=>b.onclick=()=>{const i=$('#'+b.dataset.pw),s=i.type==='password';i.type=s?'text':'password';b.setAttribute('aria-label',s?'Hide password':'Show password');b.firstChild.className='bi '+(s?'bi-eye-slash':'bi-eye');});
 $('#af').onsubmit=async e=>{e.preventDefault();const reg=S.mode==='reg',v=id=>$('#'+id)?.value.trim()??'',err=$('#ae'),btn=$('#ab');err.textContent='';
  const d={email:v('email'),password:$('#password').value};if(reg){d.nickname=v('nickname');d.confirm=$('#confirm').value;}
  if(reg&&d.nickname.length<2)return err.textContent='Enter a nickname (2+ characters).';
  if(!/^\S+@\S+\.\S+$/.test(d.email))return err.textContent='Enter a valid email address.';
  if(!d.password||reg&&(Array.from(d.password).length<12||new TextEncoder().encode(d.password).length>72))return err.textContent=reg?'Use a password of at least 12 characters and no more than 72 bytes.':'Enter your password.';
  if(reg&&d.password!==d.confirm)return err.textContent='Passwords do not match.';
  btn.disabled=true;btn.textContent='Please wait…';
  try{const r=await api('auth/'+(reg?'register':'login')+'.php',d);S.csrf=r.csrf;S.user={nickname:r.nickname};S.view='views';S.portal=S.entryPortal;toast(reg?'Account created. Welcome!':'Welcome back!');render();}
  catch(x){err.textContent=x.message;btn.disabled=false;btn.textContent=reg?'Create account':'Sign in';}};
}
function profile(){
 const big=localStorage.getItem('sa_big')==='1';
 modal(`<h2 id="mt">${esc(S.user.nickname)}</h2><p class="mute sm">Your nickname is shown to contacts. Campus directory visibility is optional.</p>
 <button class="btn" id="tx" style="width:100%;
margin:6px 0"><i class="bi bi-type"></i> Larger text: ${big?'On':'Off'}</button>
 <button class="btn primary" id="lo" style="width:100%;
margin:6px 0"><i class="bi bi-box-arrow-right"></i> Sign out</button>
 <button class="btn" id="cl" style="width:100%">Close</button>`);
 $('#cl',dlg).onclick=closeModal;
 $('#tx',dlg).onclick=()=>{localStorage.setItem('sa_big',big?'0':'1');document.documentElement.style.fontSize=big?'100%':'118%';closeModal();};
 $('#lo',dlg).onclick=signOut;
}
if(localStorage.getItem('sa_big')==='1')document.documentElement.style.fontSize='118%';

/* ---------- home ---------- */
async function loadHome(silent){
 try{
  const [r,d]=await Promise.all([api('contacts.php'),api('device/manage.php')]);
  let campus;
  try{campus=await api('campus/membership.php');}
  catch(e){if(e.status!==503)throw e;campus={enabled:false,status:'unavailable',has_device:!!d.device,is_admin:false,error:e.message};}
  S.contacts=r.contacts||[];
  S.pendingIncoming=r.pending_incoming||r.pending||[];
  S.pendingOutgoing=r.pending_outgoing||[];
  S.pending=S.pendingIncoming;
  S.latest=r.latest||null;S.unread=r.unread||0;S.device=d.device;S.campus=campus;S.campusPending=[];S.directory=[];
  if(campus.enabled&&campus.is_admin)S.campusPending=(await api('campus/admin.php')).pending;
  if(campus.enabled&&campus.status==='approved')S.directory=(await api('campus/directory.php')).members;
  S.user.nickname=r.me.nickname;S.csrf=r.me.csrf;return true;
 }
 catch(e){if(!silent&&$('#view'))$('#view').innerHTML=`<p class="err" role="alert">${esc(e.message)}</p>`;return false;}
}
async function viewHome(){const v=$('#view');v.innerHTML='<p class="mute">Loading…</p>';if(await loadHome()){paintHome();S.timers.push(setInterval(async()=>{if(S.view==='home'&&!dlg.open&&await loadHome(true))paintHome();},10000));}}
function contactCard(c){return `<button class="card contact" data-c="${c.id}"><span class="av"><i class="bi bi-person-fill"></i></span><span style="flex:1"><b>${esc(c.alias)}</b><br>${pill(c)}</span><i class="bi bi-chevron-right"></i></button>`;}
function avatar(uid,hasAvatar){return `<span class="av">${hasAvatar?`<img src="api/campus/avatar.php?user_id=${uid}" alt="" onerror="this.remove()">`:''}<i class="bi bi-person-fill"></i></span>`;}
async function viewRoleHome(){
 const panel=$('#view');
 panel.innerHTML='<p class="mute" role="status">Loading your Wearer Portal…</p>';
 const loaded=await loadHome(true);
 if(!panel.isConnected)return;
 if(!loaded){
  panel.innerHTML='<p class="err" role="alert">Could not load the Wearer Portal.</p><button class="btn" id="wearerRetry" type="button">Try again</button>';
  $('#wearerRetry',panel).onclick=viewRoleHome;
  return;
 }
 viewStudentPortal();
}
function portalHeader(kicker,title,description){
 return `<div class="portal-header"><div><span class="eyebrow">${esc(kicker)}</span><h1>${esc(title)}</h1><p>${esc(description)}</p></div></div>`;
}
async function viewServicePortal(){
 const v=$('#view');
 v.innerHTML=`<section class="portal-page service-page">${portalHeader(S.department+' · Service','Find a student','Search students who have joined the campus directory.')}
 <div class="card"><label for="serviceSearch">Student name</label><input id="serviceSearch" type="search" placeholder="Search by name" autocomplete="off">
 <p id="serviceResultsCount" class="portal-results-count" role="status">Loading directory…</p><div id="serviceMembers" class="portal-member-list"></div></div>
 <section class="card"><h2>Recent alerts</h2><div id="serviceRecent" class="service-recent"><p class="mute sm">Loading alerts…</p></div></section></section>`;
 loadServiceRecent($('#serviceRecent',v),true);
 const list=$('#serviceMembers',v),search=$('#serviceSearch',v),count=$('#serviceResultsCount',v);
 try{
  const {members}=await api('service/directory.php');
  if(!v.isConnected)return;
  function paint(){
   const query=search.value.trim().toLowerCase();
   const matches=members.filter(member=>member.display_name.toLowerCase().includes(query));
   count.textContent=`${matches.length} ${matches.length===1?'result':'results'}`;
   list.innerHTML=matches.length?matches.map(member=>`<button type="button" class="portal-member" data-member="${+member.uid}">${avatar(member.uid,false)}<span><b>${esc(member.display_name)}</b><small>${Number(member.has_device)?'Wearable paired':'No wearable paired'}</small></span><span class="portal-select">Select</span></button>`).join(''):empty('bi-people',query?'No matching students':'No students in the directory',query?'Try another name.':'Students appear here after they opt in and are approved.');
   list.querySelectorAll('[data-member]').forEach(button=>button.onclick=()=>openPortalRecipient('service',+button.dataset.member));
  }
  search.addEventListener('input',paint);
  paint();
 }catch(e){
  if(v.isConnected)count.textContent=e.message;
 }
}
function viewServiceHistory(){
 const v=$('#view');
 v.innerHTML=`<section class="portal-page service-page">${portalHeader(S.department+' · Service','Alert history','Review department alerts and replies.')}<div class="service-recent" id="serviceHistory"><p role="status">Loading alerts…</p></div></section>`;
 loadServiceRecent($('#serviceHistory',v),false);
}
async function loadServiceRecent(panel,recentOnly){
 try{
  const alerts=(await api('alerts/history.php')).alerts;
  const sent=alerts.filter(alert=>alert.sent&&alert.source==='service_department').sort((a,b)=>b.ts-a.ts);
  const recent=recentOnly?sent.slice(0,3):sent;
  if(!panel.isConnected)return;
  panel.innerHTML=recent.length?recent.map(alert=>{
   const type=category(alert.alert_type);
   const status=alert.status==='expired'?'Expired':stLabel(alert.status,alert.has_device);
   return `<article class="service-recent-item"><span class="panel-icon" aria-hidden="true"><i class="bi ${type.i}" style="color:${type.c}"></i></span><div class="service-recent-copy"><b>${esc(alert.other)}</b><p>${esc(alert.message)}</p>${alert.response_text?`<small>Reply: ${esc(alert.response_text)}</small>`:''}</div><div class="service-recent-meta"><span class="pill ${alert.status==='acknowledged'?'on':''}">${esc(status)}</span><time>${fmt(alert.ts)}</time></div></article>`;
  }).join(''):empty('bi-clock-history','No department alerts yet','Alerts sent from this account will appear here.');
 }catch(error){
  if(panel.isConnected)panel.innerHTML=`<p class="err" role="alert">${esc(error.message)}</p>`;
 }
}
async function viewServiceCompose(){
 const v=$('#view');
 v.innerHTML=`<section class="portal-page service-page">${portalHeader(S.department+' · Service','Send an alert','Prepare a message for an approved student.')}<div id="serviceCompose" class="card"><p role="status">Loading recipients…</p></div></section>`;
 const panel=$('#serviceCompose',v);
 try{
  const {members}=await api('service/directory.php');
  if(!panel.isConnected)return;
  if(!members.length){panel.innerHTML=empty('bi-people','No recipients available','Approved students will appear after they join the directory.');return;}
  panel.innerHTML=`<form id="serviceAlertForm">
   <label for="serviceRecipient">Send to</label><select id="serviceRecipient" required><option value="">Choose a student</option>${members.map(member=>`<option value="${+member.uid}" ${+member.uid===S.sel.to?'selected':''}>${esc(member.display_name)}</option>`).join('')}</select>
   <label for="serviceType">Alert category</label><select id="serviceType"><option value="needed">Service message</option><option value="announcement">Announcement</option></select>
   <div class="service-message-heading"><label for="serviceMessage">Message</label><button class="btn" id="serviceDictate" type="button" aria-pressed="false"><i class="bi bi-mic" aria-hidden="true"></i><span>Dictate</span></button></div>
   <textarea id="serviceMessage" maxlength="120" rows="2" required></textarea>
   <p class="sm mute service-dictation-status" id="serviceDictationStatus" role="status"></p>
   <div class="ind-watch-preview" aria-label="Watch preview"><span>Watch preview</span><p id="serviceWatchText"></p></div>
   <p class="err" id="serviceSendError" role="alert"></p><button class="btn primary big" id="serviceSend" type="submit">Send alert</button>
  </form>`;
  const form=$('#serviceAlertForm',panel),recipient=$('#serviceRecipient',form),type=$('#serviceType',form),message=$('#serviceMessage',form),send=$('#serviceSend',form),error=$('#serviceSendError',form);
  const chosen=()=>members.find(member=>+member.uid===+recipient.value);
  function update(){
   const student=chosen();
   $('#serviceWatchText',form).textContent=message.value.trim()||'Enter a message to preview it.';
   error.textContent=student&&!Number(student.has_device)?'This student has no paired wearable.':'';
   send.disabled=!Number(student?.has_device)||!message.value.trim()||S.busy;
  }
  form.addEventListener('input',update);
  bindServiceDictation(form,message);
  update();
  form.onsubmit=async event=>{
   event.preventDefault();
   if(send.disabled||S.busy)return;
   const student=chosen();
   S.busy=true;
   update();
   try{
    const result=await api('alerts/send.php',{contact_user_id:+student.uid,target_type:'service',alert_type:type.value,direction:'none',message:message.value.trim()});
    if(panel.isConnected){trackUI(result.status,result.has_device);poll(result.id,result.has_device,result.status);}
   }catch(e){if(panel.isConnected)error.textContent=e.message;}
   finally{S.busy=false;if(panel.isConnected)send.disabled=false;}
  };
 }catch(e){if(panel.isConnected)panel.innerHTML=`<p class="err" role="alert">${esc(e.message)}</p>`;}
}
function bindServiceDictation(form,message){
 const button=$('#serviceDictate',form),label=$('span',button),status=$('#serviceDictationStatus',form);
 const Recognition=window.SpeechRecognition||window.webkitSpeechRecognition;
 const fallback=/Windows/i.test(navigator.userAgent)?' Click Message and press Win + H to try Windows voice typing.':' You can still type your message.';
 let recognition=null;
 button.onclick=()=>{
  if(!Recognition){status.textContent='Dictation is unavailable in this browser.'+fallback;return;}
  if(recognition){
   recognition.stop();
   button.disabled=true;
   status.textContent='Processing speech…';
   return;
  }
  const session=new Recognition();
  recognition=session;
  let capturedAudio=false;
  let partial='';
  let receivedFinal=false;
  session.lang=navigator.languages.find(language=>/^en-[a-z]{2}$/i.test(language))||'en-US';
  session.interimResults=true;
  function finish(){
   recognition=null;
   stopServiceDictation=null;
   button.disabled=false;
   button.setAttribute('aria-pressed','false');
   label.textContent='Dictate';
  }
  stopServiceDictation=()=>{
   session.onaudiostart=session.onresult=session.onerror=session.onend=null;
   session.abort();
   finish();
  };
  session.onaudiostart=()=>{
   capturedAudio=true;
   status.textContent='Listening… Speak now.';
  };
  function applyTranscript(transcript){
   const merged=[message.value.trim(),transcript].filter(Boolean).join(' ');
   message.value=merged.slice(0,message.maxLength);
   message.dispatchEvent(new Event('input',{bubbles:true}));
   status.textContent=merged.length>message.maxLength?'Review the shortened message before sending.':'Review your message before sending.';
  }
  session.onresult=event=>{
   const results=Array.from(event.results);
   const transcript=results.filter(result=>result.isFinal).map(result=>result[0].transcript.trim()).join(' ');
   partial=results.map(result=>result[0].transcript.trim()).join(' ');
   if(transcript&&!receivedFinal){
    receivedFinal=true;
    applyTranscript(transcript);
   }
  };
  session.onerror=event=>{
   const messages={
    'not-allowed':'Microphone access was blocked. Allow it for localhost in your browser and try again.',
    'audio-capture':'The browser couldn’t use a microphone. Check your Windows input device and try again.',
    'no-speech':'No speech was detected.'+fallback,
    'network':'The browser couldn’t reach its speech service. Check your connection and try again.',
    'service-not-allowed':'This browser blocked its speech service. You can still type in the message field.',
    'language-not-supported':'The browser’s speech service doesn’t support the selected English language.',
    'aborted':'Dictation stopped. You can try again or type your message.'
   };
   status.textContent=messages[event.error]||'Dictation is unavailable right now. You can still type your message.';
  };
  session.onend=()=>{
   if(!receivedFinal&&partial){
    applyTranscript(partial);
    status.textContent='Review this partial transcript before sending.';
   }else if(['Starting microphone…','Listening… Speak now.','Processing speech…'].includes(status.textContent)){
    status.textContent=(capturedAudio?'No words were recognized.':'The browser ended dictation before the microphone started.')+fallback;
   }
   finish();
  };
  try{
   session.start();
   button.setAttribute('aria-pressed','true');
   label.textContent='Stop';
   status.textContent='Starting microphone…';
  }catch(e){
   finish();
   status.textContent='Dictation could not start. You can type your message.';
  }
 };
}
function openPortalRecipient(target,userId){
 S.view='send';
 S.sel={to:userId,type:S.sel.type||null,direction:'',target};
 render();
}
function viewStudentPortal(){
 const v=$('#view');
 const campus=S.campus||{};
 const deviceStatus=S.device?(S.device.online?'Connected':'Paired · offline'):'Not paired';
 const campusLabel={approved:'Listed',pending:'Pending',rejected:'Declined',unavailable:'Unavailable'}[campus.status]||'Not joined';
 v.innerHTML=`<section class="portal-page wearer-page">${portalHeader('Wearer portal','Hi, '+S.user.nickname,'Your alerts, contacts, and wearable.')}
  <button type="button" class="student-watch-card student-watch-heading" id="studentDevice"><span><i class="bi bi-watch" aria-hidden="true"></i></span><div><b>My wearable</b><small>${deviceStatus}</small></div><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
  <section class="student-inbox" aria-labelledby="studentInboxTitle"><div class="student-section-heading"><h2 id="studentInboxTitle">Inbox</h2><span class="pill">${S.unread} unread</span></div>
   <div id="studentRecent"><p class="mute sm">Loading inbox…</p></div>
   <button class="btn outline big" id="studentInbox">Open inbox</button>
  </section>
  <div class="student-quick-actions">
   <button class="btn big" id="studentContacts"><i class="bi bi-people"></i> Trusted contacts${S.pendingIncoming.length?`<span class="pill">${S.pendingIncoming.length} to review</span>`:''}</button>
   <button class="btn big" id="studentConnect"><i class="bi bi-key"></i> Share a pairing code</button>
   ${campus.enabled?`<button class="btn big" id="studentCampus"><i class="bi bi-person-vcard"></i> Campus profile · ${campusLabel}</button>`:''}
  </div>
 </section>`;
 $('#studentDevice').onclick=()=>{S.view='activity';S.tab='device';render();};
 $('#studentContacts').onclick=()=>{S.view='studentContacts';render();};
 $('#studentConnect').onclick=showStudentPairingCode;
 $('#studentCampus')?.addEventListener('click',manageCampus);
 $('#studentInbox').onclick=()=>{S.view='activity';S.tab='activity';render();};
 loadStudentInbox();
}
async function viewStudentContacts(){
 const panel=$('#view');
 panel.innerHTML='<p class="mute" role="status">Loading contacts…</p>';
 const loaded=await loadHome(true);
 if(!panel.isConnected)return;
 panel.innerHTML=`<section class="portal-page wearer-page">
 ${portalHeader('Wearer portal','Trusted contacts','Review requests and see who can send you alerts.')}
 ${loaded?trustedContactsContent(true):'<p class="err" role="alert">Could not load your contacts.</p><button class="btn" id="studentContactsRetry" type="button">Try again</button>'}</section>`;
 $('#studentContactsRetry',panel)?.addEventListener('click',render);
 $('#indRequest',panel)?.addEventListener('click',()=>addContact(()=>{if(panel.isConnected)render();}));
 bindContactActions(panel,true);
}
async function loadStudentInbox(){
 const panel=$('#studentRecent');
 if(!panel)return;
 try{
  const alerts=(await api('alerts/history.php')).alerts.filter(alert=>!alert.sent).slice(0,2);
  if(!panel.isConnected)return;
  panel.innerHTML=alerts.length?alerts.map(alert=>{
   const type=category(alert.alert_type);
   return `<article class="student-alert" style="--alert-color:${type.c}"><span class="student-alert-mark"></span><div><b>${esc(alert.message||type.n)}</b><small>${esc(alert.other)} · ${fmt(alert.ts)}${alert.response_text?' · Replied: '+esc(alert.response_text):''}</small></div></article>`;
  }).join(''):empty('bi-inbox','No received alerts','Received alerts and replies will appear here.');
 }catch(error){
  if(panel.isConnected)panel.innerHTML=`<p class="err" role="alert">${esc(error.message)}</p>`;
 }
}
function campusPanel(){
 const c=S.campus||{},status=c.status||'not_enrolled';
 const copy={
  unavailable:c.error||'The campus directory needs database migration 004 before setup.',
  approved:c.has_device?'You are listed for other approved Ashesi members to alert.':'Your wearable is disconnected. Reconnect it to appear in the directory.',
  pending:'Your request is waiting for campus administrator approval.',
  rejected:'Your request was not approved. You can request access again.',
  not_enrolled:'Opt in to appear in the private campus alert directory.'
 }[status];
 const description=status!=='approved'&&!c.admin_configured&&status!=='unavailable'
  ?copy+' Campus administrators must be configured before requests can be approved.'
  :copy;
 const action=status==='unavailable'?'Setup required':status==='approved'?'Manage profile':status==='pending'?'Manage request':'Join directory';
 return `<article class="dashboard-card campus-panel"><div class="panel-heading"><span class="panel-icon"><i class="bi bi-people"></i></span><div><span class="eyebrow">ASHESI COMMUNITY</span><h2>Campus alert directory</h2></div></div>
 <p>${esc(description)}</p>${status!=='approved'&&status!=='unavailable'&&!c.has_device?'<p class="sm mute">Pair your wearable before requesting access.</p>':''}
 <button class="panel-link" id="campusManage">${action} <i class="bi bi-arrow-right"></i></button></article>`;
}
function paintHome(){
 const l=S.latest,t=l&&category(l.alert_type),d=S.device;
 $('#view').innerHTML=`<section class="welcome-hero">
 <div class="welcome-copy"><span class="eyebrow"><i class="bi bi-bell"></i> Simple alerts</span><h1>Hi, ${esc(S.user.nickname)}</h1><p>Send a clear alert to someone you trust.</p></div>
 <button class="btn primary hero-cta" id="go"><i class="bi bi-send-fill"></i><span>Send an Alert</span><i class="bi bi-arrow-up-right"></i></button>
 <span class="hero-promise"><i class="bi bi-shield-check"></i> Never miss what matters</span>
 </section>
 ${S.pending.length?`<section class="pending-panel" aria-label="Pending pairing requests"><div class="panel-heading"><h2>Connection requests</h2><span class="pill">${S.pending.length} pending</span></div>${S.pending.map(p=>`<div class="card row"><span><b>${esc(p.nickname)}</b> wants to connect</span><span><button class="btn sm primary" data-ap="${p.id}">Approve</button> <button class="btn sm" data-dc="${p.id}">Decline</button></span></div>`).join('')}</section>`:''}
 ${S.campus?.is_admin&&S.campusPending.length?`<section class="pending-panel" aria-label="Campus enrollment requests"><div class="panel-heading"><h2>Campus access requests</h2><span class="pill">${S.campusPending.length} pending</span></div>${S.campusPending.map(p=>`<div class="card row"><span><b>${esc(p.nickname)}</b><br><span class="sm mute">${esc(p.email)} · ${p.has_device?'Wearable paired':'No active wearable'}</span></span><span><button class="btn sm primary" data-campus-approve="${p.user_id}" ${p.has_device?'':'disabled'}>Approve</button> <button class="btn sm" data-campus-reject="${p.user_id}">Decline</button></span></div>`).join('')}</section>`:''}
 <section class="dashboard-grid" aria-label="HapticSense dashboard">
 <article class="dashboard-card device-panel"><div class="panel-heading"><span class="panel-icon"><i class="bi bi-watch"></i></span><div><span class="eyebrow">MY DEVICE</span><h2>Wearable</h2></div></div>
 ${d?`<div class="device-summary">${pill({online:d.online,has_device:true,last_seen:d.last_seen})}<p>Device <strong>${esc(d.identifier)}</strong></p><span class="sm mute">${d.last_seen?'Last heartbeat '+ago(d.last_seen):'Waiting for first heartbeat'}</span></div>`:'<p class="mute">No wearable paired yet.</p>'}
 <button class="panel-link" id="deviceLink">Device settings <i class="bi bi-arrow-right"></i></button></article>
 <article class="dashboard-card latest-panel"><div class="panel-heading"><span class="panel-icon"><i class="bi bi-clock-history"></i></span><div><span class="eyebrow">RECENT ACTIVITY</span><h2>Latest alert</h2></div></div>
 ${l?`<div class="latest-alert" style="--alert-color:${t.c}"><b><i class="bi ${t.i}" style="color:${t.c}"></i> ${esc(t.n)}</b><p>${esc(l.message||'Legacy alert')}</p><span class="sm mute">${l.sent?'Sent':'Received'} · ${esc(stLabel(l.status,l.has_device))}${l.direction&&l.direction!=='none'?' · '+esc(DIRECTION_LABEL[l.direction]||l.direction):''} · ${fmt(l.ts)}</span>${l.response_text?`<p class="sm response-note">Response: ${esc(l.response_text)}</p>`:''}</div>`:`<p class="mute">No alerts yet. Your sent and received alerts will appear here.</p>`}
 <button class="panel-link" id="historyLink">View activity <i class="bi bi-arrow-right"></i></button></article>
 <article class="dashboard-card contacts-panel"><div class="panel-heading"><span class="panel-icon"><i class="bi bi-people-fill"></i></span><div><span class="eyebrow">AUTHORIZED SENDERS</span><h2>Trusted contacts</h2></div><button class="icon plus" id="add" aria-label="Add trusted contact"><i class="bi bi-plus-lg"></i></button></div>
 ${S.contacts.length?`<div class="contact-list">${S.contacts.map(contactCard).join('')}</div>`:empty('bi-people','No trusted contacts yet','Add someone you trust to get started.')}</article>
 ${campusPanel()}
 </section>`;
 $('#go').onclick=()=>{S.view='send';render();};$('#add').onclick=()=>addContact(()=>{
  if(S.view==='home')render();
 });$('#campusManage').onclick=manageCampus;
 $('#deviceLink').onclick=()=>{S.view='activity';S.tab='device';render();};
 $('#historyLink').onclick=()=>{S.view='activity';S.tab='activity';render();};
 document.querySelectorAll('[data-c]').forEach(b=>b.onclick=()=>manage(S.contacts.find(c=>c.id==b.dataset.c)));
 document.querySelectorAll('[data-ap],[data-dc]').forEach(b=>b.onclick=async()=>{b.disabled=true;try{await api('pairing/approve.php',{id:+(b.dataset.ap||b.dataset.dc),approve:!!b.dataset.ap});toast(b.dataset.ap?'Contact approved.':'Request declined.');viewHome();}catch(e){toast(e.message,1);b.disabled=false;}});
 document.querySelectorAll('[data-campus-approve],[data-campus-reject]').forEach(b=>b.onclick=async()=>{b.disabled=true;try{await api('campus/admin.php',{user_id:+(b.dataset.campusApprove||b.dataset.campusReject),approve:!!b.dataset.campusApprove});toast(b.dataset.campusApprove?'Campus member approved.':'Request declined.');viewHome();}catch(e){toast(e.message,1);b.disabled=false;}});
}
async function manageCampus(){
 const c=S.campus||{},status=c.status||'not_enrolled';
 if(status==='unavailable'){
  modal(`<h2 id="mt">Campus directory setup</h2><p class="err" role="alert">${esc(c.error||'Apply SQL migration 004_campus_directory.sql to enable this feature.')}</p><button class="btn" id="closeCampus" style="width:100%">Close</button>`);
  $('#closeCampus',dlg).onclick=closeModal;return;
 }
 const statusText={
  approved:'You’re listed. Approved campus members and authorized departments can find your name and send alerts.',
  pending:'Waiting for an administrator to review your request.',
  rejected:'Your previous request was declined.',
  not_enrolled:'Joining is optional. You can leave the directory at any time.'
 }[status];
 const canRequest=status==='not_enrolled'||status==='rejected';
 modal(`<h2 id="mt">Campus directory</h2><p class="mute">${esc(statusText)}</p>
 <label for="campusName">Display name</label><input id="campusName" class="t" maxlength="40" value="${esc(S.user.nickname)}">
 <p class="sm mute">This name also appears to your trusted contacts.</p>
 <button class="btn" id="saveCampusName" style="width:100%">Save display name</button>
 <label for="campusAvatar">Profile photo (optional)</label><input id="campusAvatar" type="file" accept="image/jpeg,image/png,image/webp" ${status==='not_enrolled'?'disabled':''}>
 <p class="sm mute">Approved directory members can see your photo. Maximum 2 MB.</p>
 ${c.has_avatar?'<button class="btn danger" id="removeCampusAvatar" style="width:100%">Remove photo</button>':''}
 <p class="err" id="campusErr" role="alert"></p>
 ${canRequest?`<label class="campus-consent"><input id="campusConsent" type="checkbox" ${c.has_device?'':'disabled'}><span>I want approved campus members and authorized departments to find my name and send me alerts once I’m approved.</span></label>${c.has_device?'':'<p class="mute sm">Pair a wearable to request access.</p>'}<button class="btn primary" id="joinCampus" style="width:100%" disabled>Request directory access</button>`:`<button class="btn danger" id="leaveCampus" style="width:100%">Leave campus directory</button>`}
 <button class="btn" id="closeCampus" style="width:100%;margin-top:8px">Close</button>`);
 $('#closeCampus',dlg).onclick=closeModal;
 $('#saveCampusName',dlg).onclick=async()=>{
  try{const r=await api('campus/profile.php',{display_name:$('#campusName',dlg).value});S.user.nickname=r.display_name;toast('Display name saved.');closeModal();render();}
  catch(e){$('#campusErr',dlg).textContent=e.message;}
 };
 const consent=$('#campusConsent',dlg),join=$('#joinCampus',dlg);
 consent?.addEventListener('change',()=>{join.disabled=!consent.checked;});
 join?.addEventListener('click',async()=>{
  if(!consent.checked||join.disabled)return;
  consent.disabled=join.disabled=true;
  try{await api('campus/membership.php',{action:'join',consent:true});S.campus=null;toast('Request sent for administrator approval.');closeModal();render();}
  catch(e){$('#campusErr',dlg).textContent=e.message;consent.disabled=join.disabled=false;}
 });
 $('#leaveCampus',dlg)?.addEventListener('click',async()=>{
  if(!confirm('Leave the directory? Other members will no longer be able to send you campus alerts.'))return;
  try{await api('campus/membership.php',{action:'leave'});S.campus=null;toast('You left the campus directory.');closeModal();render();}
  catch(e){$('#campusErr',dlg).textContent=e.message;}
 });
 const upload=async(data)=>{
  const response=await fetch('api/campus/avatar.php',{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':S.csrf},body:data});
  let result;try{result=await response.json();}catch(e){throw new Error('Cannot reach the server. Check your connection.');}
  if(!response.ok||result.ok===false)throw new Error(result.error||'Could not update photo.');
  return result;
 };
 $('#campusAvatar',dlg).onchange=async e=>{
  if(!e.target.files?.length)return;
  const data=new FormData();data.append('avatar',e.target.files[0]);
  try{await upload(data);toast('Profile photo saved.');closeModal();if(await loadHome(true))manageCampus();}
  catch(err){$('#campusErr',dlg).textContent=err.message;}
 };
 $('#removeCampusAvatar',dlg)?.addEventListener('click',async()=>{
  const data=new FormData();data.append('action','remove');
  try{await upload(data);toast('Profile photo removed.');closeModal();if(await loadHome(true))manageCampus();}
  catch(e){$('#campusErr',dlg).textContent=e.message;}
 });
}
function showStudentPairingCode(){
 modal(`<h2 id="mt">Share a pairing code</h2><p class="mute">Give this code privately to someone you want to connect with. You’ll be asked to approve their request.</p>
 <div id="mine" role="status"></div><button class="btn primary big" id="pm" type="button">Create a code</button><button class="btn big" id="cl" type="button">Close</button>`);
 $('#cl',dlg).onclick=closeModal;
 $('#pm',dlg).onclick=createPairingCode;
}
async function createPairingCode(event){
 const button=event.currentTarget;
 button.disabled=true;
 try{
  const result=await api('pairing/create.php',{});
  if(button.isConnected)$('#mine',dlg).innerHTML=`<div class="big-code">${esc(result.code)}</div><p class="mute sm">This code works once and expires in 10 minutes.</p>`;
 }catch(e){toast(e.message,1);}
 finally{button.disabled=false;}
}
function addContact(onRequested,allowCreate=true){
 modal(`<h2 id="mt">Add a trusted contact</h2><label for="pc">Enter a pairing code</label><input id="pc" class="t" maxlength="12" autocomplete="off" style="text-transform:uppercase"><p class="err" id="pe" role="alert"></p>
 <button class="btn primary big" id="pj">Send request</button>${allowCreate?`<hr><p class="mute sm">Or let someone connect to you.</p><div id="mine" role="status"></div><button class="btn big" id="pm">Create my pairing code</button>`:''}<button class="btn big" id="cl">Close</button>`);
 $('#cl',dlg).onclick=closeModal;
 $('#pj',dlg).onclick=async()=>{
  const button=$('#pj',dlg),error=$('#pe',dlg);
  button.disabled=true;
  error.textContent='';
  try{
   const result=await api('pairing/request.php',{code:$('#pc',dlg).value});
   toast(result.message);
   if(button.isConnected&&dlg.open)closeModal();
   onRequested?.();
  }catch(e){
   error.textContent=e.message;
  }finally{
   button.disabled=false;
  }
 };
 $('#pm',dlg)?.addEventListener('click',createPairingCode);
}
function manage(c){
 modal(`<h2 id="mt">${esc(c.alias)}</h2>${pill(c)}<label for="al">Private alias</label><input id="al" class="t" maxlength="40" value="${esc(c.alias)}">
 <button class="btn primary" id="sv" style="width:100%;
margin:8px 0">Save alias</button><button class="btn danger" id="rv" style="width:100%;
margin-bottom:8px"><i class="bi bi-person-x"></i> Revoke trust</button><button class="btn" id="cl" style="width:100%">Close</button>`);
 $('#cl',dlg).onclick=closeModal;
 const act=async(d,msg)=>{try{await api('contacts_manage.php',{id:c.id,...d});toast(msg);closeModal();render();}catch(e){toast(e.message,1);}};
 $('#sv',dlg).onclick=()=>act({action:'alias',alias:$('#al',dlg).value},'Alias saved.');
 $('#rv',dlg).onclick=()=>{if(confirm('Revoke trust? Neither of you will be able to send alerts to the other.'))act({action:'revoke'},'Contact revoked.');};
}

/* ---------- send ---------- */
async function viewSend(){
 const view=$('#view');
 if(!S.campus)await loadHome(true);
 if(view?.isConnected)paintSend();
}
function paintSend(){
 const f=document.activeElement?.dataset?.f,s=S.sel,trusted=s.target==='trusted';
 const recipients=trusted?S.contacts:S.directory;
 const selectedMember=!trusted?recipients.find(c=>c.uid===s.to):null;
 const message=ALERT_MESSAGES[s.type]||'';
 const campusReady=S.campus?.status==='approved'&&S.campus?.has_device;
 const recipientRows=trusted
  ?(recipients.length?recipients.map(c=>`<button class="choice" data-f="c${c.uid}" data-to="${c.uid}" aria-pressed="${s.to===c.uid}">${avatar(c.uid,false)}<span style="flex:1"><b>${esc(c.alias)}</b><br>${pill(c)}</span>${s.to===c.uid?'<i class="bi bi-check-circle-fill"></i>':''}</button>`).join(''):empty('bi-people','No approved contacts','Add a trusted contact on the Home screen first.'))
  :(!campusReady?`<div class="card">${empty('bi-people',S.campus?.status==='unavailable'?'Directory setup required':S.campus?.status==='approved'?'Reconnect your wearable':'Campus directory access needed',S.campus?.status==='unavailable'?S.campus.error:S.campus?.status==='approved'?'Pair or reconnect an active wearable to send campus alerts.':'Request access from Home. An active wearable and administrator approval are required.')}<button class="btn primary" id="joinFromSend">${S.campus?.status==='unavailable'?'Setup details':S.campus?.status==='approved'?'Device settings':'Manage directory access'}</button></div>`:recipients.length?`<label for="campusSearch">Find a campus member</label><input id="campusSearch" type="search" class="t" autocomplete="off" placeholder="Search by name"><div class="member-choices">${recipients.map(c=>`<button class="choice" data-f="m${c.uid}" data-to="${c.uid}" data-name="${esc(c.display_name.toLowerCase())}" aria-pressed="${s.to===c.uid}">${avatar(c.uid,c.has_avatar)}<span style="flex:1"><b>${esc(c.display_name)}</b><br>${pill(c)}</span>${s.to===c.uid?'<i class="bi bi-check-circle-fill"></i>':''}</button>`).join('')}</div><p id="campusNoResults" class="sm mute" hidden>No matching member.</p>${selectedMember?`<button class="btn sm" data-trust="${selectedMember.uid}">Request trusted contact with ${esc(selectedMember.display_name)}</button>`:''}`:empty('bi-people','No campus members available','Approved members with active wearables appear here.'));
 if(!trusted&&!campusReady)s.to=null;
 const canSend=s.to&&s.type&&s.direction&&(trusted||campusReady);
 const individual=S.portal==='individual';
 $('#view').innerHTML=`${individual?individualPortalHeader('Send an alert','Choose a contact and prepare a message for their wearable.'):'<h2>Send an Alert</h2>'}
 <section aria-labelledby="s1"><h3 id="s1"><span class="flow-step-number">1</span> Send to</h3><div class="seg" role="tablist"><button role="tab" aria-selected="${trusted}" data-target="trusted">Trusted contacts</button><button role="tab" aria-selected="${!trusted}" data-target="campus">Campus directory</button></div>${recipientRows}</section>
 <section aria-labelledby="s2"><h3 id="s2"><span class="flow-step-number">2</span> Choose alert type</h3><div class="grid2">${Object.entries(T).map(([k,t])=>`<button class="acard" style="--c:${t.c}" data-f="t${k}" data-t="${k}" aria-pressed="${s.type===k}"><span class="sw"></span><span class="ck"><i class="bi bi-check-lg"></i></span><i class="bi ${t.i} ic"></i><b>${t.n}</b></button>`).join('')}</div>${message?`<p class="card sm"><b>Message:</b> ${esc(message)}</p>`:''}</section>
 <section aria-labelledby="s3"><h3 id="s3"><span class="flow-step-number">3</span> Choose direction</h3><label for="direction">Where is the alert coming from?</label><select id="direction"><option value="">Choose direction</option>${Object.entries(DIRECTION_LABEL).map(([k,n])=>`<option value="${k}" ${s.direction===k?'selected':''}>${n}</option>`).join('')}</select></section>
 <p class="sm mute">Message and urgency are set automatically for the selected alert type.</p>
 <button class="btn primary big" id="cont" ${canSend?'':'disabled'}>Review alert <i class="bi bi-arrow-right"></i></button>${canSend?'':'<p class="mute sm" style="text-align:center">Choose a recipient, alert type, and direction.</p>'}`;
 const v=$('#view');
 if(individual)bindIndividualSignOut();
 v.querySelectorAll('[data-target]').forEach(b=>b.onclick=()=>{s.target=b.dataset.target;s.to=null;paintSend();});
 v.querySelectorAll('[data-to]').forEach(b=>b.onclick=()=>{s.to=+b.dataset.to;paintSend();});
 $('#campusSearch')?.addEventListener('input',e=>{const term=e.target.value.trim().toLowerCase(),choices=[...v.querySelectorAll('.member-choices [data-name]')];choices.forEach(b=>{b.hidden=!b.dataset.name.includes(term);});$('#campusNoResults').hidden=choices.some(b=>!b.hidden);});
 v.querySelectorAll('[data-trust]').forEach(b=>b.onclick=async()=>{b.disabled=true;try{const r=await api('campus/trusted-request.php',{user_id:+b.dataset.trust});toast(r.message);}catch(e){toast(e.message,true);b.disabled=false;}});
 $('#joinFromSend')?.addEventListener('click',()=>{if(S.campus?.status==='approved'){S.view='activity';S.tab='device';render();}else manageCampus();});
 v.querySelectorAll('[data-t]').forEach(b=>b.onclick=()=>{s.type=b.dataset.t;paintSend();});
 $('#direction').onchange=e=>{s.direction=e.target.value;$('#cont').disabled=!(s.to&&s.type&&s.direction&&(s.target==='trusted'||campusReady));};
 if(f)$('[data-f="'+f+'"]')?.focus();$('#cont').onclick=confirmAlert;
}
function confirmAlert(){
 const s=S.sel,list=s.target==='trusted'?S.contacts:S.directory,c=list.find(c=>c.uid===s.to),name=s.target==='trusted'?c?.alias:c?.display_name,t=T[s.type];
 modal(`<h2 id="mt">Confirm alert</h2>
 <div class="kv"><span>To</span><b>${esc(name)}</b></div><div class="kv"><span>Alert</span><b><i class="bi ${t.i}" style="color:${t.c}"></i> ${t.n}</b></div><div class="kv"><span>Direction</span><b>${esc(DIRECTION_LABEL[s.direction])}</b></div><p class="alert-message">${esc(ALERT_MESSAGES[s.type])}</p>
 <div class="row" style="margin-top:14px"><button class="btn" id="cn">Cancel</button><button class="btn primary" id="cf">Confirm &amp; Send Alert</button></div>`);
 $('#cn',dlg).onclick=closeModal;$('#cf',dlg).onclick=submit;
}
async function submit(){
 if(S.busy)return;S.busy=true;const s=S.sel,list=s.target==='trusted'?S.contacts:S.directory,c=list.find(c=>c.uid===s.to),hd0=!!c?.has_device;trackUI('sending',hd0);
 try{
  const r=await api('alerts/send.php',{contact_user_id:s.to,target_type:s.target,alert_type:s.type,direction:s.direction});trackUI(r.status,r.has_device);poll(r.id,r.has_device,r.status);S.sel={to:null,type:null,direction:'',target:s.target};
 }catch(e){trackUI('failed',true,e.message);}finally{S.busy=false;}
}
function trackUI(st,hd,msg,response,notice){
 const lv={sending:0,queued:2,received:3,acknowledged:5,expired:2,failed:1}[st]??0;
 const L=['Sending','Sent to server',hd?'Waiting for device':'No device — in-app only','Device received','User acknowledged'];
 const bad=st==='failed'||st==='expired';
 const li=L.map((l,i)=>{if(!hd&&i===3)return '';const done=i<lv&&!bad||(i<lv-(bad?1:0)),act=i===lv&&!bad&&st!=='acknowledged'||(bad&&i===lv-1&&false);
  return `<li class="${done?'done':act?'act':''}"><i class="bi ${done?'bi-check-circle-fill':act?'bi-arrow-repeat':'bi-circle'}"></i>${l}</li>`;}).join('');
 modal(`<h2 id="mt">Alert status</h2><ol class="steps" aria-label="Delivery progress">${li}</ol>
 <div role="status" aria-live="polite"><b>${bad?`<span class="err">${st==='expired'?'Expired — the device did not respond (it may be offline).':esc(msg||'Failed to send.')}</span>`:esc(stLabel(st==='sending'?'queued':st,hd).replace(/^Waiting for device$/,'Waiting for device'))}</b>${response?`<p>Recipient response: <strong>${esc(response)}</strong></p>`:''}${notice?`<p class="err" role="alert">${esc(notice)}</p>`:''}</div>
 <button class="btn primary" id="cl" style="width:100%;
margin-top:12px">Close</button>`,()=>{clearInterval(S.track);});
 $('#cl',dlg).onclick=closeModal;
}
function poll(id,hasDevice=true,initialStatus='queued'){
 clearInterval(S.track);let n=0,failures=0,last={status:initialStatus,has_device:hasDevice,response_text:null};
 S.track=setInterval(async()=>{
  if(++n>120){clearInterval(S.track);if(dlg.open)trackUI(last.status,last.has_device,null,last.response_text,'Delivery updates paused after 3 minutes. Check Activity for the latest status.');return;}
  try{
   const r=await api('alerts/status.php?id='+id);last=r;failures=0;if(!dlg.open)return;
   trackUI(r.status,r.has_device,null,r.response_text);
   if(['acknowledged','expired','failed'].includes(r.status))clearInterval(S.track);
  }catch(e){
   failures++;
   if(failures===3&&dlg.open)trackUI(last.status,last.has_device,null,last.response_text,`Could not refresh delivery status: ${e.message} Check Activity for the latest status.`);
  }
 },1500);
}

/* ---------- activity & device ---------- */
function viewActivity(){
 S.timers.forEach(clearInterval);S.timers=[];
 const wearer=S.portal==='student';
 const tabs=wearer?[['activity','Inbox'],['sent','Sent'],['device','Wearable']]:[['activity','Activity'],['device','My Device']];
 const content=`<div class="tabs ${wearer?'wearer-tabs':''}" role="tablist" aria-label="Activity">${tabs.map(([name,label])=>`<button type="button" role="tab" data-tab="${name}" aria-selected="${S.tab===name}">${label}</button>`).join('')}</div><div id="pane"></div>`;
 $('#view').innerHTML=wearer?`<section class="portal-page wearer-page">${portalHeader('Wearer portal','Activity','Review messages and manage your wearable.')}${content}</section>`:`<h2>Activity</h2>${content}`;
 document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>{S.tab=b.dataset.tab;render();});
 if(S.tab==='device')paintDevice();
 else{loadHist();S.timers.push(setInterval(()=>!dlg.open&&loadHist(true),5000));}
}
async function loadHist(silent){
 if(S.view!=='activity'||S.tab==='device')return;
 const p=$('#pane');if(!p)return;let list=[];
 try{list=(await api('alerts/history.php')).alerts;}catch(e){if(!silent&&p.isConnected)p.innerHTML=`<p class="err">${esc(e.message)}</p>`;return;}
 if(!p.isConnected)return;
 if(S.portal==='student')list=list.filter(alert=>S.tab==='sent'?alert.sent:!alert.sent||alert.source==='device_test');
 list.sort((a,b)=>b.ts-a.ts);
 if(!list.length){p.innerHTML=empty('bi-clock-history','No activity yet','Alerts you send or receive will show up here.');return;}
 p.innerHTML=list.map(a=>{const t=category(a.alert_type);return `<div class="card alert-card" style="--alert-color:${t.c}"><div class="row"><b><i class="bi ${t.i}" style="color:${t.c}"></i> ${esc(t.n)}</b><span class="mute sm">${fmt(a.ts)}</span></div>
 <div class="sm mute">${a.sent?'Sent to':'Received from'} ${esc(a.other)} · ${esc(a.source_label||SOURCE_LABEL[a.source]||'Alert')} · ${esc(DIRECTION_LABEL[a.direction]||'Not specified')}</div><p class="alert-message">${esc(a.message||'Legacy alert')}</p><div class="row" style="margin-top:6px"><span class="pill ${a.status==='acknowledged'?'on':''}">${esc(stLabel(a.status,a.has_device))}</span>
 ${a.response_text?`<span class="pill">Response: ${esc(a.response_text)}</span>`:''}
 ${(!a.sent||a.other.startsWith('My device'))&&['queued','received'].includes(a.status)?`<div class="response-actions"><button class="btn sm" data-ack="${a.id}">Acknowledge</button><button class="btn sm primary" data-response="im_safe" data-id="${a.id}">I'm Safe</button><button class="btn sm" data-response="on_my_way" data-id="${a.id}">On My Way</button><button class="btn sm" data-response="ok" data-id="${a.id}">OK</button></div>`:''}</div></div>`;}).join('');
 const acknowledge=async(b,response)=>{b.disabled=true;try{await api('alerts/acknowledge.php',{id:+(b.dataset.ack||b.dataset.id),...(response?{response}:{})});toast(response?'Response sent.':'Alert acknowledged.');loadHist();}catch(e){toast(e.message,true);b.disabled=false;}};
 p.querySelectorAll('[data-ack]').forEach(b=>b.onclick=()=>acknowledge(b));
 p.querySelectorAll('[data-response]').forEach(b=>b.onclick=()=>acknowledge(b,b.dataset.response));
}
async function paintDevice(){
 const p=$('#pane');let d=null;
 try{d=(await api('device/manage.php')).device;}catch(e){p.innerHTML=`<p class="err">${esc(e.message)}</p>`;return;}
 if(!p.isConnected)return;
 S.device=d;
 if(!d){p.innerHTML=`<div class="card wearer-device">${empty('bi-watch','No wearable paired','Pair your wearable to receive alerts.')}<button class="btn primary" id="reg" type="button">Pair a wearable</button></div>`;$('#reg',p).onclick=event=>dev('register',event.currentTarget);return;}
 p.innerHTML=`<div class="card wearer-device"><h2>My wearable</h2><div class="kv"><span>Device ID</span><b>${esc(d.identifier)}</b></div><div class="kv"><span>Status</span>${pill({online:d.online,has_device:true,last_seen:d.last_seen})}</div><div class="kv"><span>Last heartbeat</span><b>${d.last_seen?fmt(d.last_seen):'Waiting for first connection'}</b></div>
 <div class="wearer-device-actions"><button class="btn primary" id="tst" type="button" ${d.online?'':'disabled'}><i class="bi bi-broadcast" aria-hidden="true"></i> Send test alert</button>
 <button class="btn" id="renewDeviceKey" type="button">Replace device key</button><button class="btn danger" id="disconnectDevice" type="button">Disconnect wearable</button></div>
 ${d.online?'':'<p class="mute sm">Connect your wearable before sending a test alert.</p>'}</div>`;
 $('#tst',p).onclick=async event=>{const button=event.currentTarget;button.disabled=true;try{const r=await api('device/manage.php',{action:'test'});if(p.isConnected){trackUI('queued',true);poll(r.id,true,'queued');}}catch(e){toast(e.message,true);}finally{button.disabled=false;}};
 $('#renewDeviceKey',p).onclick=event=>{if(confirm('Replace the device key? You will need to update it on the wearable.'))dev('regenerate',event.currentTarget);};
 $('#disconnectDevice',p).onclick=event=>{if(confirm('Disconnect this wearable from your account?'))dev('disconnect',event.currentTarget);};
}
async function dev(a,button){
 button.disabled=true;
 try{const r=await api('device/manage.php',{action:a});
  S.campus=null;
  if(a==='disconnect'){toast('Device disconnected.');if(button.isConnected)paintDevice();return;}
  modal(`<h2 id="mt">Device credentials</h2><p class="warn">Shown only once. Copy them into the ESP32 <code>config.h</code>. Treat the key like a password.</p>
  <label>Device ID</label><code class="k">${esc(r.identifier)}</code><label>Device key</label><code class="k">${esc(r.key)}</code><button class="btn primary" id="cl" style="width:100%;
margin-top:10px">I have copied them</button>`,paintDevice);
  $('#cl',dlg).onclick=closeModal;
 }catch(e){toast(e.message,1);}
 finally{button.disabled=false;}
}

/* ---------- init ---------- */
(async()=>{
  const requestedPortal=new URLSearchParams(location.search).get('portal');
  if(requestedPortal==='individual'){
    S.entryPortal='individual';
    S.mode='login';
  }
  render();
  try{
    const r=await api('contacts.php');
    S.csrf=r.me.csrf;S.user={nickname:r.me.nickname};
    S.pendingIncoming=r.pending_incoming||r.pending||[];
    S.pendingOutgoing=r.pending_outgoing||[];
    S.pending=S.pendingIncoming;
    const lastPortal=sessionStorage.getItem(PORTAL_STORAGE_KEY)||localStorage.getItem(PORTAL_STORAGE_KEY);
    S.portal=r.me.department?'service':lastPortal==='student'?'student':'individual';
    if(r.me.department)S.department=r.me.department;
    if(requestedPortal==='individual'&&!r.me.department){
      S.portal='individual';
      history.replaceState(null,'',location.pathname+location.hash);
    }
    render();
  }catch(e){}
})();
