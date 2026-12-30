'use strict';
const fs=require('node:fs');
const source=fs.readFileSync('accounting-preview/engine.js','utf8');
const html=fs.readFileSync('accounting-preview/index.html','utf8');
const appIcon=fs.readFileSync('accounting-preview/icon.svg','utf8');
const brandLogo=fs.readFileSync('accounting-preview/icons/kargozar-logo.svg','utf8');
const manifest=fs.readFileSync('accounting-preview/manifest.webmanifest','utf8');
const androidPubspec=fs.readFileSync('accounting-android/pubspec.yaml','utf8');
const assetPrep=fs.readFileSync('accounting-android/tool/prepare_assets.py','utf8');
const configureAndroid=fs.readFileSync('accounting-android/tool/configure_android.py','utf8');
const androidMain=fs.readFileSync('accounting-android/lib/main.dart','utf8');
const androidBuildWorkflow=fs.readFileSync('.github/workflows/accounting-android-build.yml','utf8');
const validationWorkflow=fs.readFileSync('.github/workflows/accounting-validation-only.yml','utf8');
const start=source.indexOf('const post=doc=>');
const end=source.indexOf('\nconst createOpeningEntry=',start);
if(start<0||end<0)throw new Error('Could not locate accounting posting engine');
const postSource=source.slice(start,end+1);
const normalizerSource=source.slice(source.indexOf('const normalizeWarehouseName='),source.indexOf('\nconst ensureWarehouseStock='));
const normalizeFor=db=>new Function('db',normalizerSource+';return normalizeWarehouseName;')(db);
const isServiceGood=good=>['service','services','خدمات','خدمت'].includes(String(good?.type||'').trim().toLowerCase());
const valuationSource=source.slice(source.indexOf('const ensureWarehouseValuation='),source.indexOf('\nconst normalizeWarehouseName='));
const valuationFor=db=>new Function('db','normalizeWarehouseName','isServiceGood',valuationSource+';return ensureWarehouseValuation;')(db,normalizeFor(db),isServiceGood);
let serial=0;
const makeDb=()=>({goods:[{id:'g1',name:'کالای آزمایشی',buy:100,sell:150}],stock:{},docs:[],journal:[],cashAccounts:[{id:'cash1',name:'صندوق آزمون'}],counters:{}});
const db=makeDb();
const next=prefix=>prefix+'-'+(++serial);
const post=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(db,next,()=>null,normalizeFor(db),valuationFor(db),isServiceGood);
const assert=(condition,message)=>{if(!condition)throw new Error(message)};
assert(/dependencies:[\s\S]*?\n  pdf:\s*\^3\.11\.3/.test(androidPubspec),'The PDF library used by the native Android print bridge must be a declared direct dependency');
assert(html.includes('<script src="./engine.js"></script>'),'The local accounting HTML must load the engine exactly once from the loopback asset server');

assert(html.includes("@font-face{font-family:KargozarIranianSans;src:url('./fonts/IranianSansWeb-Regular.woff')")&&html.includes("@font-face{font-family:KargozarIranianSans;src:url('./fonts/IranianSansWeb-Bold.woff')")&&assetPrep.includes('"fonts/IranianSansWeb-Regular.woff"')&&assetPrep.includes('"fonts/IranianSansWeb-Bold.woff"')&&androidMain.includes("'fonts/IranianSansWeb-Regular.woff': 'font/woff'")&&androidMain.includes("'fonts/IranianSansWeb-Bold.woff': 'font/woff'")&&androidPubspec.includes('    - assets/accounting/'),'IRANSans regular and bold font files must be bundled and served locally by the Android app, without runtime network dependencies');
assert(html.includes('Unified IRANSans mobile-app typography system')&&html.includes('--font-body:14px')&&html.includes('--font-control:14px')&&html.includes('font-size:15px!important;min-height:44px!important')&&html.includes('font-size:14px!important;min-height:44px!important')&&html.includes('#sectionPage .record .field b{font-size:13px!important'),'Mobile accounting typography must use readable 14px body text, 15px form controls, 14px buttons, 44px touch targets and 13px record values');

assert(html.includes('<img class="brand-logo" src="./icons/kargozar-logo.png" alt="لوگوی حسابداری کارگزار">')&&assetPrep.includes('LOGO_URL = "https://kargozarr.ir/wp-content/uploads/2026/12/file_0000000054e49210b51d9eef8aa71eeb.png"')&&assetPrep.includes('icons/kargozar-logo.png')&&assetPrep.includes('shutil.copy2(transparent_logo_path, master)'),'The accounting UI and Android package must use the new official WordPress Kargozar logo, not the old SVG wordmark');
assert(appIcon.includes('viewBox="0 0 512 512"')&&appIcon.includes('#ffffff')&&appIcon.includes('#e30613')&&appIcon.includes('#4b0082'),'The PWA icon must use the official Kargozar brand mark');
const manifestData=JSON.parse(manifest);
assert(manifestData.icons.length===1&&manifestData.icons[0].src==='./icon.svg','The PWA manifest must point to the official SVG icon instead of the old placeholder PNGs');
assert(androidPubspec.includes('image_path: assets/accounting/icons/app-icon-master-1024.png')&&androidPubspec.includes('adaptive_icon_foreground: assets/accounting/icons/android-adaptive-foreground.png')&&androidPubspec.includes('adaptive_icon_monochrome: assets/accounting/icons/android-adaptive-monochrome.png'),'Android launcher icons must use the official master, adaptive foreground and monochrome assets');
assert(assetPrep.includes('ImageDraw.floodfill(marked, point, marker, thresh=36)')&&assetPrep.includes('transparent_logo.save(logo_source')&&assetPrep.includes('shutil.copy2(transparent_logo_path, foreground)')&&assetPrep.includes('Image.new("RGBA", rgba.size, (255, 255, 255, 0))')&&assetPrep.includes('monochrome.putalpha(alpha)')&&assetPrep.includes('android-adaptive-monochrome.png'),'The in-app logo and all Android launcher variants must use the generated transparent official Kargozar artwork');
assert(androidMain.includes("'icons/kargozar-logo.png': 'image/png'")&&!androidMain.includes("'icons/icon-192.png'")&&!androidMain.includes("'icons/icon-512.png'"),'The Android WebView server must expose the new official PNG wordmark and must not reference removed placeholder PNGs');
assert(androidMain.includes('Color(0xFFE30613)')&&!androidMain.includes('Color(0xFFE36A24)'),'The native Android theme must use the official Kargozar red accent');
assert(androidBuildWorkflow.includes('workflow_dispatch:')&&!/\n  (push|pull_request):/.test(androidBuildWorkflow),'APK generation must remain manual-only until the full defect list is verified');
assert(validationWorkflow.includes('flutter test')&&validationWorkflow.includes('dart run flutter_launcher_icons')&&!validationWorkflow.includes('flutter build apk'),'Validation may prepare icons and run tests but must never produce an intermediate APK');
assert(validationWorkflow.includes('--org=ir.kargozar')&&configureAndroid.includes('ir" / "kargozar" / "kargozar_accounting"'),'Generated Android package namespace must match the native MainActivity and notification listener package');
assert(configureAndroid.includes('gradle = "import java.util.Properties\\n\\n" + gradle')&&configureAndroid.indexOf('gradle = "import java.util.Properties')<configureAndroid.indexOf('gradle = gradle.replace('),'Release signing imports must precede Kotlin Gradle declarations');
assert(configureAndroid.includes('val fingerprint = "${sbn.packageName}|${sbn.postTime}|$combined"'),'Bank notification deduplication fingerprint must interpolate package, timestamp and transaction text');
assert(configureAndroid.includes('.put("id", "notification-${sbn.postTime}")'),'Bank notification IDs must interpolate the actual notification timestamp');
assert(!configureAndroid.includes('compilerOptions {')&&!configureAndroid.includes('JvmTarget.JVM_'),'Do not inject an unsupported compilerOptions DSL into the Flutter-generated Android app module');

