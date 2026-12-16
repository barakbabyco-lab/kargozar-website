<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#111326">
<title>حسابداری کارگزار</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{color-scheme:dark;--bg:#101222;--bg2:#15172c;--panel:#191b33;--panel2:#20223d;--line:#77758f;--line-soft:#383a57;--white:#f7f6fc;--muted:#c0bed0;--red:#e30613;--green:#69d5a2;--gold:#e8c879;--radius:13px}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--white);font:13px Vazirmatn,Tahoma,sans-serif}
button,input,select,textarea{font:inherit}button{cursor:pointer}
.top{height:70px;position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;padding:0 25px;background:#111326;border-bottom:1px solid var(--line-soft)}
.brand{display:flex;align-items:center;gap:12px}.brand-mark{width:39px;height:39px;border:1px solid var(--white);border-radius:10px;display:grid;place-items:center;font-size:20px;font-weight:800;color:#fff}.brand-mark i{font-style:normal;color:var(--red)}.brand strong{font-size:15px;display:block}.brand small{font-size:10px;color:var(--muted)}
.top-right{display:flex;align-items:center;gap:10px}.company{border:1px solid var(--line);border-radius:8px;background:var(--panel);color:var(--white);padding:9px 12px}.user{border:1px solid var(--line-soft);border-radius:50%;width:36px;height:36px;display:grid;place-items:center}
.shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:calc(100vh - 70px)}
.sidebar{background:#121428;border-left:1px solid var(--line-soft);padding:18px 12px;display:flex;flex-direction:column;gap:14px}
.side-caption{font-size:10px;color:var(--muted);padding:3px 12px 7px}
.nav{display:grid;gap:5px}.nav button{display:flex;align-items:center;gap:11px;width:100%;text-align:right;padding:11px 12px;border:1px solid transparent;border-radius:9px;color:#e5e3ef;background:transparent;font-size:11px}
.nav button:hover,.nav button.active{background:#252744;border-color:#aaa7c0;color:#fff}.nav button.active{box-shadow:inset -3px 0 0 var(--red)}
.nav .ico{width:22px;text-align:center;font-size:15px;color:#fff}
.side-foot{margin-top:auto;border-top:1px solid var(--line-soft);padding:13px 10px;color:var(--muted);font-size:10px;line-height:2}
main{padding:27px 30px;max-width:1600px;width:100%;margin:0 auto}
.crumb{font-size:10px;color:var(--muted);margin-bottom:8px}.heading{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:20px}.heading h1{font-size:20px;margin:0 0 4px}.heading p{margin:0;color:var(--muted);font-size:11px}
.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{border:1px solid var(--line);background:var(--panel2);color:var(--white);padding:9px 13px;border-radius:8px;font-size:11px;font-weight:700}.btn.primary{background:var(--red);border-color:var(--red);color:white}.btn.ghost{background:transparent}.btn:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid #fff;outline-offset:2px}
.hero{border:1px solid var(--line);border-radius:var(--radius);background:linear-gradient(115deg,#171a32,#20213d);padding:20px 22px;margin-bottom:16px}.hero strong{font-size:15px}.hero p{margin:5px 0 0;color:var(--muted);font-size:11px;line-height:2}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.stat,.panel{background:var(--panel);border:1px solid var(--line);border-radius:var(--radius)}.stat{padding:15px}.stat small{color:var(--muted);font-size:10px}.stat strong{display:block;font-size:20px;margin-top:8px}.stat em{font-style:normal;font-size:10px;color:var(--muted)}
.columns{display:grid;grid-template-columns:1.35fr 1fr;gap:13px;margin-top:14px}.panel{padding:17px}.panel h2{font-size:12px;margin:0 0 13px}.table-wrap{overflow:auto;border:1px solid var(--line-soft);border-radius:9px}table{width:100%;border-collapse:collapse;min-width:540px}th,td{padding:10px 11px;text-align:right;border-bottom:1px solid var(--line-soft);font-size:10px}th{color:#fff;background:#22243e;font-weight:700}td{color:#eeedf5}tr:last-child td{border-bottom:0}.empty{border:1px dashed var(--line);border-radius:10px;padding:24px;text-align:center;color:var(--muted);font-size:11px;line-height:2}
.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.shortcut{border:1px solid var(--line);border-radius:10px;background:var(--panel2);padding:14px;text-align:right;color:var(--white)}.shortcut b{display:block;font-size:11px;margin-bottom:5px}.shortcut span{font-size:10px;color:var(--muted)}
.form-panel{margin-top:14px}.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.field{display:grid;gap:6px;min-width:0}.field label{font-size:10px;color:#eeedf5}.field input,.field select,.field textarea{width:100%;background:#111429;border:1px solid var(--line);border-radius:8px;color:#fff;padding:10px 11px;min-height:39px}.field select option{background:#171a30}.field input::placeholder{color:#aaa7bc}.field textarea{min-height:65px;resize:vertical}
.invoice-lines{margin-top:16px}.invoice-lines h2{font-size:12px}.line-tools{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.totals{display:flex;justify-content:flex-end;margin-top:14px}.total-box{width:min(360px,100%);border:1px solid var(--line);border-radius:10px;padding:13px;background:#14172b}.total-row{display:flex;justify-content:space-between;padding:5px 0;font-size:11px;color:var(--muted)}.total-row.final{border-top:1px solid var(--line);margin-top:6px;padding-top:11px;color:#fff;font-weight:800;font-size:14px}
.note{font-size:10px;color:var(--muted);line-height:2;margin-top:12px}.page{display:none}.page.active{display:block}.pill{display:inline-block;border:1px solid var(--line);border-radius:30px;padding:3px 8px;font-size:9px;color:var(--muted)}
@media(max-width:980px){.shell{grid-template-columns:1fr}.sidebar{padding:8px;overflow-x:auto;border-left:0;border-bottom:1px solid var(--line-soft)}.side-caption,.side-foot{display:none}.nav{display:flex;min-width:max-content}.nav button{width:auto;white-space:nowrap;padding:9px}.columns{grid-template-columns:1fr}}
@media(max-width:680px){main{padding:17px 12px}.top{padding:0 12px}.company{max-width:145px}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cards{grid-template-columns:repeat(2,minmax(0,1fr))}.heading{align-items:flex-start;flex-direction:column}.heading h1{font-size:17px}}
@media(max-width:430px){.form-grid{grid-template-columns:1fr}.brand strong{font-size:13px}.brand small{font-size:9px}.company{font-size:10px;max-width:120px}.stat strong{font-size:17px}}
@media print{body{background:#fff!important;color:#111!important}.top,.sidebar,.actions,.no-print{display:none!important}.shell{display:block}main{padding:0;max-width:none}.panel,.stat,.hero,.total-box{background:#fff!important;color:#111!important;border:1px solid #bbb;box-shadow:none}.hero p,.stat small,.stat em,.panel td,.note,.total-row{color:#333!important}th{background:#eee!important;color:#111!important}td,th{border-color:#ccc!important}.field input,.field select,.field textarea,.company{background:#fff!important;color:#111!important;border-color:#aaa!important}.page{display:none!important}.page.active{display:block!important}.page.printing{display:block!important}a{color:#111!important}}
</style>
</head>
<body>
<header class="top">
 <div class="brand"><div class="brand-mark">ک<i>+</i></div><div><strong>حسابداری کارگزار</strong><small>سامانه یکپارچه مالی و بازرگانی</small></div></div>
 <div class="top-right"><select class="company" id="businessSelect" aria-label="فضای کسب‌وکار"><option value="">در حال دریافت فضاهای کسب‌وکار…</option></select><div class="user" title="کاربر">ک</div></div>
</header>
<div class="shell">
<aside class="sidebar">
 <div class="side-caption">محیط حسابداری</div>
 <nav class="nav" id="mainNav">
  <button class="active" data-page="dashboard"><span class="ico">▦</span>داشبورد</button>
  <button data-page="sales"><span class="ico">▤</span>فروش و فاکتور فروش</button>
  <button data-page="purchase"><span class="ico">▧</span>خرید و فاکتور خرید</button>
  <button data-page="parties"><span class="ico">♙</span>اشخاص و طرف‌حساب‌ها</button>
  <button data-page="items"><span class="ico">▣</span>کالا و خدمات</button>
  <button data-page="inventory"><span class="ico">▤</span>انبار و موجودی</button>
  <button data-page="treasury"><span class="ico">◈</span>خزانه، صندوق و بانک</button>
  <button data-page="journals"><span class="ico">≡</span>اسناد حسابداری</button>
  <button data-page="accounts"><span class="ico">⌘</span>کدینگ حساب‌ها</button>
  <button data-page="reports"><span class="ico">▥</span>گزارش‌ها</button>
  <button data-page="settings"><span class="ico">⚙</span>تنظیمات</button>
 </nav>
 <div class="side-foot">نسخه بازسازی‌شده حسابداری کارگزار<br>ماژول‌های منابع انسانی، قراردادها و طراحی در بخش‌های مستقل سامانه قرار می‌گیرند.</div>
</aside>
<main>
<section class="page active" id="page-dashboard">
 <div class="crumb">حسابداری / داشبورد</div>
 <div class="heading"><div><h1>داشبورد مالی</h1><p>نمای کلی وضعیت مالی و عملیات حسابداری</p></div><div class="actions"><button class="btn ghost" onclick="window.print()">چاپ گزارش</button><button class="btn primary" onclick="showPage('sales')">＋ فاکتور فروش جدید</button></div></div>
 <div class="hero"><strong>به محیط حسابداری کارگزار خوش آمدید</strong><p>نمای مدیریتی عملیات مالی، فروش، خرید، خزانه و انبار. اطلاعات نمایشی این صفحه صرفاً داده نمونه برای طراحی رابط کاربری است.</p></div>
 <div class="stats">
  <div class="stat"><small>فروش امروز</small><strong>—</strong><em>پس از ثبت اسناد محاسبه می‌شود</em></div>
  <div class="stat"><small>مانده صندوق و بانک</small><strong>—</strong><em>پس از اتصال خزانه نمایش داده می‌شود</em></div>
  <div class="stat"><small>مطالبات از اشخاص</small><strong>—</strong><em>پس از ثبت فاکتور محاسبه می‌شود</em></div>
  <div class="stat"><small>بدهی به اشخاص</small><strong>—</strong><em>پس از ثبت اسناد خرید محاسبه می‌شود</em></div>
 </div>
 <div class="columns">
  <div class="panel"><h2>آخرین اسناد فروش</h2><div class="table-wrap"><table><thead><tr><th>شماره</th><th>تاریخ</th><th>طرف‌حساب</th><th>مبلغ (ریال)</th><th>وضعیت</th></tr></thead><tbody id="dashboardInvoiceRows"><tr><td colspan="5" style="text-align:center;color:var(--muted)">هنوز فاکتور فروشی ثبت نشده است.</td></tr></tbody></table></div></div>
  <div class="panel"><h2>دسترسی سریع</h2><div class="cards"><button class="shortcut" onclick="showPage('sales')"><b>فاکتور فروش</b><span>ثبت فروش جدید</span></button><button class="shortcut" onclick="showPage('purchase')"><b>فاکتور خرید</b><span>ثبت خرید جدید</span></button><button class="shortcut" onclick="showPage('treasury')"><b>دریافت و پرداخت</b><span>عملیات خزانه</span></button><button class="shortcut" onclick="showPage('parties')"><b>تعریف شخص</b><span>مشتری و تأمین‌کننده</span></button><button class="shortcut" onclick="showPage('items')"><b>تعریف کالا</b><span>کالا و خدمات</span></button><button class="shortcut" onclick="showPage('reports')"><b>گزارش‌ها</b><span>گزارش‌های مالی</span></button></div></div>
 </div>
 <div class="panel" style="margin-top:13px"><h2>یادآوری‌ها و کنترل‌ها</h2><div class="empty">با اتصال اطلاعات واقعی، سررسید چک‌ها، اسناد در انتظار تأیید، موجودی زیر حد سفارش و مغایرت‌های مالی در این بخش نمایش داده می‌شود.</div></div>
</section>
<section class="page" id="page-sales">
 <div class="crumb">حسابداری / فروش / فاکتور فروش</div>
 <div class="heading"><div><h1>فاکتور فروش</h1><p>ثبت و مدیریت فاکتورهای فروش کالا و خدمات</p></div><div class="actions"><button class="btn ghost" onclick="window.print()">چاپ پیش‌نمایش</button><button class="btn" onclick="showPage('dashboard')">بازگشت</button></div></div>
 <div class="panel form-panel">
  <h2>اطلاعات اصلی فاکتور</h2>
  <div class="form-grid">
   <div class="field"><label for="invoiceNo">شماره فاکتور</label><input id="invoiceNo" value="۱۰۰۲" readonly></div>
   <div class="field"><label for="invoiceDate">تاریخ فاکتور</label><input id="invoiceDate" type="date" value="2026-12-17"></div>
   <div class="field"><label for="partySelect">مشتری / طرف‌حساب</label><select id="partySelect"><option value="">ابتدا فضای کسب‌وکار را انتخاب کنید</option></select></div>
   <div class="field"><label for="warehouseSelect">انبار</label><select id="warehouseSelect"><option>انبار اصلی</option><option>انبار شماره ۲</option></select></div>
   <div class="field"><label for="paymentType">نوع تسویه</label><select id="paymentType"><option>نقدی</option><option>نسیه</option><option>نقدی و نسیه</option></select></div>
   <div class="field"><label for="invoiceDescription">شرح فاکتور</label><input id="invoiceDescription" placeholder="توضیحات اختیاری"></div>
  </div>
  <div class="invoice-lines"><h2>ردیف‌های کالا و خدمات</h2>
   <div class="line-tools no-print"><select id="productSelect" class="company" style="min-width:260px"><option value="">انتخاب کالا یا خدمت ثبت‌شده</option></select><button class="btn" type="button" onclick="addSelectedProduct()">افزودن ردیف</button></div>
   <div class="table-wrap"><table><thead><tr><th>کد</th><th>شرح کالا / خدمت</th><th>واحد</th><th>تعداد</th><th>نرخ واحد (ریال)</th><th>تخفیف (ریال)</th><th>مالیات (%)</th><th>مبلغ نهایی (ریال)</th><th class="no-print">عملیات</th></tr></thead><tbody id="invoiceRows"><tr id="emptyInvoice"><td colspan="9" style="text-align:center;color:var(--muted)">برای شروع، کالا یا خدمت را انتخاب و به فاکتور اضافه کنید.</td></tr></tbody></table></div>
   <div class="totals"><div class="total-box"><div class="total-row"><span>جمع اقلام</span><b id="subtotal">۰</b></div><div class="total-row"><span>تخفیف</span><b id="discountTotal">۰</b></div><div class="total-row"><span>مالیات و عوارض</span><b id="taxTotal">۰</b></div><div class="total-row final"><span>مبلغ نهایی</span><b id="grandTotal">۰ ریال</b></div></div></div>
   <div class="form-grid" style="margin-top:14px"><div class="field"><label for="invoiceNote">توضیحات</label><input id="invoiceNote" placeholder="توضیحات درج‌شده در سند"></div></div>
   <div class="actions no-print" style="margin-top:16px"><button class="btn primary" type="button" onclick="saveInvoice()">ثبت پیش‌نویس</button><button class="btn" type="button" onclick="window.print()">چاپ</button><button class="btn ghost" type="button" onclick="showPage('dashboard')">انصراف</button></div>
   <p class="note">شماره و تاریخ در نمونه نمایشی هستند. در نسخه عملیاتی، شماره فاکتور به‌صورت خودکار و ترتیبی از پایگاه داده تخصیص می‌یابد. تاریخ سررسید جزو اطلاعات اصلی فاکتور نیست؛ مهلت و برنامه تسویه در بخش دریافت و پرداخت ثبت خواهد شد.</p>
  </div>
 </div>
</section>
<section class="page" id="page-purchase"><div class="crumb">حسابداری / خرید</div><div class="heading"><div><h1>خرید و فاکتور خرید</h1><p>ثبت خرید کالا و خدمات و برگشت از خرید</p></div></div><div class="panel"><div class="empty">فرم مستقل خرید با اطلاعات تأمین‌کننده، ردیف اقلام، مالیات، تخفیف، انبار و چاپ اختصاصی در حال طراحی است.</div></div></section>
<section class="page" id="page-parties"><div class="crumb">حسابداری / اطلاعات پایه / اشخاص</div><div class="heading"><div><h1>اشخاص و طرف‌حساب‌ها</h1><p>مشتریان، تأمین‌کنندگان و سایر اشخاص</p></div></div><div class="panel"><h2>تعریف شخص جدید</h2><form id="partyForm" class="form-grid"><div class="field"><label>نوع شخص</label><select name="type"><option value="customer">مشتری</option><option value="supplier">تأمین‌کننده</option><option value="both">مشتری و تأمین‌کننده</option></select></div><div class="field"><label>نام شخص / شرکت</label><input name="display_name" required minlength="2"></div><div class="field"><label>شناسه ملی</label><input name="national_id"></div><div class="field"><label>موبایل</label><input name="mobile"></div><div class="field"><label>تلفن</label><input name="phone"></div><div class="field"><label>ایمیل</label><input name="email" type="email"></div><div class="field" style="grid-column:1/-1"><label>نشانی</label><input name="address"></div><div class="actions"><button class="btn primary" type="submit">ثبت شخص</button></div></form><p class="note" id="partyMessage"></p></div><div class="panel" style="margin-top:13px"><h2>فهرست اشخاص</h2><div class="table-wrap"><table><thead><tr><th>کد</th><th>نام</th><th>نوع</th><th>موبایل</th></tr></thead><tbody id="partyRows"><tr><td colspan="4">برای مشاهده، فضای کسب‌وکار را انتخاب کنید.</td></tr></tbody></table></div></div></section>
<section class="page" id="page-items"><div class="crumb">حسابداری / اطلاعات پایه / کالا و خدمات</div><div class="heading"><div><h1>کالا و خدمات</h1><p>تعریف کالا، خدمت، واحدها و قیمت‌های فروش</p></div></div><div class="panel"><h2>تعریف کالا یا خدمت جدید</h2><form id="itemForm" class="form-grid"><div class="field"><label>نوع</label><select name="item_type"><option value="goods">کالا</option><option value="service">خدمت</option></select></div><div class="field"><label>نام کالا / خدمت</label><input name="name" required minlength="2"></div><div class="field"><label>بارکد</label><input name="barcode"></div><div class="field"><label>واحد</label><input name="unit" value="عدد" required></div><div class="field"><label>قیمت فروش پیش‌فرض (ریال)</label><input name="default_sales_price" type="number" min="0" value="0" required></div><div class="field"><label>قیمت خرید پیش‌فرض (ریال)</label><input name="default_purchase_price" type="number" min="0" value="0"></div><div class="field"><label>نرخ مالیات (%)</label><input name="tax_rate" type="number" min="0" max="100" step="0.001" value="0"></div><div class="actions"><button class="btn primary" type="submit">ثبت کالا / خدمت</button></div></form><p class="note" id="itemMessage"></p></div><div class="panel" style="margin-top:13px"><h2>فهرست کالا و خدمات</h2><div class="table-wrap"><table><thead><tr><th>کد</th><th>شرح</th><th>واحد</th><th>قیمت فروش (ریال)</th><th>مالیات</th></tr></thead><tbody id="itemRows"><tr><td colspan="5">برای مشاهده، فضای کسب‌وکار را انتخاب کنید.</td></tr></tbody></table></div></div></section>
<section class="page" id="page-inventory"><div class="crumb">حسابداری / انبار</div><div class="heading"><div><h1>انبار و موجودی</h1><p>رسید، حواله، انتقال، تعدیل و کاردکس کالا</p></div></div><div class="panel"><div class="empty">گردش مقداری و ریالی، موجودی لحظه‌ای و اسناد مستقل انبار در این بخش قرار می‌گیرند.</div></div></section>
<section class="page" id="page-treasury"><div class="crumb">حسابداری / خزانه</div><div class="heading"><div><h1>خزانه، صندوق و بانک</h1><p>دریافت، پرداخت، انتقال و مدیریت چک</p></div></div><div class="panel"><div class="empty">دریافت و پرداخت، تخصیص به فاکتور، صندوق، حساب بانکی، تنخواه و چرخه کامل چک در این بخش قرار می‌گیرد.</div></div></section>
<section class="page" id="page-journals"><div class="crumb">حسابداری / اسناد</div><div class="heading"><div><h1>اسناد حسابداری</h1><p>ثبت سند دستی و مشاهده اسناد سیستمی</p></div></div><div class="panel"><div class="empty">سند روزنامه، شماره‌گذاری خودکار، کنترل تراز، پیوست، گردش تأیید و چاپ سند در این بخش قرار می‌گیرد.</div></div></section>
<section class="page" id="page-accounts"><div class="crumb">حسابداری / کدینگ</div><div class="heading"><div><h1>کدینگ حساب‌ها</h1><p>گروه، کل، معین و تفصیلی</p></div></div><div class="panel"><div class="empty">درخت حساب‌ها، ماهیت حساب، حساب‌های کنترلی و ابعاد تحلیلی در این بخش مدیریت می‌شود.</div></div></section>
<section class="page" id="page-reports"><div class="crumb">حسابداری / گزارش‌ها</div><div class="heading"><div><h1>گزارش‌های مالی و عملیاتی</h1><p>دفاتر، ترازها، گردش حساب و گزارش موجودی</p></div></div><div class="panel"><div class="empty">دفتر روزنامه، کل و معین، تراز آزمایشی، صورت‌های مالی، گردش اشخاص و کاردکس انبار با فیلتر و خروجی مستقل ارائه می‌شوند.</div></div></section>
<section class="page" id="page-settings"><div class="crumb">حسابداری / تنظیمات</div><div class="heading"><div><h1>تنظیمات حسابداری</h1><p>اطلاعات شرکت، دوره مالی، کاربران و الگوهای شماره‌گذاری</p></div></div><div class="panel"><div class="empty">اطلاعات کسب‌وکار، دوره مالی، ارز، واحدها، سطح دسترسی، چاپ و تنظیمات اسناد در این بخش قرار می‌گیرد.</div></div></section>
</main></div>
<script>
const API='/api/v1', TOKEN_KEY='kargozar_access_token';
let activeBusinessId=localStorage.getItem('kargozar_active_business_id')||'';
let invoiceLines=[], productCatalog={};
async function api(path,options={}) {
 const token=localStorage.getItem(TOKEN_KEY);
 if(!token) throw new Error('نشست شما فعال نیست؛ دوباره وارد حساب کاربری شوید.');
 const headers={'Accept':'application/json','Content-Type':'application/json','Authorization':'Bearer '+token,...(options.headers||{})};
 if(activeBusinessId) headers['X-Business-Id']=activeBusinessId;
 const response=await fetch(API+path,{...options,headers});
 const data=await response.json().catch(()=>({}));
 if(!response.ok){const error=new Error(data?.error?.message||data?.message||'ارتباط با سرور برقرار نشد.');error.status=response.status;throw error;}
 return data;
}
function showPage(name){document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));document.querySelectorAll('#mainNav button').forEach(b=>b.classList.toggle('active',b.dataset.page===name));const page=document.getElementById('page-'+name);if(page)page.classList.add('active');window.scrollTo({top:0,behavior:'smooth'});}
document.querySelectorAll('#mainNav button').forEach(b=>b.addEventListener('click',()=>showPage(b.dataset.page)));
function fmt(n){return Math.round(Number(n)||0).toLocaleString('fa-IR')}
function esc(s){return String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));}
function statusMessage(id,msg,isError=false){const el=document.getElementById(id);if(el){el.textContent=msg;el.style.color=isError?'#ff9da5':'var(--muted)';}}
async function boot(){
 const token=localStorage.getItem(TOKEN_KEY);
 if(!token){location.replace('/accounting/login');return;}
 try{
  await api('/me');
  const result=await api('/businesses');
  const businesses=result.data||[];
  const select=document.getElementById('businessSelect');
  select.innerHTML='';
  if(!businesses.length){select.innerHTML='<option value="">ابتدا فضای کسب‌وکار بسازید</option>';return;}
  const selected=businesses.find(b=>String(b.id)===String(activeBusinessId))||businesses[0];
  businesses.forEach(b=>{const o=document.createElement('option');o.value=b.id;o.textContent=b.display_name;select.appendChild(o);});
  select.value=String(selected.id);activeBusinessId=String(selected.id);localStorage.setItem('kargozar_active_business_id',activeBusinessId);
  await loadMasterData();
 }catch(e){if(e.status===401){localStorage.removeItem(TOKEN_KEY);location.replace('/accounting/login');return;}statusMessage('partyMessage','خطا در دریافت اطلاعات حسابداری: '+e.message,true);}
}
document.getElementById('businessSelect').addEventListener('change',async e=>{activeBusinessId=e.target.value;localStorage.setItem('kargozar_active_business_id',activeBusinessId);await loadMasterData();});
async function loadMasterData(){
 if(!activeBusinessId)return;
 try{
  const [items,parties]=await Promise.all([api('/accounting-v2/items'),api('/accounting-v2/parties')]);
  productCatalog={};
  const itemSelect=document.getElementById('productSelect');
  itemSelect.innerHTML='<option value="">انتخاب کالا یا خدمت ثبت‌شده</option>';
  (items.data||[]).forEach(item=>{productCatalog[String(item.id)]=item;const o=document.createElement('option');o.value=item.id;o.textContent=item.code+' — '+item.name+' ('+fmt(item.default_sales_price)+' ریال)';itemSelect.appendChild(o);});
  const partySelect=document.getElementById('partySelect');
  partySelect.innerHTML='<option value="">انتخاب طرف‌حساب</option>';
  (parties.data||[]).forEach(p=>{const o=document.createElement('option');o.value=p.id;o.textContent=p.code+' — '+p.display_name;partySelect.appendChild(o);});
  document.getElementById('partyRows').innerHTML=(parties.data||[]).map(p=>'<tr><td>'+esc(p.code)+'</td><td>'+esc(p.display_name)+'</td><td>'+esc(p.type)+'</td><td>'+esc(p.mobile||'—')+'</td></tr>').join('')||'<tr><td colspan="4">هنوز شخصی ثبت نشده است.</td></tr>';
  document.getElementById('itemRows').innerHTML=(items.data||[]).map(i=>'<tr><td>'+esc(i.code)+'</td><td>'+esc(i.name)+'</td><td>'+esc(i.unit)+'</td><td>'+fmt(i.default_sales_price)+'</td><td>'+fmt(i.tax_rate)+'٪</td></tr>').join('')||'<tr><td colspan="5">هنوز کالا یا خدمتی ثبت نشده است.</td></tr>';
  await loadSalesInvoices();
 }catch(e){statusMessage('itemMessage',e.message,true);}
}
async function loadSalesInvoices(){
 const result=await api('/accounting-v2/sales-invoices?per_page=10');
 const rows=result.data||[];
 const target=document.getElementById('dashboardInvoiceRows');
 target.innerHTML=rows.map(inv=>'<tr><td>'+esc(inv.document_number)+'</td><td>'+esc(String(inv.invoice_date||'').slice(0,10))+'</td><td>'+esc(inv.party?.display_name||'—')+'</td><td>'+fmt(inv.grand_total)+'</td><td><span class="pill">'+(inv.status==='posted'?'قطعی':(inv.status==='void'?'ابطال':'پیش‌نویس'))+'</span></td></tr>').join('')||'<tr><td colspan="5" style="text-align:center;color:var(--muted)">هنوز فاکتور فروشی ثبت نشده است.</td></tr>';
}
function addSelectedProduct(){const id=document.getElementById('productSelect').value;if(!id)return;const p=productCatalog[String(id)];if(!p)return;invoiceLines.push({id:p.id,code:p.code,name:p.name,unit:p.unit,price:Number(p.default_sales_price),tax_rate:Number(p.tax_rate),discount_amount:0,qty:1});document.getElementById('productSelect').value='';renderLines();}
function numericInput(value,label,min,step,onChange,width){
 const input=document.createElement('input');input.type='number';input.min=String(min);input.step=String(step);input.value=String(value);input.setAttribute('aria-label',label);input.style.cssText='width:'+width+'px;background:#111429;color:white;border:1px solid var(--line);padding:6px;border-radius:6px';input.addEventListener('change',()=>onChange(Math.max(min,Number(input.value)||0)));return input;
}
function renderLines(){
 const body=document.getElementById('invoiceRows');body.replaceChildren();
 if(!invoiceLines.length){const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=9;td.textContent='برای شروع، کالا یا خدمت را انتخاب و به فاکتور اضافه کنید.';td.style.textAlign='center';td.style.color='var(--muted)';tr.appendChild(td);body.appendChild(tr);recalc();return;}
 invoiceLines.forEach((line,i)=>{
  const tr=document.createElement('tr');
  [line.code,line.name,line.unit].forEach(value=>{const td=document.createElement('td');td.textContent=value;tr.appendChild(td);});
  const addInputCell=(value,label,min,step,handler,width)=>{const td=document.createElement('td');td.appendChild(numericInput(value,label,min,step,handler,width));tr.appendChild(td);};
  addInputCell(line.qty,'تعداد',0.001,0.001,v=>{invoiceLines[i].qty=v;renderLines();},76);
  addInputCell(line.price,'نرخ واحد',0,1,v=>{invoiceLines[i].price=v;renderLines();},125);
  addInputCell(line.discount_amount,'تخفیف ردیف',0,1,v=>{invoiceLines[i].discount_amount=v;renderLines();},110);
  addInputCell(line.tax_rate,'نرخ مالیات',0,0.001,v=>{invoiceLines[i].tax_rate=Math.min(100,v);renderLines();},80);
  const gross=line.qty*line.price, tax=Math.round(Math.max(0,gross-line.discount_amount)*line.tax_rate/100);
  const amount=document.createElement('td');amount.textContent=fmt(gross-line.discount_amount+tax);tr.appendChild(amount);
  const action=document.createElement('td');action.className='no-print';const remove=document.createElement('button');remove.className='btn';remove.type='button';remove.textContent='حذف';remove.addEventListener('click',()=>{invoiceLines.splice(i,1);renderLines();});action.appendChild(remove);tr.appendChild(action);
  body.appendChild(tr);
 });
 recalc();
}
function recalc(){const sub=invoiceLines.reduce((s,l)=>s+l.qty*l.price,0);const discount=invoiceLines.reduce((s,l)=>s+l.discount_amount,0);const tax=invoiceLines.reduce((s,l)=>s+Math.round(Math.max(0,l.qty*l.price-l.discount_amount)*l.tax_rate/100),0);document.getElementById('subtotal').textContent=fmt(sub);document.getElementById('discountTotal').textContent=fmt(discount);document.getElementById('taxTotal').textContent=fmt(tax);document.getElementById('grandTotal').textContent=fmt(sub-discount+tax)+' ریال';}
async function saveInvoice(){
 if(!activeBusinessId){alert('ابتدا فضای کسب‌وکار را انتخاب کنید.');return;}
 if(!document.getElementById('partySelect').value){alert('طرف‌حساب را انتخاب کنید.');return;}
 if(!invoiceLines.length){alert('حداقل یک ردیف کالا یا خدمت اضافه کنید.');return;}
 const date=document.getElementById('invoiceDate').value;if(!date){alert('تاریخ فاکتور را وارد کنید.');return;}
 const btn=document.getElementById('saveInvoiceBtn');btn.disabled=true;
 try{
  const settlementText=document.getElementById('paymentType').selectedOptions[0].textContent;
  const settlementType=settlementText==='نسیه'?'credit':(settlementText==='نقدی و نسیه'?'mixed':'cash');
  const payload={party_id:Number(document.getElementById('partySelect').value),invoice_date:date,settlement_type:settlementType,warehouse_code:document.getElementById('warehouseSelect').value,description:document.getElementById('invoiceDescription').value,lines:invoiceLines.map(l=>({item_id:l.id,quantity:l.qty,unit_price:l.price,discount_amount:l.discount_amount,tax_rate:l.tax_rate}))};
  const result=await api('/accounting-v2/sales-invoices',{method:'POST',body:JSON.stringify(payload)});
  alert('پیش‌نویس فاکتور '+result.data.document_number+' ثبت شد.');
  invoiceLines=[];renderLines();showPage('dashboard');
 }catch(e){alert('ثبت فاکتور انجام نشد: '+e.message);}finally{btn.disabled=false;}
}
document.getElementById('partyForm').addEventListener('submit',async e=>{e.preventDefault();const f=e.currentTarget;const data=Object.fromEntries(new FormData(f).entries());try{await api('/accounting-v2/parties',{method:'POST',body:JSON.stringify(data)});f.reset();statusMessage('partyMessage','شخص با موفقیت ثبت شد.');await loadMasterData();}catch(err){statusMessage('partyMessage',err.message,true);}});
document.getElementById('itemForm').addEventListener('submit',async e=>{e.preventDefault();const f=e.currentTarget;const data=Object.fromEntries(new FormData(f).entries());['default_sales_price','default_purchase_price','tax_rate'].forEach(k=>data[k]=Number(data[k]||0));try{await api('/accounting-v2/items',{method:'POST',body:JSON.stringify(data)});f.reset();statusMessage('itemMessage','کالا یا خدمت با موفقیت ثبت شد.');await loadMasterData();}catch(err){statusMessage('itemMessage',err.message,true);}});
boot();
</script>
</body></html>