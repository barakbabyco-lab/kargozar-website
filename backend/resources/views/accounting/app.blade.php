<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#E30613">
<title>حسابداری کارگزار</title>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--red:#E30613;--purple:#4B0082;--ink:#252333;--muted:#777889;--line:#ececf1;--bg:#f6f6f9;--white:#fff}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:Vazirmatn,Tahoma,sans-serif;font-size:13px}.top{height:66px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:sticky;top:0;z-index:5}.brand{display:flex;align-items:center;gap:11px}.brand img{width:54px;height:42px;object-fit:contain}.brand b{font-size:16px}.brand small{display:block;color:var(--muted);font-size:10px;margin-top:2px}.top-actions{display:flex;align-items:center;gap:10px}.business-select{max-width:230px;border:1px solid var(--line);border-radius:9px;padding:9px 12px;background:white;font:inherit;font-size:11px}.logout{border:1px solid #f0d7d9;background:#fff7f7;color:var(--red);border-radius:9px;padding:9px 12px;font:700 11px Vazirmatn;cursor:pointer}.layout{display:grid;grid-template-columns:245px minmax(0,1fr);min-height:calc(100vh - 66px)}.sidebar{background:#fff;border-left:1px solid var(--line);padding:19px 13px}.side-title{font-size:10px;color:#999;margin:5px 12px 12px}.menu{display:grid;gap:5px}.menu button{width:100%;display:flex;align-items:center;gap:10px;border:0;background:transparent;border-radius:9px;padding:11px 12px;text-align:right;font:600 11px Vazirmatn;color:#555;cursor:pointer}.menu button.active,.menu button:hover{background:#fff0f1;color:var(--red)}.menu .ico{width:23px;text-align:center;font-size:17px}.menu button.disabled{opacity:.6}.side-bottom{border-top:1px solid var(--line);margin-top:20px;padding:15px 10px;color:var(--muted);font-size:10px;line-height:2}.content{padding:27px;max-width:1500px;width:100%;margin:auto}.crumb{font-size:10px;color:var(--muted);margin-bottom:8px}.heading{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:22px}.heading h1{font-size:21px;margin:0 0 5px}.heading p{font-size:11px;color:var(--muted);margin:0}.welcome{background:linear-gradient(110deg,#4B0082,#6d239d);border-radius:15px;padding:21px 23px;color:#fff;margin-bottom:19px}.welcome b{font-size:16px}.welcome p{font-size:11px;color:#eee3f7;line-height:2;margin:5px 0 0}.cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.stat{background:white;border:1px solid var(--line);border-radius:13px;padding:17px}.stat small{display:block;color:var(--muted);font-size:10px}.stat strong{display:block;font-size:20px;margin-top:8px}.section{margin-top:20px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:19px}.section h2{font-size:13px;margin:0 0 9px}.section p{font-size:11px;color:var(--muted);line-height:2;margin:0}.empty{border:1px dashed #dedbe5;background:#fcfbfd;border-radius:12px;padding:23px;text-align:center;margin-top:14px}.empty b{display:block;font-size:12px;margin-bottom:6px}.empty span{font-size:10px;color:var(--muted)}.notice{margin-top:14px;background:#fff8e9;border:1px solid #f1dfb8;border-radius:10px;padding:12px;font-size:10px;line-height:2;color:#76551c}.hidden{display:none!important}.mobile-menu{display:none}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{border-left:0;border-bottom:1px solid var(--line);padding:9px;overflow-x:auto}.side-title,.side-bottom{display:none}.menu{display:flex;min-width:max-content}.menu button{width:auto;white-space:nowrap;padding:9px}.content{padding:18px 13px}.cards{grid-template-columns:repeat(2,minmax(0,1fr))}.top{padding:0 12px}.brand img{width:43px}.brand b{font-size:13px}.business-select{max-width:130px}}
@media(max-width:420px){.cards{grid-template-columns:1fr 1fr}.heading h1{font-size:17px}.top{height:60px}.layout{min-height:calc(100vh - 60px)}}
</style>
</head>
<body>
<header class="top">
 <div class="brand"><img src="/kargozar-pwa.svg" alt="کارگزار"><div><b>حسابداری کارگزار</b><small>سامانه مالی و مدیریتی کسب‌وکار</small></div></div>
 <div class="top-actions"><select class="business-select" id="businessSelect" aria-label="انتخاب کسب‌وکار"><option>در حال دریافت کسب‌وکارها...</option></select><button class="logout" id="logoutBtn">خروج</button></div>
