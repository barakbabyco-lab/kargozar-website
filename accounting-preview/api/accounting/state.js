const { getPool } = require('../_lib/db');
const { requireSession } = require('../_lib/auth');
function round2(n) { return Math.round((Number(n) + Number.EPSILON) * 100) / 100; }
function canonicalize(payload) {
  if (!payload || typeof payload !== 'object' || Array.isArray(payload)) return { error: 'ساختار اطلاعات معتبر نیست.' };
  const size = Buffer.byteLength(JSON.stringify(payload), 'utf8');
  if (size > 4 * 1024 * 1024) return { error: 'حجم اطلاعات بیش از حد مجاز است.' };
  for (const key of ['people','goods','docs','cashAccounts']) if (payload[key] !== undefined && !Array.isArray(payload[key])) return { error: 'ساختار فهرست ' + key + ' معتبر نیست.' };
  const people = payload.people || [], goods = payload.goods || [], docs = payload.docs || [], cashAccounts = payload.cashAccounts || [];
  const productById = new Map(goods.map(x => [String(x.id), x]));
  const cashById = new Map(cashAccounts.map(x => [String(x.id), x]));
  const stock = {}, journal = [];
  const pushEntry = (doc, lines, dateValue) => {
    const debit = round2(lines.reduce((n, x) => n + Number(x.debit || 0), 0));
    const credit = round2(lines.reduce((n, x) => n + Number(x.credit || 0), 0));
    if (Math.abs(debit - credit) > 0.01) throw new Error('سند حسابداری ' + (doc.number || doc.id) + ' تراز نیست.');
    journal.unshift({ id: doc.journalId || ('J-' + doc.id), docId: doc.id, date: dateValue || doc.date || '', lines, debit, credit });
  };
  try {
    for (const doc of [...docs].reverse()) {
      if (!doc || !doc.id || !doc.type) return { error: 'یکی از اسناد شناسه یا نوع معتبر ندارد.' };
      const amount = round2(doc.total ?? doc.amount ?? 0);
      if (['purchase','sales','receipt','payment','expense','income'].includes(doc.type) && amount <= 0) return { error: 'مبلغ سند ' + (doc.number || '') + ' باید بیشتر از صفر باشد.' };
      let lines = [];
      if (doc.type === 'purchase' || doc.type === 'sales') {
        if (!Array.isArray(doc.items) || !doc.items.length) return { error: 'فاکتور ' + (doc.number || '') + ' فاقد اقلام است.' };
        let subtotal = 0;
        for (const item of doc.items) {
          const qty = Number(item.qty), price = Number(item.price);
          if (!Number.isFinite(qty) || qty <= 0 || !Number.isFinite(price) || price < 0) return { error: 'تعداد یا قیمت یکی از اقلام فاکتور معتبر نیست.' };
          subtotal += qty * price;
          const product = productById.get(String(item.goodId));
          if (!product) return { error: 'یکی از کالاهای فاکتور در فهرست کالاها وجود ندارد.' };
          const cost = Number(item.cost ?? product.buy ?? 0);
          if (!Number.isFinite(cost) || cost < 0) return { error: 'بهای خرید کالا معتبر نیست.' };
          if (doc.type === 'purchase') stock[item.goodId] = (stock[item.goodId] || 0) + qty;
          else {
            const remaining = (stock[item.goodId] || 0) - qty;
            if (remaining < -0.000001) return { error: 'موجودی کالا برای فاکتور ' + (doc.number || '') + ' کافی نیست.' };
            stock[item.goodId] = Math.max(0, remaining);
            const costTotal = round2(cost * qty);
            lines.push({ account: 'بهای تمام‌شده', debit: costTotal, credit: 0 }, { account: 'موجودی کالا', debit: 0, credit: costTotal });
          }
        }
        const calculated = round2(subtotal - Number(doc.discount || 0) + Number(doc.tax || 0));
        if (Math.abs(calculated - amount) > 0.01) return { error: 'جمع فاکتور ' + (doc.number || '') + ' با اقلام، تخفیف و مالیات تطابق ندارد.' };
        doc.subtotal = round2(subtotal);
        if (doc.type === 'purchase') lines.unshift({ account: 'موجودی کالا', debit: amount, credit: 0 }, { account: 'حساب پرداختنی', partyId: doc.personId, partyName: doc.personName, debit: 0, credit: amount });
        else lines.unshift({ account: 'حساب دریافتنی', partyId: doc.personId, partyName: doc.personName, debit: amount, credit: 0 }, { account: 'فروش', debit: 0, credit: amount });
      } else if (['receipt','payment','expense','income'].includes(doc.type)) {
        const cash = cashById.get(String(doc.cashAccountId));
        if (!cash) return { error: 'سند ' + (doc.number || '') + ' فاقد حساب بانکی یا صندوق معتبر است.' };
        doc.cashAccountName = cash.name;
        const cashLine = (debit, credit) => ({ account: 'بانک و صندوق', cashAccountId: cash.id, cashAccountName: cash.name, debit, credit });
        if (doc.type === 'receipt') lines = [cashLine(amount, 0), { account: 'حساب طرف حساب', partyId: doc.personId, partyName: doc.personName, debit: 0, credit: amount }];
        else if (doc.type === 'payment') lines = [{ account: 'حساب طرف حساب', partyId: doc.personId, partyName: doc.personName, debit: amount, credit: 0 }, cashLine(0, amount)];
        else if (doc.type === 'expense') lines = [{ account: 'هزینه', debit: amount, credit: 0 }, cashLine(0, amount)];
        else lines = [cashLine(amount, 0), { account: 'درآمد', debit: 0, credit: amount }];
      } else if (doc.type === 'inventory') {
        const product = productById.get(String(doc.goodId));
        const qty = Number(doc.qty);
        if (!product || !Number.isFinite(qty) || qty <= 0) return { error: 'رسید انبار دارای کالا یا تعداد نامعتبر است.' };
        const decrease = doc.direction === 'decrease';
        const remaining = (stock[doc.goodId] || 0) + (decrease ? -qty : qty);
        if (remaining < -0.000001) return { error: 'موجودی کالا برای اصلاح کاهشی ' + (doc.number || '') + ' کافی نیست.' };
        stock[doc.goodId] = Math.max(0, remaining);
        const value = round2(Number(product.buy || 0) * qty);
        doc.amount = value; doc.total = value;
        lines = decrease
          ? [{ account: 'کسری و تعدیلات موجودی', debit: value, credit: 0 }, { account: 'موجودی کالا', debit: 0, credit: value }]
          : [{ account: 'موجودی کالا', debit: value, credit: 0 }, { account: 'تعدیلات موجودی', debit: 0, credit: value }];
      }
      doc.posted = true;
      doc.journalId = doc.journalId || ('J-' + doc.id);
      if (lines.length) pushEntry(doc, lines, doc.date);
    }
    for (const p of people) {
      const opening = round2(Number(p.opening || 0));
      if (opening > 0) pushEntry({ id: 'OPEN-P-' + p.id, number: 'مانده افتتاحیه شخص ' + p.code }, [{ account: 'حساب دریافتنی', partyId: p.id, partyName: p.name, debit: opening, credit: 0 }, { account: 'سرمایه افتتاحیه', debit: 0, credit: opening }], p.createdAt);
      else if (opening < 0) pushEntry({ id: 'OPEN-P-' + p.id, number: 'مانده افتتاحیه شخص ' + p.code }, [{ account: 'سرمایه افتتاحیه', debit: Math.abs(opening), credit: 0 }, { account: 'حساب پرداختنی', partyId: p.id, partyName: p.name, debit: 0, credit: Math.abs(opening) }], p.createdAt);
    }
    for (const account of cashAccounts) {
      const opening = round2(Number(account.opening || 0));
      if (opening > 0) pushEntry({ id: 'OPEN-C-' + account.id, number: 'مانده افتتاحیه ' + account.code }, [{ account: 'بانک و صندوق', debit: opening, credit: 0 }, { account: 'سرمایه افتتاحیه', debit: 0, credit: opening }], account.createdAt);
    }
    payload.stock = stock;
    payload.journal = journal;
    return { payload };
  } catch (error) { return { error: error.message || 'اعتبارسنجی حسابداری ناموفق بود.' }; }
}
module.exports = async function handler(req, res) {
  if (!['GET','PUT'].includes(req.method)) return res.status(405).json({ error: 'Method not allowed' });
  const session = requireSession(req, res); if (!session) return;
  const pool = getPool();
  if (req.method === 'GET') {
    try {
      const r = await pool.query('SELECT version, payload, updated_at FROM accounting_state WHERE organization_id=$1', [session.organizationId]);
      const row = r.rows[0] || { version: 0, payload: {}, updated_at: null };
      return res.status(200).json({ version: Number(row.version), payload: row.payload, updatedAt: row.updated_at });
    } catch { return res.status(503).json({ error: 'خواندن اطلاعات مرکزی انجام نشد.' }); }
  }
  const payload = req.body?.payload;
  const expectedVersion = Number(req.body?.expectedVersion);
  const checked = canonicalize(payload); if (checked.error) return res.status(400).json({ error: checked.error });
  if (!Number.isInteger(expectedVersion) || expectedVersion < 0) return res.status(400).json({ error: 'نسخه اطلاعات ارسالی معتبر نیست.' });
  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    const r = await client.query('INSERT INTO accounting_state (organization_id, version, payload) VALUES ($1, 1, $2::jsonb) ON CONFLICT (organization_id) DO UPDATE SET version=accounting_state.version+1, payload=EXCLUDED.payload, updated_at=now() WHERE accounting_state.version=$3 RETURNING version, updated_at', [session.organizationId, JSON.stringify(checked.payload), expectedVersion]);
    if (!r.rowCount) { await client.query('ROLLBACK'); return res.status(409).json({ error: 'اطلاعات در دستگاه دیگری تغییر کرده است. ابتدا نسخه تازه را دریافت کنید.' }); }
    await client.query('INSERT INTO audit_log (organization_id, actor, action, entity_type, metadata) VALUES ($1,$2,$3,$4,$5::jsonb)', [session.organizationId, session.sub, 'state.sync', 'accounting_state', JSON.stringify({ version: r.rows[0].version })]);
    await client.query('COMMIT');
    return res.status(200).json({ ok: true, version: Number(r.rows[0].version), updatedAt: r.rows[0].updated_at, payload: checked.payload });
  } catch (error) {
    await client.query('ROLLBACK').catch(()=>{});
    return res.status(500).json({ error: 'ذخیره‌سازی مرکزی ناموفق بود.' });
  } finally { client.release(); }
};
