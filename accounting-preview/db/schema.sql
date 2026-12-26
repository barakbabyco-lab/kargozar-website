-- KarGozar Accounting: PostgreSQL schema v1
-- All monetary amounts are stored as integer Rial/Toman units supplied by the UI.
CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE IF NOT EXISTS organizations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL DEFAULT 'کسب‌وکار من',
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS business_profiles (
  organization_id uuid PRIMARY KEY REFERENCES organizations(id) ON DELETE CASCADE,
  name text NOT NULL DEFAULT '',
  manager text NOT NULL DEFAULT '',
  phone text NOT NULL DEFAULT '',
  mobile text NOT NULL DEFAULT '',
  national_id text NOT NULL DEFAULT '',
  registration_no text NOT NULL DEFAULT '',
  postal_code text NOT NULL DEFAULT '',
  address text NOT NULL DEFAULT '',
  logo_url text NOT NULL DEFAULT '',
  updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS parties (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  code text NOT NULL,
  party_type text NOT NULL DEFAULT 'حقیقی',
  name text NOT NULL,
  national_id text NOT NULL DEFAULT '',
  mobile text NOT NULL DEFAULT '',
  phone text NOT NULL DEFAULT '',
  economic_code text NOT NULL DEFAULT '',
  postal_code text NOT NULL DEFAULT '',
  address text NOT NULL DEFAULT '',
  opening_balance numeric(20,2) NOT NULL DEFAULT 0,
  notes text NOT NULL DEFAULT '',
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, code)
);
CREATE INDEX IF NOT EXISTS parties_name_idx ON parties (organization_id, name);
CREATE INDEX IF NOT EXISTS parties_mobile_idx ON parties (organization_id, mobile);

CREATE TABLE IF NOT EXISTS products (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  code text NOT NULL,
  barcode text,
  name text NOT NULL,
  category text NOT NULL DEFAULT '',
  unit text NOT NULL DEFAULT 'عدد',
  purchase_price numeric(20,2) NOT NULL DEFAULT 0 CHECK (purchase_price >= 0),
  sale_price numeric(20,2) NOT NULL DEFAULT 0 CHECK (sale_price >= 0),
  minimum_stock numeric(20,3) NOT NULL DEFAULT 0 CHECK (minimum_stock >= 0),
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, code)
);
CREATE UNIQUE INDEX IF NOT EXISTS products_barcode_unique ON products (organization_id, barcode) WHERE barcode IS NOT NULL AND barcode <> '';
CREATE INDEX IF NOT EXISTS products_name_idx ON products (organization_id, name);

CREATE TABLE IF NOT EXISTS warehouses (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  code text NOT NULL,
  name text NOT NULL,
  is_default boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, code)
);

CREATE TABLE IF NOT EXISTS cash_accounts (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  code text NOT NULL,
  name text NOT NULL,
  account_type text NOT NULL CHECK (account_type IN ('بانکی','صندوق نقدی','تنخواه')),
  bank_name text NOT NULL DEFAULT '',
  account_number text NOT NULL DEFAULT '',
  opening_balance numeric(20,2) NOT NULL DEFAULT 0,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, code)
);

CREATE TABLE IF NOT EXISTS ledger_accounts (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  code text NOT NULL,
  name text NOT NULL,
  account_class text NOT NULL CHECK (account_class IN ('asset','liability','equity','revenue','expense')),
  parent_id uuid REFERENCES ledger_accounts(id),
  is_system boolean NOT NULL DEFAULT false,
  is_active boolean NOT NULL DEFAULT true,
  UNIQUE (organization_id, code)
);

CREATE TABLE IF NOT EXISTS documents (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  document_type text NOT NULL CHECK (document_type IN ('purchase','sales','receipt','payment','expense','income','inventory','purchase_return','sales_return','quotation','order','cheque')),
  document_number text NOT NULL,
  document_date date NOT NULL DEFAULT CURRENT_DATE,
  party_id uuid REFERENCES parties(id),
  warehouse_id uuid REFERENCES warehouses(id),
  cash_account_id uuid REFERENCES cash_accounts(id),
  status text NOT NULL DEFAULT 'posted' CHECK (status IN ('draft','posted','void')),
  subtotal numeric(20,2) NOT NULL DEFAULT 0,
  discount numeric(20,2) NOT NULL DEFAULT 0,
  tax numeric(20,2) NOT NULL DEFAULT 0,
  total numeric(20,2) NOT NULL DEFAULT 0,
  payment_method text NOT NULL DEFAULT '',
  tracking_number text NOT NULL DEFAULT '',
  notes text NOT NULL DEFAULT '',
  source_payload jsonb NOT NULL DEFAULT '{}'::jsonb,
  created_at timestamptz NOT NULL DEFAULT now(),
  created_by text NOT NULL DEFAULT 'owner',
  UNIQUE (organization_id, document_type, document_number),
  CHECK (subtotal >= 0 AND discount >= 0 AND tax >= 0 AND total >= 0)
);
CREATE INDEX IF NOT EXISTS documents_date_idx ON documents (organization_id, document_date DESC);
CREATE INDEX IF NOT EXISTS documents_party_idx ON documents (organization_id, party_id, document_date DESC);

