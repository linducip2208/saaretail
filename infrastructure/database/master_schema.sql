-- SAAS CORE MASTER DATABASE — MySQL 8.4 (schema metadata komersial/control plane)
-- Transaksi operasional POS TIDAK disimpan di sini; masing-masing produk punya DB sendiri.
CREATE DATABASE IF NOT EXISTS saas_core_master CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saas_core_master;

CREATE TABLE IF NOT EXISTS companies (
  id CHAR(36) PRIMARY KEY,
  company_name VARCHAR(190) NOT NULL,
  slug VARCHAR(60) NOT NULL UNIQUE,
  legal_name VARCHAR(190) NULL,
  tax_id VARCHAR(60) NULL,
  billing_email VARCHAR(190) NULL,
  timezone VARCHAR(60) NOT NULL DEFAULT 'Asia/Jakarta',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS company_users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NOT NULL,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(40) NOT NULL DEFAULT 'owner',
  email_verified_at TIMESTAMP NULL,
  mfa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY company_user_email_unique (company_id, email),
  CONSTRAINT fk_company_users_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(60) NULL,
  version VARCHAR(40) NOT NULL DEFAULT '1.0.0',
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  api_base_path VARCHAR(120) NULL,
  app_route VARCHAR(120) NULL,
  repository_url VARCHAR(500) NULL,
  description TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(60) NOT NULL,
  name VARCHAR(150) NOT NULL,
  price_monthly BIGINT UNSIGNED NOT NULL DEFAULT 0,
  price_quarterly BIGINT UNSIGNED NOT NULL DEFAULT 0,
  price_yearly BIGINT UNSIGNED NOT NULL DEFAULT 0,
  trial_days INT UNSIGNED NOT NULL DEFAULT 14,
  grace_days INT UNSIGNED NOT NULL DEFAULT 7,
  limits JSON NULL,
  features JSON NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY plan_product_slug_unique (product_id, slug),
  CONSTRAINT fk_plans_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  billing_cycle VARCHAR(20) NOT NULL DEFAULT 'monthly',
  status VARCHAR(20) NOT NULL DEFAULT 'trial',
  trial_ends_at TIMESTAMP NULL,
  current_period_ends_at TIMESTAMP NULL,
  grace_ends_at TIMESTAMP NULL,
  cancelled_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY active_subscription_company_product (company_id, product_id),
  CONSTRAINT fk_subs_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT fk_subs_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_subs_plan FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NOT NULL,
  number VARCHAR(80) NOT NULL UNIQUE,
  currency VARCHAR(3) NOT NULL DEFAULT 'IDR',
  subtotal BIGINT UNSIGNED NOT NULL DEFAULT 0,
  discount_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tax_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  paid_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_orders_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NULL,
  description VARCHAR(190) NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price BIGINT UNSIGNED NOT NULL DEFAULT 0,
  amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(40) NOT NULL DEFAULT 'manual',
  reference VARCHAR(120) NULL,
  amount BIGINT UNSIGNED NOT NULL,
  currency VARCHAR(3) NOT NULL DEFAULT 'IDR',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  idempotency_key VARCHAR(120) NULL,
  verified_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY payment_provider_ref_unique (provider, reference),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tenant_databases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  database_name VARCHAR(64) NOT NULL UNIQUE,
  database_host VARCHAR(120) NOT NULL DEFAULT '127.0.0.1',
  database_port SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
  username_enc VARBINARY(512) NOT NULL,
  password_enc VARBINARY(512) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  health_status VARCHAR(20) NOT NULL DEFAULT 'unknown',
  last_health_check_at TIMESTAMP NULL,
  last_error TEXT NULL,
  provisioned_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY tenant_company_product_unique (company_id, product_id),
  CONSTRAINT fk_tenantdbs_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS provisioning_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  subscription_id BIGINT UNSIGNED NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'queued',
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  last_error TEXT NULL,
  started_at TIMESTAMP NULL,
  finished_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_prov_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS provisioning_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provisioning_job_id BIGINT UNSIGNED NOT NULL,
  step VARCHAR(60) NOT NULL,
  status VARCHAR(20) NOT NULL,
  detail TEXT NULL,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_provlog_job FOREIGN KEY (provisioning_job_id) REFERENCES provisioning_jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id CHAR(36) NULL,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id VARCHAR(80) NULL,
  detail JSON NULL,
  ip VARCHAR(45) NULL,
  correlation_id VARCHAR(80) NULL,
  created_at TIMESTAMP NULL,
  INDEX audit_company_action_idx (company_id, action, created_at)
) ENGINE=InnoDB;
