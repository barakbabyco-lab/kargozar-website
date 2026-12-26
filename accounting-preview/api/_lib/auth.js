const crypto = require('node:crypto');
const COOKIE = 'kg_accounting_session';
function b64(value) { return Buffer.from(value).toString('base64url'); }
function sign(payload) {
  const secret = process.env.ACCOUNTING_SESSION_SECRET;
  if (!secret) throw new Error('ACCOUNTING_SESSION_SECRET is not configured');
  const body = b64(JSON.stringify(payload));
  const signature = crypto.createHmac('sha256', secret).update(body).digest('base64url');
  return body + '.' + signature;
}
function verify(token) {
  const secret = process.env.ACCOUNTING_SESSION_SECRET;
  if (!secret || !token) return null;
  const parts = token.split('.');
  if (parts.length !== 2) return null;
  const expected = crypto.createHmac('sha256', secret).update(parts[0]).digest();
  let actual;
  try { actual = Buffer.from(parts[1], 'base64url'); } catch { return null; }
  if (actual.length !== expected.length || !crypto.timingSafeEqual(actual, expected)) return null;
  try {
    const payload = JSON.parse(Buffer.from(parts[0], 'base64url').toString('utf8'));
    if (!payload.exp || payload.exp < Math.floor(Date.now() / 1000)) return null;
    return payload;
  } catch { return null; }
}
function cookieValue(req) {
  const raw = req.headers.cookie || '';
  const part = raw.split(';').map(x => x.trim()).find(x => x.startsWith(COOKIE + '='));
  return part ? decodeURIComponent(part.slice(COOKIE.length + 1)) : '';
}
function setSessionCookie(res, token, maxAge = 60 * 60 * 24 * 7) {
  res.setHeader('Set-Cookie', COOKIE + '=' + encodeURIComponent(token) + '; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=' + maxAge);
}
function clearSessionCookie(res) {
  res.setHeader('Set-Cookie', COOKIE + '=; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=0');
}
function requireSession(req, res) {
  const session = verify(cookieValue(req));
  if (!session) { res.status(401).json({ error: 'برای ادامه وارد حساب کاربری شوید.' }); return null; }
  return session;
}
module.exports = { sign, verify, setSessionCookie, clearSessionCookie, requireSession };