assert(!source.includes('businessProfileBtn')&&!source.includes('dashboardSettingsBtn'),'Removed dashboard business/settings shortcuts must not retain stale event handlers');
assert(source.includes("root.querySelector('#savesimple').onclick=async()=>")&&source.includes("const snapshot=JSON.parse(JSON.stringify(db));")&&source.includes("const ok=await save();if(!ok){db=JSON.parse(JSON.stringify(snapshot));err.textContent='ذخیره سند ناموفق بود؛ تغییرات محلی بازگردانده شد.'"),'Receipt, payment, income and expense posting must await persistence and restore the complete in-memory snapshot on save failure');
assert(!html.includes('اطلاعات کسب‌وکار ثبت نشده')&&!html.includes('برای ثبت یا ویرایش مشخصات')&&!source.includes('محل کسب‌وکار شما'),'Dashboard must not briefly or persistently show placeholder business text');
assert(source.includes("db=JSON.parse(JSON.stringify(snapshot));if(status)status.textContent=ok?'حذف موارد انتخاب‌شده انجام شد.'")&&source.includes("db=JSON.parse(JSON.stringify(snapshot));status.textContent=ok?'اشخاص انتخاب‌شده حذف شدند.'"),'Failed record and party deletions must restore the previous database snapshot');
assert(source.includes("a=db.cashAccounts.find(x=>x.id===id)")&&source.includes("ذخیره تغییرات ناموفق بود؛ اطلاعات قبلی بازیابی شد."),'Failed bank-account edits must restore the prior account state');
assert(source.includes("people:'#aeb4bd',goods:'#aeb4bd',inventory:'#aeb4bd',cash:'#aeb4bd'")&&html.includes('--section-accent:#aeb4bd'),'All operation modules must use the same silver accent instead of per-module colors');
assert(html.includes('#workbench .person-form-head')&&html.includes('#workbench .good-form-head')&&html.includes('#workbench .wt th{background:#292d35'),'Person, goods, picker and operational table surfaces must remain dark while the print sheet remains white');
assert(html.includes('.tile h3{font-size:14px!important}')&&html.includes('.metric small{font-size:11px!important}')&&html.includes('#mainGrid .tile{border-color:#626873!important;background:linear-gradient(115deg,#17191f 0%,#292d35 38%,#555d68 72%,#aeb4bd 100%)!important')&&html.includes('#mainGrid .tile h3{display:block;width:100%;padding:0;border-radius:0;background:transparent!important'),'All ten dashboard cards must carry the full-surface black-to-silver gradient while titles remain transparent and readable');
assert(html.includes('.people-filter-grid label')&&html.includes('font-size:11px!important')&&html.includes('#workbench .good-upload{font-size:12px!important}')&&html.includes('#sectionPage .field b{font-size:12px!important}'),'Dashboard filters, detail fields and upload controls must use the enlarged typography scale');
assert(html.includes('#workbench #qtyarea{grid-template-columns:repeat(2,minmax(0,1fr))!important}')&&html.includes('#workbench #qtyarea .wf:last-child{grid-column:1/-1}'),'Invoice price tier controls must remain usable on narrow mobile screens');
assert(html.includes('#sectionPage .record{min-height:62px!important;height:auto!important;overflow:visible!important')&&html.includes('grid-template-columns:20px repeat(4,minmax(0,1fr))!important')&&html.includes('.record .field:nth-of-type(n+5){display:none!important}'),'Mobile record lists must show four main fields without fixed-height clipping');
assert(source.includes("id=\"priceLevel\"")&&source.includes("price:priceInfo.price,basePrice:priceInfo.basePrice,configuredDiscount:priceInfo.configuredDiscount,priceTier:priceInfo.priceTier"),'Purchase and sales invoices must persist the selected price tier and configured unit discount');
const priceResolverStart=source.indexOf('const resolveInvoicePrice='),priceResolverEnd=source.indexOf('\nconst pick=',priceResolverStart);
if(priceResolverStart<0||priceResolverEnd<0)throw new Error('Could not locate invoice price resolver');
const resolveInvoicePrice=new Function(source.slice(priceResolverStart,priceResolverEnd)+';return resolveInvoicePrice;')();
const priceTestGood={buy:100,buy2:150,buyDiscount:10,sell:200,sell2:250,sellDiscount:25};
assert(resolveInvoicePrice(priceTestGood,'purchase','1').price===100&&resolveInvoicePrice(priceTestGood,'purchase','2').price===150,'Purchase invoice must use selected purchase price 1 or 2');
assert(resolveInvoicePrice(priceTestGood,'sales','1').price===200&&resolveInvoicePrice(priceTestGood,'sales','2').price===250,'Sales invoice must use selected sales price 1 or 2');
assert(resolveInvoicePrice(priceTestGood,'purchase','1-discount').price===90&&resolveInvoicePrice(priceTestGood,'purchase','2-discount').price===140,'Purchase invoice must apply the selected fixed per-unit discount');
assert(resolveInvoicePrice(priceTestGood,'sales','1-discount').price===175&&resolveInvoicePrice(priceTestGood,'sales','2-discount').price===225,'Sales invoice must apply the selected fixed per-unit discount');
assert(resolveInvoicePrice({...priceTestGood,buy2:0},'purchase','2').price===100,'Missing price tier 2 must safely fall back to price tier 1');
assert(source.includes("money(x.configuredDiscount)")&&source.includes("x.priceTierLabel||('قیمت '+fa(x.priceTier||1))"),'Invoice print layouts must expose configured per-unit discounts and the selected price tier');
const invoiceTableStart=source.indexOf('const invoicePrintTable='),invoiceTableEnd=source.indexOf('\nconst businessPrintMarkup=',invoiceTableStart),invoiceTableSource=source.slice(invoiceTableStart,invoiceTableEnd);
assert(invoiceTableSource.includes("['واحد'")&&invoiceTableSource.indexOf("['واحد'")<invoiceTableSource.indexOf("['مقدار / تعداد'")&&invoiceTableSource.includes("['مقدار / تعداد'")&&invoiceTableSource.includes("['مبلغ واحد (ریال)'")&&invoiceTableSource.includes("['مبلغ قبل از تخفیف (ریال)'")&&invoiceTableSource.includes("['مبلغ تخفیف (ریال)'")&&invoiceTableSource.includes("['مبلغ پس از تخفیف (ریال)'")&&invoiceTableSource.includes("['نرخ مالیات بر ارزش افزوده'")&&invoiceTableSource.includes("['مبلغ مالیات و عوارض (ریال)'")&&invoiceTableSource.includes("['سایر مالیات، عوارض و وجوه قانونی (ریال)'")&&invoiceTableSource.includes("['مبلغ نهایی قلم (ریال)'"),'Invoice print must preserve all thirteen detailed Parmis-style tax columns, including unit, quantity, gross, discount, tax rate, tax amount, other levies and final amount');
assert(source.includes("unit:picked.unit||'عدد'")&&source.includes("unit:selected.unit||good.unit||'عدد'")&&source.includes("fa(x.qty)+' '+esc(x.unit||'عدد')"),'Item units must persist from the goods card through invoice, return and thermal print');
assert(source.includes('startupMigrationSave=Promise.resolve().then(()=>save())')&&source.includes('const startupMigrationSaveResult=await startupMigrationSave')&&source.includes('window.__kargozarStartupMigrationSaveSucceeded=startupMigrationSaveResult!==false')&&source.includes('window.__kargozarAccountingReady=true;'),'Startup inventory migrations must persist only after activity controls initialize and before the app reports ready');
assert(source.includes('ثبت در اسناد دریافتنی')&&source.includes('اسناد دریافتنی')&&source.includes("description=description||('دریافت وجه")&&source.includes('description.split(partyName).join(\'\')'),'Party statement narration must use accounting terms, describe the received cheque, and exclude the account holder name from transaction descriptions');
assert(source.includes('const colWidths=[8,8,13,29,11,11,12,8]')&&source.includes('شرح عملیات / مستند')&&source.includes('وضعیت / نحوه تسویه'),'Detailed party statement must use the eight-column ledger with readable date, narration, amount and settlement fields');
assert(source.includes('invoice-conditions')&&source.includes('invoice-signatures')&&source.includes('شماره سریال صورتحساب'),'Parmis-aligned invoice must print serial/date, sale conditions and buyer/seller signature areas');
assert(html.includes('.person-statement-table{font-size:10pt')&&html.includes('font-size:9.5pt!important')&&html.includes('font-size:13.5pt!important')&&html.includes('td.balance-cell small')&&!html.includes('.person-statement-table{font-size:7px!important}'),'Party statement print typography must remain legible at A4 landscape print scale');
assert(html.includes('.invoice-items td.numeric{white-space:nowrap;direction:ltr;unicode-bidi:plaintext')&&html.includes('.invoice-items.paper-a5 th,.invoice-items.paper-a5 td{font-size:9px!important'),'Invoice print numeric fields must not wrap and A5 typography must be compact');
const widthsStart=source.indexOf('const invoicePrintColumnWidths='),widthsEnd=source.indexOf('\nconst pick=',widthsStart);
if(widthsStart<0||widthsEnd<0)throw new Error('Could not locate adaptive invoice column sizing helper');
const invoicePrintColumnWidths=new Function('fa',source.slice(widthsStart,widthsEnd)+';return invoicePrintColumnWidths;')(value=>String(value));
const wideInvoiceItems=[{code:'12345678901',taxId:'1234567890123',barcode:'123456789012345',name:'شرح بسیار طولانی کالای آزمایشی برای بررسی عرض ستون',unit:'بسته‌بندی',qty:999,price:999999999,discountValue:999999999,taxAmount:999999999,otherTax:999999999}];
for(const paper of ['A4-Landscape','A5-Landscape']){
 const widths=invoicePrintColumnWidths(wideInvoiceItems,paper,{discountMode:'line-amount'});
 assert(widths.length===13&&Math.abs(widths.reduce((sum,value)=>sum+value,0)-100)<0.2&&widths[2]>=18,'Parmis-aligned '+paper+' thirteen-column invoice must total 100 percent and retain readable item descriptions');
}
const shortDescriptionWidths=invoicePrintColumnWidths([{...wideInvoiceItems[0],name:'کالا'}],'A4-Landscape');
const longDescriptionWidths=invoicePrintColumnWidths(wideInvoiceItems,'A4-Landscape');
assert(longDescriptionWidths[2]>shortDescriptionWidths[2],'Long item descriptions must receive additional print width when available');
const shortDiscountWidths=invoicePrintColumnWidths([{...wideInvoiceItems[0],discountValue:1}],'A5-Landscape');
const largeDiscountWidths=invoicePrintColumnWidths(wideInvoiceItems,'A5-Landscape');
assert(largeDiscountWidths[7]>shortDiscountWidths[7],'Large line discounts must receive additional A5 print width');
assert(source.includes("root.querySelector('#savereturn').onclick=async()=>")&&source.includes("ذخیره برگشت فاکتور ناموفق بود؛ سند و گردش موجودی ثبت نشد.")&&source.includes("const ok=await save();if(!ok)throw Error"),'Invoice returns must wait for durable persistence and roll back failed saves');
assert(source.includes("const before=JSON.stringify(db);try{createFinancialPeriod")&&source.includes("const before=JSON.stringify(db);try{createOpeningEntry")&&source.includes("catch(error=>{db=JSON.parse(before)"),'Financial period creation, closure and opening entries must restore their state on failed persistence');
assert(source.includes("let settingsRollbackSnapshot=null")&&source.includes("restoreSettingsInPlace(db.appSettings,snapshot.appSettings||{})")&&source.includes("settingsRollbackSnapshot=JSON.stringify(db);"),'All settings changes must roll back without invalidating the active form references');
assert(source.includes("Object.assign(doc,previous);root.querySelector('#werr').textContent=error.message||'ذخیره عملیات چک ناموفق بود؛ تغییرات به حالت قبل برگشت.'"),'Failed check settlement persistence must restore the check and its journal event');
const restoreStart=source.indexOf('const restoreSettingsInPlace='),restoreEnd=source.indexOf('\nconst settingsSave=',restoreStart);
if(restoreStart<0||restoreEnd<0)throw new Error('Could not locate settings rollback helper');
const restoreSettingsInPlace=new Function(source.slice(restoreStart,restoreEnd)+';return restoreSettingsInPlace;')();
const settingsTarget={print:{name:'مقدار موقت',layout:{paper:'A5',enabled:false},tags:['temporary']}},printRef=settingsTarget.print,layoutRef=settingsTarget.print.layout;
restoreSettingsInPlace(settingsTarget,{print:{name:'مقدار قبلی',layout:{paper:'A4',enabled:true},tags:['saved']}});
assert(settingsTarget.print===printRef&&settingsTarget.print.layout===layoutRef&&settingsTarget.print.name==='مقدار قبلی'&&settingsTarget.print.layout.paper==='A4'&&settingsTarget.print.layout.enabled===true&&settingsTarget.print.tags[0]==='saved','Settings rollback must restore nested values in place so open forms keep valid references');
assert(source.includes("priceTierLabel:line.priceTiers.length===1?'قیمت '+fa(line.priceTiers[0]):'ترکیبی از قیمت‌ها'")&&source.includes('priceTierLabel:selected.priceTierLabel'),'Returns must preserve the weighted original price and discount metadata');
assert(source.includes("const normalizeServiceStock=()=>")&&source.includes("if(good&&!isServiceGood(good))add(warehouse,doc.goodId"),'Legacy service inventory movements and carrying values must be removed from stock ledgers');
assert(source.includes("},g=>!isServiceGood(g))"),'Service items must not be selectable in inventory adjustment receipts');
const serviceStockStart=source.indexOf('const normalizeServiceStock='),serviceStockEnd=source.indexOf('\nconst ensureWarehouseStock=',serviceStockStart);
if(serviceStockStart<0||serviceStockEnd<0)throw new Error('Could not locate service stock normalizer');
const serviceStockDb={goods:[{id:'service-1',type:'service'},{id:'goods-1',type:'کالا'}],stock:{'service-1':4,'goods-1':7},stockByWarehouse:{'انبار ۱':{'service-1':4,'goods-1':7}},stockValueByWarehouse:{'انبار ۱':{'service-1':900,'goods-1':1400}}};
const normalizeServiceStock=new Function('db','isServiceGood',source.slice(serviceStockStart,serviceStockEnd)+';return normalizeServiceStock;')(serviceStockDb,isServiceGood);
assert(normalizeServiceStock()===true&&serviceStockDb.stock['service-1']===0&&!('service-1' in serviceStockDb.stockByWarehouse['انبار ۱'])&&!('service-1' in serviceStockDb.stockValueByWarehouse['انبار ۱'])&&serviceStockDb.stock['goods-1']===7,'Service stock migration must clear only service quantity and value while preserving goods');
assert(normalizeServiceStock()===false,'Service stock normalization must be idempotent');
const inventoryReportStart=source.indexOf('const buildInventoryReportRows='),inventoryReportEnd=source.indexOf('\nconst reportSourceRows=',inventoryReportStart);
if(inventoryReportStart<0||inventoryReportEnd<0)throw new Error('Could not locate warehouse inventory report builder');
const buildInventoryReportRows=new Function(source.slice(inventoryReportStart,inventoryReportEnd)+';return buildInventoryReportRows;')();
const inventoryReportDb={goods:[{id:'g1',name:'کالای یک',buy:100,warehouse:'انبار الف'},{id:'g2',name:'کالای دو',buy:50,warehouse:'انبار الف'},{id:'s1',name:'خدمت',type:'service',warehouse:'انبار الف'}],warehouses:[{name:'انبار الف'},{name:'انبار ب'}],stock:{g1:9,g2:3},stockByWarehouse:{'انبار الف':{g1:2,g2:0},'انبار ب':{g1:4,g2:3}},stockValueByWarehouse:{'انبار الف':{g1:240,g2:0},'انبار ب':{g1:520,g2:180}},docs:[]};
const inventoryRows=buildInventoryReportRows(inventoryReportDb,isServiceGood);
assert(inventoryRows.length===4&&inventoryRows.every(row=>row.good!=='خدمت'),'Inventory report must exclude service items and include each stocked good/warehouse pair');
assert(inventoryRows.find(row=>row.good==='کالای یک'&&row.warehouse==='انبار الف').amount===240&&inventoryRows.find(row=>row.good==='کالای یک'&&row.warehouse==='انبار ب').amount===520,'Inventory report must use each warehouse weighted valuation rather than aggregate quantity times current buy price');
assert(inventoryRows.find(row=>row.good==='کالای دو'&&row.warehouse==='انبار ب').status==='موجود','Inventory report must determine stock status independently for each warehouse');
assert(source.includes("copyLabels=['نسخه طرف معامله','نسخه بایگانی فروشگاه']")&&source.includes("copyCount=action==='print'?(Number.isInteger(copies)&&copies>0?copies:2):1"),'Every print action must produce two separately labeled copies by default');
assert(source.includes("label.textContent=copyLabels[copyIndex]")&&source.includes("if(action==='print')"),'Printed copies must be labeled and shared exports must remain single-copy');
assert(source.includes("['نسخه خریدار','نسخه بایگانی فروشنده']")&&source.includes("['نسخه فروشنده','نسخه بایگانی خریدار']"),'Sales and purchase invoices must label buyer and seller copies correctly');
assert(source.includes("copies:1,copyLabels:['چاپ آزمایشی']"),'Printer self-test must remain a single test sheet');
assert(source.includes('const splitTable=table=>')&&source.includes('head.cloneNode(true)')&&source.includes('صفحه \'+(index+1)+\' از \'+pages.length')&&source.includes('contentLimit=pageHeight?Math.floor(pageHeight-12):Infinity'),'A4/A5 PDF output must paginate document blocks, repeat table headers and label pages');
assert(source.includes("const colgroup=table.querySelector(':scope > colgroup');if(colgroup)copy.appendChild(colgroup.cloneNode(true));"),'Paginated invoice tables must retain semantic column widths on every page');
assert(source.includes('const requestNativePdf=')&&source.includes("type:'renderHtmlPdf'")&&source.includes('const printCss=')&&source.includes("htmlPages.join('')")&&!source.includes('/Subtype /Image')&&!source.includes('jpeg:new Uint8Array'),'PDF export must retain real selectable text and must not rasterize pages into JPEG images');
assert(androidMain.includes('Printing.convertHtml')&&androidMain.includes('window.__kargozarPdfResponse')&&androidMain.includes('accountingPrintFormat')&&androidMain.includes('ignore: deprecated_member_use'),'Android bridge must retain the parity-tested HTML renderer with a documented, narrowly-scoped deprecation exception');
assert(androidMain.includes('bool isValidPdfBytes(List<int> bytes)')&&androidMain.includes('if (!isValidPdfBytes(bytes))'),'Native PDF bridge must reject malformed or truncated PDF payloads before returning bytes to the accounting UI');
assert(validationWorkflow.includes('flutter analyze lib --fatal-infos'),'Flutter analysis must fail on unreviewed info-level diagnostics');
assert(html.includes('IranianSansWeb-Regular.woff')&&html.includes('IranianSansWeb-Bold.woff')&&!html.includes('fonts.googleapis.com')&&assetPrep.includes('fonts/IranianSansWeb-Regular.woff')&&assetPrep.includes('fonts/IranianSansWeb-Bold.woff')&&androidMain.includes("'fonts/IranianSansWeb-Regular.woff': 'font/woff'"),'Persian fonts must be bundled and served locally for offline UI and native PDF rendering');
assert(source.includes('const buildPrintableHtml=')&&source.includes('font-family:KargozarIranianSans'),'Selectable PDF HTML must use the bundled Persian font');
assert(source.includes('body *:not(#workbench){visibility:visible!important}'),'PDF HTML must override the app workspace print-hide rule so saved document content remains visible');
assert(source.includes('body:not(#workbench)>.print-page{display:block!important}')&&source.includes('html body .print-page,html body .print-page *{visibility:visible!important}'),'PDF generation must override the high-specificity app rule that hides every non-workbench page during printing');
const printableStart=source.indexOf('const buildPrintableHtml='),printableEnd=source.indexOf('\nconst requestNativePdf=',printableStart);const buildPrintableHtml=new Function('esc',source.slice(printableStart,printableEnd)+';return buildPrintableHtml;')(v=>String(v??'').replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c])));const printable=buildPrintableHtml('@font-face{font-family:KargozarIranianSans;src:url(./fonts/IranianSansWeb-Regular.woff)}table{border-collapse:collapse}', ['<section class="print-page"><h2>فاکتور فروش</h2><table><thead><tr><th>شرح کالا</th></tr></thead><tbody><tr><td>کالای آزمون</td></tr></tbody></table></section>'],'آزمون چاپ','A5',210,'http://127.0.0.1:17654/');assert(printable.includes('فاکتور فروش')&&printable.includes('کالای آزمون')&&printable.includes('@page{size:148mm 210mm;margin:0}')&&printable.includes('thead{display:table-header-group}')&&printable.includes('IranianSansWeb'),'Printable HTML must preserve Persian text, repeated headers, page format and local font URL');
assert(source.includes("title:'گزارش شخص-'+(p.displayName||p.name||''),action:'print'")&&source.includes("title:'گزارش-'+date(),action:'print'"),'Report print controls must use the two-copy print path');
const balanced=j=>Math.abs(j.debit-j.credit)<0.0001;
const purchase={id:'d1',type:'purchase',personId:'supplier1',personName:'تأمین‌کننده',date:'1405/10/05',total:500,items:[{goodId:'g1',qty:5,price:100,cost:100}]};
post(purchase);db.docs.push(purchase);
assert(db.stock.g1===5,'Purchase must increase stock to 5');
assert(balanced(db.journal[0]),'Purchase journal must balance');
const sale={id:'d2',type:'sales',personId:'customer1',personName:'مشتری',date:'1405/10/05',total:450,items:[{goodId:'g1',qty:3,price:150,cost:100}]};
post(sale);db.docs.push(sale);
assert(db.stock.g1===2,'Sale must decrease stock to 2');
assert(balanced(db.journal[0]),'Sales journal must balance');
assert(db.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.debit===300),'Sales must record COGS');

