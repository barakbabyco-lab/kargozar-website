<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>مدیریت قراردادهای کارگزار</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
:root{color-scheme:dark;--bg:#0C0C0C;--panel:#171717;--panel2:#202020;--line:#5c452b;--orange:#FF9412;--text:#fff;--muted:#c9c9c9}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:13px Vazirmatn,Tahoma,sans-serif}
button,select{font:inherit}.shell{min-height:100vh}.top{height:76px;display:flex;align-items:center;justify-content:space-between;padding:0 30px;background:#111;border-bottom:1px solid var(--orange)}
.brand{display:flex;align-items:center;gap:12px;font-size:19px;font-weight:800}.mark{width:38px;height:38px;display:grid;place-items:center;background:var(--orange);color:#0C0C0C;border-radius:9px;font-size:20px;font-weight:900}.brand small{display:block;color:#ffbd70;font-size:11px;font-weight:500;margin-top:2px}
.topmeta{display:flex;align-items:center;gap:12px;color:var(--muted);font-size:11px}.topmeta select{background:#171717;color:#fff;border:1px solid var(--orange);border-radius:7px;padding:8px 10px}
.nav{display:flex;gap:5px;padding:11px 22px;background:#141414;border-bottom:1px solid #59401f;overflow-x:auto;white-space:nowrap}.nav a{color:#fff;text-decoration:none;padding:9px 13px;border:1px solid transparent;border-radius:7px}.nav a.active,.nav a:hover{background:#24201b;border-color:var(--orange)}
main{max-width:1600px;margin:auto;padding:27px 32px 50px}.head{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:20px}.head h1{font-size:23px;margin:5px 0}.head p{color:var(--muted);margin:0}.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{border:1px solid var(--orange);border-radius:8px;padding:9px 14px;background:#191919;color:#fff}.btn.primary{background:var(--orange);color:#0C0C0C;font-weight:800}
.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.card,.section{background:var(--panel);border:1px solid var(--line);border-radius:11px;padding:16px}.kpi{border-top:3px solid var(--orange);background:linear-gradient(145deg,#202020,#151515);min-height:116px}.kpi small{color:var(--muted)}.kpi strong{display:block;font-size:24px;margin:10px 0 2px}.kpi em{font-style:normal;color:#ffb45a;font-size:10px}
.section{margin-top:17px}.section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:15px}.section-title h2{font-size:14px;margin:0}.section-title span{font-size:10px;color:var(--muted)}
.ops{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px}.tile{min-height:130px;padding:15px;background:#191919;border:1px solid var(--line);border-radius:10px;display:flex;flex-direction:column;align-items:flex-start;gap:7px}.tile b{width:37px;height:37px;display:grid;place-items:center;background:#302315;border-radius:9px;color:var(--orange);font-size:21px;font-weight:600}.tile strong{font-size:12px}.tile small{font-size:10px;color:var(--muted);line-height:1.8}
.columns{display:grid;grid-template-columns:1.25fr 1fr;gap:14px}.barlist{display:grid;gap:13px}.barrow{display:grid;grid-template-columns:125px 1fr 50px;gap:10px;align-items:center;font-size:11px}.barrow label{color:#e5e5e5}.track{height:9px;background:#303030;border-radius:8px;overflow:hidden}.track i{display:block;height:100%;background:var(--orange);border-radius:8px}.barrow span{color:var(--muted);text-align:left}
.status-list{display:grid;gap:0}.status-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid #393027}.status-row:last-child{border:0}.status-row small{color:var(--muted)}.pill{border:1px solid var(--orange);color:#ffbd70;border-radius:30px;padding:3px 9px;font-size:10px}
.table-wrap{overflow-x:auto}.table{width:100%;border-collapse:collapse;min-width:560px}.table th,.table td{text-align:right;padding:11px 9px;border-bottom:1px solid #3c3328}.table th{color:#fff;background:#24201b;font-weight:700}.table td{color:#ddd}.empty{padding:18px;color:var(--muted);text-align:center}
.footnote{margin-top:16px;padding:11px 14px;background:#211910;border-right:3px solid var(--orange);color:#e6e0d8;font-size:10px;line-height:1.9}
@media(max-width:1100px){.ops{grid-template-columns:repeat(3,minmax(0,1fr))}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:850px){main{padding:18px 15px 35px}.top{padding:0 15px}.columns{grid-template-columns:1fr}.head{align-items:flex-start;flex-direction:column}.topmeta .business-label{display:none}}
@media(max-width:560px){.topmeta{display:none}.brand{font-size:16px}.grid{gap:8px}.card{padding:12px}.kpi strong{font-size:19px}.ops{grid-template-columns:repeat(2,minmax(0,1fr))}.nav{padding:8px}.nav a{padding:8px 10px}.barrow{grid-template-columns:95px 1fr 40px}}
</style>
<!-- contracts dashboard deployment verification -->
</head>
<body><div class="shell">
<header class="top"><div class="brand"><span class="mark">ق</span><span>مدیریت قراردادهای کارگزار<small>مدیریت چرخه عمر قراردادها و تعهدات</small></span></div><div class="topmeta"><span class="business-label">فضای کسب‌وکار فعال</span><select aria-label="فضای کسب‌وکار"><option>فضای کارگزار</option></select><span>نسخه اولیه داشبورد</span></div></header>
<nav class="nav" aria-label="منوی قراردادها"><a class="active" href="#dashboard">داشبورد</a><a href="#contracts">فهرست قراردادها</a><a href="#workflow">گردش کار</a><a href="#obligations">تعهدات و سررسیدها</a><a href="#guarantees">ضمانت‌نامه‌ها</a><a href="#statements">صورت‌وضعیت‌ها</a><a href="#reports">گزارش‌ها</a><a href="#settings">تنظیمات</a></nav>
<main id="dashboard">
<div class="head"><div><h1>مدیریت قراردادهای کارگزار</h1><p>نمای مدیریتی قراردادها، وضعیت اجرا، تعهدات مالی، ضمانت‌نامه‌ها و زمان‌بندی‌ها</p></div><div class="actions"><button class="btn">بازه گزارش: ماه جاری</button><button class="btn primary">＋ ثبت قرارداد جدید</button></div></div>
<div class="grid">
<div class="card kpi"><small>کل قراردادها</small><strong>—</strong><em>تعداد قراردادهای ثبت‌شده</em></div>
<div class="card kpi"><small>قراردادهای در حال اجرا</small><strong>—</strong><em>قراردادهای فعال و جاری</em></div>
<div class="card kpi"><small>ارزش کل قراردادها</small><strong>—</strong><em>مجموع مبالغ قراردادهای ثبت‌شده</em></div>
<div class="card kpi"><small>سررسیدهای نزدیک</small><strong>—</strong><em>تعهدات، تمدیدها و ضمانت‌نامه‌ها</em></div>
</div>
<section class="section"><div class="section-title"><h2>عملیات اصلی مدیریت قراردادها</h2><span>دسترسی سریع به بخش‌های پرکاربرد</span></div><div class="ops">
<div class="tile" id="contracts"><b>▤</b><strong>پرونده و فهرست قراردادها</strong><small>ثبت، دسته‌بندی، جست‌وجو و مشاهده سوابق قرارداد</small></div>
<div class="tile" id="workflow"><b>⇄</b><strong>گردش کار و تأییدها</strong><small>بررسی، ارجاع، تأیید و کنترل مراحل تصویب</small></div>
<div class="tile"><b>⌁</b><strong>طرف‌های قرارداد</strong><small>کارفرما، پیمانکار، مشاور و اشخاص مرتبط</small></div>
<div class="tile" id="obligations"><b>◷</b><strong>تعهدات و سررسیدها</strong><small>زمان‌بندی اجرا، تحویل‌ها، پرداخت و تمدید</small></div>
<div class="tile" id="guarantees"><b>▣</b><strong>ضمانت‌نامه و سپرده‌ها</strong><small>پیش‌پرداخت، حسن انجام کار و تاریخ انقضا</small></div>
<div class="tile" id="statements"><b>▥</b><strong>صورت‌وضعیت‌ها</strong><small>ثبت، بررسی، تأیید و کنترل پرداخت‌ها</small></div>
<div class="tile"><b>＋</b><strong>متمم و الحاقیه</strong><small>تغییر مبلغ، مدت، موضوع و شرایط قرارداد</small></div>
<div class="tile"><b>٪</b><strong>کسورات و تعدیلات</strong><small>مالیات، بیمه، کسور قانونی و تعدیل قرارداد</small></div>
<div class="tile"><b>▧</b><strong>اسناد و پیوست‌ها</strong><small>نسخه‌ها، مکاتبات، فایل‌ها و مستندات قرارداد</small></div>
<div class="tile"><b>⌕</b><strong>پایش پیشرفت قرارداد</strong><small>درصد پیشرفت، نقاط کنترل و تأخیرات اجرایی</small></div>
<div class="tile"><b>⇆</b><strong>اتصال به حسابداری</strong><small>ارتباط آتی با اسناد مالی، دریافت‌ها و پرداخت‌ها</small></div>
<div class="tile" id="reports"><b>▤</b><strong>گزارش‌های مدیریتی</strong><small>تحلیل وضعیت، تعهدات باز و عملکرد قراردادها</small></div>
</div></section>
<div class="columns">
<section class="section"><div class="section-title"><h2>نمای وضعیت قراردادها</h2><span>مراحل اصلی چرخه قرارداد</span></div><div class="barlist">
<div class="barrow"><label>پیش‌نویس</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>در انتظار تأیید</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>آماده امضا</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>در حال اجرا</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
<div class="barrow"><label>مختومه</label><div class="track"><i style="width:0%"></i></div><span>—</span></div>
</div></section>
<section class="section"><div class="section-title"><h2>کنترل هشدارها و تعهدات</h2><span>موارد نیازمند رسیدگی</span></div><div class="status-list">
<div class="status-row"><span>ضمانت‌نامه‌های نزدیک به انقضا</span><span class="pill">بدون داده</span></div>
<div class="status-row"><span>قراردادهای نزدیک به پایان</span><span class="pill">بدون داده</span></div>
<div class="status-row"><span>صورت‌وضعیت‌های در انتظار بررسی</span><span class="pill">بدون داده</span></div>
<div class="status-row"><span>تعهدات پرداخت سررسیدشده</span><span class="pill">بدون داده</span></div>
<div class="status-row"><span>تمدیدها و الحاقیه‌های باز</span><span class="pill">بدون داده</span></div>
</div></section>
</div>
<section class="section"><div class="section-title"><h2>آخرین قراردادها و گردش‌های جاری</h2><span>فهرست پس از فعال‌سازی عملیات نمایش داده می‌شود</span></div><div class="table-wrap"><table class="table"><thead><tr><th>شماره قرارداد</th><th>عنوان قرارداد</th><th>طرف قرارداد</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ پایان</th></tr></thead><tbody><tr><td colspan="6" class="empty">هنوز قراردادی ثبت نشده است.</td></tr></tbody></table></div></section>
<div class="footnote">این صفحه، نسخه اولیه داشبورد مدیریتی «مدیریت قراردادهای کارگزار» است و از الگوی مفهومی سامانه‌های تخصصی مدیریت قرارداد الهام گرفته شده است. در این مرحله فقط ساختار و نمای مدیریتی آماده شده؛ ثبت و ویرایش قرارداد، گردش تأیید، هشدارهای واقعی، بارگذاری اسناد و اتصال مالی هنوز پیاده‌سازی نشده‌اند. اعداد و شاخص‌ها تا زمان اتصال به داده واقعی عمداً خالی نمایش داده می‌شوند.</div>
</main></div></body></html>