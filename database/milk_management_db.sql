-- Milk Collection Management System Database (PostgreSQL / Supabase)
-- Import this file into PostgreSQL (Supabase SQL Editor works).

BEGIN;

-- Clean up existing objects (for re-import in development)
DROP TABLE IF EXISTS activity_logs CASCADE;
DROP TABLE IF EXISTS milk_quality CASCADE;
DROP TABLE IF EXISTS payments CASCADE;
DROP TABLE IF EXISTS milk_collections CASCADE;
DROP TABLE IF EXISTS farmers CASCADE;
DROP TABLE IF EXISTS system_settings CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TYPE IF EXISTS user_role_enum CASCADE;
DROP TYPE IF EXISTS user_status_enum CASCADE;
DROP TYPE IF EXISTS gender_enum CASCADE;
DROP TYPE IF EXISTS farmer_status_enum CASCADE;
DROP TYPE IF EXISTS quality_status_enum CASCADE;
DROP TYPE IF EXISTS payment_method_enum CASCADE;
DROP TYPE IF EXISTS payment_status_enum CASCADE;

-- Enums
CREATE TYPE user_role_enum AS ENUM ('admin','collector','accountant');
CREATE TYPE user_status_enum AS ENUM ('active','inactive');
CREATE TYPE gender_enum AS ENUM ('Male','Female','Other');
CREATE TYPE farmer_status_enum AS ENUM ('active','inactive');
CREATE TYPE quality_status_enum AS ENUM ('accepted','rejected','pending');
CREATE TYPE payment_method_enum AS ENUM ('Cash','M-Pesa','Bank Transfer');
CREATE TYPE payment_status_enum AS ENUM ('paid','partial','pending');

-- Auto-update updated_at
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = CURRENT_TIMESTAMP;
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- -----------------------------------------------------
-- Table: users
-- -----------------------------------------------------
CREATE TABLE users (
  id BIGSERIAL PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role user_role_enum NOT NULL DEFAULT 'collector',
  phone VARCHAR(30) DEFAULT NULL,
  status user_status_enum NOT NULL DEFAULT 'active',
  last_login TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_status ON users(status);
CREATE TRIGGER trg_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: farmers
-- -----------------------------------------------------
CREATE TABLE farmers (
  id BIGSERIAL PRIMARY KEY,
  farmer_code VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  national_id VARCHAR(30) DEFAULT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  gender gender_enum DEFAULT 'Male',
  location VARCHAR(100) DEFAULT NULL,
  village VARCHAR(100) DEFAULT NULL,
  date_registered DATE NOT NULL,
  status farmer_status_enum NOT NULL DEFAULT 'active',
  created_by BIGINT DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_farmers_name ON farmers(full_name);
CREATE INDEX idx_farmers_status ON farmers(status);
CREATE INDEX idx_farmers_village ON farmers(village);
CREATE TRIGGER trg_farmers_updated_at BEFORE UPDATE ON farmers FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: milk_collections
-- -----------------------------------------------------
CREATE TABLE milk_collections (
  id BIGSERIAL PRIMARY KEY,
  farmer_id BIGINT NOT NULL REFERENCES farmers(id) ON DELETE RESTRICT,
  collection_date DATE NOT NULL,
  collection_time TIME NOT NULL,
  quantity_litres DECIMAL(10,2) NOT NULL,
  price_per_litre DECIMAL(10,2) NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  quality_status quality_status_enum NOT NULL DEFAULT 'accepted',
  remarks VARCHAR(255) DEFAULT NULL,
  recorded_by BIGINT DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_collections_farmer ON milk_collections(farmer_id);
CREATE INDEX idx_collections_date ON milk_collections(collection_date);
CREATE INDEX idx_collections_quality ON milk_collections(quality_status);
CREATE INDEX idx_collections_recorded_by ON milk_collections(recorded_by);
CREATE TRIGGER trg_collections_updated_at BEFORE UPDATE ON milk_collections FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: milk_quality
-- -----------------------------------------------------
CREATE TABLE milk_quality (
  id BIGSERIAL PRIMARY KEY,
  collection_id BIGINT NOT NULL REFERENCES milk_collections(id) ON DELETE CASCADE,
  farmer_id BIGINT NOT NULL REFERENCES farmers(id) ON DELETE RESTRICT,
  status quality_status_enum NOT NULL DEFAULT 'pending',
  remarks VARCHAR(255) DEFAULT NULL,
  rejection_reason VARCHAR(255) DEFAULT NULL,
  inspection_date DATE NOT NULL,
  inspected_by BIGINT DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_quality_collection ON milk_quality(collection_id);
CREATE INDEX idx_quality_farmer ON milk_quality(farmer_id);
CREATE INDEX idx_quality_status ON milk_quality(status);
CREATE INDEX idx_quality_date ON milk_quality(inspection_date);
CREATE TRIGGER trg_quality_updated_at BEFORE UPDATE ON milk_quality FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: payments
-- -----------------------------------------------------
CREATE TABLE payments (
  id BIGSERIAL PRIMARY KEY,
  farmer_id BIGINT NOT NULL REFERENCES farmers(id) ON DELETE RESTRICT,
  total_milk_litres DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  amount_payable DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  outstanding_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_date DATE NOT NULL,
  payment_method payment_method_enum NOT NULL DEFAULT 'Cash',
  transaction_reference VARCHAR(100) DEFAULT NULL,
  payment_status payment_status_enum NOT NULL DEFAULT 'pending',
  notes VARCHAR(255) DEFAULT NULL,
  recorded_by BIGINT DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_payments_farmer ON payments(farmer_id);
CREATE INDEX idx_payments_date ON payments(payment_date);
CREATE INDEX idx_payments_status ON payments(payment_status);
CREATE INDEX idx_payments_method ON payments(payment_method);
CREATE TRIGGER trg_payments_updated_at BEFORE UPDATE ON payments FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: system_settings
-- -----------------------------------------------------
CREATE TABLE system_settings (
  id BIGSERIAL PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TRIGGER trg_settings_updated_at BEFORE UPDATE ON system_settings FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------
-- Table: activity_logs
-- -----------------------------------------------------
CREATE TABLE activity_logs (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
  action VARCHAR(100) NOT NULL,
  module VARCHAR(50) NOT NULL,
  details TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_logs_user ON activity_logs(user_id);
CREATE INDEX idx_logs_module ON activity_logs(module);
CREATE INDEX idx_logs_created ON activity_logs(created_at);

-- -----------------------------------------------------
-- Default administrator account
-- Username: admin
-- Password: Admin@123
-- -----------------------------------------------------
INSERT INTO users (username, email, password_hash, full_name, role, phone, status) VALUES
('admin', 'admin@milkcoop.local', '$2y$10$.dsmqeB2C1vPZKjZcTfNFOQAhzma01x1S9s94UCjrWoVe63UZyGTW', 'System Administrator', 'admin', '0700000000', 'active');

-- -----------------------------------------------------
-- Default system settings
-- -----------------------------------------------------
INSERT INTO system_settings (setting_key, setting_value) VALUES
('cooperative_name', 'Green Valley Dairy Cooperative'),
('cooperative_logo', ''),
('contact_email', 'info@greenvalleydairy.co.ke'),
('contact_phone', '+254 700 000 000'),
('contact_address', 'P.O. Box 123, Dairy Town, Kenya'),
('default_milk_price', '55.00'),
('currency', 'KES'),
('payment_terms', 'Payments are calculated based on accepted milk deliveries only.'),
('system_name', 'Milk Collection Management System'),
('google_sheets_webhook_url', '')
ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = CURRENT_TIMESTAMP;

COMMIT;
