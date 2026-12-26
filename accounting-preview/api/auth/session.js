const { requireSession } = require('../_lib/auth');
module.exports = function handler(req, res) {
  if (req.method !== 'GET') return res.status(405).json({ error: 'Method not allowed' });
  const session = requireSession(req, res);
  if (!session) return;
  return res.status(200).json({ authenticated: true, user: { id: session.sub, role: session.role }, expiresAt: session.exp });
};
