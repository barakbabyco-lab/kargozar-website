<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#08080D">
<title>حسابداری جامع کارگزار | پیش‌نمایش صفحه اصلی</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{color-scheme:dark;--bg:#08080d;--panel:#111018;--panel2:#17131e;--line:#403348;--text:#fff;--muted:#d0c4d2;--soft:#a69aa9;--red:#D50408;--purple:#330753;--glow:#CDA7B5}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:13px Vazirmatn,Tahoma,sans-serif}.app{min-height:100vh}
.topbar{height:76px;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:0 28px;background:#171421;border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:12px}.brand-mark{width:43px;height:43px;display:grid;place-items:center;border-radius:11px;background:var(--red);font-size:23px;font-weight:900;box-shadow:0 5px 16px #e3061338}.brand-title{font-size:17px;font-weight:800}.brand-sub{display:block;color:var(--muted);font-size:10px;margin-top:3px}
.top-meta{display:flex;align-items:center;gap:10px}.meta-box{border:1px solid var(--line);border-radius:8px;padding:8px 12px;background:#201c2c;min-width:128px}.meta-box small{display:block;color:var(--soft);font-size:9px;margin-bottom:3px}.meta-box strong{font-size:11px;font-weight:600}.avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:#342542;border:1px solid #806b91;font-weight:800}
.modulebar{display:flex;align-items:stretch;min-height:78px;padding:9px 18px;background:#1c1928;border-bottom:1px solid var(--line);overflow-x:auto}.navgroup{display:flex;align-items:center;gap:4px;padding:0 12px;border-left:1px solid #494154;white-space:nowrap}.navgroup:last-child{border:0}.group-label{color:#bcb3c9;font-size:9px;font-weight:700;margin-left:7px;align-self:flex-start;padding-top:8px}
.navitem{min-width:70px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:7px 9px;border:1px solid transparent;border-radius:8px;color:#f7f4fb;text-align:center}.navitem .ico{width:27px;height:27px;display:grid;place-items:center;border-radius:7px;background:#30283e;color:#fff;font-size:16px}.navitem b{font-size:10px;font-weight:600}.navitem.active{background:#30253c;border-color:#766184;box-shadow:inset 0 -2px var(--red)}.navitem.active .ico{background:var(--red)}
main{max-width:1640px;margin:0 auto;padding:25px 30px 38px}.page-head{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:20px}.crumb{color:var(--soft);font-size:10px;margin-bottom:5px}.page-head h1{font-size:21px;margin:0 0 4px;font-weight:800}.page-head p{font-size:10px;color:var(--muted);margin:0}.period{display:flex;align-items:center;gap:8px;border:1px solid var(--line);background:var(--panel);border-radius:8px;padding:9px 12px;font-size:10px}.period span{color:var(--muted)}
.kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.panel{background:var(--panel);border:1px solid var(--line);border-radius:11px}.kpi{padding:16px 17px;position:relative;overflow:hidden}.kpi:before{content:"";position:absolute;right:0;top:0;bottom:0;width:3px;background:var(--red)}.kpi-head{display:flex;justify-content:space-between;align-items:center}.kpi-label{font-size:10px;color:#e4deea;font-weight:600}.kpi-icon{width:29px;height:29px;border-radius:8px;background:#30263e;display:grid;place-items:center;font-size:15px}.kpi-value{font-size:21px;font-weight:800;margin:10px 0 3px}.kpi-foot{font-size:9px;color:var(--soft)}
.section{margin-top:17px;padding:17px}.section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}.section-head h2{font-size:13px;margin:0;font-weight:800}.section-head small{font-size:9px;color:var(--soft)}
.quick-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}.quick{min-height:105px;display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between;gap:8px;padding:13px;background:var(--panel2);border:1px solid #5b526b;border-radius:9px}.quick-icon{width:32px;height:32px;display:grid;place-items:center;background:#3a2a4b;border-radius:8px;font-size:17px}.quick strong{font-size:11px;font-weight:700}.quick small{font-size:9px;color:var(--muted);line-height:1.6}
.lower-grid{display:grid;grid-template-columns:1.25fr 1fr;gap:14px;margin-top:17px}.lower-grid .section{margin-top:0;min-width:0}.chart-placeholder{height:174px;border:1px dashed #665b76;border-radius:8px;background:linear-gradient(180deg,#211d30,#191725);display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}.chart-lines{position:absolute;inset:20px 18px;display:flex;flex-direction:column;justify-content:space-between}.chart-lines i{height:1px;background:#4b4358}.chart-bars{height:110px;display:flex;align-items:flex-end;gap:17px;z-index:1}.chart-bars i{display:block;width:19px;border-radius:4px 4px 0 0;background:linear-gradient(180deg,#8b55a8,#4b0082);opacity:.85}.chart-bars i:nth-child(1){height:34%}.chart-bars i:nth-child(2){height:51%}.chart-bars i:nth-child(3){height:43%}.chart-bars i:nth-child(4){height:76%}.chart-bars i:nth-child(5){height:60%}.chart-bars i:nth-child(6){height:88%}.chart-bars i:nth-child(7){height:69%}.chart-caption{position:absolute;bottom:8px;right:12px;color:var(--soft);font-size:8px}.activity-empty{min-height:174px;border:1px dashed #665b76;border-radius:8px;display:grid;place-items:center;text-align:center;padding:20px;color:var(--muted);font-size:10px;line-height:2}.activity-empty b{display:block;color:#fff;font-size:12px;margin-bottom:4px}
.preview-note{margin-top:17px;padding:10px 13px;border-right:3px solid var(--red);border-radius:6px;background:#211b2b;color:#d9d1e2;font-size:9px;line-height:1.9}
@media(max-width:1150px){.quick-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.navgroup{padding:0 8px}.group-label{display:none}}
@media(max-width:850px){.topbar{padding:0 15px}.meta-box{min-width:0}.meta-box:nth-child(2){display:none}main{padding:19px 15px 28px}.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.lower-grid{grid-template-columns:1fr}}
@media(max-width:560px){.topbar{height:66px}.brand-title{font-size:14px}.brand-mark{width:37px;height:37px}.top-meta .meta-box{display:none}.modulebar{min-height:70px;padding:7px}.navgroup{padding:0 5px}.navitem{min-width:62px;padding:5px}.navitem b{font-size:9px}.page-head{align-items:flex-start;flex-direction:column}.page-head h1{font-size:18px}.period{width:100%;justify-content:space-between}.quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.quick{min-height:95px}.section{padding:13px}.kpi{padding:13px}.kpi-value{font-size:18px}}

/* Experimental palette: deep black + vivid orange. Layout retained for visual comparison. */
:root{color-scheme:dark;--bg:#0C0C0C;--panel:#151515;--panel2:#1B1B1B;--line:#FF9412;--text:#FFFFFF;--muted:#E7E7E7;--soft:#BDBDBD;--red:#FF9412;--purple:#262626;--glow:#FF9412}
body{background:#0C0C0C;color:#fff}
.topbar,.modulebar{background:#101010;border-color:#FF9412}
.brand-mark{background:#FF9412;color:#0C0C0C;box-shadow:0 5px 18px #ff941255}
.meta-box{background:#171717;border-color:#FF9412}
.avatar{background:#242424;border-color:#FF9412}
.navgroup{border-left-color:#454545}
.group-label{color:#FFB95C}
.navitem{color:#fff}
.navitem .ico{background:radial-gradient(circle at 30% 22%,#fff0c7 0%,#FF9412 38%,#9b4b00 78%);border:1px solid #ffd08a;color:#17100a;box-shadow:inset -3px -4px 7px #5a260099,inset 2px 2px 4px #fff9,0 4px 8px #000b}
.navitem.active{background:#282016;border-color:#FF9412;box-shadow:inset 0 -2px #FF9412,0 5px 15px #0008}
.navitem.active .ico{background:radial-gradient(circle at 30% 22%,#fff4d8,#FF9412 42%,#9b4b00 85%);border-color:#ffe0ad}
.panel{background:linear-gradient(145deg,#191919 0%,#101010 100%);border-color:#FF9412;box-shadow:0 10px 26px #0009,inset 0 1px #ffffff0a}
.kpi{min-height:130px;border-radius:12px}
.kpi:before{background:linear-gradient(180deg,#ffd28c,#FF9412)}
.kpi-icon{width:42px;height:42px;border-radius:50%;background:radial-gradient(circle at 30% 22%,#fff4d8 0%,#FF9412 36%,#9b4b00 78%);border:1px solid #ffe0ad;box-shadow:inset -5px -7px 12px #542600aa,inset 3px 3px 8px #fff9,0 6px 12px #000b;color:#1b1208}
.quick-grid{gap:16px}
.quick{min-height:155px;align-items:center;justify-content:flex-start;gap:12px;padding:15px 10px 13px;border:1px solid #FF9412;border-radius:12px;background:linear-gradient(150deg,#24201a 0%,#121212 70%);box-shadow:0 9px 20px #0009,inset 0 1px #ffffff0b;position:relative;overflow:visible;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
.quick:hover{transform:translateY(-3px);border-color:#ffd08a;box-shadow:0 15px 26px #000a,0 0 0 1px #FF941244}
.quick strong{font-size:11px;text-align:center;color:#fff;margin-top:3px}
.quick small{text-align:center;color:#e3ded7;line-height:1.7}
.orb-wrap{width:68px;height:70px;display:grid;place-items:start center;position:relative;isolation:isolate;margin:0 auto 2px}
.orb-wrap:before{content:"";position:absolute;z-index:-1;bottom:1px;left:50%;width:58px;height:13px;transform:translateX(-50%);border-radius:50%;background:radial-gradient(ellipse,#000 0%,#0009 42%,transparent 75%);filter:blur(4px)}
.orb-wrap:after{content:"";position:absolute;z-index:-1;bottom:5px;left:50%;width:43px;height:10px;transform:translateX(-50%);border-radius:50%;background:linear-gradient(180deg,#ffd08a,#9b4b00 60%,#241300);box-shadow:0 5px 8px #000b,inset 0 1px 2px #fff9}
.quick-icon{width:55px;height:55px;display:grid;place-items:center;border-radius:50%;font-size:23px;color:#211303;background:radial-gradient(circle at 29% 21%,#fff9e8 0 7%,#ffd08a 9%,#FF9412 35%,#a34d00 70%,#3b1b00 100%);border:1px solid #ffe0ad;box-shadow:inset -7px -9px 14px #4c2200aa,inset 3px 4px 8px #ffffffb0,0 8px 12px #000b,0 2px 0 #fff0d0;position:relative}
.quick-icon:after{content:"";position:absolute;inset:5px 9px auto auto;width:14px;height:7px;border-radius:50%;background:#fff9;filter:blur(2px);transform:rotate(-35deg)}
.quick:nth-child(2n) .quick-icon{background:radial-gradient(circle at 29% 21%,#fff9e8 0 7%,#ffe1a6 9%,#ffb13e 35%,#ad5a00 72%,#402000 100%)}
.quick:nth-child(3n) .quick-icon{background:radial-gradient(circle at 29% 21%,#fff 0 7%,#ffd08a 9%,#e88718 35%,#864000 72%,#321700 100%)}
.chart-placeholder{background:linear-gradient(180deg,#211b13,#111);border-color:#a76513}
.chart-bars i{background:linear-gradient(180deg,#ffd08a,#FF9412 55%,#8d4200)}
.activity-empty{border-color:#a76513}
.preview-note{background:#1b1711;border-right-color:#FF9412;color:#f0e7dc}
@media(min-width:1500px){main{max-width:1760px;padding:30px 38px 44px}.quick{min-height:166px}.quick-grid{gap:18px}.kpis{gap:17px}}
@media(max-width:850px){.quick-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:560px){.quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.quick{min-height:145px}}
/* experimental palette preview revision */
</style></head>
<body><div class="app">
<header class="topbar"><div class="brand"><div class="brand-mark">ک</div><div><div class="brand-title">حسابداری جامع کارگزار</div><span class="brand-sub">سامانه یکپارچه مدیریت مالی و کسب‌وکار</span></div></div><div class="top-meta"><div class="meta-box"><small>فضای فعال</small><strong>نام کسب‌وکار</strong></div><div class="meta-box"><small>دوره مالی</small><strong>سال مالی جاری</strong></div><div class="avatar">ح</div></div></header>
<nav class="modulebar" aria-label="منوهای اصلی نرم‌افزار">
<div class="navgroup"><span class="group-label">نمای کلی</span><div class="navitem active"><span class="ico">▦</span><b>داشبورد</b></div></div>
<div class="navgroup"><span class="group-label">اطلاعات پایه</span><div class="navitem"><span class="ico">♙</span><b>اشخاص</b></div><div class="navitem"><span class="ico">▤</span><b>کالا و خدمات</b></div><div class="navitem"><span class="ico">▥</span><b>حساب‌ها</b></div><div class="navitem"><span class="ico">⌂</span><b>انبارها</b></div></div>
<div class="navgroup"><span class="group-label">عملیات</span><div class="navitem"><span class="ico">▣</span><b>فروش</b></div><div class="navitem"><span class="ico">▧</span><b>خرید</b></div><div class="navitem"><span class="ico">⇄</span><b>دریافت و پرداخت</b></div></div>
<div class="navgroup"><span class="group-label">امور مالی</span><div class="navitem"><span class="ico">▧</span><b>خزانه و چک</b></div><div class="navitem"><span class="ico">≡</span><b>اسناد حسابداری</b></div></div>
<div class="navgroup"><span class="group-label">کنترل</span><div class="navitem"><span class="ico">▥</span><b>گزارش‌ها</b></div><div class="navitem"><span class="ico">⚙</span><b>تنظیمات</b></div></div>
</nav>
<main><div class="page-head"><div><div class="crumb">کارگزار / حسابداری جامع / صفحه اصلی</div><h1>داشبورد حسابداری</h1><p>نمای کلی وضعیت مالی و دسترسی به بخش‌های مختلف نرم‌افزار</p></div><div class="period"><span>دوره مالی انتخاب‌شده</span><strong>سال مالی جاری</strong><span>⌄</span></div></div>
<section class="kpis">
<div class="panel kpi"><div class="kpi-head"><span class="kpi-label">فروش</span><span class="kpi-icon">↗</span></div><div class="kpi-value">—</div><div class="kpi-foot">خلاصه فروش در این بخش نمایش داده می‌شود</div></div>
<div class="panel kpi"><div class="kpi-head"><span class="kpi-label">خرید</span><span class="kpi-icon">↙</span></div><div class="kpi-value">—</div><div class="kpi-foot">خلاصه خرید در این بخش نمایش داده می‌شود</div></div>
<div class="panel kpi"><div class="kpi-head"><span class="kpi-label">دریافت‌ها</span><span class="kpi-icon">↓</span></div><div class="kpi-value">—</div><div class="kpi-foot">وضعیت وجوه دریافتی</div></div>
<div class="panel kpi"><div class="kpi-head"><span class="kpi-label">پرداخت‌ها</span><span class="kpi-icon">↑</span></div><div class="kpi-value">—</div><div class="kpi-foot">وضعیت وجوه پرداختی</div></div>
</section>
<section class="panel section"><div class="section-head"><h2>دسترسی سریع به عملیات</h2><small>میانبر بخش‌های پرکاربرد حسابداری</small></div><div class="quick-grid">
<div class="quick"><span class="orb-wrap"><span class="quick-icon">▣</span></span><strong>فاکتور فروش</strong><small>فروش و برگشت از فروش</small></div><div class="quick"><span class="orb-wrap"><span class="quick-icon">▧</span></span><strong>فاکتور خرید</strong><small>خرید و برگشت از خرید</small></div><div class="quick"><span class="orb-wrap"><span class="quick-icon">♙</span></span><strong>مدیریت اشخاص</strong><small>مشتریان و تأمین‌کنندگان</small></div><div class="quick"><span class="orb-wrap"><span class="quick-icon">▤</span></span><strong>کالا و خدمات</strong><small>تعریف و طبقه‌بندی اقلام</small></div><div class="quick"><span class="orb-wrap"><span class="quick-icon">▥</span></span><strong>مدیریت انبار</strong><small>موجودی و گردش کالا</small></div><div class="quick"><span class="orb-wrap"><span class="quick-icon">⇄</span></span><strong>خزانه‌داری</strong><small>صندوق، بانک و چک‌ها</small></div>
</div></section>
<div class="lower-grid"><section class="panel section"><div class="section-head"><h2>نمای کلی گردش مالی</h2><small>محل نمایش نمودارهای مالی</small></div><div class="chart-placeholder"><div class="chart-lines"><i></i><i></i><i></i><i></i></div><div class="chart-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="chart-caption">نمودار نمایشی — بدون داده واقعی</span></div></section>
<section class="panel section"><div class="section-head"><h2>آخرین فعالیت‌ها</h2><small>اسناد و رویدادهای اخیر</small></div><div class="activity-empty"><div><b>محل نمایش فعالیت‌های اخیر</b>فهرست اسناد، فاکتورها و تراکنش‌ها در این قسمت قرار می‌گیرد.</div></div></section></div>
<div class="preview-note">پیش‌نمایش طراحی صفحه اصلی حسابداری کارگزار — منوها، کارت‌ها و میانبرها در این مرحله صرفاً نمایشی هستند و هنوز به عملکرد یا داده‌های واقعی متصل نشده‌اند.</div>
</main></div></body></html>