// Moving weighted-average cost must be calculated from actual posted receipts in the same warehouse.
const avgDb=makeDb();avgDb.stockByWarehouse={};const avgPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(avgDb,next,()=>null,normalizeFor(avgDb),valuationFor(avgDb),isServiceGood);
const avgPurchase1={id:'avg-p1',type:'purchase',warehouse:'انبار میانگین',personId:'supplier1',personName:'تأمین‌کننده',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'g1',qty:2,price:100,cost:100}]};avgPost(avgPurchase1);avgDb.docs.push(avgPurchase1);
const avgPurchase2={id:'avg-p2',type:'purchase',warehouse:'انبار میانگین',personId:'supplier1',personName:'تأمین‌کننده',subtotal:400,discount:0,tax:0,total:400,items:[{goodId:'g1',qty:2,price:200,cost:200}]};avgPost(avgPurchase2);avgDb.docs.push(avgPurchase2);
const avgSale={id:'avg-s1',type:'sales',warehouse:'انبار میانگین',personId:'customer1',personName:'مشتری',subtotal:600,discount:0,tax:0,total:600,items:[{goodId:'g1',qty:2,price:300}]};avgPost(avgSale);avgDb.docs.push(avgSale);
assert(avgSale.items[0].cost===150,'Sales must capture the moving weighted-average cost at posting time');
assert(avgDb.stock.g1===2&&avgDb.stockByWarehouse['انبار میانگین'].g1===2&&avgDb.stockValueByWarehouse['انبار میانگین'].g1===300,'Two purchases at 100 and 200 followed by a sale of two units must leave two units valued at 300');
assert(avgDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.debit===300),'Sales COGS must use the weighted-average cost, not the current goods-card buy price');
const avgSalesReturn={id:'avg-sr1',type:'sales_return',originalInvoiceId:'avg-s1',warehouse:'انبار میانگین',personId:'customer1',personName:'مشتری',subtotal:300,discount:0,tax:0,total:300,items:[{goodId:'g1',qty:1,price:300}]};avgPost(avgSalesReturn);avgDb.docs.push(avgSalesReturn);
assert(avgDb.stock.g1===3&&avgDb.stockValueByWarehouse['انبار میانگین'].g1===450&&avgDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.credit===150),'Sales returns must restore inventory at the original sale COGS');
const avgPurchaseReturn={id:'avg-pr1',type:'purchase_return',originalInvoiceId:'avg-p2',warehouse:'انبار میانگین',personId:'supplier1',personName:'تأمین‌کننده',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'g1',qty:1,price:200,cost:200}]};avgPost(avgPurchaseReturn);avgDb.docs.push(avgPurchaseReturn);
assert(avgDb.stock.g1===2&&avgDb.stockValueByWarehouse['انبار میانگین'].g1===250&&avgDb.journal[0].lines.some(x=>x.account==='موجودی کالا'&&x.credit===200),'Purchase returns must reverse the original acquisition cost and keep the inventory subledger aligned with the general ledger');
const openingAdjustment={id:'avg-open-adjust',type:'inventory',warehouse:'انبار میانگین',goodId:'g1',qty:1,direction:'increase',reason:'ورود موجودی',date:'1405/10/06'};avgPost(openingAdjustment);avgDb.docs.push(openingAdjustment);
assert(avgDb.stock.g1===3&&avgDb.stockValueByWarehouse['انبار میانگین'].g1===350,'Inventory increases must capitalize at the current goods-card acquisition price');
const decreaseAdjustment={id:'avg-decrease-adjust',type:'inventory',warehouse:'انبار میانگین',goodId:'g1',qty:1,direction:'decrease',reason:'کسری موجودی',date:'1405/10/07'};avgPost(decreaseAdjustment);avgDb.docs.push(decreaseAdjustment);
assert(Math.abs(avgDb.stockValueByWarehouse['انبار میانگین'].g1-(350-(350/3)))<0.0001&&Math.abs(decreaseAdjustment.unitCost-(350/3))<0.0001,'Inventory decreases must remove value at the current moving weighted-average cost');
const inventoryLedgerValue=avgDb.journal.reduce((n,j)=>n+(j.lines||[]).filter(x=>x.account==='موجودی کالا').reduce((v,x)=>v+Number(x.debit||0)-Number(x.credit||0),0),0),warehouseCarryingValue=Object.values(avgDb.stockValueByWarehouse).reduce((n,b)=>n+Object.values(b).reduce((v,x)=>v+Number(x||0),0),0);assert(Math.abs(inventoryLedgerValue-warehouseCarryingValue)<0.0001,'Inventory subsidiary carrying value must reconcile to the inventory control account in the general ledger');


// Inventory balances and moving-average cost must remain isolated by warehouse.
const multiWarehouseAuditDb=makeDb();multiWarehouseAuditDb.stockByWarehouse={};
const multiWarehouseAuditPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(multiWarehouseAuditDb,next,()=>null,normalizeFor(multiWarehouseAuditDb),valuationFor(multiWarehouseAuditDb),isServiceGood);
const multiWarehousePurchaseA={id:'wh-p-a',type:'purchase',warehouse:'انبار الف',personId:'supplier1',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'g1',qty:2,price:100,cost:100}]};
const multiWarehousePurchaseB={id:'wh-p-b',type:'purchase',warehouse:'انبار ب',personId:'supplier1',subtotal:600,discount:0,tax:0,total:600,items:[{goodId:'g1',qty:3,price:200,cost:200}]};
multiWarehouseAuditPost(multiWarehousePurchaseA);multiWarehouseAuditDb.docs.push(multiWarehousePurchaseA);
multiWarehouseAuditPost(multiWarehousePurchaseB);multiWarehouseAuditDb.docs.push(multiWarehousePurchaseB);
const multiWarehouseSaleA={id:'wh-s-a',type:'sales',warehouse:'انبار الف',personId:'customer1',subtotal:150,discount:0,tax:0,total:150,items:[{goodId:'g1',qty:1,price:150}]};
multiWarehouseAuditPost(multiWarehouseSaleA);
assert(multiWarehouseAuditDb.stockByWarehouse['انبار الف'].g1===1&&multiWarehouseAuditDb.stockByWarehouse['انبار ب'].g1===3&&multiWarehouseAuditDb.stock.g1===4,'A sale from warehouse A must not change warehouse B stock');
assert(multiWarehouseSaleA.items[0].cost===100&&multiWarehouseAuditDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.debit===100),'Warehouse-specific COGS must use the source warehouse valuation');
const transferDb=makeDb();transferDb.warehouses=[{id:'wa',name:'انبار الف'},{id:'wb',name:'انبار ب'}];transferDb.stock={g1:5};transferDb.stockByWarehouse={'انبار الف':{g1:5},'انبار ب':{}};transferDb.stockValueByWarehouse={'انبار الف':{g1:500},'انبار ب':{}};
const transferPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(transferDb,next,()=>null,normalizeFor(transferDb),valuationFor(transferDb),isServiceGood);
const transferDoc={id:'wh-transfer',type:'transfer',warehouse:'انبار الف',targetWarehouse:'انبار ب',goodId:'g1',qty:2,date:'1405/10/08',number:'TR-001'};
transferPost(transferDoc);
const transferJournal=transferDb.journal[0],transferInventoryLines=transferJournal.lines.filter(line=>line.account==='موجودی کالا');
assert(transferDb.stockByWarehouse['انبار الف'].g1===3&&transferDb.stockByWarehouse['انبار ب'].g1===2&&transferDb.stock.g1===5,'Warehouse transfer must move quantity between warehouses without changing aggregate stock');
assert(transferDb.stockValueByWarehouse['انبار الف'].g1===300&&transferDb.stockValueByWarehouse['انبار ب'].g1===200&&transferDb.stockValueByWarehouse['انبار الف'].g1+transferDb.stockValueByWarehouse['انبار ب'].g1===500,'Warehouse transfer must carry the source moving-average value without changing total inventory value');
assert(transferDoc.unitCost===100&&transferDoc.items[0].cost===100&&transferInventoryLines.length===2&&transferJournal.debit===200&&transferJournal.credit===200,'Warehouse transfer must preserve source average cost and create a balanced inventory-only journal');
const transferSnapshot=JSON.stringify(transferDb);let transferRejected=false;
try{transferPost({id:'wh-transfer-over',type:'transfer',warehouse:'انبار الف',targetWarehouse:'انبار ب',goodId:'g1',qty:4,date:'1405/10/08'})}catch(e){transferRejected=/موجودی/.test(e.message)}
assert(transferRejected&&JSON.stringify(transferDb)===transferSnapshot,'Transfer beyond source stock must be rejected without mutating quantities, values or journals');
transferRejected=false;try{transferPost({id:'wh-transfer-same',type:'transfer',warehouse:'انبار الف',targetWarehouse:'انبار الف',goodId:'g1',qty:1,date:'1405/10/08'})}catch(e){transferRejected=/متفاوت/.test(e.message)}
assert(transferRejected&&JSON.stringify(transferDb)===transferSnapshot,'Transfer to the same warehouse must be rejected without mutation');
transferRejected=false;try{transferPost({id:'wh-transfer-missing',type:'transfer',warehouse:'انبار الف',targetWarehouse:'انبار ناشناخته',goodId:'g1',qty:1,date:'1405/10/08'})}catch(e){transferRejected=/فهرست انبارها/.test(e.message)}
assert(transferRejected&&JSON.stringify(transferDb)===transferSnapshot,'Transfer to an unknown warehouse must be rejected without mutation');
console.log('PASS: atomic warehouse transfers, moving-average valuation carryover, balanced inventory-only journal and rejection guards');