CREATE TABLE IF NOT EXISTS document_items (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  document_id uuid NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
  product_id uuid REFERENCES products(id),
  line_no integer NOT NULL,
  product_code_snapshot text NOT NULL DEFAULT '',
  barcode_snapshot text NOT NULL DEFAULT '',
  product_name_snapshot text NOT NULL,
  unit_snapshot text NOT NULL DEFAULT 'عدد',
  quantity numeric(20,3) NOT NULL CHECK (quantity > 0),
  unit_price numeric(20,2) NOT NULL CHECK (unit_price >= 0),
  line_total numeric(20,2) NOT NULL CHECK (line_total >= 0),
  UNIQUE (document_id, line_no)
);

CREATE TABLE IF NOT EXISTS journal_entries (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  document_id uuid REFERENCES documents(id),
  entry_number text NOT NULL,
  entry_date date NOT NULL DEFAULT CURRENT_DATE,
  description text NOT NULL DEFAULT '',
  status text NOT NULL DEFAULT 'posted' CHECK (status IN ('draft','posted','void')),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, entry_number)
);
CREATE TABLE IF NOT EXISTS journal_lines (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  journal_entry_id uuid NOT NULL REFERENCES journal_entries(id) ON DELETE CASCADE,
  line_no integer NOT NULL,
  ledger_account_id uuid REFERENCES ledger_accounts(id),
  account_code_snapshot text NOT NULL DEFAULT '',
  account_name_snapshot text NOT NULL,
  party_id uuid REFERENCES parties(id),
  debit numeric(20,2) NOT NULL DEFAULT 0 CHECK (debit >= 0),
  credit numeric(20,2) NOT NULL DEFAULT 0 CHECK (credit >= 0),
  description text NOT NULL DEFAULT '',
  UNIQUE (journal_entry_id, line_no),
  CHECK (NOT (debit > 0 AND credit > 0))
);

CREATE TABLE IF NOT EXISTS stock_movements (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  document_id uuid REFERENCES documents(id),
  product_id uuid NOT NULL REFERENCES products(id),
  warehouse_id uuid REFERENCES warehouses(id),
  quantity_delta numeric(20,3) NOT NULL CHECK (quantity_delta <> 0),
  unit_cost numeric(20,2) NOT NULL DEFAULT 0,
  movement_type text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS stock_product_idx ON stock_movements (organization_id, product_id, created_at DESC);

CREATE TABLE IF NOT EXISTS number_sequences (
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  sequence_key text NOT NULL,
  next_value bigint NOT NULL DEFAULT 1,
  PRIMARY KEY (organization_id, sequence_key)
);

CREATE TABLE IF NOT EXISTS accounting_state (
  organization_id uuid PRIMARY KEY REFERENCES organizations(id) ON DELETE CASCADE,
  version bigint NOT NULL DEFAULT 0,
  payload jsonb NOT NULL DEFAULT '{}'::jsonb,
  updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS audit_log (
  id bigserial PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id) ON DELETE CASCADE,
  actor text NOT NULL DEFAULT 'owner',
  action text NOT NULL,
  entity_type text NOT NULL,
  entity_id text NOT NULL DEFAULT '',
  metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
  created_at timestamptz NOT NULL DEFAULT now()
);

INSERT INTO organizations (name)
SELECT 'کسب‌وکار کارگزار'
WHERE NOT EXISTS (SELECT 1 FROM organizations);

INSERT INTO business_profiles (organization_id)
SELECT id FROM organizations
ON CONFLICT (organization_id) DO NOTHING;

INSERT INTO warehouses (organization_id, code, name, is_default)
SELECT id, 'WH-00001', 'انبار اصلی', true
FROM organizations o
WHERE NOT EXISTS (SELECT 1 FROM warehouses w WHERE w.organization_id = o.id);

INSERT INTO ledger_accounts (organization_id, code, name, account_class, is_system)
SELECT o.id, a.code, a.name, a.account_class, true
FROM organizations o
CROSS JOIN (VALUES
 ('1000','وجوه نقد و بانک','asset'),
 ('1100','موجودی کالا','asset'),
 ('1200','حساب‌های دریافتنی','asset'),
 ('2000','حساب‌های پرداختنی','liability'),
 ('3000','سرمایه','equity'),
 ('4000','فروش','revenue'),
 ('5000','بهای تمام‌شده کالای فروش‌رفته','expense'),
 ('5100','هزینه‌های عملیاتی','expense'),
 ('4100','سایر درآمدها','revenue'),
 ('1300','تعدیلات موجودی','asset')
) AS a(code,name,account_class)
ON CONFLICT (organization_id, code) DO NOTHING;