</header>
<div class="layout">
 <aside class="sidebar">
  <div class="side-title">منوی حسابداری</div>
  <nav class="menu" id="accountingMenu">
   <button class="active" data-page="home"><span class="ico">⌂</span>داشبورد</button>
   <button data-page="settings"><span class="ico">⚙</span>اطلاعات پایه و تنظیمات</button>
   <button data-page="parties"><span class="ico">♙</span>اشخاص و طرف‌حساب‌ها</button>
   <button data-page="items"><span class="ico">▦</span>کالاها و خدمات</button>
   <button data-page="sales"><span class="ico">↗</span>فروش و فاکتور فروش</button>
   <button data-page="purchases"><span class="ico">↙</span>خرید و فاکتور خرید</button>
   <button data-page="inventory"><span class="ico">▤</span>انبارداری</button>
   <button data-page="finance"><span class="ico">◈</span>حسابداری مالی و اسناد</button>
   <button data-page="treasury"><span class="ico">▣</span>خزانه‌داری، بانک و صندوق</button>
   <button data-page="reports"><span class="ico">▥</span>گزارش‌های مالی و مدیریتی</button>
  </nav>
  <div class="side-bottom">محیط اختصاصی کسب‌وکار شما<br>اطلاعات هر کسب‌وکار به‌صورت مستقل نگهداری می‌شود.</div>
 </aside>
 <main class="content">
  <div class="crumb">کارگزار / همراه کسب‌وکار / نرم‌افزار حسابداری</div>
  <section id="workspaceSetup" class="section hidden">
   <h2>ایجاد فضای کسب‌وکار</h2><p>برای شروع استفاده از حسابداری، نام کسب‌وکار خود را ثبت کنید.</p>
   <form id="businessForm"><input id="businessName" required minlength="2" maxlength="160" placeholder="نام کسب‌وکار" style="width:100%;max-width:420px;padding:12px;border:1px solid #e6e5ec;border-radius:9px;margin:12px 0;font:inherit"><button class="logout" type="submit">ایجاد فضای کسب‌وکار</button></form>
   <div id="setupMessage" class="notice hidden"></div>
  </section>
  <div id="mainDashboard">
   <div class="heading"><div><h1 id="pageTitle">داشبورد حسابداری</h1><p id="pageSubtitle">نمای کلی وضعیت مالی و عملیاتی کسب‌وکار</p></div></div>
   <div class="welcome"><b>به حسابداری کارگزار خوش آمدید</b><p>محیط یکپارچه مدیریت مالی کسب‌وکار شما؛ ماژول‌ها از همین فضای اختصاصی در دسترس خواهند بود.</p></div>
   <div class="cards">
    <div class="stat"><small>فاکتورهای فروش</small><strong>—</strong></div>
    <div class="stat"><small>فاکتورهای خرید</small><strong>—</strong></div>
    <div class="stat"><small>دریافت‌ها</small><strong>—</strong></div>
    <div class="stat"><small>پرداخت‌ها</small><strong>—</strong></div>
   </div>
   <section class="section"><h2 id="sectionTitle">نمای کلی</h2><p id="sectionDescription">پس از تکمیل ماژول‌ها، خلاصه اطلاعات مالی و عملیاتی در این بخش نمایش داده می‌شود.</p><div class="empty"><b id="emptyTitle">فضای حسابداری شما آماده راه‌اندازی است</b><span id="emptyDescription">اطلاعات پایه و ماژول‌های عملیاتی در مراحل توسعه قرار دارند.</span></div><div class="notice">این محیط در حال توسعه است؛ تا زمان تکمیل و تأیید آزمون‌های مالی، از ثبت اطلاعات واقعی و حساس در آن خودداری کنید.</div></section>
  </div>
 </main>