// Service purchases and sales are expenses/revenue, never inventory movements or COGS.
const serviceAuditDb=makeDb();serviceAuditDb.goods.push({id:'s1',name:'خدمت آزمایشی',type:'service',buy:300,sell:500});serviceAuditDb.stockByWarehouse={};
const serviceAuditPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(serviceAuditDb,next,()=>null,normalizeFor(serviceAuditDb),valuationFor(serviceAuditDb),isServiceGood);
const serviceAuditPurchase={id:'service-p1',type:'purchase',warehouse:'انبار خدمات',personId:'supplier1',subtotal:300,discount:0,tax:0,total:300,items:[{goodId:'s1',qty:1,price:300,cost:300}]};
serviceAuditPost(serviceAuditPurchase);serviceAuditDb.docs.push(serviceAuditPurchase);
assert(Number(serviceAuditDb.stock.s1||0)===0&&Number(serviceAuditDb.stockByWarehouse['انبار خدمات']?.s1||0)===0,'Purchasing a service must not increase physical stock');
assert(serviceAuditDb.journal[0].lines.some(x=>x.account==='هزینه خدمات خریداری‌شده'&&x.debit===300)&&!serviceAuditDb.journal[0].lines.some(x=>x.account==='موجودی کالا'),'Service purchases must debit the service expense account, not inventory');
const serviceAuditSale={id:'service-s1',type:'sales',warehouse:'انبار خدمات',personId:'customer1',subtotal:500,discount:0,tax:0,total:500,items:[{goodId:'s1',qty:1,price:500,cost:300}]};
serviceAuditPost(serviceAuditSale);serviceAuditDb.docs.push(serviceAuditSale);
assert(Number(serviceAuditDb.stock.s1||0)===0&&Number(serviceAuditDb.stockByWarehouse['انبار خدمات']?.s1||0)===0&&!serviceAuditDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'),'Selling a service must not decrement stock or create COGS');
const serviceAuditPurchaseReturn={id:'service-pr1',type:'purchase_return',originalInvoiceId:'service-p1',warehouse:'انبار خدمات',personId:'supplier1',subtotal:300,discount:0,tax:0,total:300,items:[{goodId:'s1',qty:1,price:300,cost:300}]};
serviceAuditPost(serviceAuditPurchaseReturn);
const serviceAuditSalesReturn={id:'service-sr1',type:'sales_return',originalInvoiceId:'service-s1',warehouse:'انبار خدمات',personId:'customer1',subtotal:500,discount:0,tax:0,total:500,items:[{goodId:'s1',qty:1,price:500,cost:300}]};
serviceAuditPost(serviceAuditSalesReturn);
assert(Number(serviceAuditDb.stock.s1||0)===0&&Number(serviceAuditDb.stockByWarehouse['انبار خدمات']?.s1||0)===0&&!serviceAuditDb.journal.some(j=>(j.lines||[]).some(x=>x.account==='بهای تمام‌شده')),'Service purchase and sales returns must also remain outside inventory and COGS');
assert(source.includes("type==='sales'?g=>isServiceGood(g)||")&&source.includes("if(type==='sales'&&!isServiceGood(picked))"),'Sales selection and quantity checks must allow services without stock while guarding physical goods');

// One-time migration reconstructs separate warehouse buckets and strips legacy service stock.
const migrationAuditDb=makeDb();migrationAuditDb.goods.push({id:'s1',name:'خدمت مهاجرتی',type:'service',buy:300,sell:500});migrationAuditDb.stock={g1:3,s1:2};migrationAuditDb.warehouses=[{name:'انبار الف'},{name:'انبار ب'}];migrationAuditDb.docs=[
 {id:'mig-p-a',type:'purchase',posted:true,warehouse:'انبار الف',items:[{goodId:'g1',qty:2},{goodId:'s1',qty:1}]},
 {id:'mig-s-a',type:'sales',posted:true,warehouse:'انبار الف',items:[{goodId:'g1',qty:1}]},
 {id:'mig-p-b',type:'purchase',posted:true,warehouse:'انبار ب',items:[{goodId:'g1',qty:2},{goodId:'s1',qty:1}]}
];
const warehouseStockSource=source.slice(source.indexOf('const ensureWarehouseStock='),source.indexOf('\nconst warehouseStockMigrated='));
const serviceNormalizeSource=source.slice(source.indexOf('const normalizeServiceStock='),source.indexOf('\nconst ensureWarehouseStock='));
const ensureWarehouseStockFor=new Function('db','normalizeWarehouseName','isServiceGood',warehouseStockSource+';return ensureWarehouseStock;')(migrationAuditDb,normalizeFor(migrationAuditDb),isServiceGood);
const normalizeServiceStockFor=new Function('db','isServiceGood',serviceNormalizeSource+';return normalizeServiceStock;')(migrationAuditDb,isServiceGood);
assert(ensureWarehouseStockFor()===true&&normalizeServiceStockFor()===true,'Legacy warehouse and service inventory migrations must both run when required');
assert(migrationAuditDb.stockByWarehouse['انبار الف'].g1===1&&migrationAuditDb.stockByWarehouse['انبار ب'].g1===2&&migrationAuditDb.stock.g1===3,'Legacy posted movements must be reconstructed into the correct warehouse buckets');
assert(Number(migrationAuditDb.stock.s1||0)===0&&!Object.values(migrationAuditDb.stockByWarehouse).some(bucket=>Number(bucket?.s1||0)!==0),'Legacy service quantities must be removed from aggregate and per-warehouse inventory');

// Historical migration replays posted movements in chronological order and preserves the weighted cost basis.
const historicalDb=makeDb();historicalDb.goods[0].warehouse='انبار تاریخی';historicalDb.stock.g1=3;historicalDb.stockByWarehouse={'انبار تاریخی':{g1:3}};historicalDb.docs=[
 {id:'hist-sale',type:'sales',posted:true,date:'1405/10/03',warehouse:'انبار تاریخی',items:[{goodId:'g1',qty:1,cost:150}]},
 {id:'hist-p2',type:'purchase',posted:true,date:'1405/10/02',warehouse:'انبار تاریخی',items:[{goodId:'g1',qty:2,cost:200}]},
 {id:'hist-p1',type:'purchase',posted:true,date:'1405/10/01',warehouse:'انبار تاریخی',items:[{goodId:'g1',qty:2,cost:100}]}
];
assert(valuationFor(historicalDb)()===true&&historicalDb.stockValueByWarehouse['انبار تاریخی'].g1===450,'Legacy valuation migration must replay posted purchases and sales using historical acquisition costs');
const discountedHistory=makeDb();discountedHistory.stock.g1=2;discountedHistory.stockByWarehouse={'انبار تاریخی':{g1:2}};discountedHistory.goods[0].warehouse='انبار تاریخی';discountedHistory.docs=[{type:'purchase',posted:true,date:'1405/10/01',warehouse:'انبار تاریخی',subtotal:200,discount:20,items:[{goodId:'g1',qty:2,cost:100,price:100}]}];valuationFor(discountedHistory)();assert(discountedHistory.stockValueByWarehouse['انبار تاریخی'].g1===180,'Legacy valuation migration must allocate purchase discounts into inventory acquisition cost');
const modernDiscountHistory=makeDb();modernDiscountHistory.stock.g1=2;modernDiscountHistory.stockByWarehouse={'انبار تاریخی':{g1:2}};modernDiscountHistory.goods[0].warehouse='انبار تاریخی';modernDiscountHistory.docs=[{type:'purchase',posted:true,valuationMethod:'moving-average-v1',date:'1405/10/01',warehouse:'انبار تاریخی',subtotal:200,discount:20,items:[{goodId:'g1',qty:2,cost:90,price:100}]}];valuationFor(modernDiscountHistory)();assert(modernDiscountHistory.stockValueByWarehouse['انبار تاریخی'].g1===180,'Versioned valuation migration must not apply purchase discounts twice');
const legacyReturnHistory=makeDb();legacyReturnHistory.stock.g1=1;legacyReturnHistory.stockByWarehouse={'انبار تاریخی':{g1:1}};legacyReturnHistory.goods[0].warehouse='انبار تاریخی';legacyReturnHistory.docs=[{id:'legacy-return',type:'purchase_return',posted:true,date:'1405/10/02',warehouse:'انبار تاریخی',subtotal:200,discount:0,items:[{goodId:'g1',qty:1,price:200,cost:100}]},{id:'legacy-purchase',type:'purchase',posted:true,date:'1405/10/01',warehouse:'انبار تاریخی',subtotal:200,discount:0,items:[{goodId:'g1',qty:2,cost:100,price:100}]}];valuationFor(legacyReturnHistory)();assert(legacyReturnHistory.stockValueByWarehouse['انبار تاریخی'].g1===0,'Legacy purchase-return valuation must preserve the carrying-value amount used by the prior posted journal');

const taxDb=makeDb(),taxPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(taxDb,next,()=>null,normalizeFor(taxDb),valuationFor(taxDb),isServiceGood);const taxedPurchase={id:'tax-purchase',type:'purchase',personId:'tax-supplier',personName:'تأمین‌کننده مالیاتی',date:'1405/10/05',subtotal:100,discount:10,tax:9,total:99,items:[{goodId:'g1',qty:1,price:100,cost:100}]};taxPost(taxedPurchase);taxDb.docs.push(taxedPurchase);assert(balanced(taxDb.journal[0]),'Discounted taxed purchase journal must balance');assert(taxDb.journal[0].lines.some(x=>x.account==='موجودی کالا'&&x.debit===90),'Purchase discount must reduce inventory cost');
assert(taxDb.stockValueByWarehouse['انبار اصلی'].g1===90&&taxDb.goods[0].buy===100,'Purchase discounts must reduce the weighted-average inventory value without rewriting the goods-card list price');assert(taxDb.journal[0].lines.some(x=>x.account==='مالیات خرید قابل‌استرداد'&&x.debit===9),'Purchase VAT must be posted to recoverable VAT');assert(taxDb.journal[0].lines.some(x=>x.account==='حساب پرداختنی'&&x.credit===99),'Supplier payable must include purchase VAT');const taxedSale={id:'tax-sale',type:'sales',personId:'tax-customer',personName:'مشتری مالیاتی',date:'1405/10/05',subtotal:100,discount:10,tax:9,total:99,items:[{goodId:'g1',qty:1,price:100,cost:100}]};taxPost(taxedSale);taxDb.docs.push(taxedSale);assert(balanced(taxDb.journal[0]),'Discounted taxed sale journal must balance');assert(taxDb.journal[0].lines.some(x=>x.account==='فروش'&&x.credit===90),'Sales discount must reduce recognized revenue');assert(taxDb.journal[0].lines.some(x=>x.account==='مالیات ارزش افزوده پرداختنی'&&x.credit===9),'Sales VAT must be posted to VAT payable');assert(taxDb.journal[0].lines.some(x=>x.account==='حساب دریافتنی'&&x.debit===99),'Customer receivable must include sales VAT');
assert(taxDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.debit===90),'Sales COGS must use the discounted weighted-average acquisition cost');const taxedReturn={id:'tax-sale-return',type:'sales_return',originalInvoiceId:'tax-sale',personId:'tax-customer',personName:'مشتری مالیاتی',subtotal:100,discount:10,tax:9,total:99,items:[{goodId:'g1',qty:1,price:100,cost:100}]};taxPost(taxedReturn);assert(balanced(taxDb.journal[0]),'Discounted taxed sales return journal must balance');assert(taxDb.journal[0].lines.some(x=>x.account==='برگشت از فروش'&&x.debit===90),'Sales return must reverse net sales after discount');assert(taxDb.journal[0].lines.some(x=>x.account==='مالیات ارزش افزوده پرداختنی'&&x.debit===9),'Sales return must reverse VAT payable');assert(taxDb.journal[0].lines.some(x=>x.account==='حساب دریافتنی'&&x.credit===99),'Sales return must reverse customer receivable including VAT');


// Services are non-stock items: purchases are expensed and sales recognize service revenue.
const serviceDb=makeDb();serviceDb.goods.push({id:'svc1',name:'خدمت آزمایشی',type:'خدمات',buy:0,sell:200});
const servicePost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(serviceDb,next,()=>null,normalizeFor(serviceDb),valuationFor(serviceDb),isServiceGood);
const servicePurchase={id:'svc-p1',type:'purchase',personId:'supplier-svc',personName:'تأمین‌کننده خدمات',subtotal:400,discount:0,tax:0,total:400,items:[{goodId:'svc1',qty:2,price:200,cost:0}]};
servicePost(servicePurchase);serviceDb.docs.push(servicePurchase);
assert((serviceDb.stock.svc1||0)===0,'Purchasing a service must not create stock');
assert(serviceDb.journal[0].lines.some(x=>x.account==='هزینه خدمات خریداری‌شده'&&x.debit===400),'Service purchase must be expensed, not capitalized as inventory');
const servicePurchaseReturn={id:'svc-pr1',type:'purchase_return',originalInvoiceId:'svc-p1',personId:'supplier-svc',personName:'تأمین‌کننده خدمات',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'svc1',qty:1,price:200,cost:0}]};
servicePost(servicePurchaseReturn);
assert((serviceDb.stock.svc1||0)===0&&serviceDb.journal[0].lines.some(x=>x.account==='هزینه خدمات خریداری‌شده'&&x.credit===200),'Service purchase return must reverse service expense without changing stock');
const serviceSale={id:'svc-s1',type:'sales',personId:'customer-svc',personName:'مشتری خدمات',subtotal:400,discount:0,tax:0,total:400,items:[{goodId:'svc1',qty:2,price:200,cost:0}]};
servicePost(serviceSale);serviceDb.docs.push(serviceSale);
assert((serviceDb.stock.svc1||0)===0,'Selling a service must not reduce stock');
assert(serviceDb.journal[0].lines.some(x=>x.account==='درآمد خدمات'&&x.credit===400),'Service sale must recognize service revenue');
assert(!serviceDb.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'),'Service sale must not create inventory COGS');
const serviceSalesReturn={id:'svc-sr1',type:'sales_return',originalInvoiceId:'svc-s1',personId:'customer-svc',personName:'مشتری خدمات',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'svc1',qty:1,price:200,cost:0}]};
servicePost(serviceSalesReturn);
assert((serviceDb.stock.svc1||0)===0&&serviceDb.journal[0].lines.some(x=>x.account==='درآمد خدمات'&&x.debit===200),'Service sales return must reverse service revenue without adding stock');
for(const [id,type] of [['svc-alias-1','service'],['svc-alias-2','services'],['svc-alias-3','خدمت']]){serviceDb.goods.push({id,name:'خدمت '+id,type,buy:0,sell:20});const d={id:'purchase-'+id,type:'purchase',personId:'supplier-svc',subtotal:20,discount:0,tax:0,total:20,items:[{goodId:id,qty:1,price:20,cost:0}]};servicePost(d);serviceDb.docs.push(d);assert(!serviceDb.stock[id],'Service type alias '+type+' must never create inventory stock')}
let serviceInventoryRejected=false;try{servicePost({id:'svc-inv',type:'inventory',goodId:'svc1',qty:1,direction:'increase',reason:'موجودی افتتاحیه'})}catch(e){serviceInventoryRejected=/خدمات/.test(e.message)}assert(serviceInventoryRejected,'Service items must be rejected by inventory adjustment documents');

// Warehouse balances must be independent while the legacy aggregate stock remains consistent.
const whDb=makeDb();whDb.goods[0].warehouse='انبار اول';whDb.warehouses=[{id:'w1',name:'انبار اول'},{id:'w2',name:'انبار دوم'}];whDb.stock.g1=5;whDb.stockByWarehouse={'انبار اول':{g1:5},'انبار دوم':{}};
const whPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(whDb,next,()=>null,normalizeFor(whDb),valuationFor(whDb),isServiceGood);
let wrongWarehouseRejected=false;try{whPost({id:'wh-s1',type:'sales',warehouse:'انبار دوم',personId:'c1',personName:'مشتری',subtotal:100,discount:0,tax:0,total:100,items:[{goodId:'g1',qty:1,price:100,cost:10}]})}catch(e){wrongWarehouseRejected=/انبار «انبار دوم»/.test(e.message)}
assert(wrongWarehouseRejected&&whDb.stock.g1===5&&whDb.stockByWarehouse['انبار اول'].g1===5,'A sale must not consume stock held in a different warehouse');
whPost({id:'wh-p1',type:'purchase',warehouse:'انبار دوم',personId:'s1',personName:'تأمین‌کننده',subtotal:200,discount:0,tax:0,total:200,items:[{goodId:'g1',qty:2,price:100,cost:100}]});
assert(whDb.stock.g1===7&&whDb.stockByWarehouse['انبار دوم'].g1===2,'A purchase must increase only its selected warehouse and preserve aggregate stock');
whPost({id:'wh-s2',type:'sales',warehouse:'انبار دوم',personId:'c1',personName:'مشتری',subtotal:100,discount:0,tax:0,total:100,items:[{goodId:'g1',qty:1,price:100,cost:10}]});
assert(whDb.stock.g1===6&&whDb.stockByWarehouse['انبار اول'].g1===5&&whDb.stockByWarehouse['انبار دوم'].g1===1,'A sale must reduce only its selected warehouse');

