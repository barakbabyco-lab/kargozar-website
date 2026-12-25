<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>مدیریت مشتریان CRM کارگزار</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
:root{color-scheme:dark;--bg:#0C0C0C;--panel:#171717;--panel2:#202020;--line:#5c452b;--orange:#FF9412;--text:#fff;--muted:#c9c9c9}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:13px Vazirmatn,Tahoma,sans-serif}
button,select{font:inherit}.shell{min-height:100vh}.top{height:76px;display:flex;align-items:center;justify-content:space-between;padding:0 30px;background:#111;border-bottom:1px solid var(--orange)}
.brand{display:flex;align-items:center;gap:12px;font-size:19px;font-weight:800}.mark{width:38px;height:38px;display:grid;place-items:center;background:var(--orange);color:#0C0C0C;border-radius:9px;font-size:20px;font-weight:900}.brand small{display:block;color:#ffbd70;font-size:11px;font-weight:500;margin-top:2px}
.topmeta{display:flex;align-items:center;gap:12px;color:var(--muted);font-size:11px}.topmeta select{background:#171717;color:#fff;border:1px solid var(--orange);border-radius:7px;padding:8px 10px}
.nav{display:flex;gap:5px;padding:11px 22px;background:#141414;border-bottom:1px solid #59401f;overflow-x:auto;white-space:nowrap}.nav a{color:#fff;text-decoration:none;padding:9px 13px;border:1px solid transparent;border-radius:7px}.nav a.active,.nav a:hover{background:#24201b;border-color:var(--orange)}
main{max-width:1600px;margin:auto;padding:27px 32px 50px}.head{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:20px}.crumb{color:#bcbcbc;font-size:11px}.head h1{font-size:23px;margin:5px 0}.head p{color:var(--muted);margin:0}.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{border:1px solid var(--orange);border-radius:8px;padding:9px 14px;background:#191919;color:#fff}.btn.primary{background:var(--orange);color:#0C0C0C;font-weight:800}
.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.card,.section{background:var(--panel);border:1px solid var(--line);border-radius:11px;padding:16px}.kpi{border-top:3px solid var(--orange);background:linear-gradient(145deg,#202020,#151515);min-height:116px}.kpi small{color:var(--muted)}.kpi strong{display:block;font-size:24px;margin:10px 0 2px}.kpi em{font-style:normal;color:#ffb45a;font-size:10px}
.section{margin-top:17px}.section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:15px}.section-title h2{font-size:14px;margin:0}.section-title span{font-size:10px;color:var(--muted)}
.ops{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px}.tile{min-height:130px;padding:15px;background:#191919;border:1px solid var(--line);border-radius:10px;display:flex;flex-direction:column;align-items:flex-start;gap:7px}.tile b{width:37px;height:37px;display:grid;place-items:center;background:#302315;border-radius:9px;color:var(--orange);font-size:21px;font-weight:600}.tile strong{font-size:12px}.tile small{font-size:10px;color:var(--muted);line-height:1.8}
.columns{display:grid;grid-template-columns:1.25fr 1fr;gap:14px}.barlist{display:grid;gap:13px}.barrow{display:grid;grid-template-columns:105px 1fr 50px;gap:10px;align-items:center;font-size:11px}.barrow label{color:#e5e5e5}.track{height:9px;background:#303030;border-radius:8px;overflow:hidden}.track i{display:block;height:100%;background:var(--orange);border-radius:8px}.barrow span{color:var(--muted);text-align:left}
.status-list{display:grid;gap:0}.status-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid #393027}.status-row:last-child{border:0}.status-row small{color:var(--muted)}.pill{border:1px solid var(--orange);color:#ffbd70;border-radius:30px;padding:3px 9px;font-size:10px}
.table{width:100%;border-collapse:collapse;min-width:520px}.table th,.table td{text-align:right;padding:11px 9px;border-bottom:1px solid #3c3328}.table th{color:#fff;background:#24201b;font-weight:700}.table td{color:#ddd}.empty{padding:18px;color:var(--muted);text-align:center}
.footnote{margin-top:16px;padding:11px 14px;background:#211910;border-right:3px solid var(--orange);color:#e6e0d8;font-size:10px;line-height:1.9}
@media(max-width:1100px){.ops{grid-template-columns:repeat(3,minmax(0,1fr))}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:850px){main{padding:18px 15px 35px}.top{padding:0 15px}.columns{grid-template-columns:1fr}.head{align-items:flex-start;flex-direction:column}.topmeta .business-label{display:none}}
@media(max-width:560px){.topmeta{display:none}.brand{font-size:16px}.grid{gap:8px}.card{padding:12px}.kpi strong{font-size:19px}.ops{grid-template-columns:repeat(2,minmax(0,1fr))}.nav{padding:8px}.nav a{padding:8px 10px}.barrow{grid-template-columns:82px 1fr 40px}}
</style>
<!-- crm route deployment verification -->
</head>
<body><div class="shell">
<header class="top"><div class="brand"><span class="mark">م</span><span>مدیریت مشتریان CRM کارگزار<small>مدیریت ارتباط با مشتری و توسعه فروش</small></span></div><div class="topmeta"><span class="business-label">فضای کسب‌وکار فعال</span><select aria-label="فضای کسب‌وکار"><option>فضای پیش‌نمایش کارگزار</option></select><span>نسخه اولیه داشبورد</span></div></header>
<nav class="nav" aria-label="منوی CRM"><a class="active" href="#dashboard">داشبورد</a><a href="#customers">مشتریان</a><a href="#leads">سرنخ‌های فروش</a><a href="#pipeline">قیف فروش</a><a href="#activities">فعالیت‌ها</a><a href="#campaigns">کمپین‌ها</a><a href="#support">خدمات و شکایات</a><a href="#reports">گزارش‌ها</a><a href="#settings">تنظیمات</a></nav>
<main id="dashboard">
<div class="head"><div><div class="crumb">کارگزار / ماژول‌ها / مدیریت مشتریان CRM / نمای مدیریتی</div><h1>داشبورد مدیریتی ارتباط با مشتریان</h1><p>نمای یکپارچه مشتریان، سرنخ‌ها، فرصت‌های فروش، پیگیری‌ها و خدمات پس از فروش</p></div><div class="actions"><button class="btn">بازه گزارش: ماه جاری</button><button class="btn primary">＋ ثبت مشتری یا سرنخ</button></div></div>
<div class="grid">
<div class="card kpi"><small>کل مشتریان</small><strong>—</strong><em>پس از اتصال و ثبت اطلاعات</em></div>
<div class="card kpi"><small>سرنخ‌های فعال</small><strong>—</strong><em>سرنخ‌های در انتظار پیگیری</em></div>
<div class="card kpi"><small>ارزش فرصت‌های فروش</small><strong>—</strong><em>مجموع فرصت‌های باز فروش</em></div>
<div class="card kpi"><small>پیگیری‌های امروز</small><strong>—</strong><em>تماس‌ها و اقدامات برنامه‌ریزی‌شده</em></div>
</div>
<section class="section"><div class="section-title"><h2>عملیات اصلی مدیریت مشتریان</h2><span>دسترسی سریع به بخش‌های پرکاربرد</span></div><div class="ops">
<div class="tile" id="customers"><b>♙</b><strong>پرونده مشتریان</strong><small>اشخاص حقیقی و حقوقی، اطلاعات تماس و سوابق</small></div>
<div class="tile" id="leads"><b>◎</b><strong>سرنخ‌های فروش</strong><small>ثبت، ارزیابی و تبدیل سرنخ به مشتری</small></div>
<div class="tile" id="pipeline"><b>▥</b><strong>فرصت‌ها و قیف فروش</strong><small>مراحل مذاکره، احتمال موفقیت و ارزش فروش</small></div>
<div class="tile" id="activities"><b>◷</b><strong>تماس، جلسه و وظایف</strong><small>ثبت مذاکرات، مسئول پیگیری و یادآوری‌ها</small></div>
<div class="tile"><b>♧</b><strong>کارشناسان فروش</strong><small>تخصیص مشتری، سرنخ و فرصت به کارشناسان</small></div>
<div class="tile" id="campaigns"><b>▤</b><strong>کمپین‌های بازاریابی</strong><small>مدیریت کمپین‌ها و سنجش اثربخشی</small></div>
<div class="tile" id="support"><b>✉</b><strong>خدمات و شکایات</strong><small>درخواست پشتیبانی، شکایت و پیگیری پاسخ</small></div>
<div class="tile"><b>↺</b><strong>تاریخچه ارتباطات</strong><small>سوابق تماس، پیام، جلسه و تعاملات مشتری</small></div>
<div class="tile"><b>⌕</b><strong>گروه‌بندی و امتیازدهی</strong><small>برچسب‌ها، بخش‌بندی و اولویت مشتریان</small></div>
<div class="tile"><b>◇</b><strong>پیشنهاد فروش</strong><small>فرصت‌های مکمل و پیشنهادهای متناسب</small></div>
<div class="tile"><b>⇄</b><strong>اتصال به حسابداری</strong><small>همگام‌سازی اشخاص و سوابق مالی بدون ثبت تکراری</small></div>
<div class="tile" id="reports"><b>▧</b><strong>گزارش‌های مدیریتی</strong><small>تحلیل جذب، تبدیل، فروش و عملکرد کارشناسان</small></div>
</div></section>
<div class="columns">
<section class="section"><div class="section-title"><h2>نمای قیف فروش</h2><span>ساختار مراحل؛ آمار پس از ثبت داده</span></div><div class="barlist">
<div class="barrow"><label>سرنخ جدید</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>تماس اولیه</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>نیازسنجی</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>ارائه پیشنهاد</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>مذاکره و نهایی‌سازی</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
</div></section>
<section class="section"><div class="section-title"><h2>وضعیت پیگیری مشتریان</h2><span>چرخه ارتباط با مشتری</span></div><div class="status-list">
<div class="status-row"><span>سرنخ‌های جدید و ارزیابی‌نشده</span><span class="pill">در انتظار راه‌اندازی</span></div>
<div class="status-row"><span>پیگیری‌های زمان‌بندی‌شده</span><span class="pill">در انتظار راه‌اندازی</span></div>
<div class="status-row"><span>فرصت‌های باز فروش</span><span class="pill">در انتظار راه‌اندازی</span></div>
<div class="status-row"><span>درخواست‌های پشتیبانی</span><span class="pill">در انتظار راه‌اندازی</span></div>
<div class="status-row"><span>رضایت و بازخورد مشتریان</span><span class="pill">در انتظار راه‌اندازی</span></div>
</div></section>
</div>
<section class="section"><div class="section-title"><h2>آخرین تعاملات و پیگیری‌ها</h2><span>فهرست پس از فعال‌سازی عملیات نمایش داده می‌شود</span></div><div class="empty">هنوز اطلاعاتی ثبت نشده است.</div></section>
<div class="footnote">این صفحه، نمای اولیه داشبورد مدیریتی CRM کارگزار است. نسخه CRM به‌صورت نرم‌افزار مستقل با بانک اطلاعاتی، کاربران، تنظیمات، گزارش‌ها و مجوزهای مستقل طراحی می‌شود و در حالت اتصال به حسابداری، اطلاعات مشترک اشخاص و سوابق مرتبط را با شناسه یکتا همگام می‌کند. کارت‌ها و بخش‌های عملیاتی فعلاً ساختار اولیه دارند و اتصال به داده واقعی در مراحل بعدی توسعه انجام می‌شود.</div>
</main></div></body></html>