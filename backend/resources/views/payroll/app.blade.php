<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#4B0082">
<title>حقوق و دستمزد کارگزار</title>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--purple:#4B0082;--purple2:#35105f;--red:#E30613;--white:#fff;--line:rgba(255,255,255,.28);--soft:rgba(255,255,255,.08);--muted:rgba(255,255,255,.72)}
*{box-sizing:border-box}body{margin:0;background:var(--purple);color:var(--white);font:13px Vazirmatn,Tahoma,sans-serif}
.top{height:68px;display:flex;align-items:center;justify-content:space-between;padding:0 24px;border-bottom:1px solid var(--line);background:#3d0872;position:sticky;top:0;z-index:5}
.brand{display:flex;align-items:center;gap:12px}.brand img{width:48px;height:40px;object-fit:contain}.brand b{font-size:16px}.brand small{display:block;color:var(--muted);font-size:10px}
.actions{display:flex;align-items:center;gap:9px}.business{background:transparent;color:#fff;border:1px solid var(--line);border-radius:8px;padding:9px 12px;font:inherit}.business option{color:#222}
button{font:600 11px Vazirmatn;cursor:pointer;border-radius:8px;padding:9px 13px}.logout,.secondary{color:#fff;background:transparent;border:1px solid var(--line)}.primary{background:var(--red);border:1px solid var(--red);color:#fff}
.layout{display:grid;grid-template-columns:255px minmax(0,1fr);min-height:calc(100vh - 68px)}
.sidebar{padding:20px 14px;border-left:1px solid var(--line);background:#3d0872}.side-title{font-size:10px;color:var(--muted);margin:5px 12px 12px}
.menu{display:grid;gap:5px}.menu button{width:100%;display:flex;align-items:center;gap:10px;text-align:right;color:#fff;background:transparent;border:1px solid transparent;padding:11px 12px}.menu button:hover,.menu button.active{background:rgba(255,255,255,.1);border-color:var(--line)}.menu button.active{border-right:3px solid var(--red)}
.ico{width:23px;text-align:center;font-size:16px}.side-note{margin-top:20px;padding:14px 10px;border-top:1px solid var(--line);font-size:10px;line-height:2;color:var(--muted)}
.content{padding:28px;max-width:1500px;width:100%;margin:auto}.crumb{font-size:10px;color:var(--muted);margin-bottom:9px}.heading{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:20px}.heading h1{font-size:21px;margin:0 0 5px}.heading p{margin:0;color:var(--muted);font-size:11px}
.hero{padding:22px;border:1px solid var(--line);border-radius:14px;background:linear-gradient(115deg,rgba(255,255,255,.12),rgba(255,255,255,.04));margin-bottom:16px}.hero b{font-size:16px}.hero p{line-height:2;color:var(--muted);margin:7px 0 0}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.tile,.panel{border:1px solid var(--line);border-radius:12px;background:var(--soft);padding:16px}.tile b{display:block;font-size:12px;margin-bottom:6px}.tile span,.panel p{font-size:10px;color:var(--muted);line-height:2}.panel{margin-top:14px}.panel h2{font-size:13px;margin:0 0 8px}.status{color:#fff;font-size:11px;margin-top:12px}.hidden{display:none}
@media(max-width:850px){.layout{grid-template-columns:1fr}.sidebar{padding:9px;border-left:0;border-bottom:1px solid var(--line);overflow-x:auto}.side-title,.side-note{display:none}.menu{display:flex;min-width:max-content}.menu button{width:auto}.content{padding:18px 13px}.top{padding:0 12px}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.brand small{display:none}.business{max-width:130px}.grid{grid-template-columns:1fr}.heading{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<header class="top"><div class="brand"><img src="/kargozar-pwa.svg" alt="کارگزار"><div><b>حقوق و دستمزد کارگزار</b><small>مدیریت پرسنل، حقوق و مزایا</small></div></div><div class="actions"><select class="business" id="businessSelect" aria-label="انتخاب کسب‌وکار"><option>در حال دریافت...</option></select><button class="logout" id="logoutBtn">خروج</button></div></header>
<div class="layout"><aside class="sidebar"><div class="side-title">منوی حقوق و دستمزد</div><nav class="menu" id="payrollMenu">
<button class="active" data-page="dashboard"><span class="ico">⌂</span>داشبورد</button>
<button data-page="employees"><span class="ico">♙</span>پرسنل و پرونده کارکنان</button>
<button data-page="orders"><span class="ico">▤</span>احکام کارگزینی</button>
<button data-page="items"><span class="ico">◈</span>آیتم‌ها و فرمول‌های حقوق</button>
<button data-page="attendance"><span class="ico">◷</span>حضور و غیاب و کارکرد</button>
<button data-page="runs"><span class="ico">▦</span>لیست حقوق و محاسبات</button>
<button data-page="payslips"><span class="ico">▧</span>صدور و چاپ فیش حقوقی</button>
<button data-page="loans"><span class="ico">▣</span>وام و مساعده</button>
<button data-page="statutory"><span class="ico">§</span>بیمه و مالیات</button>
<button data-page="payments"><span class="ico">⇢</span>پرداخت حقوق</button>
<button data-page="reports"><span class="ico">▥</span>گزارش‌های مدیریتی</button>
<button data-page="employee-services"><span class="ico">☆</span>خدمات کارمندان</button>
<button data-page="settings"><span class="ico">⚙</span>تنظیمات و دسترسی‌ها</button>
</nav><div class="side-note">ماژول مستقل حقوق و دستمزد؛ متصل به حسابداری، خزانه‌داری و تولید از طریق رابط‌های کنترل‌شده.</div></aside>
<main class="content"><div class="crumb">کارگزار / ماژول‌های کسب‌وکار / حقوق و دستمزد</div><div id="mainContent"><div class="heading"><div><h1>داشبورد حقوق و دستمزد</h1><p>مدیریت یکپارچه پرونده پرسنلی، کارکرد، محاسبات و پرداخت‌ها</p></div></div><section class="hero"><b>به ماژول حقوق و دستمزد کارگزار خوش آمدید</b><p>ساختار صفحات و گردش کار بر مبنای ماژول حقوق و مزایای پارمیس استار طراحی می‌شود. امکانات در مراحل بعدی به‌صورت عملیاتی تکمیل خواهند شد.</p></section><div class="grid"><div class="tile"><b>پرونده پرسنلی</b><span>اطلاعات هویتی، استخدامی، قراردادها و احکام</span></div><div class="tile"><b>محاسبات حقوق</b><span>آیتم‌ها، فرمول‌ها، مزایا و کسورات</span></div><div class="tile"><b>کارکرد ماهانه</b><span>حضور، غیبت، مرخصی و اضافه‌کاری</span></div><div class="tile"><b>فیش حقوقی</b><span>صدور گروهی و قالب رسمی اداری برای چاپ</span></div><div class="tile"><b>وام و تسهیلات</b><span>مدیریت مانده و اقساط با مجوز کسر</span></div><div class="tile"><b>اتصال مالی</b><span>ارتباط کنترل‌شده با حسابداری و خزانه‌داری</span></div></div><section class="panel"><h2 id="sectionTitle">مرحله آغازین توسعه</h2><p id="sectionDescription">ابتدا ساختار اطلاعات پایه پرسنل، احکام کارگزینی و آیتم‌های حقوقی پیاده‌سازی می‌شود. هیچ محاسبه یا پرداختی تا تکمیل قواعد و کنترل‌ها فعال نخواهد شد.</p><div class="status" id="workspaceStatus"></div></section></div></main></div>
<script>
const API='/api/v1',tokenKey='kargozar_access_token';let businesses=[],activeBusinessId=null;
const $=id=>document.getElementById(id);
function esc(v){return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}
function signedOut(){localStorage.removeItem(tokenKey);location.replace('/accounting/login')}
async function api(path){const headers={'Accept':'application/json','Authorization':'Bearer '+(localStorage.getItem(tokenKey)||'')};if(activeBusinessId)headers['X-Business-Id']=String(activeBusinessId);const response=await fetch(API+path,{headers});const data=await response.json().catch(()=>({}));if(!response.ok){const error=new Error(data?.error?.message||'دریافت اطلاعات انجام نشد.');error.status=response.status;throw error}return data}
async function init(){if(!localStorage.getItem(tokenKey)){signedOut();return}try{await api('/me');const result=await api('/businesses');businesses=result.data||[];const select=$('businessSelect');select.innerHTML=businesses.map(b=>'<option value="'+esc(b.id)+'">'+esc(b.display_name)+'</option>').join('')||'<option value="">فضای کسب‌وکاری ثبت نشده</option>';if(businesses.length){activeBusinessId=Number(businesses[0].id);select.value=String(activeBusinessId)}select.onchange=()=>{activeBusinessId=Number(select.value);$('workspaceStatus').textContent='فضای فعال: '+(businesses.find(b=>Number(b.id)===activeBusinessId)?.display_name||'')};$('workspaceStatus').textContent=businesses.length?'فضای فعال: '+businesses[0].display_name:'برای استفاده از ماژول، ابتدا فضای کسب‌وکار ایجاد کنید.'}catch(error){if(error.status===401){signedOut();return}$('workspaceStatus').textContent=error.message}}
$('logoutBtn').onclick=signedOut;
const pages={dashboard:['داشبورد حقوق و دستمزد','نمای کلی وضعیت پرسنل و دوره‌های حقوقی'],employees:['پرونده پرسنل','ثبت و مدیریت اطلاعات استخدامی و پرونده کارکنان'],orders:['احکام کارگزینی','صدور، اصلاح، آرشیو و چاپ احکام'],items:['آیتم‌ها و فرمول‌های حقوق','تعریف مزایا، کسورات و قواعد محاسبه'],attendance:['حضور و غیاب و کارکرد','ورود و تأیید کارکرد ماهانه کارکنان'],runs:['لیست حقوق و محاسبات','محاسبه، بازبینی و تأیید دوره‌های حقوقی'],payslips:['صدور و چاپ فیش حقوقی','صدور انفرادی و گروهی فیش با قالب رسمی اداری'],loans:['وام و مساعده','مدیریت تسهیلات و اقساط با اجازه صریح کسر'],statutory:['بیمه و مالیات','گزارش‌ها و خروجی‌های قانونی با پارامترهای تاریخ‌دار'],payments:['پرداخت حقوق','تهیه فایل بانکی و پیگیری تسویه'],reports:['گزارش‌های مدیریتی','تحلیل هزینه پرسنلی بر اساس دوره و مرکز هزینه'], 'employee-services':['خدمات کارمندان','صفحه مستقل خدمات کارکنان؛ امکانات آن بعداً تعیین می‌شود'],settings:['تنظیمات و دسترسی‌ها','مدیریت قواعد، نقش‌ها و دسترسی‌های ماژول']};
document.querySelectorAll('#payrollMenu button').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('#payrollMenu button').forEach(item=>item.classList.remove('active'));button.classList.add('active');const [title,description]=pages[button.dataset.page];$('mainContent').innerHTML='<div class="heading"><div><h1>'+esc(title)+'</h1><p>'+esc(description)+'</p></div></div><section class="hero"><b>'+esc(title)+'</b><p>'+esc(description)+'</p></section><section class="panel"><h2>در حال طراحی و پیاده‌سازی</h2><p>'+(button.dataset.page==='employee-services'?'این صفحه در ساختار ماژول پیش‌بینی شده است؛ امکانات آن پس از دریافت نیازمندی‌های شما تعریف می‌شود.':'این بخش طبق گردش کار پارمیس استار توسعه داده می‌شود. تا زمان تکمیل منطق، فرم‌ها و آزمون‌های لازم، عملیات واقعی در این صفحه فعال نیست.')+'</p></section>'}));
init();
</script>
</body></html>