const migrationStart=source.indexOf('const normalizeWarehouseName='),migrationEnd=source.indexOf('\nconst warehouseStockMigrated=',migrationStart);
if(migrationStart<0||migrationEnd<0)throw Error('Could not locate warehouse stock migration');
const migrateWarehouseStock=new Function('db','isServiceGood',source.slice(migrationStart,migrationEnd)+';return ensureWarehouseStock;');
const legacyWhDb=makeDb();legacyWhDb.goods[0].warehouse='انبار اول';legacyWhDb.stock.g1=4;legacyWhDb.docs=[{type:'purchase',posted:true,warehouse:'انبار اول',items:[{goodId:'g1',qty:3}]},{type:'purchase',posted:true,warehouse:'انبار دوم',items:[{goodId:'g1',qty:2}]},{type:'sales',posted:true,warehouse:'انبار اول',items:[{goodId:'g1',qty:1}]}];
assert(migrateWarehouseStock(legacyWhDb,isServiceGood)()===true&&legacyWhDb.stockByWarehouse['انبار اول'].g1===2&&legacyWhDb.stockByWarehouse['انبار دوم'].g1===2,'Legacy warehouse balances must be reconstructed from posted movements when totals reconcile');
const aliasDb={warehouseAliases:{'انبار قدیمی':'انبار جدید'}},normalizer=new Function('db',source.slice(source.indexOf('const normalizeWarehouseName='),source.indexOf('\nconst ensureWarehouseStock='))+';return normalizeWarehouseName;')(aliasDb);assert(normalizer('انبار قدیمی')==='انبار جدید','Historical documents must resolve renamed warehouse names to the current stock bucket');
assert(source.includes("db.warehouseAliases[oldName]=data.name")&&source.includes("delete db.stockByWarehouse[oldName]"),'Renaming a warehouse must move its stock bucket and preserve an alias for historical documents');
const inconsistentWhDb=makeDb();inconsistentWhDb.goods[0].warehouse='انبار اول';inconsistentWhDb.stock.g1=1;inconsistentWhDb.docs=[{type:'purchase',posted:true,warehouse:'انبار اول',items:[{goodId:'g1',qty:3}]},{type:'sales',posted:true,warehouse:'انبار اول',items:[{goodId:'g1',qty:1}]},{type:'sales',posted:true,warehouse:'انبار دوم',items:[{goodId:'g1',qty:1}]}];
migrateWarehouseStock(inconsistentWhDb,isServiceGood)();assert(inconsistentWhDb.stockByWarehouse['انبار اول'].g1===1&&!inconsistentWhDb.stockByWarehouse['انبار دوم'],'Inconsistent legacy warehouse history must fall back to the existing aggregate in the default warehouse');
const staleWarehouseDb=makeDb();staleWarehouseDb.stock.g1=5;staleWarehouseDb.stockByWarehouse={};staleWarehouseDb.goods[0].warehouse='انبار قدیمی';assert(migrateWarehouseStock(staleWarehouseDb,isServiceGood)()===true&&staleWarehouseDb.stockByWarehouse['انبار قدیمی'].g1===5,'An empty or stale warehouse map must be rebuilt from aggregate stock instead of blocking valid stock sales');

assert(!source.includes('root.querySelector(\'#printinvoice\')')&&!source.includes('id="printinvoice"'),'Draft invoice form must not offer a print action');
assert(source.includes("save().then(ok=>{if(ok){showDoc(doc);refresh(kind())}"),'Invoice must only open as posted after persistence succeeds');
assert(source.includes("const snapshot=JSON.parse(JSON.stringify(db));if(editing)Object.assign(existing,p)")&&source.includes("const snapshot=JSON.parse(JSON.stringify(db));if(editing)Object.assign(existing,data)")&&source.includes("db=snapshot;root.querySelector('#werr').textContent='ذخیره حساب ناموفق بود.'"),'Person, goods, warehouse and bank mutations must roll back if local persistence fails');
assert(source.includes('if(editing)existing=db.people.find(x=>x.id===id)')&&source.includes('if(editing)existing=db.goods.find(x=>x.id===id)')&&source.includes('if(editing)existing=db.warehouses.find(x=>x.id===id)'),'Edited record references must be rebound after rollback so retrying the form remains valid');
assert(source.includes('},g=>!isServiceGood(g)')&&source.includes('ذخیره گردش انبار ناموفق بود؛ موجودی مبدأ و مقصد بازگردانده شد.'),'Inventory receipt and transfer picker must exclude services and roll back failed saves');
assert(source.includes("if(k==='inventory'){if(!inventoryWarehouseId)openWarehouseForm();else inventoryDoc();return}")&&source.includes("addButton.classList.remove('hidden');addButton.textContent=inventoryWarehouseId?'+ ثبت گردش انبار'"),'Selected warehouse view must expose the stock movement form instead of hiding its add action');
assert(!html.includes('id="businessProfileBtn"')&&!html.includes('id="dashboardSettingsBtn"')&&!html.includes('عنوان کسب‌وکار شما')&&!html.includes('هر ماه'),'Dashboard must not show business placeholder labels, settings shortcuts or monthly label');
assert(source.includes("name=biz.name||'',meta=[biz.manager")&&!source.includes('پس از ثبت مشخصات، عنوان کسب‌وکار اینجا نمایش داده می‌شود'),'Dashboard business identity must not show placeholder copy');
assert(html.includes('.tile h3{font-size:14px!important}')&&html.includes('.widget-heading small{font-size:12px!important}'),'Dashboard text readability overrides must be present');
assert(html.includes('@media screen and (min-width:601px)')&&html.includes('.widget-foot span')&&html.includes('#sectionPage .field small{font-size:12px!important}')&&html.includes('#sectionPage .list-filter-grid label')&&html.includes('#sectionPage .list-filter-grid input'),'Desktop dashboard, list filters and form typography must meet readable minimums without changing print styles');
assert(html.includes('#sectionPage.people-page>.filter,#sectionPage.people-page #listFilterPanel{display:none!important}'),'People page must keep its dedicated filter and hide duplicate generic/warehouse filters');
assert(html.includes('linear-gradient(110deg,#14161b 0%,#343941 58%,#aeb4bd 100%)')&&html.includes('#workbench .wh h2{color:#fff!important}'),'Operation page headers must use the dark-to-silver reference gradient');
assert(html.includes('#sectionPage .record .field b{font-size:11px!important;line-height:1.35!important;white-space:nowrap}')&&html.includes('min-height:68px!important;height:auto!important;overflow:visible!important'),'Record lists must use readable mobile row sizing and typography');
assert(html.includes('#workbench .wf input,#workbench .wf select,#workbench .wf textarea,#workbench .ws{font-size:14px!important}')&&html.includes('#workbench .wf label,#workbench .wm,#workbench .werr'),'Operational forms must use larger readable labels and controls');
assert(source.includes("['تلفن ثابت',party.phone||'']")&&source.includes("['تلفن همراه',party.mobile||'']")&&source.includes("['کد پستی',party.postal||'']")&&source.includes('const partyPrintMarkup='),'Invoice print must keep fixed empty party fields in one compact outer party box');
assert(source.includes('partyHtml=doc.personId?')&&source.includes("['ایمیل',party.email||'']")&&!source.includes("alt=\"مهر\" src=\"'+printCfg.stampData"),'Receipts and other party-linked documents must print fixed party fields, while business stamp/signature are printed only once');
assert(source.includes("paperSetting=db.appSettings?.export?.printerType||'a4'")&&source.includes("printPaper==='80mm auto'")&&source.includes('const invoicePrintTable=')&&source.includes('واحد')&&source.includes('مقدار / تعداد')&&source.includes('مبلغ واحد (ریال)')&&source.includes('مبلغ قبل از تخفیف (ریال)')&&source.includes('مبلغ تخفیف (ریال)')&&source.includes('مبلغ پس از تخفیف (ریال)')&&source.includes('نرخ مالیات بر ارزش افزوده')&&source.includes('مبلغ مالیات و عوارض (ریال)')&&source.includes('سایر مالیات، عوارض و وجوه قانونی (ریال)')&&source.includes('مبلغ نهایی قلم (ریال)'),'Invoice output must honor A4/A5/thermal selection and print the full thirteen-column Persian invoice');
assert(source.includes('const configuredPrintPaper=()=>')&&source.includes('paper:configuredPrintPaper()')&&!source.includes("paper:'A4'"),'All form and report print paths must honor the configured paper size instead of hard-coding A4');
assert(source.includes('const pick=(type,cb,filter=()=>true)')&&source.includes("type==='sales'?g=>isServiceGood(g)||(Number(db.stockByWarehouse?.[selectedWarehouse]?.[g.id])||0)>0")&&source.includes('q+already>available'),'Sales item picker must exclude unstocked goods while keeping services selectable and must block over-quantity entry before posting');
assert(source.includes('const isServiceGood=good=>')&&source.includes("!isServiceGood(g)")&&source.includes('isServiceGood(good)'),'Service type aliases must be treated consistently in posting, stock migration and inventory forms');
assert(source.includes('.filter(x=>x&&x.length>=2)'),'Operation print must retain empty-valued fields while excluding malformed one-cell rows');
assert(source.includes('const businessPrintMarkup=(snapshot=null,printSnapshot=null,heading=')&&source.includes("fields=[['نام کسب‌وکار'")&&source.includes("['تلفن ثابت',cfg.phone1||biz.phone||'']")&&source.includes("['تلفن همراه',cfg.phone2||biz.mobile||'']")&&source.includes("if(!clone.querySelector('.business-print'))")&&source.includes("clone.querySelectorAll('.wscroll')"),'All print paths must receive the fixed seller header and nested report tables must be exposed to pagination');
assert(source.includes("(cfg.logoData||biz.logo)?'<img alt=\"لوگوی کسب‌وکار\"")&&source.includes("cfg.stampData?'<img alt=\"مهر کسب‌وکار\"")&&source.includes("cfg.signatureData?'<img alt=\"امضای مالک کسب‌وکار\"")&&!source.slice(source.indexOf('const businessPrintMarkup='),source.indexOf('const buildPrintableHtml=')).includes('kargozar-logo'),'Printed seller identity must use the owner-uploaded business logo, stamp and signature, never the Kargozar app logo');
assert(source.includes("['کد ملی شخص',party.national||'']")&&source.includes("['شناسه ملی',party.nationalId||'']")&&source.includes("['کد اقتصادی',party.economic||'']")&&source.includes("['کد پستی',party.postal||'']")&&source.includes("['تلفن همراه',party.mobile||'']")&&source.includes("['ایمیل',party.email||'']")&&source.includes("['وب‌سایت',party.website||'']")&&source.includes('const partyPrintMarkup=')&&source.includes("fields.push(['حساب‌های بانکی',banks],['نمایندگان',reps])")&&!source.includes("['نوع شخص',party.accountType")&&!source.includes("['نوع کسب‌وکار',party.businessType"),'Saved invoices must print natural party identity, fixed tax/contact positions and bank/representative details without internal classification fields');
assert(source.includes('cfg.stampData?')&&source.includes('cfg.signatureData?')&&source.includes("clone.querySelectorAll('.person-report')")&&source.includes('for(let i=0;i<items.length;i+=6)'),'Business stamp/signature and long person reports must be preserved across paginated print output');
assert(source.includes("['شماره ثبت',p.registrationNo]")&&source.includes("['شناسه ملی',p.nationalId]")&&source.includes("['کد اقتصادی',p.economic]")&&source.includes("['حساب‌های بانکی'"),'Person print must include all registered identity, tax and bank fields even when blank');
assert(source.includes("['نام',p.firstName]")&&source.includes("['نام خانوادگی',p.lastName]")&&source.includes("esc(v??'')+'</div>').join('')+bank+reps"),'Standalone person print must retain empty fixed fields without replacing them with dashes');
assert(source.includes("['قیمت خرید ۲',data.buy2?money(data.buy2):'']")&&source.includes("['تخفیف فروش',data.sellDiscount?money(data.sellDiscount):'']")&&source.includes("['تصویر',data.photo?'تصویر ثبت شده':'']"),'Goods print must include all defined price, discount and image fields');
assert(source.includes("['تصویر انبار',data.photo?'تصویر ثبت شده':'']")&&source.includes("['کد شعبه',data.branchCode]")&&source.includes("['وضعیت پیامک بانکی',data.sms.enabled?'فعال':'غیرفعال']"),'Warehouse and bank-account print must include all non-secret defined fields');
assert(source.includes("background:#090a0d;color:#f4f5f7;padding:14px;overflow:auto"),'Picker overlay must use the dark workspace theme');


const purchaseReturn={id:'d12',type:'purchase_return',originalInvoiceId:'d1',personId:'supplier1',personName:'تأمین‌کننده',total:100,items:[{goodId:'g1',qty:1,price:100,cost:100}]};
post(purchaseReturn);db.docs.push(purchaseReturn);
assert(db.stock.g1===1,'Purchase return must decrease stock');
assert(balanced(db.journal[0]),'Purchase return journal must balance');
assert(db.journal[0].lines.some(x=>x.account==='حساب پرداختنی'&&x.debit===100),'Purchase return must reduce payable');
let returnRejected=false;try{post({id:'d13',type:'purchase_return',originalInvoiceId:'d1',personId:'supplier1',total:500,items:[{goodId:'g1',qty:5,price:100,cost:100}]})}catch(e){returnRejected=/بیشتر/.test(e.message)}
assert(returnRejected&&db.stock.g1===1,'Purchase return beyond original quantity must be rejected without stock mutation');
const salesReturn={id:'d14',type:'sales_return',originalInvoiceId:'d2',personId:'customer1',personName:'مشتری',total:150,items:[{goodId:'g1',qty:1,price:150,cost:100}]};
post(salesReturn);db.docs.push(salesReturn);
assert(db.stock.g1===2,'Sales return must increase stock');
assert(balanced(db.journal[0]),'Sales return journal must balance');
assert(db.journal[0].lines.some(x=>x.account==='برگشت از فروش'&&x.debit===150),'Sales return must reverse sales revenue');
assert(db.journal[0].lines.some(x=>x.account==='بهای تمام‌شده'&&x.credit===100),'Sales return must reverse COGS');
returnRejected=false;try{post({id:'d15',type:'sales_return',originalInvoiceId:'d2',personId:'customer1',total:450,items:[{goodId:'g1',qty:3,price:150,cost:100}]})}catch(e){returnRejected=/بیشتر/.test(e.message)}
assert(returnRejected&&db.stock.g1===2,'Sales return beyond original quantity must be rejected without stock mutation');
const partyBalanceStart=source.indexOf('const partyBalances=id=>');
const partyBalanceEnd=source.indexOf('\ndashboardRefresh=',partyBalanceStart);
if(partyBalanceStart<0||partyBalanceEnd<0)throw new Error('Could not locate party balance calculation');
const partyBalances=new Function('db',source.slice(partyBalanceStart,partyBalanceEnd+1)+';return partyBalances;')(db);
db.people=[{id:'supplier1',opening:0},{id:'customer1',opening:0},{id:'mixed1',opening:100}];
assert(partyBalances('supplier1').credit===400,'Supplier balance must net purchase and purchase return into credit balance');
assert(partyBalances('customer1').debit===300,'Customer balance must net sales and sales return into debit balance');
db.docs.push({id:'r1',type:'receipt',personId:'customer1',amount:50},{id:'p1',type:'payment',personId:'supplier1',amount:25},{id:'s2',type:'sales',personId:'mixed1',total:200});
assert(partyBalances('customer1').debit===250,'Customer receipt must reduce the debit balance');
assert(partyBalances('supplier1').credit===375,'Supplier payment must reduce the credit balance');
assert(partyBalances('mixed1').debit===300&&partyBalances('mixed1').credit===0,'Mixed opening and sales balances must net to one debit balance');

