const assert = require('node:assert/strict');
const { createHandler, normalizeIssuer } = require('../api/auth/wordpress-exchange');

function response() {
  return {
    statusCode: 200,
    headers: {},
    status(code) { this.statusCode = code; return this; },
    json(body) { this.body = body; return this; },
    setHeader(name, value) { this.headers[name] = value; },
  };
}

async function invoke(overrides = {}, body = { code: 'A'.repeat(43) }) {
  const res = response();
  let called = false;
  const handler = createHandler({
    env: {
      KG_WP_SSO_CONSUME_URL: 'https://kargozarr.ir/wp-json/kg-sso/v1/consume',
      KG_WP_SSO_ISSUER: 'https://kargozarr.ir/',
      KG_WP_SSO_SHARED_SECRET: 's'.repeat(64),
      ACCOUNTING_SESSION_SECRET: 'a'.repeat(64),
      ...overrides.env,
    },
    fetchImpl: async (url, options) => {
      called = true;
      assert.equal(url, 'https://kargozarr.ir/wp-json/kg-sso/v1/consume');
      assert.equal(options.method, 'POST');
      assert.equal(options.headers.Authorization, 'Bearer ' + 's'.repeat(64));
      assert.equal(JSON.parse(options.body).code, body.code);
      return overrides.fetchResponse || {
        ok: true,
        status: 200,
        json: async () => ({ iss: 'https://kargozarr.ir/', sub: '42', mobile: '09123456789', auth_time: Math.floor(Date.now()/1000) }),
      };
    },
    signFn: payload => { assert.equal(payload.sub, 'wp:42'); assert.equal(payload.mobile, '09123456789'); return 'signed-session'; },
    setCookie: (res, token, age) => res.setHeader('Set-Cookie', token + '; Max-Age=' + age),
  });
  const req = { method: 'POST', body };
  await handler(req, res);
  return { res, called };
}

(async () => {
  assert.equal(normalizeIssuer('https://kargozarr.ir/path'), 'https://kargozarr.ir');
  assert.equal(normalizeIssuer('http://kargozarr.ir'), '');
  let out = await invoke({}, { code: 'bad' });
  assert.equal(out.res.statusCode, 400);
  assert.equal(out.called, false);

  out = await invoke({ env: { KG_WP_SSO_SHARED_SECRET: '' } });
  assert.equal(out.res.statusCode, 503);
  assert.equal(out.called, false);

  out = await invoke();
  assert.equal(out.res.statusCode, 200);
  assert.equal(out.res.body.ok, true);
  assert.equal(out.res.headers['Set-Cookie'], 'signed-session; Max-Age=28800');

  out = await invoke({ fetchResponse: { ok: false, status: 401 } });
  assert.equal(out.res.statusCode, 401);

  out = await invoke({ fetchResponse: { ok: true, status: 200, json: async () => ({
    iss: 'https://evil.example/', sub: '42', mobile: '09123456789', auth_time: Math.floor(Date.now()/1000)
  }) } });
  assert.equal(out.res.statusCode, 502);

  console.log('SSO exchange tests passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
