const API = 'api';
let csrf = document.querySelector('meta[name="csrf"]')?.content || '';
let me = null;
const $ = (s, root=document) => root.querySelector(s);
const money = n => '₱' + Number(n || 0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const dateToday = () => { const d=new Date(); const y=d.getFullYear(); const m=String(d.getMonth()+1).padStart(2,'0'); const day=String(d.getDate()).padStart(2,'0'); return `${y}-${m}-${day}`; };
const modal = id => bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
function toast(message){$('#toastText').textContent=message;bootstrap.Toast.getOrCreateInstance($('#appToast')).show();}
function statusBadge(s){return `<span class="badge-soft status-${esc(s)}">${esc(s)}</span>`;}
async function api(path, options={}) {
  const headers={'Content-Type':'application/json',...(options.headers||{})};
  if(csrf && options.method && options.method!=='GET') headers['X-CSRF-Token']=csrf;
  const res=await fetch(`${API}/${path}`,{credentials:'same-origin',...options,headers});
  const data=await res.json().catch(()=>({success:false,message:'Unexpected server response.'}));
  if(res.status===401 && path!=='auth/login'){showLogin();throw new Error(data.message||'Please log in.');}
  if(!res.ok || data.success===false) throw new Error(data.message||'Request failed.');
  return data;
}
function showLogin(){me=null;$('#appView').classList.add('d-none');$('#loginView').classList.remove('d-none');}
function showApp(user){me=user;$('#loginView').classList.add('d-none');$('#appView').classList.remove('d-none');$('#topUser').textContent=user.name;$('#sideUser').textContent=`${user.name} · ${user.role}`;document.querySelectorAll('.staff-only').forEach(e=>e.classList.toggle('d-none',user.role!=='staff'));document.querySelectorAll('.customer-only').forEach(e=>e.classList.toggle('d-none',user.role!=='customer'));loadPage('dashboard');}
async function init(){
  try{const s=await api('session');csrf=s.csrf||'';if(s.user)showApp(s.user);else showLogin();}catch(e){showLogin();}
}
$('#loginForm').addEventListener('submit',async e=>{e.preventDefault();const fd=new FormData(e.currentTarget);try{const r=await api('auth/login',{method:'POST',body:JSON.stringify(Object.fromEntries(fd))});csrf=r.csrf;showApp(r.user);}catch(err){$('#loginAlert').innerHTML=`<div class="alert alert-danger">${esc(err.message)}</div>`;}});
$('#logoutBtn').addEventListener('click',async()=>{try{await api('auth/logout',{method:'POST',body:'{}'});}catch(e){}showLogin();});
$('#sideNav').addEventListener('click',e=>{const b=e.target.closest('[data-page]');if(!b)return;document.querySelectorAll('#sideNav .nav-link').forEach(x=>x.classList.remove('active'));b.classList.add('active');loadPage(b.dataset.page);});
function heading(title, action=''){return `<div class="page-heading"><div><h5>${title}</h5><div class="small muted mt-1">Manage your costume rental activity</div></div>${action}</div>`;}
async function loadPage(page){
  const titles={dashboard:'Dashboard',costumes:'Costume Inventory',rentals:'Rental Management',myrentals:'My Rentals',returns:'Returns',users:'Customers'};
  $('#pageTitle').textContent=titles[page]||'Dashboard';$('#pageContent').innerHTML='<div class="text-secondary py-5">Loading...</div>';
  try{
    if(page==='dashboard') await dashboard();
    if(page==='costumes') await costumes();
    if(page==='rentals'||page==='myrentals') await rentals(page==='myrentals');
    if(page==='returns') await returnsPage();
    if(page==='users') await usersPage();
  }catch(e){$('#pageContent').innerHTML=`<div class="alert alert-danger">${esc(e.message)}</div>`;}
}
async function dashboard(){
 const d=await api('dashboard');const stats=d.stats;
 const cards=Object.entries(stats).map(([k,v])=>`<div class="col-6 col-xl-3"><div class="card stat-card h-100"><div class="d-flex justify-content-between"><div class="stat-label">${esc(k.replaceAll('_',' '))}</div><div class="stat-icon">✦</div></div><div class="stat-number">${Number(v).toLocaleString()}</div></div></div>`).join('');
 const rows=d.recent.map(r=>`<tr><td>#${r.id}</td><td>${esc(r.customer||r.costume_name)}</td><td>${esc(r.costume_name)}</td><td>${esc(r.rental_date)}</td><td>${esc(r.due_date)}</td><td>${money(r.total_amount)}</td><td>${statusBadge(r.status)}</td></tr>`).join('');
 $('#pageContent').innerHTML=`${heading('Overview',me.role==='customer'?'<button class="btn btn-primary" id="newRentalBtn">+ Reserve costume</button>':'<button class="btn btn-primary" data-goto="costumes">Manage costumes</button>')}<div class="row g-3 mb-4">${cards}</div><div class="table-wrap"><div class="p-3 fw-semibold">Recent rentals</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>ID</th><th>Customer</th><th>Costume</th><th>Rental date</th><th>Due date</th><th>Total</th><th>Status</th></tr></thead><tbody>${rows||'<tr><td colspan="7" class="empty-state">No rentals yet.</td></tr>'}</tbody></table></div></div>`;
 $('#newRentalBtn')?.addEventListener('click',openRental);$('[data-goto]')?.addEventListener('click',()=>loadPage('costumes'));
}
async function costumes(){
 const d=await api('costumes');const staff=me.role==='staff';
 const rows=d.data.map(c=>`<tr><td><div class="fw-semibold">${esc(c.costume_name)}</div><div class="small muted">${esc(c.description||'')}</div></td><td>${esc(c.size)}</td><td>${money(c.daily_rate)}</td><td>${money(c.deposit)}</td><td>${statusBadge(c.availability_status)}</td><td>${staff?`<button class="btn btn-sm btn-light me-1" data-edit="${c.id}">Edit</button><button class="btn btn-sm btn-outline-danger" data-delete="${c.id}">Delete</button>`:`<button class="btn btn-sm btn-primary" data-reserve="${c.id}">Reserve</button>`}</td></tr>`).join('');
 $('#pageContent').innerHTML=`${heading('Costume inventory',staff?'<button class="btn btn-primary" id="addCostume">+ Add costume</button>':'')}<div class="table-wrap"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Costume</th><th>Size</th><th>Daily rate</th><th>Deposit</th><th>Status</th><th>Action</th></tr></thead><tbody>${rows||'<tr><td colspan="6" class="empty-state">No costumes found.</td></tr>'}</tbody></table></div></div>`;
 $('#addCostume')?.addEventListener('click',()=>openCostume());
 document.querySelectorAll('[data-edit]').forEach(b=>b.addEventListener('click',()=>openCostume(d.data.find(c=>c.id==b.dataset.edit))));
 document.querySelectorAll('[data-delete]').forEach(b=>b.addEventListener('click',async()=>{if(!confirm('Delete this costume?'))return;try{await api('costumes/'+b.dataset.delete,{method:'DELETE'});toast('Costume deleted.');costumes();}catch(e){toast(e.message);}}));
 document.querySelectorAll('[data-reserve]').forEach(b=>b.addEventListener('click',()=>openRental(Number(b.dataset.reserve))));
}
function openCostume(c=null){const f=$('#costumeForm');f.reset();f.elements.id.value=c?.id||'';for(const k of ['costume_name','size','daily_rate','deposit','description','availability_status'])if(c)f.elements[k].value=c[k]??'';modal('costumeModal').show();}
$('#costumeForm').addEventListener('submit',async e=>{e.preventDefault();const f=e.currentTarget,fd=Object.fromEntries(new FormData(f));const id=fd.id;delete fd.id;try{await api('costumes'+(id?'/'+id:''),{method:id?'PUT':'POST',body:JSON.stringify(fd)});modal('costumeModal').hide();toast('Costume saved.');loadPage('costumes');}catch(err){toast(err.message);}});
async function openRental(costumeId=null){
 const [cs,us]=await Promise.all([api('costumes'),me.role==='staff'?api('users'):Promise.resolve({data:[]})]);
 const available=cs.data.filter(c=>c.availability_status==='available');
 $('#rentalCostume').innerHTML=available.map(c=>`<option value="${c.id}" ${costumeId===c.id?'selected':''}>${esc(c.costume_name)} · ${money(c.daily_rate)}/day</option>`).join('');
 if(me.role==='staff')$('#rentalCustomer').innerHTML=us.data.filter(u=>u.role==='customer').map(u=>`<option value="${u.id}">${esc(u.name)} (${esc(u.username)})</option>`).join('');
 const f=$('#rentalForm');f.reset();f.elements.rental_date.value=dateToday();const due=new Date();due.setDate(due.getDate()+1);f.elements.due_date.value=due.toISOString().slice(0,10);if(costumeId)$('#rentalCostume').value=costumeId;
 if(!available.length){toast('No available costumes at the moment.');return;}modal('rentalModal').show();
}
$('#rentalForm').addEventListener('submit',async e=>{e.preventDefault();const data=Object.fromEntries(new FormData(e.currentTarget));try{const r=await api('rentals',{method:'POST',body:JSON.stringify(data)});modal('rentalModal').hide();toast(`${r.message} Total: ${money(r.total_amount)}`);loadPage(me.role==='staff'?'rentals':'myrentals');}catch(err){toast(err.message);}});
async function rentals(mine=false){
 const d=await api('rentals');const staff=me.role==='staff';
 const rows=d.data.map(r=>`<tr><td>#${r.id}</td>${staff?`<td>${esc(r.customer_name)}</td>`:''}<td>${esc(r.costume_name)}</td><td>${esc(r.rental_date)}</td><td>${esc(r.due_date)}</td><td>${money(r.total_amount)}</td><td>${statusBadge(r.status)}</td><td>${staff&&['reserved','rented'].includes(r.status)?`<select class="form-select form-select-sm" data-status="${r.id}" style="width:130px"><option value="">Change status</option><option value="rented">Mark rented</option><option value="cancelled">Cancel</option></select>`:''}</td></tr>`).join('');
 $('#pageContent').innerHTML=`${heading(mine?'My rentals':'Rental management',staff?'<button class="btn btn-primary" id="createRental">+ New rental</button>':'<button class="btn btn-primary" id="createRental">+ Reserve costume</button>')}<div class="table-wrap"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>ID</th>${staff?'<th>Customer</th>':''}<th>Costume</th><th>Rental date</th><th>Due date</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>${rows||`<tr><td colspan="${staff?8:7}" class="empty-state">No rental records found.</td></tr>`}</tbody></table></div></div>`;
 $('#createRental').addEventListener('click',()=>openRental());
 document.querySelectorAll('[data-status]').forEach(s=>s.addEventListener('change',async()=>{if(!s.value)return;try{await api('rentals/'+s.dataset.status,{method:'PUT',body:JSON.stringify({status:s.value})});toast('Rental updated.');rentals();}catch(e){toast(e.message);}}));
}
async function returnsPage(){
 const d=await api('returns'),rs=await api('rentals');const active=rs.data.filter(r=>['rented','reserved'].includes(r.status));
 const rows=d.data.map(r=>`<tr><td>#${r.rental_id}</td><td>${esc(r.customer_name)}</td><td>${esc(r.costume_name)}</td><td>${esc(r.return_date)}</td><td>${statusBadge(r.item_condition)}</td><td>${money(r.late_fee)}</td><td>${money(r.damage_charge)}</td><td>${money(r.refund_amount)}</td></tr>`).join('');
 $('#pageContent').innerHTML=`${heading('Returns','<button class="btn btn-primary" id="processReturn">+ Process return</button>')}<div class="table-wrap"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Rental</th><th>Customer</th><th>Costume</th><th>Return date</th><th>Condition</th><th>Late fee</th><th>Damage</th><th>Refund</th></tr></thead><tbody>${rows||'<tr><td colspan="8" class="empty-state">No returns recorded.</td></tr>'}</tbody></table></div></div>`;
 $('#processReturn').addEventListener('click',()=>{if(!active.length){toast('There are no active rentals to return.');return;}$('#returnRental').innerHTML=active.map(r=>`<option value="${r.id}">#${r.id} · ${esc(r.customer_name)} · ${esc(r.costume_name)}</option>`).join('');$('#returnForm').elements.return_date.value=dateToday();modal('returnModal').show();});
}
$('#returnForm').addEventListener('submit',async e=>{e.preventDefault();try{const r=await api('returns',{method:'POST',body:JSON.stringify(Object.fromEntries(new FormData(e.currentTarget)))});modal('returnModal').hide();toast(`Return processed. Late fee ${money(r.late_fee)} · Refund ${money(r.refund_amount)}`);loadPage('returns');}catch(err){toast(err.message);}});
async function usersPage(){
 const d=await api('users');const rows=d.data.filter(u=>u.role==='customer').map(u=>`<tr><td>${esc(u.username)}</td><td>${esc(u.name)}</td><td>${esc(u.email)}</td><td>${esc(u.role)}</td></tr>`).join('');
 $('#pageContent').innerHTML=`${heading('Customers','<button class="btn btn-primary" id="addCustomer">+ Add customer</button>')}<div class="table-wrap"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Student ID / Username</th><th>Name</th><th>Email</th><th>Role</th></tr></thead><tbody>${rows||'<tr><td colspan="4" class="empty-state">No customers found.</td></tr>'}</tbody></table></div></div>`;
 $('#addCustomer').addEventListener('click',()=>{ $('#customerForm').reset();modal('customerModal').show();});
}
$('#customerForm').addEventListener('submit',async e=>{e.preventDefault();try{await api('users',{method:'POST',body:JSON.stringify(Object.fromEntries(new FormData(e.currentTarget)))});modal('customerModal').hide();toast('Customer account created.');usersPage();}catch(err){toast(err.message);}});
init();