const mixedPurchase={id:'d16',type:'purchase',personId:'supplier1',personName:'تأمین‌کننده',date:'1405/10/05',total:560,items:[{goodId:'g1',qty:2,price:100,cost:100},{goodId:'g1',qty:3,price:120,cost:120}]};
post(mixedPurchase);db.docs.push(mixedPurchase);
const mixedReturn={id:'d17',type:'purchase_return',originalInvoiceId:'d16',personId:'supplier1',personName:'تأمین‌کننده',total:448,items:[{goodId:'g1',qty:4,price:112,cost:112}]};
post(mixedReturn);
assert(db.stock.g1===3,'Partial return across duplicate invoice lines must reduce stock correctly');
assert(db.journal[0].lines.some(x=>x.account==='حساب پرداختنی'&&x.debit===448),'Aggregated return must use weighted-average original invoice price');
assert(balanced(db.journal[0]),'Aggregated return journal must balance');


const beforeStock=db.stock.g1,beforeJournals=db.journal.length;
let rejected=false;try{post({id:'d3',type:'sales',date:'1405/10/05',total:600,items:[{goodId:'g1',qty:4,price:150,cost:100}]})}catch(e){rejected=/موجودی/.test(e.message)}
assert(rejected,'Overselling must be rejected');
assert(db.stock.g1===beforeStock&&db.journal.length===beforeJournals,'Rejected sale must not mutate stock or journal');
const opening={id:'d4',type:'inventory',date:'1405/10/05',goodId:'g1',qty:4,direction:'increase',reason:'موجودی افتتاحیه'};
post(opening);
assert(db.stock.g1===7,'Opening inventory must increase stock');
const decrease={id:'d5',type:'inventory',date:'1405/10/05',goodId:'g1',qty:2,direction:'decrease',reason:'اصلاح کاهشی'};
post(decrease);
assert(db.stock.g1===5,'Stock decrease must be applied');
rejected=false;try{post({id:'d6',type:'inventory',date:'1405/10/05',goodId:'g1',qty:6,direction:'decrease'})}catch(e){rejected=/موجودی/.test(e.message)}
assert(rejected&&db.stock.g1===5,'Excessive stock decrease must be rejected without mutation');
for(const [id,type,amount] of [['d7','receipt',200],['d8','payment',50],['d9','expense',25],['d10','income',10]]){
 const doc={id,type,date:'1405/10/05',amount,total:amount,cashAccountId:'cash1',personId:'p1',personName:'طرف حساب آزمون'};
 post(doc);assert(balanced(db.journal[0]),type+' journal must balance');
}
rejected=false;try{post({id:'d11',type:'receipt',date:'1405/10/05',amount:20})}catch(e){rejected=/حساب بانکی/.test(e.message)}
assert(rejected,'Receipt without a valid cash account must be rejected');
rejected=false;try{post(purchase)}catch(e){rejected=/قبلاً/.test(e.message)}
assert(rejected,'Duplicate posting must be rejected');
console.log('PASS: purchase, sale, purchase and sales returns, original-invoice quantity limits, COGS reversal, oversell guard, opening stock, stock adjustment, cash movements, balanced journals and duplicate guard');

const openingDb={people:[{id:'p-debit',name:'مشتری بدهکار',opening:300},{id:'p-credit',name:'تأمین‌کننده بستانکار',opening:-120}],goods:[],stock:{},docs:[],journal:[],cashAccounts:[{id:'c1',name:'بانک آزمون',opening:500}],counters:{}};
const os=source.indexOf('const createOpeningEntry='),oe=source.indexOf('\nconst showDoc=',os);
if(os<0||oe<0)throw new Error('Could not locate opening entry function');
const createOpeningEntry=new Function('findFinancialPeriod',source.slice(os,oe+1)+';return createOpeningEntry;')(()=>null);
const opened=createOpeningEntry(openingDb,p=>p+'-'+(++serial),()=> '1405/10/06');
assert(opened.journal.debit===800&&opened.journal.credit===800,'Opening entry must balance');
assert(opened.journal.lines.some(x=>x.account==='سرمایه مالک'&&x.credit===680),'Owner equity must be the balancing credit');
assert(opened.journal.lines.some(x=>x.account==='حساب دریافتنی'&&x.debit===300),'Debit party opening must map to receivables');
assert(opened.journal.lines.some(x=>x.account==='حساب پرداختنی'&&x.credit===120),'Credit party opening must map to payables');
let duplicate=false;try{createOpeningEntry(openingDb,p=>p+'-dup',()=> '1405/10/06')}catch(e){duplicate=/قبلاً/.test(e.message)}
assert(duplicate,'Duplicate opening must be rejected');
const negativeEquityDb={people:[{id:'p-credit',name:'تأمین‌کننده',opening:-300}],goods:[],stock:{},docs:[],journal:[],cashAccounts:[{id:'c-small',name:'بانک',opening:100}],counters:{}};
const negativeEquity=createOpeningEntry(negativeEquityDb,p=>p+'-negative',()=> '1405/10/06');
assert(negativeEquity.journal.lines.some(x=>x.account==='سرمایه مالک'&&x.debit===200),'Liabilities exceeding assets must create a debit balance in owner equity, not an assumed owner withdrawal');
const stockDb={people:[],goods:[],stock:{g1:5},docs:[{id:'inv-open',type:'inventory',reason:'موجودی افتتاحیه'}],journal:[{id:'j1',docId:'inv-open',lines:[{account:'موجودی کالا',debit:500,credit:0},{account:'تعدیلات موجودی',debit:0,credit:500}],debit:500,credit:500}],cashAccounts:[],counters:{}};
const stockOpen=createOpeningEntry(stockDb,p=>p+'-s',()=> '1405/10/06');
assert(stockOpen.inventoryJournals===1&&stockDb.journal[0].lines.some(x=>x.account==='سرمایه مالک'&&x.credit===500),'Opening inventory counterpart must move to owner equity');
console.log('PASS: balanced opening entry, owner equity, party/cash mappings, duplicate guard, opening inventory reclassification');

const catalogStart=source.indexOf('const accountCatalog='),catalogEnd=source.indexOf('\nconst resolveAccount=',catalogStart);
if(catalogStart<0||catalogEnd<0)throw Error('Could not locate account catalog');
const accountCatalog=new Function(source.slice(catalogStart,catalogEnd)+';return accountCatalog;')();
const resolverStart=source.indexOf('const resolveAccount='),resolverEnd=source.indexOf('\nconst buildLedger=',resolverStart);
const resolveAccount=new Function('accountCatalog',source.slice(resolverStart,resolverEnd)+';return resolveAccount;')(accountCatalog);
const ledgerStart=source.indexOf('const buildLedger='),ledgerEnd=source.indexOf('\nconst reportsView=',ledgerStart);
const buildLedger=new Function('resolveAccount',source.slice(ledgerStart,ledgerEnd)+';return buildLedger;')(resolveAccount);
assert(accountCatalog.length>=14,'Chart of accounts must include the core accounting groups');
assert(accountCatalog.some(a=>a.code==='1000'&&a.name==='بانک و صندوق'&&a.nature==='debit'),'Cash account must be a current asset');
assert(accountCatalog.some(a=>a.code==='2000'&&a.name==='حساب پرداختنی'&&a.nature==='credit'),'Payables must be a liability');
assert(accountCatalog.some(a=>a.code==='3000'&&a.name==='سرمایه مالک'&&a.nature==='credit'),'Owner equity must be credit nature');
assert(accountCatalog.some(a=>a.code==='4000'&&a.name==='فروش'&&a.nature==='credit'),'Sales must be revenue');
assert(accountCatalog.some(a=>a.code==='4030'&&a.name==='درآمد خدمات'&&a.group==='درآمد عملیاتی'&&a.nature==='credit'),'Service revenue must be classified as operating revenue');
assert(accountCatalog.some(a=>a.code==='6030'&&a.name==='هزینه خدمات خریداری‌شده'&&a.group==='هزینه‌های عملیاتی'&&a.nature==='debit'),'Purchased services must be classified as operating expense');
assert(resolveAccount({account:'درآمد خدمات'}).nature==='credit'&&resolveAccount({account:'هزینه خدمات خریداری‌شده'}).nature==='debit','Service journal lines must resolve to the correct account nature');
assert(resolveAccount({account:'حساب طرف حساب'},'receipt').name==='حساب دریافتنی','Receipt counterparty ledger must map to receivables');
assert(resolveAccount({account:'حساب طرف حساب'},'payment').name==='حساب پرداختنی','Payment counterparty ledger must map to payables');
const ledger=buildLedger([{id:'j1',docId:'d1',date:'1405/01/01',docType:'receipt',lines:[{account:'بانک و صندوق',cashAccountId:'c1',cashAccountName:'صندوق',debit:100,credit:0},{account:'حساب طرف حساب',partyId:'p1',partyName:'مشتری',debit:0,credit:100}]},{id:'j2',docId:'d2',date:'1405/01/02',docType:'payment',lines:[{account:'حساب طرف حساب',partyId:'p2',partyName:'تأمین‌کننده',debit:50,credit:0},{account:'بانک و صندوق',cashAccountId:'c1',cashAccountName:'صندوق',debit:0,credit:50}]}]);
assert(ledger.some(a=>a.code==='1000'&&a.debit===100&&a.credit===50),'General ledger must aggregate cash movements');
assert(ledger.some(a=>a.code==='1010'&&a.detailId==='p1'&&a.credit===100),'Customer receipt must appear in receivable subsidiary ledger');
assert(ledger.some(a=>a.code==='2000'&&a.detailId==='p2'&&a.debit===50),'Supplier payment must appear in payable subsidiary ledger');
console.log('PASS: chart of accounts, account nature, receipt/payment control mapping and subsidiary general ledger');

const statementsStart=source.indexOf('const buildStatements='),statementsEnd=source.indexOf('\nconst reportsView=',statementsStart);
if(statementsStart<0||statementsEnd<0)throw new Error('Could not locate financial statements helper');
const buildStatements=new Function(source.slice(statementsStart,statementsEnd)+';return buildStatements;')();
const statementLedger=[{code:'1000',debit:1000,credit:0},{code:'1010',debit:500,credit:0},{code:'1020',debit:300,credit:0},{code:'2000',debit:0,credit:200},{code:'3000',debit:0,credit:1000},{code:'4000',debit:0,credit:800},{code:'5000',debit:300,credit:0},{code:'6000',debit:100,credit:0},{code:'4020',debit:0,credit:100}];
const statementDocs=[{type:'sales',total:800},{type:'expense',amount:100},{type:'income',amount:100}];
const statementJournals=[{lines:[{account:'بهای تمام‌شده',debit:300,credit:0}]}];
const statements=buildStatements(statementLedger,statementDocs,statementJournals);
assert(statements.sales===800&&statements.cogs===300&&statements.grossProfit===500,'Income statement must calculate net sales, COGS and gross profit');
assert(statements.netProfit===500,'Income statement must include expenses and other income');
assert(statements.totalAssets===1800&&statements.totalLiabilities===200&&statements.totalEquity===1500,'Balance sheet must classify assets, liabilities, owner equity and current result');
assert(Math.abs(statements.balanceDifference-100)<0.001,'Balance sheet must expose the accounting equation difference instead of concealing an imbalance');
const advanceStatements=buildStatements([{code:'1000',debit:100,credit:0},{code:'1010',debit:0,credit:75},{code:'2000',debit:40,credit:0},{code:'3000',debit:0,credit:65}],[],[]);
assert(advanceStatements.assets.some(x=>x.code==='1030'&&x.value===40),'Debit supplier balance must be reclassified as a supplier advance asset');
assert(advanceStatements.liabilities.some(x=>x.code==='2020'&&x.value===75),'Credit customer balance must be reclassified as a customer advance liability');

console.log('PASS: income statement, balance sheet classification and accounting equation control');


const periodStart=source.indexOf('const normalizeFinancialDate='),periodEnd=source.indexOf('const accountCatalog=',periodStart);
if(periodStart<0||periodEnd<0)throw new Error('Could not locate financial period engine');
const periodApi=new Function(source.slice(periodStart,periodEnd)+';return {normalizeFinancialDate,isValidFinancialDate,financialDateInRange,findFinancialPeriod,createFinancialPeriod,createPeriodOpeningEntry,closeFinancialPeriod};')();
const periodDb={docs:[],journal:[],financialPeriods:[],counters:{},stock:{}};
const periodNext=prefix=>prefix+'-'+(++serial);
const p1=periodApi.createFinancialPeriod(periodDb,{name:'سال مالی ۱۴۰۵',startDate:'۱۴۰۵/۰۱/۰۱',endDate:'۱۴۰۵/۱۲/۲۹'},periodNext);
const p2=periodApi.createFinancialPeriod(periodDb,{name:'سال مالی ۱۴۰۶',startDate:'۱۴۰۶/۰۱/۰۱',endDate:'۱۴۰۶/۱۲/۲۹'},periodNext);
assert(periodDb.activeFinancialPeriodId===p2.id,'New financial period must become active');
assert(!periodApi.isValidFinancialDate('۱۴۰۵/۱۳/۰۱')&&!periodApi.isValidFinancialDate('۱۴۰۵/۰۱/۳۲')&&periodApi.isValidFinancialDate('۱۴۰۵/۱۲/۲۹'),'Jalali financial period dates must reject invalid month/day values');
let overlapRejected=false;try{periodApi.createFinancialPeriod(periodDb,{name:'هم‌پوشان',startDate:'۱۴۰۵/۱۲/۲۰',endDate:'۱۴۰۶/۰۱/۲۰'},periodNext)}catch(e){overlapRejected=/هم‌پوشانی/.test(e.message)}
assert(overlapRejected,'Overlapping financial periods must be rejected');
assert(periodApi.findFinancialPeriod(periodDb,'۱۴۰۶/۰۲/۰۱').id===p2.id,'A document date must resolve to the active period');
let outsideRejected=false;try{periodApi.findFinancialPeriod(periodDb,'۱۴۰۵/۰۲/۰۱')}catch(e){outsideRejected=/خارج از بازه/.test(e.message)}
assert(outsideRejected,'Documents outside the active period must be rejected');
periodDb.docs.push({id:'pd-sale',type:'sales',date:'۱۴۰۵/۰۲/۰۱',financialPeriodId:p1.id,posted:true,total:100},{id:'pd-expense',type:'expense',date:'۱۴۰۵/۰۳/۰۱',financialPeriodId:p1.id,posted:true,amount:40});
periodDb.journal.push({id:'pj-sale',docId:'pd-sale',date:'۱۴۰۵/۰۲/۰۱',financialPeriodId:p1.id,debit:100,credit:100,lines:[{account:'حساب دریافتنی',partyId:'customer',partyName:'مشتری',debit:100,credit:0},{account:'فروش',debit:0,credit:100}]},{id:'pj-expense',docId:'pd-expense',date:'۱۴۰۵/۰۳/۰۱',financialPeriodId:p1.id,debit:40,credit:40,lines:[{account:'هزینه',debit:40,credit:0},{account:'بانک و صندوق',cashAccountId:'cash',cashAccountName:'بانک',debit:0,credit:40}]});
const closed=periodApi.closeFinancialPeriod(periodDb,p1.id,periodNext);
assert(p1.status==='closed'&&closed.journal.kind==='financial-closing','Closing a period must lock it and create an identified closing journal');
assert(closed.journal.debit===100&&closed.journal.credit===100,'Closing journal must balance and close temporary accounts');
assert(closed.journal.lines.some(x=>x.account==='سود و زیان انباشته'&&x.credit===60),'Period profit must transfer to retained earnings');
let doubleCloseRejected=false;try{periodApi.closeFinancialPeriod(periodDb,p1.id,periodNext)}catch(e){doubleCloseRejected=/قبلاً بسته/.test(e.message)}
assert(doubleCloseRejected,'A financial period must not be closed twice');
const nextOpening=periodApi.createPeriodOpeningEntry(periodDb,p1.id,p2.id,periodNext);
assert(nextOpening.debit===nextOpening.credit&&nextOpening.journal.financialPeriodId===p2.id,'Next period opening journal must balance and belong to the target period');
assert(nextOpening.journal.lines.some(x=>x.account==='حساب دریافتنی'&&x.debit===100),'Next period must carry forward receivables');
assert(nextOpening.journal.lines.some(x=>x.account==='بانک و صندوق'&&x.credit===40),'Next period must carry forward cash/payable-side balances');
assert(nextOpening.journal.lines.some(x=>x.account==='سود و زیان انباشته'&&x.credit===60),'Next period must carry forward retained earnings');
let openingTwiceRejected=false;try{periodApi.createPeriodOpeningEntry(periodDb,p1.id,p2.id,periodNext)}catch(e){openingTwiceRejected=/قبلاً ایجاد/.test(e.message)}
assert(openingTwiceRejected,'A period opening journal must not be duplicated');
console.log('PASS: financial period ranges, overlap and date guards, balanced closing, profit transfer, duplicate-close guard and next-period opening');


