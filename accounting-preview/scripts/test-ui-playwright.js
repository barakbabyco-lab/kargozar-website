'use strict';

const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '..');
const engineSource = fs.readFileSync(path.join(root, 'engine.js'), 'utf8');
const printableStart = engineSource.indexOf('const buildPrintableHtml=');
const printableEnd = engineSource.indexOf('\nconst requestNativePdf=', printableStart);
if (printableStart < 0 || printableEnd < 0) throw new Error('Selectable PDF HTML builder is missing.');
const buildPrintableHtml = new Function('esc', engineSource.slice(printableStart, printableEnd) + ';return buildPrintableHtml;')(
  value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]))
);

const mime = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.webmanifest': 'application/manifest+json',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.webp': 'image/webp',
  '.woff': 'font/woff'
};

function serve() {
  const server = http.createServer((req, res) => {
    const pathname = decodeURIComponent(new URL(req.url, 'http://127.0.0.1').pathname);
    if (pathname === '/__pdf_fixture__') {
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end('<!doctype html><html><head></head><body></body></html>');
      return;
    }
    const requested = pathname === '/' ? 'index.html' : pathname.replace(/^\/+/, '');
    const file = path.resolve(root, requested);
    if (!file.startsWith(root + path.sep) && file !== path.join(root, 'index.html')) {
      res.writeHead(403).end('Forbidden');
      return;
    }
    fs.readFile(file, (error, bytes) => {
      if (error) {
        res.writeHead(404).end('Not found');
        return;
      }
      if (file === path.join(root, 'index.html')) {
        const registration = "if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('./sw.js',{scope:'./',updateViaCache:'none'}).catch(()=>{}));}";
        bytes = Buffer.from(bytes.toString('utf8').replace(registration, '/* service worker disabled for Android-equivalent smoke test */'));
      }
      res.writeHead(200, { 'Content-Type': mime[path.extname(file)] || 'application/octet-stream' });
      res.end(bytes);
    });
  });
  return new Promise(resolve => server.listen(0, '127.0.0.1', () => resolve(server)));
}

