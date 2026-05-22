-- ─────────────────────────────────────────────────
--  Sarthak Mulye Portfolio — Database Setup
--  Run this in phpMyAdmin > SQL tab
-- ─────────────────────────────────────────────────

-- 1. Create the database
CREATE DATABASE IF NOT EXISTS sarthak_portfolio
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 2. Use it
USE sarthak_portfolio;

-- 3. Create the enquiries table
CREATE TABLE IF NOT EXISTS enquiries (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(120)  NOT NULL,
    email       VARCHAR(180)  NOT NULL,
    phone       VARCHAR(30)   DEFAULT NULL,
    subject     VARCHAR(80)   DEFAULT NULL,
    message     TEXT          NOT NULL,
    is_read     TINYINT(1)    NOT NULL DEFAULT 0,
    created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────
--  Done! You should now see the sarthak_portfolio
--  database with the enquiries table in phpMyAdmin.
-- ─────────────────────────────────────────────────
