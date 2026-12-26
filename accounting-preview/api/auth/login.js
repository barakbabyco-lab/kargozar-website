const crypto = require('node:crypto');
const { sign, setSessionCookie } = require('../_lib/auth');
const { getPool, getOrganizationId } = require('../_lib/db');
module.exports = async function handler(req, res) {
  if (req.method !== 'POST') return res.status(405).json({ error: 'Method not allowed' });
  const configured = process.env.ACCOUNTING_ADMIN_PASSWORD;
  if (!configured || !process.env.ACCOUNTING_SESSION_SECRET) return res.status(503).json({ error: 'سامانه ورود هنوز پیکربندی نشده است.' });
  const password = String(req.body?.password || '');
  const a = Buffer.from(password), b = Buffer.from(configured);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return res.status(401).json({ error: 'گذرواژه صحیح نیست.' });
  try {
    const client = await getPool().connect();
    try {
      const organizationId = await getOrganizationId(client);
      const token = sign({ sub: 'owner', role: 'owner', organizationId, exp: Math.floor(Date.now() / 1000) + 60 * 60 * 24 * 7 });
      setSessionCookie(res, token);
      return res.status(200).json({ ok: true, user: { id: 'owner', role: 'owner' }, expiresIn: 604800 });
    } finally { client.release(); }
  } catch (error) { return res.status(503).json({ error: 'اتصال پایگاه داده آماده نیست.' }); }
};