(async () => {
  const server = await serve();
  const port = server.address().port;
  const browser = await chromium.launch({ headless: true, args: ['--no-sandbox'] });
  const errors = [];
  try {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
    await context.addInitScript(() => {
      const paginationGoods = Array.from({ length: 36 }, (_, index) => {
        const number = String(index + 1).padStart(2, '0');
        return { id: 'page-good-' + number, name: 'کالای صفحه‌بندی ' + number, code: 'PG-' + number,
          barcode: '626000000' + String(index + 1).padStart(4, '0'), type: 'کالا', group: 'عمومی', unit: 'عدد',
          buy: 10, sell: 20, warehouse: 'انبار اصلی' };
      });
      const paginationStock = Object.fromEntries(paginationGoods.map(good => [good.id, 5]));
      const paginationValues = Object.fromEntries(paginationGoods.map(good => [good.id, 50]));
      localStorage.setItem('kargozar-prefs', JSON.stringify({
        lang: 'fa', cal: 'persian', zone: 'Asia/Tehran', country: 'IR'
      }));
      localStorage.setItem('kargozar-accounting-db-v1', JSON.stringify({
        people: [{
          id: 'person-1', name: 'مشتری آزمایشی', displayName: 'مشتری آزمایشی', type: 'customer',
          accountType: 'حقیقی', firstName: 'مشتری', lastName: 'آزمایشی', code: 'P-001',
          national: '', economic: '', address: 'تهران، خیابان آزمایش', postal: '1234567890',
          phone: '02100000000', mobile: '09120000000', email: 'customer@example.test',
          bankAccounts: [], representatives: []
        }],
        goods: [
          { id: 'good-1', name: 'کالای آزمایشی', code: 'G-001', barcode: '6260000000001', type: 'کالا',
            group: 'عمومی', unit: 'عدد', buy: 100, sell: 150, buy2: 110, sell2: 200,
            buyDiscount: 0, sellDiscount: 25, warehouse: 'انبار اصلی' },
          { id: 'zero-stock', name: 'کالای بدون موجودی', code: 'G-002', barcode: '6260000000002',
            type: 'کالا', unit: 'عدد', buy: 80, sell: 120, warehouse: 'انبار اصلی' },
          { id: 'service-1', name: 'خدمت آزمایشی', code: 'S-001', type: 'خدمات',
            unit: 'ساعت', buy: 0, sell: 500, warehouse: 'انبار اصلی' },
          ...paginationGoods
        ],
        docs: [], journal: [], cashAccounts: [{ id: 'cash-1', name: 'صندوق اصلی' }],
        stock: { 'good-1': 10, 'zero-stock': 0, ...paginationStock },
        stockByWarehouse: { 'انبار اصلی': { 'good-1': 10, ...paginationStock }, 'انبار دوم': {} },
        stockValue: { 'good-1': 1000, ...paginationValues },
        stockValueByWarehouse: { 'انبار اصلی': { 'good-1': 1000, ...paginationValues }, 'انبار دوم': {} },
        warehouses: [{ id: 'warehouse-1', name: 'انبار اصلی' }, { id: 'warehouse-2', name: 'انبار دوم' }],
        warehouseAliases: {}, counters: {},
        business: { name: 'فروشگاه آزمایشی', address: 'تهران، خیابان آزمایش', phone: '02100000000', mobile: '09120000000' },
        appSettings: {
          print: { discountEnabled: true, discountMode: 'invoice-fixed', taxEnabled: false, taxRate: 0 },
          export: { printerType: 'a4' }
        }
      }));
      window.print = () => {};
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.stack || error.message));
    page.on('console', message => { if (message.type() === 'error' && message.location().url.startsWith('http://127.0.0.1:')) errors.push('console: ' + message.text()); });
    page.on('requestfailed', request => { if (request.url().startsWith('http://127.0.0.1:')) errors.push('request failed: ' + request.url() + ' ' + (request.failure()?.errorText || '')); });
    await page.goto('http://127.0.0.1:' + port + '/', { waitUntil: 'domcontentloaded' });
    await page.waitForSelector('#mainGrid .tile[data-id="sales"]', { timeout: 15000 });
    try { await page.waitForFunction(() => window.__kargozarAccountingReady === true && window.__kargozarStartupMigrationSaveSucceeded === true, null, { timeout: 15000 }); } catch (error) { throw new Error('Accounting engine initialization or startup migration persistence failed: ' + errors.join(' | ') + ' | ' + error.message); }
    await page.waitForFunction(() => { const logo = document.querySelector('.brand-logo'); return !!logo && logo.complete && logo.naturalWidth > 0; }, null, { timeout: 10000 });
    await page.evaluate(() => document.fonts.ready);
    const localFontCheck = await page.evaluate(async () => {
      const regular = await document.fonts.load('400 16px KargozarIranianSans', 'سلام فارسی');
      const bold = await document.fonts.load('700 16px KargozarIranianSans', 'عنوان فارسی');
      return {
        regular: regular.map(face => ({ family: face.family, status: face.status, weight: face.weight })),
        bold: bold.map(face => ({ family: face.family, status: face.status, weight: face.weight })),
        family: getComputedStyle(document.body).fontFamily
      };
    });
    if (!localFontCheck.regular.some(face => face.status === 'loaded') || !localFontCheck.bold.some(face => face.status === 'loaded') ||
        !localFontCheck.family.includes('KargozarIranianSans')) {
      throw new Error('Offline Persian font files did not load correctly: ' + JSON.stringify(localFontCheck));
    }

    const appIdentity = await page.evaluate(() => {
      const logo = document.querySelector('.dashboard-brand .brand-logo');
      const title = document.querySelector('.dashboard-brand #appName');
      const brand = document.querySelector('.dashboard-brand');
      const dashboardCard = document.querySelector('#home .dashboard');
      const lr = logo?.getBoundingClientRect(), tr = title?.getBoundingClientRect();
      const alphaCorners = (() => { try { const canvas = document.createElement('canvas'); canvas.width = logo.naturalWidth; canvas.height = logo.naturalHeight; const ctx = canvas.getContext('2d', { willReadFrequently: true }); ctx.drawImage(logo, 0, 0); const w = canvas.width, h = canvas.height; return [[0,0],[w-1,0],[0,h-1],[w-1,h-1]].map(([x,y]) => ctx.getImageData(x,y,1,1).data[3]); } catch (error) { return null; } })(); return { title: title?.textContent?.trim() || '', titleVisible: !!title && getComputedStyle(title).display !== 'none' && getComputedStyle(title).visibility === 'visible' && tr.width > 0 && tr.height > 0, logoVisible: !!logo && getComputedStyle(logo).display !== 'none' && getComputedStyle(logo).visibility === 'visible' && lr.width > 0 && lr.height > 0 && logo.complete && logo.naturalWidth > 0, logoSource: logo?.getAttribute('src') || '', alphaCorners, transparentBackground: !!alphaCorners && alphaCorners.every(alpha => alpha === 0), sameBrand: !!brand && brand.contains(logo) && brand.contains(title), insideDashboard: !!dashboardCard && dashboardCard.contains(brand), strayReadabilityText: document.body.innerText.includes('Dashboard readability pass'), logoAlt: logo?.alt || '' };
    });
    if (appIdentity.title !== 'حسابداری کارگزار' || !appIdentity.titleVisible || !appIdentity.logoVisible || !appIdentity.sameBrand || !appIdentity.insideDashboard || appIdentity.strayReadabilityText || appIdentity.logoAlt !== 'لوگوی حسابداری کارگزار' || !appIdentity.transparentBackground || appIdentity.logoSource !== './icons/kargozar-logo.png') {
      throw new Error('Dashboard card must contain the loaded official logo and exact product name, without stray CSS text: ' + JSON.stringify(appIdentity));
    }


    const dashboard = await page.evaluate(() => ({
      name: document.getElementById('dashBusinessName')?.textContent || '',
      meta: document.getElementById('dashBusinessMeta')?.textContent || '',
      legacyButtons: !!document.getElementById('businessProfileBtn') || !!document.getElementById('dashboardSettingsBtn'),
      tileGradient: getComputedStyle(document.querySelector('#mainGrid .tile h3')).backgroundImage,
      logoLoaded: (() => { const logo = document.querySelector('.brand-logo'); return !!logo && logo.complete && logo.naturalWidth > 0; })(),
      tileCount: document.querySelectorAll('#mainGrid .tile').length,
      tileTitleFont: parseFloat(getComputedStyle(document.querySelector('#mainGrid .tile h3')).fontSize),
      metricSmallFont: (() => { const metric = document.querySelector('.metric small') || document.querySelector('.dash-clock .live-weekday') || document.querySelector('.business-identity span:last-child'); return metric ? parseFloat(getComputedStyle(metric).fontSize) : 0; })()
    }));
    if (dashboard.name !== 'فروشگاه آزمایشی' || dashboard.meta !== '02100000000' || dashboard.legacyButtons || /محل کسب‌وکار شما|عنوان کسب‌وکار شما|بعد از ثبت نام کسب‌وکار شما اینجا ظاهر می‌شود/.test(dashboard.name + ' ' + dashboard.meta) || dashboard.tileCount !== 10 || !dashboard.tileGradient.includes('linear-gradient') || !dashboard.logoLoaded || dashboard.tileTitleFont < 12 || dashboard.metricSmallFont < 11) {
      throw new Error('Dashboard identity, placeholder removal, card styling or typography assertion failed: ' + JSON.stringify(dashboard));
    }

    // Verify people navigation only exposes people-specific filters, never product/list search controls.
    await page.evaluate(() => openSection('people'));
    const peopleSearchUi = await page.evaluate(() => ({
      peoplePage: document.getElementById('sectionPage').classList.contains('people-page'),
      peopleSearchVisible: getComputedStyle(document.getElementById('peopleSearch')).display !== 'none',
      genericSearchVisible: getComputedStyle(document.getElementById('genericPageTools')).display !== 'none',
      productListSearchVisible: getComputedStyle(document.getElementById('listFilterPanel')).display !== 'none',
      reportSearchVisible: getComputedStyle(document.querySelector('#sectionPage > .filter')).display !== 'none'
    }));
    if (!peopleSearchUi.peoplePage || !peopleSearchUi.peopleSearchVisible ||
        peopleSearchUi.genericSearchVisible || peopleSearchUi.productListSearchVisible ||
        peopleSearchUi.reportSearchVisible) {
      throw new Error('People page exposes unrelated product/list search controls: ' + JSON.stringify(peopleSearchUi));
    }
    await page.evaluate(() => openSection('goods'));
    const goodsSearchUi = await page.evaluate(() => ({
      productListSearchVisible: getComputedStyle(document.getElementById('listFilterSearch')).display !== 'none'
    }));
    if (!goodsSearchUi.productListSearchVisible) {
      throw new Error('Product list search must remain available on the goods page.');
    }

    await page.locator('#homeBack').click();
    await page.waitForSelector('#mainGrid .tile[data-id="sales"]', { state: 'visible' });

    await page.locator('#mainGrid .tile[data-id="sales"]').click();
    await page.waitForSelector('#addRecord', { state: 'visible' });
    await page.locator('#addRecord').click();
    await page.waitForSelector('#workbench #priceLevel', { timeout: 10000 });
    const invoiceUi = await page.evaluate(() => {
      const workbench = document.getElementById('workbench');
      const header = workbench?.querySelector('.wh');
      const priceLevel = document.getElementById('priceLevel');
      const qtyArea = document.getElementById('qtyarea');
      return {
        workbenchBackground: getComputedStyle(workbench).backgroundColor,
        headerGradient: getComputedStyle(header).backgroundImage,
        priceOptions: [...priceLevel.options].map(x => x.value),
        unitHeader: [...workbench.querySelectorAll('th')].some(x => x.textContent.trim() === 'واحد'),
        priceGridColumns: getComputedStyle(qtyArea).gridTemplateColumns.split(' ').length
      };
    });
    if (invoiceUi.workbenchBackground !== 'rgb(9, 10, 13)') {
      throw new Error('Operational workspace background is not plain black: ' + invoiceUi.workbenchBackground);
    }
    if (!invoiceUi.headerGradient.includes('linear-gradient')) {
      throw new Error('Operational header does not use the dark-to-silver gradient.');
    }
    if (!invoiceUi.unitHeader) throw new Error('Invoice entry table does not show the product unit column.');
    if (invoiceUi.priceOptions.join(',') !== '1,2,1-discount,2-discount') {
      throw new Error('Invoice price tiers or configured discount choices are missing.');
    }
    if (invoiceUi.priceGridColumns !== 2) {
      throw new Error('Invoice price controls do not reflow to two columns on mobile.');
    }
    const listUi = await page.evaluate(() => {
      const section = document.getElementById('sectionPage');
      section.classList.add('people-page');
      const row = document.createElement('div');
      row.className = 'record';
      row.innerHTML = '<input class="record-select"><div class="field"><small>نام</small><b>شخص نمونه</b></div><div class="field"><small>همراه</small><b>09120000000</b></div><div class="field"><small>نوع</small><b>مشتری</b></div><div class="field"><small>کد</small><b>1001</b></div><div class="field"><small>وضعیت</small><b>فعال</b></div><button class="person-print">چاپ</button>';
      document.getElementById('recordsList').appendChild(row);
      const fields = [...row.querySelectorAll('.field')];
      const result = {
        columns: getComputedStyle(row).gridTemplateColumns.split(' ').length,
        height: parseFloat(getComputedStyle(row).height),
        overflow: getComputedStyle(row).overflow,
        fifthField: getComputedStyle(fields[4]).display
      };
      row.remove();
      section.classList.remove('people-page');
      return result;
    });
    if (listUi.columns !== 6 || listUi.height <= 27 || listUi.overflow === 'hidden' || listUi.fifthField !== 'none') {
      throw new Error('Mobile record rows are still clipped or show more than four primary fields: ' + JSON.stringify(listUi));
    }

    await page.locator('#personpick').click();
    await page.locator('.wchoice[data-id="person-1"]').click();
    await page.locator('#goodpick').click();
    if (await page.locator('.wchoice[data-id="zero-stock"]').count() !== 0) throw new Error('Sales picker must exclude products with zero warehouse stock.');
    if (await page.locator('.wchoice[data-id="service-1"]').count() !== 1) throw new Error('Service items must remain selectable without inventory stock.');
    await page.locator('.wchoice[data-id="good-1"]').click();
    await page.selectOption('#priceLevel', '2-discount');
    if (await page.locator('#priceLevel').inputValue() !== '2-discount') throw new Error('Invoice price tier selector is not interactive.');
    const selectedPrice = await page.locator('#price').inputValue();
    if (!selectedPrice.includes('۱۷۵') && !selectedPrice.includes('175')) throw new Error('Price tier 2 with configured discount must resolve to 175: ' + selectedPrice);
    await page.locator('#qty').fill('2');
    await page.locator('#addline').click();
    if (await page.locator('#rows tr').count() !== 1) throw new Error('Selected product was not added to the sales invoice.');
    if (await page.locator('#wprint').count() !== 0) throw new Error('Print action must not appear before an invoice is saved.');
    const draftTotal = await page.locator('#grand').innerText();
    if (!draftTotal.includes('۳۵۰') && !draftTotal.includes('350')) throw new Error('Invoice total must reflect tier-2 discounted price: ' + draftTotal);
    await page.locator('#saveinvoice').click();
    await page.waitForFunction(() => !!document.querySelector('#documentPaper') || !!(document.querySelector('#werr')?.textContent || '').trim(), null, { timeout: 15000 });
    if (!await page.locator('#documentPaper').count()) throw new Error('Invoice save did not open the saved document: ' + (await page.locator('#werr').innerText()) + ' | page=' + (await page.locator('#workbench').innerText()).slice(-900));
    if (await page.locator('#wprint').count() !== 1) throw new Error('Print action must appear after successful invoice save.');
    const savedState = await page.evaluate(async () => new Promise((resolve, reject) => {
      const request = indexedDB.open('kargozar-accounting-local', 1);
      request.onerror = () => reject(request.error);
      request.onsuccess = () => {
        const transaction = request.result.transaction('snapshots', 'readonly');
        const read = transaction.objectStore('snapshots').get('kargozar-accounting-db-v1');
        read.onerror = () => reject(read.error);
        read.onsuccess = () => resolve(read.result?.data || null);
      };
    }));
    const savedInvoice = savedState?.docs?.find(doc => doc.type === 'sales');
    if (!savedInvoice?.posted || savedState.stockByWarehouse?.['انبار اصلی']?.['good-1'] !== 8 ||
        savedState.stock?.['good-1'] !== 8 || !savedState.journal?.length) {
      throw new Error('Saved sales invoice, journal and warehouse stock were not persisted atomically: ' + JSON.stringify({
        posted: savedInvoice?.posted, stockByWarehouse: savedState?.stockByWarehouse, stock: savedState?.stock, journal: savedState?.journal?.length
      }));
    }
    const popupPromise = page.waitForEvent('popup');
    await page.locator('#wprint').click();
    const invoicePrint = await popupPromise;
    await invoicePrint.waitForFunction(() => document.querySelectorAll('.print-page').length >= 1, { timeout: 15000 });
    const invoicePrintHtml = await invoicePrint.content();
    if (!invoicePrintHtml.includes('فروشگاه آزمایشی') || !invoicePrintHtml.includes('کالای آزمایشی') ||
        !invoicePrintHtml.includes('کد ملی شخص') || !invoicePrintHtml.includes('کد اقتصادی') ||
        !invoicePrintHtml.includes('کد پستی') || !invoicePrintHtml.includes('تلفن ثابت') ||
        !invoicePrintHtml.includes('تلفن همراه') || !invoicePrintHtml.includes('تهران، خیابان آزمایش') ||
        !invoicePrintHtml.includes('کد ملی شخص:') || invoicePrintHtml.includes('نوع شخص') || invoicePrintHtml.includes('نوع کسب‌وکار')) {
      throw new Error('Saved invoice print must include business/party fields and fixed empty-field positions.');
    }
    await invoicePrint.evaluate(() => document.fonts.ready);
    await invoicePrint.emulateMedia({ media: 'print' });
    const invoicePrintDiagnostics = await invoicePrint.evaluate(() => ({
      bodyText: (document.body.innerText || '').slice(0, 240),
      pages: [...document.querySelectorAll('.print-page')].map(page => ({
        text: (page.innerText || '').slice(0, 100),
        visibility: getComputedStyle(page).visibility,
        childVisibility: getComputedStyle(page.querySelector('*')).visibility,
        display: getComputedStyle(page).display,
        rect: (() => { const r = page.getBoundingClientRect(); return { width: r.width, height: r.height }; })()
      }))
    }));
    const invoicePdfBytes = await invoicePrint.pdf({ format: 'A4', landscape: true, printBackground: true });
    const invoicePdfPath = path.join(os.tmpdir(), 'kargozar-invoice-pdf-' + process.pid + '.pdf');
    fs.writeFileSync(invoicePdfPath, invoicePdfBytes);
    const invoicePdfText = execFileSync('pdftotext', [invoicePdfPath, '-'], { encoding: 'utf8' })
      .replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    const invoicePdfInfo = execFileSync('pdfinfo', [invoicePdfPath], { encoding: 'utf8' });
    const invoicePdfPages = Number((invoicePdfInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
    const invoicePageSize = invoicePdfInfo.match(/Page size:\s+([0-9.]+) x ([0-9.]+) pts/m);
    const invoiceLandscape = !!invoicePageSize && Number(invoicePageSize[1]) > Number(invoicePageSize[2]) && Number(invoicePageSize[1]) > 800 && Number(invoicePageSize[2]) > 580;
    const invoicePdfFonts = execFileSync('pdffonts', [invoicePdfPath], { encoding: 'utf8' });
    fs.rmSync(invoicePdfPath, { force: true });
    const invoicePdfChecks = { pages: invoicePdfPages === 1, landscape: invoiceLandscape, invoiceTitle: invoicePdfText.includes('صورتحساب') || invoicePdfText.includes('فاکتور'), invoiceItem: invoicePdfText.includes('کالای') || invoicePdfText.includes('کاالی'), seller: invoicePdfText.includes('فروشگاه'), buyerEmail: invoicePdfText.includes('customer@example.test'), noDuplicateCopyLabels: !invoicePdfText.includes('نسخه خریدار') && !invoicePdfText.includes('نسخه بایگانی فروشنده'), persianFont: /IranianSans/i.test(invoicePdfFonts), embeddedFonts: /yes\s+yes\s+yes/.test(invoicePdfFonts) };
    if (Object.values(invoicePdfChecks).some(value => !value)) {
      throw new Error('Actual saved-invoice PDF must preserve selectable Persian text, embedded fonts and exactly one default copy: ' +
        JSON.stringify({ invoicePdfChecks, invoicePdfInfo, invoicePdfText: invoicePdfText.slice(0, 1200), invoicePdfFonts, invoicePrintDiagnostics }));
    }
    process.stdout.write('PASS: actual saved invoice PDF contains selectable Persian text, embedded font and one default copy\\n');
    await invoicePrint.close();
    await page.locator('#wclose').click();
    await page.locator('#homeBack').click();

    // Exercise real document pagination with enough stocked goods to overflow an A4 page.
    await page.locator('#mainGrid .tile[data-id="sales"]').click();
    await page.locator('#addRecord').click();
    await page.locator('#personpick').click();
    await page.locator('.wchoice[data-id="person-1"]').click();
    for (let index = 1; index <= 36; index++) {
      const number = String(index).padStart(2, '0');
      await page.locator('#goodpick').click();
      await page.locator('.wchoice[data-id="page-good-' + number + '"]').click();
      await page.locator('#qty').fill('1');
      await page.locator('#addline').click();
    }
    if (await page.locator('#rows tr').count() !== 36) {
      throw new Error('Long invoice fixture did not retain all 36 item rows.');
    }
    await page.locator('#saveinvoice').click();
    await page.locator('#documentPaper').waitFor({ timeout: 15000 });
    const longPopupPromise = page.waitForEvent('popup');
    await page.locator('#wprint').click();
    const longPrint = await longPopupPromise;
    await longPrint.waitForFunction(() => document.querySelectorAll('.print-page').length >= 1, { timeout: 20000 });
    await longPrint.evaluate(() => document.fonts.ready);
    await longPrint.emulateMedia({ media: 'print' });
    const longPages = await longPrint.evaluate(() => [...document.querySelectorAll('.print-page')].map((page, index) => {
      const table = page.querySelector('.invoice-items');
      const headers = table ? [...table.querySelectorAll('thead th')] : []; const cols = headers.map(th => th.getAttribute('style') || '');
      return {
        index,
        text: (page.innerText || '').slice(0, 100),
        hasTable: !!table,
        headerCount: table?.querySelectorAll('thead').length || 0,
        colCount: headers.length,
        colWidths: cols,
        tableLayout: table ? getComputedStyle(table).tableLayout : ''
      };
    }));
    const paginatedTables = longPages.filter(page => page.hasTable);
    if (longPages.length < 2 || paginatedTables.length < 2 ||
        paginatedTables.some(page => page.headerCount !== 1 || page.colCount !== 13 || page.tableLayout !== 'fixed') ||
        paginatedTables.some(page => JSON.stringify(page.colWidths) !== JSON.stringify(paginatedTables[0].colWidths))) {
      throw new Error('Long invoice pagination must repeat table headers and preserve identical fixed column widths on every page: ' +
        JSON.stringify(longPages));
    }
    await longPrint.evaluate(() => document.fonts.ready);
    const longPdfBytes = await longPrint.pdf({ format: 'A4', printBackground: true });
    const longPdfPath = path.join(os.tmpdir(), 'kargozar-long-invoice-' + process.pid + '.pdf');
    fs.writeFileSync(longPdfPath, longPdfBytes);
    const longPdfInfo = execFileSync('pdfinfo', [longPdfPath], { encoding: 'utf8' });
    const longPdfPages = Number((longPdfInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
    const longPdfText = execFileSync('pdftotext', [longPdfPath, '-'], { encoding: 'utf8' })
      .replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    const longPdfFonts = execFileSync('pdffonts', [longPdfPath], { encoding: 'utf8' });
    fs.rmSync(longPdfPath, { force: true });
    if (longPdfPages < 2 || !longPdfText.includes('6260000000036') ||
        longPdfText.includes('نسخه خریدار') || longPdfText.includes('نسخه بایگانی فروشنده') ||
        !/IranianSans/i.test(longPdfFonts) || !/yes\s+yes\s+yes/.test(longPdfFonts)) {
      throw new Error('Long invoice PDF must contain all pages, selectable item codes, one default copy and embedded Persian fonts: ' +
        JSON.stringify({ longPdfPages, longPdfText: longPdfText.slice(0, 1200), longPdfFonts }));
    }
    process.stdout.write('PASS: long invoice PDF repeats table headers and preserves column widths across page breaks\\n');
    await longPrint.close();
    await page.locator('#wclose').click();
    await page.locator('#homeBack').click();
    const preTransferStock = await page.evaluate(async () => new Promise((resolve, reject) => {
      const request = indexedDB.open('kargozar-accounting-local', 1);
      request.onerror = () => reject(request.error);
      request.onsuccess = () => { const tx = request.result.transaction('snapshots', 'readonly'); const read = tx.objectStore('snapshots').get('kargozar-accounting-db-v1'); read.onerror = () => reject(read.error); read.onsuccess = () => resolve(read.result?.data || null); };
    }));

    // Exercise a real warehouse-to-warehouse transfer through the inventory UI.
    await page.locator('#mainGrid .tile[data-id="inventory"]').click();
    await page.locator('#recordsList .record[data-wdoc="warehouse:warehouse-1"]').click();
    await page.locator('#warehouseListBack').waitFor({ state: 'visible' });
    await page.locator('#addRecord').click();
    await page.locator('#goodpick').click();
    await page.locator('.wchoice[data-id="good-1"]').click();
    await page.selectOption('#reason', 'transfer');
    await page.locator('#targetWarehouseWrap').waitFor({ state: 'visible' });
    await page.selectOption('#warehouse', 'انبار اصلی');
    await page.selectOption('#targetWarehouse', 'انبار دوم');
    await page.locator('#qty').fill('2');
    await page.locator('#saveinv').click();
    await page.locator('#documentPaper').waitFor({ timeout: 15000 });
    const transferState = await page.evaluate(async () => new Promise((resolve, reject) => {
      const request = indexedDB.open('kargozar-accounting-local', 1);
      request.onerror = () => reject(request.error);
      request.onsuccess = () => {
        const transaction = request.result.transaction('snapshots', 'readonly');
        const read = transaction.objectStore('snapshots').get('kargozar-accounting-db-v1');
        read.onerror = () => reject(read.error);
        read.onsuccess = () => resolve(read.result?.data || null);
      };
    }));
    const savedTransfer = transferState?.docs?.find(doc => doc.type === 'transfer');
    const transferJournal = transferState?.journal?.find(journal => journal.docId === savedTransfer?.id);
    const transferLines = transferJournal?.lines?.filter(line => line.account === 'موجودی کالا') || [];
    const transferTitle = await page.locator('#documentPaper h2').innerText();
    const sourceQtyBefore = Number(preTransferStock?.stockByWarehouse?.['انبار اصلی']?.['good-1']) || 0;
    const targetQtyBefore = Number(preTransferStock?.stockByWarehouse?.['انبار دوم']?.['good-1']) || 0;
    const sourceValueBefore = Number(preTransferStock?.stockValueByWarehouse?.['انبار اصلی']?.['good-1']) || 0;
    const targetValueBefore = Number(preTransferStock?.stockValueByWarehouse?.['انبار دوم']?.['good-1']) || 0;
    const transferUnitCost = sourceQtyBefore > 0 ? sourceValueBefore / sourceQtyBefore : 0;
    const transferValue = transferUnitCost * 2;
    if (!savedTransfer?.posted || savedTransfer.warehouse !== 'انبار اصلی' || savedTransfer.targetWarehouse !== 'انبار دوم' ||
        transferState.stockByWarehouse?.['انبار اصلی']?.['good-1'] !== sourceQtyBefore - 2 ||
        transferState.stockByWarehouse?.['انبار دوم']?.['good-1'] !== targetQtyBefore + 2 ||
        transferState.stock?.['good-1'] !== Number(preTransferStock?.stock?.['good-1']) ||
        transferState.stockValueByWarehouse?.['انبار اصلی']?.['good-1'] !== sourceValueBefore - transferValue ||
        transferState.stockValueByWarehouse?.['انبار دوم']?.['good-1'] !== targetValueBefore + transferValue ||
        transferLines.length !== 2 || transferJournal?.debit !== transferValue || transferJournal?.credit !== transferValue ||
        !transferTitle.includes('حواله انتقال')) {
      throw new Error('Warehouse transfer must move stock and moving-average value without changing aggregate stock or inventory value: ' +
        JSON.stringify({ preTransfer: { stock: preTransferStock?.stock, stockByWarehouse: preTransferStock?.stockByWarehouse, salesDocs: (preTransferStock?.docs||[]).filter(doc=>doc.type==='sales').map(doc=>({id:doc.id,posted:doc.posted,goodIds:(doc.items||[]).map(item=>item.goodId),qty:(doc.items||[]).reduce((n,item)=>n+Number(item.qty||0),0)})) }, savedTransfer, stock: transferState?.stock, stockByWarehouse: transferState?.stockByWarehouse,
          stockValueByWarehouse: transferState?.stockValueByWarehouse, transferJournal }));
    }
    await page.locator('#wclose').click();
    await page.locator('#homeBack').click();
    await page.locator('#mainGrid .tile[data-id="people"]').click();
    await page.locator('#addRecord').click();
    await page.waitForSelector('#workbench .person-form-head', { timeout: 10000 });
    const personUi = await page.evaluate(() => ({
      head: getComputedStyle(document.querySelector('#workbench .person-form-head')).backgroundColor,
      section: getComputedStyle(document.querySelector('#workbench .person-section')).backgroundColor,
      input: getComputedStyle(document.querySelector('#workbench .person-section input')).backgroundColor
    }));
    if (personUi.head !== 'rgb(23, 25, 31)' || personUi.section !== 'rgb(23, 25, 31)' || personUi.input !== 'rgb(32, 36, 44)') {
      throw new Error('Person form contains an unintended light surface: ' + JSON.stringify(personUi));
    }
    const mobileTypography = [];
    for (const width of [320, 360, 390, 430]) {
      await page.setViewportSize({ width, height: 844 });
      const metrics = await page.evaluate(() => {
        const px = selector => {
          const node = document.querySelector(selector);
          return node ? parseFloat(getComputedStyle(node).fontSize) : null;
        };
        const listProbe = document.createElement('div'); listProbe.className = 'field'; listProbe.innerHTML = '<small>برچسب آزمون</small><b>مقدار آزمون</b>'; document.querySelector('#sectionPage').appendChild(listProbe);
        const listLabelFont = parseFloat(getComputedStyle(listProbe.querySelector('small')).fontSize);
        const listValueFont = parseFloat(getComputedStyle(listProbe.querySelector('b')).fontSize); listProbe.remove();
        const brand = document.querySelector('.dashboard-brand')?.getBoundingClientRect();
        const logo = document.querySelector('.dashboard-brand .brand-logo')?.getBoundingClientRect();
        const title = document.querySelector('.dashboard-brand #appName')?.getBoundingClientRect();
        return {
          title: px('.dashboard-brand #appName'),
          tileTitle: px('#mainGrid .tile h3'),
          tileDescription: px('.dash-title span'),
          dashboardMetric: px('.widget-heading small'),
          listLabel: listLabelFont,
          listValue: listValueFont,
          formLabel: px('#workbench .wf label'),
          formInput: px('#workbench .wf input'),
          actionButton: px('#workbench .wb button'),
          brandFits: !!brand && !!logo && !!title && brand.left >= 0 && brand.right <= innerWidth + 1 && title.right <= logo.left + 2 && title.left >= brand.left - 1 && logo.right <= brand.right + 1
        };
      });
      if (metrics.title == null || metrics.tileTitle == null || metrics.tileDescription == null || metrics.dashboardMetric == null || metrics.listLabel == null || metrics.listValue == null || metrics.formLabel == null || metrics.formInput == null || metrics.actionButton == null || metrics.title < 15 || metrics.tileTitle < 13 || metrics.tileDescription < 12 ||
          metrics.dashboardMetric < 12 || metrics.listLabel < 12 || metrics.listValue < 13 ||
          metrics.formLabel < 13 || metrics.formInput < 15 || metrics.actionButton < 13 ||
          !metrics.brandFits) {
        throw new Error('Mobile typography or header layout is below acceptance thresholds at ' + width + 'px: ' + JSON.stringify(metrics));
      }
      mobileTypography.push({ width, ...metrics });
    }
    await page.setViewportSize({ width: 1280, height: 900 });
    const desktopTypography = await page.evaluate(() => {
      const px = selector => {
        const node = document.querySelector(selector);
        return node ? parseFloat(getComputedStyle(node).fontSize) : null;
      };
      const listProbe = document.createElement('div'); listProbe.className = 'field';
      listProbe.innerHTML = '<small>برچسب آزمون</small><b>مقدار آزمون</b>';
      document.querySelector('#sectionPage').appendChild(listProbe);
      const listLabel = parseFloat(getComputedStyle(listProbe.querySelector('small')).fontSize);
      const listValue = parseFloat(getComputedStyle(listProbe.querySelector('b')).fontSize);
      listProbe.remove();
      return {
        dashboardMetric: px('.widget-heading small'),
        dashboardFoot: px('.widget-foot span'),
        dashboardMeta: px('.business-identity span:last-child'),
        tileDescription: px('.dash-title span'),
        listLabel, listValue,
        peopleFilterLabel: px('.people-filter-grid label'),
        peopleFilterInput: px('.people-filter-grid input'),
        listFilterLabel: px('.list-filter-grid label'),
        listFilterInput: px('.list-filter-grid input'),
        formLabel: px('#workbench .wf label'),
        formInput: px('#workbench .wf input'),
        actionButton: px('#workbench .wb button')
      };
    });
    if (Object.values(desktopTypography).some(value => value == null) ||
        desktopTypography.dashboardMetric < 12 || desktopTypography.dashboardFoot < 12 ||
        desktopTypography.dashboardMeta < 12 || desktopTypography.tileDescription < 12 ||
        desktopTypography.listLabel < 12 || desktopTypography.listValue < 13 ||
        desktopTypography.peopleFilterLabel < 12 || desktopTypography.peopleFilterInput < 13 ||
        desktopTypography.listFilterLabel < 12 || desktopTypography.listFilterInput < 13 ||
        desktopTypography.formLabel < 12 || desktopTypography.formInput < 14 ||
        desktopTypography.actionButton < 13) {
      throw new Error('Desktop typography is below acceptance thresholds: ' + JSON.stringify(desktopTypography));
    }
    process.stdout.write('PASS: desktop typography thresholds at 1280 CSS px ' + JSON.stringify(desktopTypography) + '\\n');
    await page.setViewportSize({ width: 390, height: 844 });
    process.stdout.write('PASS: Android mobile typography thresholds at 320/360/390/430 CSS px ' + JSON.stringify(mobileTypography) + '\\n');

    // Generate the requested sample outputs through the real accounting UI and print engine.
    const sampleContext = await browser.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 });
    await sampleContext.addInitScript(() => {
      const person = {
        id: 'person-asadi', code: '20002501', accountType: 'بدهکار', type: 'بدهکار', personKind: 'حقیقی', salutation: 'آقای',
        firstName: 'احمد', lastName: 'اسدی', name: 'احمد اسدی', displayName: 'آقای احمد اسدی',
        national: '0012345678', nationalId: '', registrationNo: '', economic: '',
        address: 'تهران، خیابان نمونه', city: 'تهران', postal: '1234567890',
        phone: '02100000000', mobile: '09120000000', email: 'asadi@example.test',
        bankAccounts: [], representatives: [], opening: 0
      };
      const goods = [
        { id: 'asadi-good-1', name: 'پارچه کرپ مشکی', code: 'GD-1001', barcode: '6261000000011', type: 'کالا', unit: 'متر', buy: 2500000, sell: 3000000, taxId: '1234567890123', taxUnitCode: '164', warehouse: 'انبار اصلی' },
        { id: 'asadi-good-2', name: 'پارچه لینن سفید', code: 'GD-1002', barcode: '6261000000012', type: 'کالا', unit: 'متر', buy: 2200000, sell: 2800000, taxId: '1234567890124', taxUnitCode: '164', warehouse: 'انبار اصلی' },
        { id: 'asadi-good-3', name: 'آستر ویسکوز', code: 'GD-1003', barcode: '6261000000013', type: 'کالا', unit: 'متر', buy: 900000, sell: 1200000, taxId: '1234567890125', taxUnitCode: '164', warehouse: 'انبار اصلی' },
        { id: 'asadi-good-4', name: 'زیپ فلزی', code: 'GD-1004', barcode: '6261000000014', type: 'کالا', unit: 'عدد', buy: 400000, sell: 500000, taxId: '1234567890126', taxUnitCode: '164', warehouse: 'انبار اصلی' }
      ];
      const docs = [], journal = [];
      const dates = Array.from({ length: 22 }, (_, index) => {
        const month = Math.min(10, Math.floor(index * 10 / 22) + 1);
        const day = 5 + (index * 3 % 22);
        return '1405/' + String(month).padStart(2, '0') + '/' + String(day).padStart(2, '0');
      });
      for (let index = 0; index < 22; index++) {
        const id = 'asadi-invoice-' + String(index + 1).padStart(2, '0');
        const number = '5100' + String(index + 1).padStart(4, '0');
        const subtotal = index === 0 ? 200000000 : index === 21 ? 42900000 : 10000000;
        const discount = index === 0 ? 10000000 : 0;
        const tax = index === 0 ? 17100000 : 0;
        const total = subtotal - discount + tax;
        const items = index === 0 ? [
          { goodId: goods[0].id, name: goods[0].name, code: goods[0].code, barcode: goods[0].barcode, unit: 'متر', qty: 2, price: 50000000, taxId: goods[0].taxId, taxUnitCode: goods[0].taxUnitCode },
          { goodId: goods[1].id, name: goods[1].name, code: goods[1].code, barcode: goods[1].barcode, unit: 'متر', qty: 2, price: 30000000, taxId: goods[1].taxId, taxUnitCode: goods[1].taxUnitCode },
          { goodId: goods[2].id, name: goods[2].name, code: goods[2].code, barcode: goods[2].barcode, unit: 'متر', qty: 2, price: 10000000, taxId: goods[2].taxId, taxUnitCode: goods[2].taxUnitCode },
          { goodId: goods[3].id, name: goods[3].name, code: goods[3].code, barcode: goods[3].barcode, unit: 'عدد', qty: 2, price: 10000000, taxId: goods[3].taxId, taxUnitCode: goods[3].taxUnitCode }
        ] : [{ goodId: goods[index % goods.length].id, name: goods[index % goods.length].name, code: goods[index % goods.length].code, barcode: goods[index % goods.length].barcode, unit: goods[index % goods.length].unit, qty: 1, price: subtotal, taxId: goods[index % goods.length].taxId, taxUnitCode: goods[index % goods.length].taxUnitCode }];
        if (Math.abs(items.reduce((sum, item) => sum + Number(item.qty || 0) * Number(item.price || 0), 0) - subtotal) > 0.01 || Math.abs(total - (subtotal - discount + tax)) > 0.02) {
          throw new Error('Sample invoice fixture totals do not reconcile with its line items: ' + number);
        }
        const doc = {
          id, number, type: 'sales', date: dates[index], personId: person.id, personName: person.displayName,
          warehouse: 'انبار اصلی', items, subtotal, lineDiscount: 0, globalDiscount: discount, discount,
          discountMode: 'invoice-fixed', taxRate: index === 0 ? 9 : 0, tax, total, status: 'تأییدشده', posted: true,
          notes: index === 0 ? 'نمونه فاکتور فروش چندقلمی' : 'فاکتور فروش دوره آزمایشی'
        };
        docs.push(doc);
        journal.push({ id: 'journal-' + id, number: 'J-' + number, docId: id, date: doc.date, docType: 'sales',
          lines: [{ account: 'حساب دریافتنی', partyId: person.id, partyName: person.displayName, debit: total, credit: 0 },
            { account: 'فروش', debit: 0, credit: subtotal - discount },
            ...(tax ? [{ account: 'مالیات ارزش افزوده پرداختنی', debit: 0, credit: tax }] : [])],
          debit: total, credit: total
        });
      }
      const receipt = { id: 'asadi-receipt-cash', number: '60001001', type: 'receipt', date: '1405/10/02', personId: person.id,
        personName: person.displayName, amount: 150000000, total: 150000000, method: 'نقدی', cashAccountId: 'cash-asadi',
        cashAccountName: 'صندوق فروشگاه', status: 'ثبت‌شده', posted: true, notes: 'دریافت نقدی بابت فاکتورهای دوره' };
      docs.push(receipt);
      journal.push({ id: 'journal-cash', number: receipt.number, docId: receipt.id, date: receipt.date, docType: 'receipt',
        lines: [{ account: 'بانک و صندوق', cashAccountId: 'cash-asadi', cashAccountName: 'صندوق فروشگاه', debit: 150000000, credit: 0 },
          { account: 'حساب طرف حساب', partyId: person.id, partyName: person.displayName, debit: 0, credit: 150000000 }],
        debit: 150000000, credit: 150000000
      });
      for (let index = 1; index <= 5; index++) {
        const id = 'asadi-check-' + index;
        const check = { id, number: '6200100' + index, type: 'income', date: '1405/10/0' + (index + 2), personId: person.id,
          personName: person.displayName, amount: 50000000, total: 50000000, method: 'چک', checkDirection: 'received',
          checkStatus: 'در جریان', checkNumber: '100000000000000' + index, checkBankName: 'بانک آزمون',
          checkAccountNumber: '0100123456', dueDate: '1405/11/' + String(index + 10).padStart(2, '0'), status: 'در جریان', posted: true };
        docs.push(check);
        journal.push({ id: 'journal-' + id, number: check.number, docId: id, date: check.date, docType: 'income',
          lines: [{ account: 'اسناد دریافتنی - چک در جریان', debit: 50000000, credit: 0 },
            { account: 'حساب دریافتنی', partyId: person.id, partyName: person.displayName, debit: 0, credit: 50000000 }],
          debit: 50000000, credit: 50000000
        });
      }
      docs.push({ id: 'asadi-purchase-01', number: '41000001', type: 'purchase', date: '1405/10/20', personId: person.id,
        personName: 'تأمین‌کننده پارچه (احمد اسدی)', partySnapshot: { ...person, businessName: 'تأمین‌کننده پارچه' },
        warehouse: 'انبار اصلی', items: [{ goodId: goods[0].id, name: goods[0].name, code: goods[0].code, barcode: goods[0].barcode, unit: 'متر', qty: 2, price: 2500000, cost: 2500000, taxId: goods[0].taxId, taxUnitCode: goods[0].taxUnitCode }],
        subtotal: 5000000, discount: 0, taxRate: 9, tax: 450000, total: 5450000, status: 'تأییدشده', posted: true,
        notes: 'نمونه فاکتور خرید چندقلمی', sellerSnapshot: null });
      const database = {
        people: [person], goods, docs, journal,
        cashAccounts: [{ id: 'cash-asadi', code: '40001001', name: 'صندوق فروشگاه', type: 'صندوق نقدی', opening: 0 }],
        warehouses: [{ id: 'warehouse-asadi', name: 'انبار اصلی' }],
        stock: Object.fromEntries(goods.map(g => [g.id, 100])),
        stockByWarehouse: { 'انبار اصلی': Object.fromEntries(goods.map(g => [g.id, 100])) },
        stockValueByWarehouse: { 'انبار اصلی': Object.fromEntries(goods.map(g => [g.id, 100000000])) },
        stockValue: Object.fromEntries(goods.map(g => [g.id, 100000000])),
        counters: {}, financialPeriods: [], activeFinancialPeriodId: null,
        business: { name: 'فروشگاه باران', manager: 'مدیر فروشگاه', national: '14001234567',
          registrationNo: '12345', economic: '41111111111111', branchCode: '0001', email: 'seller@example.test', website: 'https://baran.example.test', address: 'تهران، خیابان بازار، پلاک ۱۰',
          city: 'تهران', postal: '1111111111', phone: '02100000000', mobile: '09120000000' },
        appSettings: { print: { discountEnabled: true, discountMode: 'invoice-fixed', taxEnabled: true, taxRate: 9 },
          export: { printerType: 'a4', format: 'pdf' } }
      };
      localStorage.setItem('kargozar-prefs', JSON.stringify({ lang: 'fa', cal: 'persian', zone: 'Asia/Tehran', country: 'IR' }));
      localStorage.setItem('kargozar-accounting-db-v1', JSON.stringify(database));
      window.print = () => {};
    });
    const samplePage = await sampleContext.newPage();
    samplePage.on('pageerror', error => errors.push('sample page: ' + (error.stack || error.message)));
    await samplePage.goto('http://127.0.0.1:' + port + '/', { waitUntil: 'domcontentloaded' });
    await samplePage.waitForFunction(() => window.__kargozarAccountingReady === true && window.__kargozarStartupMigrationSaveSucceeded === true, null, { timeout: 20000 });
    await samplePage.locator('#mainGrid .tile[data-id="sales"]').click();
    await samplePage.locator('#recordsList .record[data-wdoc="asadi-invoice-01"]').waitFor({ timeout: 10000 });
    await samplePage.locator('#recordsList .record[data-wdoc="asadi-invoice-01"]').click();
    await samplePage.locator('#documentPaper').waitFor({ timeout: 10000 });
    const sampleInvoicePopupPromise = samplePage.waitForEvent('popup');
    await samplePage.locator('#wprint').click();
    const sampleInvoicePopup = await sampleInvoicePopupPromise;
    await sampleInvoicePopup.waitForFunction(() => document.querySelectorAll('.print-page').length >= 1, { timeout: 20000 });
    const sampleInvoiceHtml = await sampleInvoicePopup.content();
    const requiredInvoiceColumns = ['شناسه کالا / خدمت','شرح کالا یا خدمت','واحد','مقدار / تعداد','مبلغ واحد','مبلغ قبل از تخفیف','مبلغ تخفیف','مبلغ پس از تخفیف','نرخ مالیات بر ارزش افزوده','مبلغ مالیات و عوارض','سایر مالیات، عوارض و وجوه قانونی','مبلغ نهایی قلم']
    if (!requiredInvoiceColumns.every(label => sampleInvoiceHtml.includes(label)) ||
        !sampleInvoiceHtml.includes('فاکتور فروش کالا و خدمات') || !sampleInvoiceHtml.includes('فروشگاه باران') || !sampleInvoiceHtml.includes('احمد اسدی') || sampleInvoiceHtml.includes('آقای احمد اسدی') || !sampleInvoiceHtml.includes('right:8px;left:auto') ||
        !sampleInvoiceHtml.includes('پارچه کرپ مشکی') || sampleInvoiceHtml.includes('نسخه خریدار') || sampleInvoiceHtml.includes('نسخه بایگانی فروشنده')) {
      throw new Error('The sample invoice generated by the accounting app is missing required tax columns, seller/buyer identity or invoice items.');
    }
    await sampleInvoicePopup.evaluate(() => document.fonts.ready);
    await sampleInvoicePopup.emulateMedia({ media: 'print' });
    const artifactDir = path.resolve(root, '..', 'artifacts');
    fs.mkdirSync(artifactDir, { recursive: true });
    const sampleInvoicePdf = await sampleInvoicePopup.pdf({ format: 'A4', landscape: true, printBackground: true, preferCSSPageSize: true });
    const sampleInvoicePath = path.join(artifactDir, 'kargozar-sample-invoice-from-app.pdf');
    fs.writeFileSync(sampleInvoicePath, sampleInvoicePdf);
    const sampleInvoiceInfo = execFileSync('pdfinfo', [sampleInvoicePath], { encoding: 'utf8' });
    const sampleInvoicePages = Number((sampleInvoiceInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
    const sampleInvoiceLandscape = /Page size:\s+([0-9.]+) x ([0-9.]+) pts/m.exec(sampleInvoiceInfo);
    const sampleInvoiceText = execFileSync('pdftotext', [sampleInvoicePath, '-'], { encoding: 'utf8' }).replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    const taxAndChargeText = /مالیات.{0,40}عوارض|عوارض.{0,40}مالیات/.test(sampleInvoiceText);
    const itemText = sampleInvoiceText.includes('پارچه کرپ') && /مش(?:کی|یک)/.test(sampleInvoiceText);
    if (sampleInvoicePages !== 1 || !sampleInvoiceLandscape || Number(sampleInvoiceLandscape[1]) <= Number(sampleInvoiceLandscape[2]) ||
        !sampleInvoiceText.includes('فروشگاه باران') || !taxAndChargeText || !sampleInvoiceText.includes('مبلغ نهایی') ||
        !itemText || !sampleInvoiceText.includes('1234567890123') || !sampleInvoiceText.includes('ریال')) {
      throw new Error('Generated app invoice PDF failed text extraction, A4 landscape, single-copy pagination or tax line checks: ' + JSON.stringify({sampleInvoicePages,sampleInvoiceInfo,taxAndChargeText,itemText,text:sampleInvoiceText.slice(0,1600)}));
    }
    await sampleInvoicePopup.close();
    await samplePage.locator('#wclose').click();
    await samplePage.locator('#homeBack').click();
    await samplePage.locator('#mainGrid .tile[data-id="purchase"]').click();
    await samplePage.locator('#recordsList .record[data-wdoc="asadi-purchase-01"]').waitFor({ timeout: 10000 });
    await samplePage.locator('#recordsList .record[data-wdoc="asadi-purchase-01"]').click();
    await samplePage.locator('#documentPaper').waitFor({ timeout: 10000 });
    const purchasePopupPromise = samplePage.waitForEvent('popup');
    await samplePage.locator('#wprint').click();
    const purchasePopup = await purchasePopupPromise;
    await purchasePopup.waitForFunction(() => document.querySelectorAll('.print-page').length === 1, { timeout: 20000 });
    const purchaseHtml = await purchasePopup.content();
    const purchaseOrder = await purchasePopup.evaluate(() => {
      const blocks = [...document.querySelectorAll('.business-print,.party-print')];
      return blocks.map(block => block.querySelector('h3')?.textContent?.trim() || '');
    });
    if (!purchaseHtml.includes('فاکتور خرید کالا و خدمات') ||
        !purchaseHtml.includes('مشخصات فروشنده') || !purchaseHtml.includes('مشخصات خریدار') ||
        !purchaseHtml.includes('تأمین‌کننده پارچه (احمد اسدی)') ||
        !purchaseHtml.includes('فروشگاه باران') ||
        purchaseHtml.includes('نسخه فروشنده') || purchaseHtml.includes('نسخه بایگانی خریدار') ||
        purchaseOrder[0] !== 'مشخصات فروشنده' || purchaseOrder[1] !== 'مشخصات خریدار') {
      throw new Error('Purchase invoice must print one copy with supplier first, buyer second and complete party identity: ' +
        JSON.stringify({ purchaseOrder, excerpt: purchaseHtml.slice(0, 1200) }));
    }
    await purchasePopup.evaluate(() => document.fonts.ready);
    await purchasePopup.emulateMedia({ media: 'print' });
    const purchasePdf = await purchasePopup.pdf({ format: 'A4', landscape: true, printBackground: true, preferCSSPageSize: true });
    const purchasePdfPath = path.join(artifactDir, 'kargozar-sample-purchase-invoice-from-app.pdf');
    fs.writeFileSync(purchasePdfPath, purchasePdf);
    const purchasePdfInfo = execFileSync('pdfinfo', [purchasePdfPath], { encoding: 'utf8' });
    const purchasePdfPages = Number((purchasePdfInfo.match(/^Pages:\\s+(\\d+)/m) || [])[1] || 0);
    const purchasePdfText = execFileSync('pdftotext', [purchasePdfPath, '-'], { encoding: 'utf8' })
      .replace(/[\\u200e\\u200f\\u202a-\\u202e\\u2066-\\u2069]/g, '').replace(/\\s+/g, ' ');
    if (purchasePdfPages !== 1 || !purchasePdfText.includes('فاکتور خرید') ||
        !purchasePdfText.includes('تأمین‌کننده پارچه') || !purchasePdfText.includes('فروشگاه باران') ||
        !purchasePdfText.includes('پارچه کرپ مشکی') || !purchasePdfText.includes('ریال')) {
      throw new Error('Generated purchase invoice PDF failed one-copy, A4 landscape or text-content checks: ' +
        JSON.stringify({ purchasePdfPages, purchasePdfInfo, text: purchasePdfText.slice(0, 1200) }));
    }
    await purchasePopup.close();
    await samplePage.locator('#wclose').click();
    await samplePage.locator('#homeBack').click();
    await samplePage.locator('#mainGrid .tile[data-id="people"]').click();
    await samplePage.locator('[data-person-print="person-asadi"]').waitFor({ timeout: 10000 });
    await samplePage.locator('[data-person-print="person-asadi"]').click();
    const personReportPopupPromise = samplePage.waitForEvent('popup');
    await samplePage.locator('#printPersonNow').click();
    const personReportPopup = await personReportPopupPromise;
    await personReportPopup.waitForFunction(() => document.querySelectorAll('.print-page').length === 1, { timeout: 20000 });
    const personReportHtml = await personReportPopup.content();
    const personReportChecks = {
      singleCopy: (personReportHtml.match(/نسخه طرف معامله/g) || []).length === 1 && !personReportHtml.includes('نسخه بایگانی فروشگاه'),
      groupedSections: ['اطلاعات هویتی و حسابداری','مشخصات کسب‌وکار','اطلاعات ثبتی','نشانی و راه‌های ارتباطی'].every(label => personReportHtml.includes(label)),
      personName: personReportHtml.includes('احمد اسدی'),
      signArea: personReportHtml.includes('امضای صاحب پرونده')
    };
    if (Object.values(personReportChecks).some(value => !value)) {
      throw new Error('Person profile report must be a single, structured, branded copy: ' + JSON.stringify(personReportChecks));
    }
    await personReportPopup.evaluate(() => document.fonts.ready);
    await personReportPopup.emulateMedia({ media: 'print' });
    const personReportPdf = await personReportPopup.pdf({ format: 'A4', printBackground: true, preferCSSPageSize: true });
    const personReportPath = path.join(artifactDir, 'kargozar-sample-person-report.pdf');
    fs.writeFileSync(personReportPath, personReportPdf);
    const personReportInfo = execFileSync('pdfinfo', [personReportPath], { encoding: 'utf8' });
    const personReportPages = Number(/Pages:\s+(\d+)/.exec(personReportInfo)?.[1] || 0);
    const personReportText = execFileSync('pdftotext', [personReportPath, '-'], { encoding: 'utf8' }).replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    if (personReportPages !== 1 || !personReportText.includes('احمد اسدی') || !personReportText.includes('شروع همکاری') ||
        !personReportText.includes('اطلاعات هویتی') || !personReportText.includes('نشانی و راه‌های ارتباطی')) {
      throw new Error('Person report PDF must be one readable A4 page with core identity and contact fields: ' +
        JSON.stringify({ personReportPages, info: personReportInfo, text: personReportText.slice(0, 1800) }));
    }
    await personReportPopup.close();
    await samplePage.locator('#printPersonStatement').click();
    await samplePage.locator('#personStatementPaper').waitFor({ timeout: 10000 });
    const statementCheck = await samplePage.evaluate(() => {
      const rows = [...document.querySelectorAll('#personStatementPaper tbody tr')];
      const text = document.querySelector('#personStatementPaper')?.innerText || '';
      const narrations = rows.map(row => row.querySelector('td:nth-child(4)')?.innerText || '');
      const table = document.querySelector('.person-statement-table');
      return { rows: rows.length, text, narrations, partyNameInNarration: narrations.some(value => value.includes('آقای احمد اسدی') || value === 'احمد اسدی'),
        fontSize: table ? parseFloat(getComputedStyle(table).fontSize) : 0,
        summary: document.querySelector('.person-statement-summary')?.innerText || '' };
    });
    if (statementCheck.rows !== 28 || statementCheck.partyNameInNarration || statementCheck.fontSize < 13 ||
        !statementCheck.text.includes('فاکتور فروش') || !statementCheck.text.includes('دریافت اسناد دریافتنی') ||
        !statementCheck.text.includes('دریافت چک شماره ') || !statementCheck.summary.includes('۴۵۰٬۰۰۰٬۰۰۰') ||
        !statementCheck.summary.includes('۴۰۰٬۰۰۰٬۰۰۰') || !statementCheck.summary.includes('۵۰٬۰۰۰٬۰۰۰')) {
      throw new Error('The app-generated party statement must contain 22 invoices, one cash receipt, five checks and the 50m ending balance: ' +
        JSON.stringify({ rows: statementCheck.rows, partyNameInNarration: statementCheck.partyNameInNarration, fontSize: statementCheck.fontSize, summary: statementCheck.summary, sample: statementCheck.text.slice(0, 900) }));
    }
    const sampleStatementPopupPromise = samplePage.waitForEvent('popup');
    await samplePage.locator('#printPartyStatement').click();
    const sampleStatementPopup = await sampleStatementPopupPromise;
    await sampleStatementPopup.waitForFunction(() => document.querySelectorAll('.print-page').length >= 1, { timeout: 20000 });
    const sampleStatementHtml = await sampleStatementPopup.content();
    const statementHtmlChecks = { title: sampleStatementHtml.includes('صورت‌حساب تفصیلی طرف حساب') || sampleStatementHtml.includes('صورت‌حساب تفصیلی شخص'),
      checkNumber: sampleStatementHtml.includes('دریافت چک شماره ') || sampleStatementHtml.includes('اسناد دریافتنی'), dueDate: sampleStatementHtml.includes('سررسید'),
      closingBalance: sampleStatementHtml.includes('مانده پایان دوره') };
    if (Object.values(statementHtmlChecks).some(value => !value)) {
      throw new Error('The generated party statement HTML is missing expected fields: ' + JSON.stringify({ statementHtmlChecks, html: sampleStatementHtml.slice(0, 5000) }));
    }
    await sampleStatementPopup.evaluate(() => document.fonts.ready);
    await sampleStatementPopup.emulateMedia({ media: 'print' });
    const sampleStatementPdf = await sampleStatementPopup.pdf({ format: 'A4', landscape: true, printBackground: true, preferCSSPageSize: true });
    const sampleStatementPath = path.join(artifactDir, 'kargozar-sample-party-statement-from-app.pdf');
    fs.writeFileSync(sampleStatementPath, sampleStatementPdf);
    const sampleStatementText = execFileSync('pdftotext', [sampleStatementPath, '-'], { encoding: 'utf8' }).replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    const statementTitleExtracted = sampleStatementText.includes('صورت') && sampleStatementText.includes('تفصی') && (sampleStatementText.includes('شخص') || sampleStatementText.includes('طرف حساب'));
    if (!statementTitleExtracted || !sampleStatementText.includes('1000000000000001') ||
        !sampleStatementText.includes('۵۰٬۰۰۰٬۰۰۰')) {
      throw new Error('Generated app party statement PDF failed text extraction or omitted cheque/ending balance data: ' + JSON.stringify({statementTitleExtracted,text:sampleStatementText.slice(0,2400)}));
    }
    await sampleStatementPopup.close();
    await samplePage.close();
    await sampleContext.close();
    process.stdout.write('PASS: actual app-generated invoice and 28-row Asadi party statement PDFs saved as CI artifacts\\n');

    const printRows = label => Array.from({ length: 18 }, (_, index) => '<tr><td>' + label + ' ' + (index + 1) + '</td><td>' + (index + 1) + '</td></tr>').join('');
    const printCss = "@font-face{font-family:KargozarIranianSans;src:url('./fonts/IranianSansWeb-Regular.woff') format('woff');font-weight:400}@font-face{font-family:KargozarIranianSans;src:url('./fonts/IranianSansWeb-Bold.woff') format('woff');font-weight:700}@media print{body *{visibility:hidden!important}#workbench,#workbench *{visibility:visible!important}}body{font-family:KargozarIranianSans,Tahoma,sans-serif;font-size:14px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #222;padding:5px}";
    const printPage = label => '<section class="print-page" style="width:794px;height:1050px;box-sizing:border-box;padding:35px"><h1>فاکتور فروش</h1><p>نام خریدار: آزمایش چاپ</p><table><thead><tr><th>شرح کالا</th><th>تعداد</th></tr></thead><tbody>' + printRows(label) + '</tbody></table></section>';
    const printable = buildPrintableHtml(printCss, [printPage('کالای صفحه اول'), printPage('کالای صفحه دوم')], 'آزمون PDF متنی', 'A4', 297, 'http://127.0.0.1:' + port + '/');
    const pdfPage = await context.newPage();
    const pdfFontResponses = [];
    pdfPage.on('response', response => { if (response.url().endsWith('.woff')) pdfFontResponses.push({ url: response.url(), status: response.status() }); });
    await pdfPage.goto('http://127.0.0.1:' + port + '/__pdf_fixture__');
    await pdfPage.setContent(printable, { waitUntil: 'networkidle' });
    const pdfFontCheck = await pdfPage.evaluate(async () => {
      const regular = await document.fonts.load('400 16px KargozarIranianSans', 'فاکتور فروش');
      const bold = await document.fonts.load('700 16px KargozarIranianSans', 'فاکتور فروش');
      return { regular: regular.map(face => face.status), bold: bold.map(face => face.status), family: getComputedStyle(document.body).fontFamily };
    });
    await pdfPage.evaluate(() => document.fonts.ready);
    if (!pdfFontCheck.regular.includes('loaded') || !pdfFontCheck.bold.includes('loaded')) {
      throw new Error('Persian font failed in PDF render context: ' + JSON.stringify({ pdfFontCheck, pdfFontResponses }));
    }
    const pdfBytes = await pdfPage.pdf({ format: 'A4', printBackground: true });
    const pdfPath = path.join(os.tmpdir(), 'kargozar-selectable-pdf-' + process.pid + '.pdf');
    fs.writeFileSync(pdfPath, pdfBytes);
    const extractedPdfText = execFileSync('pdftotext', [pdfPath, '-'], { encoding: 'utf8' });
    const pdfInfo = execFileSync('pdfinfo', [pdfPath], { encoding: 'utf8' });
    const pdfPages = Number((pdfInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
    const embeddedFonts = execFileSync('pdffonts', [pdfPath], { encoding: 'utf8' });
    fs.rmSync(pdfPath, { force: true });
    const normalizedPdfText = extractedPdfText.replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    if (pdfPages !== 2 || !normalizedPdfText.includes('فاکتور فروش') || !normalizedPdfText.includes('صفحه اول') || !normalizedPdfText.includes('صفحه دوم') ||
        (normalizedPdfText.match(/شرح/g) || []).length < 2 || !/IranianSans/i.test(embeddedFonts) || !/yes\s+yes\s+yes/.test(embeddedFonts)) {
      throw new Error('PDF text extraction, repeated table headings, page count or embedded Persian font failed: ' + JSON.stringify({ pdfPages, normalizedPdfText: normalizedPdfText.slice(0, 1000), embeddedFonts, pdfFontCheck, pdfFontResponses }));
    }
    const additionalFormats = [
      { paper: 'A5', heightMm: 210, expectedWidth: 148 * 72 / 25.4, expectedHeight: 210 * 72 / 25.4 },
      { paper: '80mm auto', heightMm: 500, expectedWidth: 80 * 72 / 25.4, expectedHeight: 500 * 72 / 25.4 }
    ];
    for (const formatCase of additionalFormats) {
      const formatHtml = buildPrintableHtml(printCss, [printPage('کالای صفحه اول'), printPage('کالای صفحه دوم')], 'آزمون PDF '+formatCase.paper, formatCase.paper, formatCase.heightMm, 'http://127.0.0.1:' + port + '/');
      await pdfPage.setContent(formatHtml, { waitUntil: 'networkidle' });
      await pdfPage.evaluate(() => document.fonts.ready);
      const formatBytes = await pdfPage.pdf({ preferCSSPageSize: true, printBackground: true });
      const formatPath = path.join(os.tmpdir(), 'kargozar-'+(formatCase.paper==='A5'?'a5':'thermal')+'-pdf-'+process.pid+'.pdf');
      fs.writeFileSync(formatPath, formatBytes);
      const formatText = execFileSync('pdftotext', [formatPath, '-'], { encoding: 'utf8' }).replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
      const formatInfo = execFileSync('pdfinfo', [formatPath], { encoding: 'utf8' });
      const formatPages = Number((formatInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
      const sizeMatch = formatInfo.match(/^Page size:\s+([\d.]+) x ([\d.]+) pts/m);
      const formatFonts = execFileSync('pdffonts', [formatPath], { encoding: 'utf8' });
      fs.rmSync(formatPath, { force: true });
      if (formatPages !== 2 || !formatText.includes('فاکتور فروش') || !formatText.includes('صفحه اول') || !formatText.includes('صفحه دوم') ||
          !sizeMatch || Math.abs(Number(sizeMatch[1])-formatCase.expectedWidth)>1.5 || Math.abs(Number(sizeMatch[2])-formatCase.expectedHeight)>1.5 ||
          !/IranianSans/i.test(formatFonts) || !/yes\s+yes\s+yes/.test(formatFonts)) {
        throw new Error(formatCase.paper+' PDF format, selectable Persian text, page size or embedded font failed: '+JSON.stringify({formatPages,formatInfo,formatText:formatText.slice(0,500),formatFonts}));
      }
    }
    await pdfPage.close();
    process.stdout.write('PASS: selectable Persian PDF text, embedded fonts and A4/A5/80mm output\n');

    // Exercise the real legacy-backup restore flow against IndexedDB and a full page reload.
    const restoreContext = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
    await restoreContext.addInitScript(() => {
      localStorage.setItem('kargozar-prefs', JSON.stringify({ lang: 'fa', cal: 'persian', zone: 'Asia/Tehran', country: 'IR' }));
      localStorage.setItem('kargozar-accounting-db-v1', JSON.stringify({
        people: [], goods: [], docs: [], journal: [], cashAccounts: [], stock: {}, counters: {},
        business: { name: 'اطلاعات قبل از بازیابی' }
      }));
    });
    const restorePage = await restoreContext.newPage();
    restorePage.on('pageerror', error => errors.push('restore page: ' + (error.stack || error.message)));
    await restorePage.goto('http://127.0.0.1:' + port + '/', { waitUntil: 'domcontentloaded' });
    await restorePage.waitForFunction(() => window.__kargozarAccountingReady === true, null, { timeout: 15000 });
    await restorePage.evaluate(() => document.dispatchEvent(new CustomEvent('kargozar:subview', {
      detail: { sectionId: 'settings', index: 1 }
    })));
    await restorePage.waitForSelector('#backupFile', { timeout: 10000 });
    const restoredPayload = {
      people: [{ id: 'restore-person', name: 'طرف حساب بازیابی‌شده' }],
      goods: [{ id: 'restore-good', name: 'کالای بازیابی‌شده', type: 'کالا' }],
      docs: [], journal: [], cashAccounts: [], stock: { 'restore-good': 7 },
      stockByWarehouse: { 'انبار اصلی': { 'restore-good': 7 } },
      stockValueByWarehouse: { 'انبار اصلی': { 'restore-good': 700 } },
      counters: {}, business: { name: 'بازیابی آزمون' }
    };
    const restoreEnvelope = {
      format: 'kargozar-accounting-backup', version: 1,
      createdAt: '2026-12-30T00:00:00.000Z', app: 'حسابداری جامع کارگزار',
      payload: restoredPayload, preferences: { lang: 'fa', cal: 'persian', zone: 'Asia/Tehran' }
    };
    await restorePage.locator('#backupFile').setInputFiles({
      name: 'kargozar-restore-integration-test.json',
      mimeType: 'application/json',
      buffer: Buffer.from(JSON.stringify(restoreEnvelope))
    });
    restorePage.on('dialog', async dialog => { await dialog.accept(); });
    await restorePage.locator('#backupRestore').click();
    await restorePage.waitForFunction(() => {
      const message = document.getElementById('backupMessage')?.textContent || '';
      return message.includes('بازیابی انجام شد') || message.includes('بازیابی انجام نشد');
    }, null, { timeout: 15000 });
    const restoreMessage = await restorePage.locator('#backupMessage').textContent();
    if (!restoreMessage.includes('بازیابی انجام شد')) {
      throw new Error('Backup restore flow rejected the fixture: ' + restoreMessage);
    }
    await restorePage.waitForFunction(() =>
      window.__kargozarAccountingReady === true &&
      document.getElementById('dashBusinessName')?.textContent === 'بازیابی آزمون',
      null, { timeout: 20000 }
    );
    const restoredState = await restorePage.evaluate(() => ({
      business: document.getElementById('dashBusinessName')?.textContent || '',
      personCount: JSON.parse(localStorage.getItem('kargozar-accounting-db-v1') || '{}').people?.length
    }));
    if (restoredState.business !== 'بازیابی آزمون') {
      throw new Error('Backup restore did not reload the restored business state: ' + JSON.stringify(restoredState));
    }
    await restoreContext.close();
    process.stdout.write('PASS: real backup restore writes IndexedDB and reloads the restored accounting database\\n');

    if (errors.length) throw new Error('Browser runtime errors: ' + errors.join(' | '));

    process.stdout.write('PASS: mobile dashboard, invoice price selector, dark operational workspace and person form styles\n');
  } finally {
    await browser.close();
    await new Promise(resolve => server.close(resolve));
  }
})().catch(error => {
  process.stderr.write((error.stack || error.message || String(error)) + '\n');
  process.exitCode = 1;
});
