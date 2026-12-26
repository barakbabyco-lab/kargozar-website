const { Pool, neonConfig } = require('@neondatabase/serverless');
if (typeof WebSocket !== 'undefined') neonConfig.webSocketConstructor = WebSocket;
(async () => {
  if (!process.env.DATABASE_URL) throw new Error('DATABASE_URL is missing');
  const pool = new Pool({ connectionString: process.env.DATABASE_URL, max: 1 });
  try { const r = await pool.query('SELECT current_database() AS database_name, now() AS server_time'); console.log(JSON.stringify({ connected: true, database: r.rows[0].database_name, serverTime: r.rows[0].server_time })); }
  finally { await pool.end(); }
})().catch(error => { console.error('Database check failed:', error.message); process.exitCode = 1; });
