# Accounting database

The PostgreSQL schema is in `schema.sql`. It creates an organization-scoped accounting model for parties, products, warehouses, cash accounts, ledger accounts, documents, document lines, double-entry journal entries, stock movements, number sequences, an audit log, and a versioned compatibility state payload.

## Required Vercel environment variables

- `DATABASE_URL`: Neon pooled PostgreSQL connection string.
- `ACCOUNTING_ADMIN_PASSWORD`: owner login password (store as a sensitive Vercel environment variable).
- `ACCOUNTING_SESSION_SECRET`: random high-entropy signing secret (sensitive Vercel environment variable).

## Run the migration

From this directory, after linking the Vercel project and pulling the environment variables:

```bash
npm install
npm run db:migrate
```

The migration is idempotent. It does not delete existing records.
