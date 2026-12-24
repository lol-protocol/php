-- Taken out of privacy-laws/database_schema.sql on 2026-12-23: unused. Kept as a reference; nothing loads this file.
-- To bring a block back, return it to that file (tables before the views and indexes that read them).

-- ============================================================================
-- LAW REQUIREMENTS TABLE
-- ============================================================================
CREATE TABLE law_requirements (
  requirement_id INT PRIMARY KEY AUTO_INCREMENT,
  law_id INT NOT NULL,
  requirement_type VARCHAR(100) COMMENT 'e.g., "consent", "transparency", "data_subject_rights"',
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (law_id) REFERENCES privacy_laws(law_id) ON DELETE CASCADE,
  INDEX idx_law (law_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- EXEMPTIONS TABLE
-- ============================================================================
CREATE TABLE exemptions (
  exemption_id INT PRIMARY KEY AUTO_INCREMENT,
  law_id INT NOT NULL,
  exemption_type VARCHAR(100) COMMENT 'e.g., "legal_obligation", "public_interest", "employee_records"',
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (law_id) REFERENCES privacy_laws(law_id) ON DELETE CASCADE,
  INDEX idx_law (law_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TREATIES & MEMBERSHIPS TABLE
-- ============================================================================
CREATE TABLE treaties (
  treaty_id INT PRIMARY KEY AUTO_INCREMENT,
  country_id INT NOT NULL,
  treaty_name VARCHAR(255) COMMENT 'e.g., "GDPR", "CCPA", "APEC Privacy Framework"',
  treaty_code VARCHAR(50),
  signatory_date DATE,
  ratification_date DATE,
  status VARCHAR(50) COMMENT 'signatory, ratified, compliant',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (country_id) REFERENCES countries(country_id) ON DELETE CASCADE,
  INDEX idx_country (country_id),
  INDEX idx_treaty (treaty_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexes that another index already covered.
-- In countries: UNIQUE on `code` is already an index.
--   INDEX idx_code (code)
-- In privacy_laws: idx_privacy_laws_country_date starts with the same column, and idx_privacy_laws_name is the same index.
--   INDEX idx_country (country_id)
--   INDEX idx_name (law_name)