</div>
<script>
const tokenKey='kargozar_access_token',API='/api/v1';let businesses=[];
async function api(path,options={}){const headers={'Accept':'application/json','Content-Type':'application/json','Authorization':'Bearer '+(localStorage.getItem(tokenKey)||''),...(options.headers||{})};const r=await fetch(API+path,{...options,headers});const d=await r.json().catch(()=>({}));if(!r.ok)throw new Error(d?.error?.message||'درخواست انجام نشد.');return d}
function signedOut(){localStorage.removeItem(tokenKey);location.replace('/accounting/login')}
(async()=>{const token=localStorage.getItem(tokenKey);if(!token){location.replace('/accounting/login');return}try{await api('/me');await loadBusinesses()}catch(e){signedOut()}})();
async function loadBusinesses(){const result=await api('/businesses');businesses=result.data||[];const select=document.getElementById('businessSelect');select.innerHTML='';if(!businesses.length){document.getElementById('workspaceSetup').classList.remove('hidden');document.getElementById('mainDashboard').classList.add('hidden');return}document.getElementById('workspaceSetup').classList.add('hidden');document.getElementById('mainDashboard').classList.remove('hidden');businesses.forEach(b=>{const option=document.createElement('option');option.value=b.id;option.textContent=b.display_name;select.appendChild(option)});select.addEventListener('change',()=>{const active=businesses.find(b=>String(b.id)===select.value);document.getElementById('pageSubtitle').textContent=active?('فضای اختصاصی '+active.display_name):'نمای کلی وضعیت مالی و عملیاتی کسب‌وکار'})}
document.getElementById('businessForm').addEventListener('submit',async e=>{e.preventDefault();const name=document.getElementById('businessName').value.trim(),msg=document.getElementById('setupMessage');try{await api('/businesses',{method:'POST',body:JSON.stringify({display_name:name})});await loadBusinesses()}catch(err){msg.textContent=err.message;msg.classList.remove('hidden')}});
document.getElementById('logoutBtn').addEventListener('click',signedOut);
const labels={home:['داشبورد حسابداری','نمای کلی وضعیت مالی و عملیاتی کسب‌وکار'],settings:['اطلاعات پایه و تنظیمات','تعریف مشخصات و تنظیمات کسب‌وکار'],parties:['اشخاص و طرف‌حساب‌ها','مدیریت مشتریان، تأمین‌کنندگان و سایر طرف‌حساب‌ها'],items:['کالاها و خدمات','تعریف کالاها، خدمات و کدهای اختصاصی'],sales:['فروش و فاکتور فروش','ثبت و مدیریت اسناد فروش'],purchases:['خرید و فاکتور خرید','ثبت و مدیریت اسناد خرید'],inventory:['انبارداری','کنترل موجودی و گردش کالا'],finance:['حسابداری مالی و اسناد','ثبت اسناد حسابداری و عملیات مالی'],treasury:['خزانه‌داری، بانک و صندوق','مدیریت دریافت، پرداخت، بانک و صندوق'],reports:['گزارش‌های مالی و مدیریتی','گزارش‌گیری از عملیات و وضعیت مالی']};
document.querySelectorAll('#accountingMenu button').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('#accountingMenu button').forEach(b=>b.classList.remove('active'));button.classList.add('active');const [title,subtitle]=labels[button.dataset.page];document.getElementById('pageTitle').textContent=title;document.getElementById('pageSubtitle').textContent=subtitle;document.getElementById('sectionTitle').textContent=title;document.getElementById('sectionDescription').textContent=subtitle;document.getElementById('emptyTitle').textContent='این بخش در مرحله پیاده‌سازی است';document.getElementById('emptyDescription').textContent='امکانات این ماژول پس از تکمیل منطق مالی و آزمون‌ها فعال خواهد شد.'}));
</script>
</body></html>
