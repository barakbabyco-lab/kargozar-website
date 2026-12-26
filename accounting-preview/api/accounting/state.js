const { getPool } = require('../_lib/db');
const { requireSession } = require('../_lib/auth');
function validate(payload) {
  if (!payload || typeof payload !== 'object' || Array.isArray(payload)) return 'ساختار اطلاعات معتبر نیست.';
  const size = Buffer.byteLength(JSON.stringify(payload), 'utf8');
  if (size > 4 * 1024 * 1024) return 'حجم اطلاعات بیش از حد مجاز است.';
  for (const key of ['people','goods','docs','journal']) if (payload[key] !== undefined && !Array.isArray(payload[key])) return 'ساختار فهرست ' + key + ' معتبر نیست.';
  for (const entry of (payload.journal || [])) {
    const debit = (entry.lines || []).reduce((n, line) => n + Number(line.debit || 0), 0);
    const credit = (entry.lines || []).reduce((n, line) => n + Number(line.credit || 0), 0);
    if (Math.abs(debit - credit) > 0.01) return 'یکی از اسناد حسابداری تراز نیست و ذخیره نشد.';
  }
  return '';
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
  const issue = validate(payload); if (issue) return res.status(400).json({ error: issue });
  if (!Number.isInteger(expectedVersion) || expectedVersion < 0) return res.status(400).json({ error: 'نسخه اطلاعات ارسالی معتبر نیست.' });
  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    const r = await client.query('INSERT INTO accounting_state (organization_id, version, payload) VALUES ($1, 1, $2::jsonb) ON CONFLICT (organization_id) DO UPDATE SET version=accounting_state.version+1, payload=EXCLUDED.payload, updated_at=now() WHERE accounting_state.version=$3 RETURNING version, updated_at', [session.organizationId, JSON.stringify(payload), expectedVersion]);
    if (!r.rowCount) { await client.query('ROLLBACK'); return res.status(409).json({ error: 'اطلاعات در دستگاه دیگری تغییر کرده است. ابتدا نسخه تازه را دریافت کنید.' }); }
    await client.query('INSERT INTO audit_log (organization_id, actor, action, entity_type, metadata) VALUES ($1,$2,$3,$4,$5::jsonb)', [session.organizationId, session.sub, 'state.sync', 'accounting_state', JSON.stringify({ version: r.rows[0].version })]);
    await client.query('COMMIT');
    return res.status(200).json({ ok: true, version: Number(r.rows[0].version), updatedAt: r.rows[0].updated_at });
  } catch (error) {
    await client.query('ROLLBACK').catch(()=>{});
    return res.status(500).json({ error: 'ذخیره‌سازی مرکزی ناموفق بود.' });
  } finally { client.release(); }
};
