const { sign, setSessionCookie } = require('../_lib/auth');

const CODE_PATTERN = /^[A-Za-z0-9_-]{40,50}$/;
const MOBILE_PATTERN = /^09[0-9]{9}$/;

function normalizeIssuer(value) {
  try {
    const url = new URL(value);
    if (url.protocol !== 'https:' || url.username || url.password) return '';
    return url.origin;
  } catch { return ''; }
}

function createHandler(deps = {}) {
  const env = deps.env || process.env;
  const fetchImpl = deps.fetchImpl || fetch;
  const signFn = deps.signFn || sign;
  const setCookie = deps.setCookie || setSessionCookie;

  return async function handler(req, res) {
    if (req.method !== 'POST') return res.status(405).json({ error: 'Method not allowed' });

    const code = typeof req.body?.code === 'string' ? req.body.code : '';
    if (!CODE_PATTERN.test(code)) return res.status(400).json({ error: 'کد ورود نامعتبر است یا مهلت آن پایان یافته است.' });

    const consumeUrl = env.KG_WP_SSO_CONSUME_URL;
    const expectedIssuer = normalizeIssuer(env.KG_WP_SSO_ISSUER);
    const sharedSecret = env.KG_WP_SSO_SHARED_SECRET;
    if (!consumeUrl || !expectedIssuer || !sharedSecret || sharedSecret.length < 48 || !env.ACCOUNTING_SESSION_SECRET) {
      return res.status(503).json({ error: 'اتصال ورود مرکزی هنوز پیکربندی نشده است.' });
    }
    let parsedConsumeUrl;
    try { parsedConsumeUrl = new URL(consumeUrl); } catch { return res.status(503).json({ error: 'نشانی سرویس ورود مرکزی معتبر نیست.' }); }
    if (parsedConsumeUrl.protocol !== 'https:' || parsedConsumeUrl.username || parsedConsumeUrl.password) {
      return res.status(503).json({ error: 'نشانی سرویس ورود مرکزی باید HTTPS باشد.' });
    }

    let response;
    try {
      response = await fetchImpl(consumeUrl, {
        method: 'POST',
        headers: {
          'Authorization': 'Bearer ' + sharedSecret,
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ code }),
        signal: AbortSignal.timeout(8000),
      });
    } catch {
      return res.status(502).json({ error: 'ارتباط امن با سرویس هویت کارگزار برقرار نشد.' });
    }
    if (!response.ok) {
      return res.status(response.status === 401 || response.status === 403 ? 401 : 502)
        .json({ error: 'کد ورود معتبر نیست، منقضی شده یا قبلاً استفاده شده است.' });
    }

    let identity;
    try { identity = await response.json(); } catch {
      return res.status(502).json({ error: 'پاسخ سرویس هویت قابل پردازش نیست.' });
    }
    const issuer = normalizeIssuer(identity?.iss);
    const userId = typeof identity?.sub === 'string' ? identity.sub : String(identity?.sub ?? '');
    const mobile = typeof identity?.mobile === 'string' ? identity.mobile : '';
    const authTime = Number(identity?.auth_time);
    const now = Math.floor(Date.now() / 1000);
    if (
      !issuer || issuer !== expectedIssuer ||
      !/^[1-9][0-9]{0,18}$/.test(userId) ||
      !MOBILE_PATTERN.test(mobile) ||
      !Number.isInteger(authTime) || Math.abs(now - authTime) > 120
    ) {
      return res.status(502).json({ error: 'اطلاعات هویت دریافتی با تنظیمات امن سامانه مطابقت ندارد.' });
    }

    try {
      const token = signFn({
        sub: 'wp:' + userId,
        wpUserId: userId,
        mobile,
        role: 'customer',
        authProvider: 'wordpress-faraz-otp',
        iss: 'kargozar-accounting',
        aud: 'kargozar-accounting-web',
        iat: now,
        exp: now + 60 * 60 * 8,
      });
      setCookie(res, token, 60 * 60 * 8);
      return res.status(200).json({ ok: true, user: { id: 'wp:' + userId, mobile, role: 'customer' }, expiresIn: 28800 });
    } catch {
      return res.status(503).json({ error: 'صدور نشست حسابداری انجام نشد.' });
    }
  };
}

module.exports = createHandler();
module.exports.createHandler = createHandler;
module.exports.normalizeIssuer = normalizeIssuer;
