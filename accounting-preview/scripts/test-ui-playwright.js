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
      const logo = document.querySelector('.app-top .brand-logo');
      const title = document.querySelector('.app-top #appName');
      const brand = document.querySelector('.app-top .brand');
      const lr = logo?.getBoundingClientRect(), tr = title?.getBoundingClientRect();
      return { title: title?.textContent?.trim() || '', titleVisible: !!title && getComputedStyle(title).display !== 'none' && getComputedStyle(title).visibility === 'visible' && tr.width > 0 && tr.height > 0, logoVisible: !!logo && getComputedStyle(logo).display !== 'none' && getComputedStyle(logo).visibility === 'visible' && lr.width > 0 && lr.height > 0 && logo.complete && logo.naturalWidth > 0, sameBrand: !!brand && brand.contains(logo) && brand.contains(title), logoAlt: logo?.alt || '' };
    });
    if (appIdentity.title !== 'حسابداری کارگزار' || !appIdentity.titleVisible || !appIdentity.logoVisible || !appIdentity.sameBrand || appIdentity.logoAlt !== 'لوگوی حسابداری کارگزار') {
      throw new Error('In-app identity header must visibly show the official Kargozar logo beside the exact product name "حسابداری کارگزار": ' + JSON.stringify(appIdentity));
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
    await page.locator('#documentPaper').waitFor({ timeout: 15000 });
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
    const invoicePdfBytes = await invoicePrint.pdf({ format: 'A4', printBackground: true });
    const invoicePdfPath = path.join(os.tmpdir(), 'kargozar-invoice-pdf-' + process.pid + '.pdf');
    fs.writeFileSync(invoicePdfPath, invoicePdfBytes);
    const invoicePdfText = execFileSync('pdftotext', [invoicePdfPath, '-'], { encoding: 'utf8' })
      .replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '').replace(/\s+/g, ' ');
    const invoicePdfInfo = execFileSync('pdfinfo', [invoicePdfPath], { encoding: 'utf8' });
    const invoicePdfPages = Number((invoicePdfInfo.match(/^Pages:\s+(\d+)/m) || [])[1] || 0);
    const invoicePdfFonts = execFileSync('pdffonts', [invoicePdfPath], { encoding: 'utf8' });
    fs.rmSync(invoicePdfPath, { force: true });
    if (invoicePdfPages !== 2 || !invoicePdfText.includes('فاکتور') || !invoicePdfText.includes('کالای') ||
        !invoicePdfText.includes('فروشگاه') || !invoicePdfText.includes('customer@example.test') || !invoicePdfText.includes('نسخه خریدار') ||
        !invoicePdfText.includes('نسخه بایگانی فروشنده') || !/IranianSans/i.test(invoicePdfFonts) ||
        !/yes\s+yes\s+yes/.test(invoicePdfFonts)) {
      throw new Error('Actual saved-invoice PDF must preserve selectable Persian text, embedded fonts and both labeled copies: ' +
        JSON.stringify({ invoicePdfPages, invoicePdfText: invoicePdfText.slice(0, 1200), invoicePdfFonts, invoicePrintDiagnostics }));
    }
    process.stdout.write('PASS: actual saved invoice PDF contains selectable Persian text, embedded font and two labeled copies\\n');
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
    await longPrint.waitForFunction(() => document.querySelectorAll('.print-page').length >= 4, { timeout: 20000 });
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
    if (longPages.length < 4 || paginatedTables.length < 2 ||
        paginatedTables.some(page => page.headerCount !== 1 || page.colCount !== 12 || page.tableLayout !== 'fixed') ||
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
    if (longPdfPages < 4 || !longPdfText.includes('6260000000036') ||
        !longPdfText.includes('نسخه خریدار') || !longPdfText.includes('نسخه بایگانی فروشنده') ||
        !/IranianSans/i.test(longPdfFonts) || !/yes\s+yes\s+yes/.test(longPdfFonts)) {
      throw new Error('Long invoice PDF must contain all pages, selectable item codes, both copies and embedded Persian fonts: ' +
        JSON.stringify({ longPdfPages, longPdfText: longPdfText.slice(0, 1200), longPdfFonts }));
    }
    process.stdout.write('PASS: long invoice PDF repeats table headers and preserves column widths across page breaks\\n');
    await longPrint.close();
    await page.locator('#wclose').click();
    await page.locator('#homeBack').click();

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
    if (!savedTransfer?.posted || savedTransfer.warehouse !== 'انبار اصلی' || savedTransfer.targetWarehouse !== 'انبار دوم' ||
        transferState.stockByWarehouse?.['انبار اصلی']?.['good-1'] !== 6 ||
        transferState.stockByWarehouse?.['انبار دوم']?.['good-1'] !== 2 ||
        transferState.stock?.['good-1'] !== 8 ||
        transferState.stockValueByWarehouse?.['انبار اصلی']?.['good-1'] !== 600 ||
        transferState.stockValueByWarehouse?.['انبار دوم']?.['good-1'] !== 200 ||
        transferLines.length !== 2 || transferJournal?.debit !== 200 || transferJournal?.credit !== 200 ||
        !transferTitle.includes('حواله انتقال')) {
      throw new Error('Warehouse transfer must move stock and moving-average value without changing aggregate stock or inventory value: ' +
        JSON.stringify({ savedTransfer, stock: transferState?.stock, stockByWarehouse: transferState?.stockByWarehouse,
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
        const brand = document.querySelector('.app-top .brand')?.getBoundingClientRect();
        const logo = document.querySelector('.app-top .brand-logo')?.getBoundingClientRect();
        const title = document.querySelector('.app-top #appName')?.getBoundingClientRect();
        return {
          title: px('.app-top #appName'),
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
