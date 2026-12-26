const { Pool, neonConfig } = require('@neondatabase/serverless');
if (typeof WebSocket !== 'undefined') neonConfig.webSocketConstructor = WebSocket;
let pool;
function getPool() {
  if (!process.env.DATABASE_URL) throw new Error('DATABASE_URL is not configured');
  if (!pool) pool = new Pool({ connectionString: process.env.DATABASE_URL, max: 5, idleTimeoutMillis: 10000, connectionTimeoutMillis: 10000 });
  return pool;
}
async function getOrganizationId(client) {
  const r = await client.query('SELECT id FROM organizations ORDER BY created_at ASC LIMIT 1');
  if (!r.rows[0]) throw new Error('Accounting organization is not initialized');
  return r.rows[0].id;
}
module.exports = { getPool, getOrganizationId };
