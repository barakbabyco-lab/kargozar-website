const fs = require('node:fs');
const path = require('node:path');
const { Pool, neonConfig } = require('@neondatabase/serverless');
if (typeof WebSocket !== 'undefined') neonConfig.webSocketConstructor = WebSocket;
async function main() {
  if (!process.env.DATABASE_URL) throw new Error('DATABASE_URL is missing');
  const pool = new Pool({ connectionString: process.env.DATABASE_URL, max: 1 });
  const client = await pool.connect();
  try {
    const schema = fs.readFileSync(path.join(__dirname, '..', 'db', 'schema.sql'), 'utf8');
    await client.query(schema);
    await client.query("INSERT INTO accounting_state (organization_id, version, payload) SELECT id, 0, jsonb_build_object('people','[]'::jsonb,'goods','[]'::jsonb,'docs','[]'::jsonb,'journal','[]'::jsonb,'stock','{}'::jsonb,'counters','{}'::jsonb,'cashAccounts','[]'::jsonb,'business','{}'::jsonb) FROM organizations ON CONFLICT (organization_id) DO NOTHING");
    const check = await client.query('SELECT count(*)::int AS organizations FROM organizations');
    console.log(JSON.stringify({ migration: 'success', organizations: check.rows[0].organizations }));
  } finally { client.release(); await pool.end(); }
}
main().catch(error => { console.error('Migration failed:', error.message); process.exitCode = 1; });