const periodPostStart=source.indexOf('const post=doc=>'),periodPostEnd=source.indexOf('\nconst createOpeningEntry=',periodPostStart);
const periodPostDb={goods:[],stock:{},docs:[],journal:[],cashAccounts:[{id:'period-cash',name:'صندوق دوره',type:'صندوق نقدی'}],counters:{},financialPeriods:periodDb.financialPeriods,activeFinancialPeriodId:p2.id};
const periodPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',source.slice(periodPostStart,periodPostEnd+1)+';return post;')(periodPostDb,periodNext,periodApi.findFinancialPeriod,normalizeFor(periodPostDb),valuationFor(periodPostDb),isServiceGood);
const inPeriodExpense={id:'period-expense',type:'expense',date:'۱۴۰۶/۰۲/۰۱',amount:10,cashAccountId:'period-cash'};
periodPost(inPeriodExpense);
assert(inPeriodExpense.financialPeriodId===p2.id&&periodPostDb.journal[0].financialPeriodId===p2.id,'Posted documents and journals must retain their active period identity');
let closedPeriodPostRejected=false;try{periodPost({id:'closed-period-expense',type:'expense',date:'۱۴۰۵/۰۲/۰۱',amount:5,cashAccountId:'period-cash'})}catch(e){closedPeriodPostRejected=true}
assert(closedPeriodPostRejected&&periodPostDb.journal.length===1,'Posting into a closed or inactive period must be rejected without journal mutation');
const statementsFnStart=source.indexOf('const buildStatements='),statementsFnEnd=source.indexOf('\nconst reportsView=',statementsFnStart);
const periodStatementsFn=new Function(source.slice(statementsFnStart,statementsFnEnd)+';return buildStatements;')();
const afterCloseStatements=periodStatementsFn([{code:'3040',debit:0,credit:40},{code:'4000',debit:0,credit:0},{code:'5000',debit:0,credit:0},{code:'6000',debit:0,credit:0}], [{type:'sales',total:100},{type:'expense',amount:40}], [{kind:'sale',lines:[{account:'بهای تمام‌شده',debit:20,credit:0}]},{kind:'financial-closing',lines:[{account:'بهای تمام‌شده',debit:0,credit:20}]}]);
assert(afterCloseStatements.cogs===20&&afterCloseStatements.netProfit===40,'Closing journal must not erase the reported period COGS or operating result');
assert(afterCloseStatements.balanceProfit===0&&afterCloseStatements.totalEquity===40,'Closed-period result must remain in retained earnings without double counting balance-sheet equity');
console.log('PASS: document-to-period posting guard, closed-period write rejection, and post-closing financial statement integrity');


const codeStart=source.indexOf('const CODEBOOK='),codeEnd=source.indexOf('\nlet css=',codeStart);
if(codeStart<0||codeEnd<0)throw new Error('Could not locate numeric codebook');
const codeDb={people:[{id:'PE-00001',code:'D-00001',accountType:'بدهکار'},{id:'PE-00002',code:'C-00001',accountType:'بستانکار'}],goods:[{id:'GD-00001',code:'K-00001'},{id:'GD-00002',code:'S-00001',type:'خدمات'}],cashAccounts:[{id:'CA-00001',code:'C-00001'}],warehouses:[{id:'WH-00001',code:'WH-OLD',name:'انبار اصلی'}],financialPeriods:[],docs:[{id:'D-00001',type:'purchase',number:'PB-00001'},{id:'D-00002',type:'sales',number:'SL-00001'},{id:'D-00003',type:'receipt',number:'RC-00001'},{id:'D-00004',type:'payment',number:'PY-00001'},{id:'D-00005',type:'check_event',number:'CH-00001'}],counters:{}};
const codeTools=new Function('db','isServiceGood',source.slice(codeStart,codeEnd)+';return {nextCode,migrateCodes};')(codeDb,isServiceGood);
assert(codeTools.migrateCodes(),'Legacy identifiers must be migrated to numeric codes');
assert(codeDb.people[0].code==='20002500'&&codeDb.people[1].code==='21002500','Debtor and creditor subsidiary codes must use separate numeric ranges');
assert(codeDb.goods[0].code==='30006401','Goods must receive the 3000 numeric code range');
assert(codeDb.goods[1].code==='31006401','Services must receive their separate 3100 numeric code range');
assert(codeDb.cashAccounts[0].code==='40001001','Cash accounts must receive the 4000 numeric code range');
assert(codeDb.warehouses[0].code==='71001001','Warehouses must receive the 7100 numeric code range');
assert(codeDb.docs[0].number==='50001001'&&codeDb.docs[1].number==='51001001','Purchase and sales invoices must use separate numeric ranges');
assert(codeDb.docs[2].number==='60001001'&&codeDb.docs[3].number==='61001001','Receipts and payments must use separate numeric ranges');
assert(codeDb.docs[4].number==='62001001','Check lifecycle operations must use their own numeric document sequence');
assert(codeTools.nextCode('goods')==='30006402','New numeric codes must continue after migrated records');
assert(codeTools.nextCode('services')==='31006402','New service codes must continue after migrated records');
assert(codeTools.nextCode('warehouse')==='71001002','New warehouse codes must continue after migrated records');
assert(codeTools.nextCode('checkEvent')==='62001002','Check lifecycle document codes must continue after migration');
assert(source.includes('goodPhotoFile')&&source.includes('goodBarcode')&&source.includes('goodBuyDiscount')&&source.includes('goodSellDiscount'),'Goods form must include image upload, generated barcode and all requested price fields');
assert(source.includes('if(editing&&type!==initialType)')&&source.includes('hasHistory=(db.docs||[]).some(d=>d.posted')&&source.includes('for(const bucket of Object.values(db.stockValueByWarehouse||{}))delete bucket[id]'),'Goods with stock or posted history must not be retyped as services, and deleting an unlinked good must clear its carrying value');
assert(source.includes('warehousePhotoFile')&&source.includes('warehouseType')&&source.includes("openWarehouseForm"),'Warehouse form must include logo upload, warehouse type and dedicated creation flow');
assert(source.includes('branchCode')&&source.includes('smsApiUrl')&&source.includes('smsAccountRef'),'Bank accounts must support branch metadata and bank SMS integration settings');
assert(!source.includes('printinvoice')&&source.includes('id="wprint"')&&source.includes('data-del=')&&source.includes('حذف قلم فاکتور'),'Draft invoices must not expose print; saved documents must retain print and per-line deletion controls');
assert(source.includes("{code:'1040',name:'اسناد دریافتنی - چک در جریان',group:'دارایی جاری'")&&source.includes("{code:'2030',name:'اسناد پرداختنی - چک صادره',group:'بدهی جاری'"),'Checks receivable and checks payable must be represented as separate balance-sheet accounts');
assert(source.includes("x.method==='چک'&&x.personId"),'Customer and supplier check settlements must be excluded from recognized income and expense totals');
console.log('PASS: numeric codebook, legacy migration, debtor/creditor detail codes, goods, cash, invoice, receipt and payment sequences');
const checkDb=makeDb();checkDb.people=[{id:'check-customer',opening:100},{id:'check-supplier',opening:-100}];checkDb.cashAccounts=[{id:'bank-check',name:'بانک آزمون',type:'بانکی',opening:0}];let checkSerial=0;const checkNext=prefix=>prefix+'-'+(++checkSerial);const checkPost=new Function('db','next','findFinancialPeriod','normalizeWarehouseName','ensureWarehouseValuation','isServiceGood',postSource+';return post;')(checkDb,checkNext,()=>null,normalizeFor(checkDb),valuationFor(checkDb),isServiceGood);const checkBalanceSource=source.slice(source.indexOf('const cashBalance=id=>'),source.indexOf('\nconst partyBalances=',source.indexOf('const cashBalance=id=>')));const checkCashBalance=new Function('db',checkBalanceSource+';return cashBalance;')(checkDb);const partyStart=source.indexOf('const partyBalances=id=>'),partyEnd=source.indexOf('\ndashboardRefresh=',partyStart);const checkPartyBalances=new Function('db',source.slice(partyStart,partyEnd+1)+';return partyBalances;')(checkDb);const transitionStart=source.indexOf('const transitionCheck='),transitionEnd=source.indexOf('\nconst cashBalance=',transitionStart);if(transitionStart<0||transitionEnd<0)throw new Error('Could not locate check lifecycle engine');const transitionSource=source.slice(transitionStart,transitionEnd);const transitionCheck=new Function('db','checkDoc','action','cashAccountId','next','nextCode','dateValue','findFinancialPeriod','todayIso',transitionSource+';return transitionCheck;')();const findPeriod=()=>null;let checkCodeSerial=0;const checkCodeNext=()=> '6200'+String(++checkCodeSerial).padStart(4,'0');const receivedCheck={id:'received-check',type:'income',personId:'check-customer',personName:'مشتری چک‌دهنده',method:'چک',amount:60,total:60,dueDate:'2026-12-27',checkBankName:'بانک آزمون',checkAccountNumber:'123',checkNumber:'1001',date:'1405/10/06'};checkPost(receivedCheck);checkDb.docs.unshift(receivedCheck);assert(receivedCheck.checkStatus==='در جریان'&&receivedCheck.posted,'A received check must be posted as pending');assert(checkCashBalance('bank-check')===0,'A pending received check must not increase bank balance');assert(checkPartyBalances('check-customer').debit===40,'A received pending check must reduce customer receivable immediately');assert(checkDb.journal[0].lines.some(x=>x.account==='اسناد دریافتنی - چک در جریان'&&x.debit===60),'A received check must be posted to checks receivable, not bank');const earlyCheck={...receivedCheck,id:'early-check',dueDate:'2099-12-31'};let earlyClearRejected=false,earlyClearError='';try{transitionCheck(checkDb,earlyCheck,'cleared','bank-check',checkNext,checkCodeNext,()=> '1405/10/06',findPeriod,'2026-12-26')}catch(e){earlyClearError=e.message;earlyClearRejected=/سررسید/.test(e.message)}assert(earlyClearRejected,'A check cannot be cleared before maturity; actual result: '+earlyClearError);assert(checkCashBalance('bank-check')===0,'A pending check must leave bank balance unchanged after rejected early clearance');transitionCheck(checkDb,receivedCheck,'bounced',null,checkNext,checkCodeNext,()=> '1405/10/07',findPeriod,'2026-12-27');assert(receivedCheck.checkStatus==='برگشت‌خورده'&&checkPartyBalances('check-customer').debit===100,'A bounced received check must restore the customer receivable');assert(checkCashBalance('bank-check')===0,'A bounced received check must not move bank balance');const receivedAgain={...receivedCheck,id:'received-check-2',checkStatus:undefined,posted:false,journalId:undefined,checkNumber:'1002'};checkPost(receivedAgain);checkDb.docs.unshift(receivedAgain);transitionCheck(checkDb,receivedAgain,'cleared','bank-check',checkNext,checkCodeNext,()=> '1405/10/07',findPeriod,'2026-12-27');assert(receivedAgain.checkStatus==='وصول‌شده'&&checkCashBalance('bank-check')===60,'A cleared received check must increase bank balance exactly once');assert(checkPartyBalances('check-customer').debit===40,'Clearing a received check must not double-adjust the customer account');const issuedCheck={id:'issued-check',type:'expense',personId:'check-supplier',personName:'تأمین‌کننده چک‌گیرنده',method:'چک',amount:35,total:35,dueDate:'2026-12-27',checkBankName:'بانک آزمون',checkAccountNumber:'456',checkNumber:'2001',date:'1405/10/06'};checkPost(issuedCheck);checkDb.docs.unshift(issuedCheck);assert(checkPartyBalances('check-supplier').credit===65&&checkCashBalance('bank-check')===60,'Issuing a pending check must reduce supplier payable but must not reduce bank balance');transitionCheck(checkDb,issuedCheck,'bounced',null,checkNext,checkCodeNext,()=> '1405/10/07',findPeriod,'2026-12-27');assert(checkPartyBalances('check-supplier').credit===100&&checkCashBalance('bank-check')===60,'A bounced issued check must restore supplier payable without changing bank');const issuedAgain={...issuedCheck,id:'issued-check-2',checkStatus:undefined,posted:false,journalId:undefined,checkNumber:'2002'};checkPost(issuedAgain);checkDb.docs.unshift(issuedAgain);transitionCheck(checkDb,issuedAgain,'cleared','bank-check',checkNext,checkCodeNext,()=> '1405/10/07',findPeriod,'2026-12-27');assert(issuedAgain.checkStatus==='پاس‌شده'&&checkCashBalance('bank-check')===25,'A cleared issued check must reduce bank balance exactly once');assert(checkDb.journal.every(balanced),'All check issue, clearance and bounce journals must remain balanced');console.log('PASS: pending checks, maturity guard, customer/supplier settlement, bounce reversal and bank-only-on-clearance');


