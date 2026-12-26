const { getPool } = require('./_lib/db');
module.exports = async function handler(req, res) {
  if (req.method !== 'GET') return res.status(405).json({ error: 'Method not allowed' });
  try {
    const r = await getPool().query('SELECT now() AS server_time, current_database() AS database_name');
    return res.status(200).json({ ok: true, database: 'connected', serverTime: r.rows[0].server_time });
  } catch (error) {
    return res.status(503).json({ ok: false, database: 'unavailable', reason: error.message.includes('DATABASE_URL') ? 'DATABASE_URL_MISSING' : 'DATABASE_CONNECTION_FAILED' });
  }
};