assert(source.includes("money(value)")&&source.includes("stockValueByWarehouse"),'Inventory valuation reports must use the persisted weighted-average stock value, not the current goods-card price');

const partyMarkupStart=source.indexOf('const partyPrintMarkup='),partyMarkupEnd=source.indexOf('\nconst invoiceLineAmounts=',partyMarkupStart);
if(partyMarkupStart<0||partyMarkupEnd<0)throw new Error('Could not locate compact invoice party print formatter');
const partyMarkup=new Function('esc',source.slice(partyMarkupStart,partyMarkupEnd)+';return partyPrintMarkup;')(value=>String(value??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])));
const partyMarkupHtml=partyMarkup({firstName:'علی',lastName:'رضایی',businessName:'فروشگاه باران',nationalId:'14001234567',registrationNo:'12345',economic:'411111111111',address:'تهران',phone:'02100000000'},'مشخصات خریدار');
assert(partyMarkupHtml.includes('فروشگاه باران — علی رضایی')&&!partyMarkupHtml.includes('نوع شخص')&&!partyMarkupHtml.includes('نوع کسب‌وکار')&&partyMarkupHtml.includes('شناسه ملی:')&&partyMarkupHtml.includes('شماره ثبت:')&&partyMarkupHtml.includes('border:1px solid #555'),'Invoice party print must combine business and responsible person in one clean card without form-only labels or inner field borders');
const invoicePrintStart=source.indexOf('const invoiceLineAmounts='),invoicePrintEnd=source.indexOf('\nconst businessPrintMarkup=',invoicePrintStart);
if(invoicePrintStart<0||invoicePrintEnd<0)throw new Error('Could not locate invoice print calculations');
const invoicePrintFns=new Function('fa','esc','invoicePrintColumnWidths',source.slice(invoicePrintStart,invoicePrintEnd)+';return {invoiceLineAmounts,invoicePrintTable};')(value=>String(value),value=>String(value??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])),invoicePrintColumnWidths);
const lineTest=invoicePrintFns.invoiceLineAmounts({subtotal:300,discount:30,lineDiscount:20,globalDiscount:10,tax:24.3,discountMode:'line-amount',items:[{name:'کالای یک',qty:2,price:100,discountValue:20,code:'G1',unit:'عدد'},{name:'کالای دو',qty:1,price:100,code:'G2',unit:'عدد'}]});
assert(Math.abs(lineTest.reduce((n,x)=>n+x.gross,0)-300)<.001&&Math.abs(lineTest.reduce((n,x)=>n+x.discount,0)-30)<.001&&Math.abs(lineTest.reduce((n,x)=>n+x.net,0)-270)<.001&&Math.abs(lineTest.reduce((n,x)=>n+x.tax,0)-24.3)<.001&&Math.abs(lineTest.reduce((n,x)=>n+x.total,0)-294.3)<.001,'Invoice print must allocate line and invoice discounts plus VAT proportionally without changing document totals');
const printTableHtml=invoicePrintFns.invoicePrintTable({subtotal:300,discount:30,lineDiscount:20,globalDiscount:10,tax:24.3,discountMode:'line-amount',items:[{name:'کالای یک',qty:2,price:100,discountValue:20,code:'G1',unit:'عدد'},{name:'کالای دو',qty:1,price:100,code:'G2',unit:'عدد'}]},'A4');
assert(printTableHtml.includes('شناسه کالا / خدمت')&&printTableHtml.includes('واحد')&&printTableHtml.includes('مقدار / تعداد')&&printTableHtml.includes('مبلغ واحد (ریال)')&&printTableHtml.includes('مبلغ قبل از تخفیف (ریال)')&&printTableHtml.includes('مبلغ تخفیف (ریال)')&&printTableHtml.includes('مبلغ پس از تخفیف (ریال)')&&printTableHtml.includes('نرخ مالیات بر ارزش افزوده')&&printTableHtml.includes('مبلغ مالیات و عوارض (ریال)')&&printTableHtml.includes('سایر مالیات، عوارض و وجوه قانونی (ریال)')&&printTableHtml.includes('مبلغ نهایی قلم (ریال)')&&printTableHtml.includes('کالای یک'),'Invoice print table must expose all thirteen detailed tax-compliant item columns and totals');
const statementStart=source.indexOf('const buildPartyStatementRows='),statementEnd=source.indexOf('\nconst printPersonStatement=',statementStart);
if(statementStart<0||statementEnd<0)throw new Error('Could not locate party statement calculation');
const statementDb={docs:[],journal:[]},party={id:'asadi',opening:0,displayName:'آقای اسدی'};
for(let i=1;i<=22;i++){const id='invoice-'+i,amount=i===22?30000000:20000000;statementDb.docs.push({id,number:'SL-'+String(i).padStart(3,'0'),type:'sales',date:'1405/01/'+String(i).padStart(2,'0'),personId:'asadi',total:amount});statementDb.journal.push({docId:id,lines:[{partyId:'asadi',debit:amount,credit:0}]})}
statementDb.docs.push({id:'cash-receipt',number:'RC-001',type:'receipt',date:'1405/10/01',personId:'asadi',amount:150000000,method:'نقدی',notes:'آقای اسدی'});
statementDb.journal.push({docId:'cash-receipt',lines:[{partyId:'asadi',debit:0,credit:150000000}]});
for(let i=1;i<=5;i++){const id='check-'+i;statementDb.docs.push({id,number:'CH-'+i,type:'income',date:'1405/10/0'+i,personId:'asadi',amount:50000000,total:50000000,method:'چک',checkDirection:'received',checkStatus:'در جریان',checkNumber:'100'+i,dueDate:'1405/11/0'+i});statementDb.journal.push({docId:id,lines:[{partyId:'asadi',debit:0,credit:50000000}]})}
const buildStatement=new Function('db',source.slice(statementStart,statementEnd)+';return buildPartyStatementRows;')(statementDb);
const statement=buildStatement(party);
assert(statement.rows.length===28&&statement.rows.filter(r=>r.type==='فاکتور فروش').length===22&&statement.rows.filter(r=>r.method==='چک').length===5,'Party statement must retain all 22 invoices, one cash receipt and five separate check transactions');
assert(statement.totalDebit===450000000&&statement.totalCredit===400000000&&statement.closing===50000000,'Party statement must calculate 450m debit, 400m credit and 50m closing receivable from journal lines');
assert(statement.rows.filter(r=>r.method==='چک').every(r=>r.checkNumber&&r.dueDate&&r.checkStatus==='در جریان'),'Party statement must include check number, maturity and lifecycle status on every check row');
assert(statement.rows.filter(r=>r.method==='چک').every(r=>r.type==='دریافت اسناد دریافتنی'&&r.description.startsWith('دریافت چک شماره ')&&r.description.includes('ثبت در اسناد دریافتنی')),'Received cheque rows must use the receipt document type and describe the cheque, never repeat the account holder name');
assert(statement.rows.find(r=>r.id==='cash-receipt').type==='دریافت وجه'&&statement.rows.find(r=>r.id==='cash-receipt').description==='دریافت وجه به روش نقدی','Cash receipt narration must use the standard receipt term and must not expose the party name');
statementDb.docs.push({id:'check-event-1',number:'CE-001',type:'check_event',checkOriginalDocId:'check-1',checkAction:'cleared',checkDirection:'received',personId:'asadi',date:'1405/11/02',status:'ثبت‌شده'});
const resolvedCheck=buildStatement(party).rows.find(r=>r.id==='check-event-1');
assert(resolvedCheck&&resolvedCheck.type==='وصول اسناد دریافتنی'&&resolvedCheck.checkNumber==='1001'&&resolvedCheck.dueDate==='1405/11/01'&&resolvedCheck.checkStatus==='وصول‌شده'&&resolvedCheck.description.includes('وصول چک شماره 1001'),'Cheque lifecycle statement rows must inherit original cheque number and maturity and use the correct accounting status');
console.log('PASS: tax-aware invoice print, natural party identity block, and 28-row journal-backed party statement');

const taxBuilderStart=source.indexOf('const buildTaxInvoicePayload='),taxBuilderEnd=source.indexOf('\nconst invoicePrintTable=',taxBuilderStart);
if(taxBuilderStart<0||taxBuilderEnd<0)throw new Error('Could not locate V7.8 tax invoice payload builder');
const taxPayloadDb={goods:[{id:'tax-good',taxId:'1234567890123',taxUnitCode:'164',name:'کالای مشمول'}],people:[],business:{}};
const taxLineAmounts=doc=>(doc.items||[]).map(item=>{const gross=(Number(item.qty)||0)*(Number(item.price)||0),discount=Number(item.discount)||100,net=gross-discount;return {item,gross,discount,net,tax:171,taxRate:9,otherTax:0}});
const buildTaxPayloadFor=db=>new Function('db','invoiceLineAmounts',source.slice(taxBuilderStart,taxBuilderEnd)+';return buildTaxInvoicePayload;')(db,taxLineAmounts);
const buildTaxPayload=buildTaxPayloadFor(taxPayloadDb);
const taxDoc={id:'tax-doc',type:'sales',number:'0000000042',issueTimestamp:1760000000000,subtotal:2000,discount:100,tax:171,total:2071,creditPaid:2071,taxInvoice:{version:'RC_IITP.IS_V7.8',inty:1,inno:'0000000042',inp:1,ins:1,tob:1,setm:2},sellerSnapshot:{economic:'41111111111111',branchCode:'0001'},partySnapshot:{personKind:'حقیقی',national:'0012345678',postal:'1234567890',economic:''},items:[{goodId:'tax-good',name:'کالای مشمول',qty:2,price:1000,taxId:'1234567890123',taxUnitCode:'164'}]};
const taxResult=buildTaxPayload(taxDoc);
assert(taxResult.valid&&taxResult.payload.header.inno==='0000000042'&&taxResult.payload.header.tob===1&&taxResult.payload.header.setm===2,'V7.8 payload must map invoice serial, buyer kind and settlement method');
assert(taxResult.payload.header.tprdis===20000&&taxResult.payload.header.tdis===1000&&taxResult.payload.header.tvam===1710&&taxResult.payload.header.tbill===20710,'V7.8 tax payload monetary values must convert app Toman to required Rial');
assert(taxResult.payload.body[0].sstid==='1234567890123'&&taxResult.payload.body[0].mu==='164'&&taxResult.payload.body[0].prdis===20000&&taxResult.payload.body[0].vam===1710&&taxResult.payload.body[0].fee===10000,'V7.8 item payload must include tax ID, unit code, unit price, gross and VAT in Rial');
const invalidTax=buildTaxPayloadFor({goods:[],people:[]})({...taxDoc,sellerSnapshot:{economic:'bad'},items:[{goodId:'missing-good',name:'کالای بدون شناسه',qty:1,price:1000,taxId:'',taxUnitCode:''}]});
assert(!invalidTax.valid&&invalidTax.errors.some(x=>x.includes('شماره اقتصادی'))&&invalidTax.errors.some(x=>x.includes('شناسه مالیاتی')),'V7.8 payload validator must reject missing seller economic number and item tax identifier');
console.log('PASS: V7.8 tax invoice payload mapping, Rial conversion and mandatory field validation');


const reportHelperStart=source.indexOf('const reportColumnLabels='),reportHelperEnd=source.indexOf('\nconst reportControls=',reportHelperStart);
if(reportHelperStart<0||reportHelperEnd<0)throw new Error('Could not locate accounting-specific report table formatters');
const reportDb={docs:[],goods:[{id:'g-report',name:'کالای گزارش',code:'G-1',type:'کالا',unit:'عدد',buy:100,sell:150,warehouse:'انبار اصلی'}],stock:{'g-report':4},stockByWarehouse:{'انبار اصلی':{'g-report':4}},stockValueByWarehouse:{'انبار اصلی':{'g-report':360}},cashAccounts:[]};
const reportFns=new Function('db','partyBalances','money','fa','cashBalance','esc',source.slice(reportHelperStart,reportHelperEnd)+';return {reportColumnLabels,reportTableValues};')(reportDb,id=>({debit:500,credit:0}),value=>String(value),value=>String(value),()=>0,value=>String(value??''));
const sampleReportSale={id:'sale-report',date:'1405/10/01',source:{number:'SL-1',personName:'آقای اسدی',items:[{name:'کالای گزارش',qty:2}],subtotal:300,discount:20,tax:25,total:305,warehouse:'انبار اصلی',status:'تأییدشده'}};
const salesLabels=reportFns.reportColumnLabels('sales'),salesValues=reportFns.reportTableValues('sales',sampleReportSale);
assert(salesLabels.includes('مالیات و عوارض')&&salesLabels.includes('مبلغ نهایی')&&salesValues.length===salesLabels.length&&salesValues.includes('آقای اسدی')&&salesValues.includes('کالای گزارش')&&salesValues.includes('305'),'Sales and purchase reports must expose invoice number, party, item detail, discounts, VAT and final total');
const checkReport=reportFns.reportTableValues('checks',{date:'1405/10/02',source:{number:'CH-1',checkDirection:'received',personName:'آقای اسدی',checkNumber:'123456',checkBankName:'بانک آزمون',checkAccountNumber:'987',dueDate:'1405/11/01',amount:50000000,checkStatus:'در جریان',settlementCashAccountName:''}});
assert(checkReport.includes('123456')&&checkReport.includes('1405/11/01')&&checkReport.includes('در جریان'),'Check reports must expose cheque identifier, bank account, maturity and lifecycle state');
const goodsReport=reportFns.reportTableValues('goods',{id:'g-report',source:reportDb.goods[0],title:'کالای گزارش'});
assert(goodsReport.includes('4')&&goodsReport.includes('90'),'Goods reports must use live stock quantity and weighted-average carrying value');
for(const kind of ['people','goods','inventory','purchase','sales','receipt','payment','income','checks','cash','journal','statements'])assert(reportFns.reportColumnLabels(kind).length>=7,'Report '+kind+' must have a meaningful multi-column accounting layout');
console.log('PASS: accounting-specific report schemas and data mapping for all report families');
