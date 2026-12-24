-- Copyright Laws Database Schema
-- Version: 1.0
-- Description: Normalized schema for storing copyright and IP legislation data

-- Create database
CREATE DATABASE IF NOT EXISTS copyright_laws_db;
USE copyright_laws_db;

-- ============================================================================
-- JURISDICTIONS TABLE
-- ============================================================================
CREATE TABLE jurisdictions (
  jurisdiction_id INT PRIMARY KEY AUTO_INCREMENT,
  code VARCHAR(2) UNIQUE NOT NULL COMMENT 'ISO 3166-1 alpha-2 code',
  name VARCHAR(255) NOT NULL,
  tld VARCHAR(2) COMMENT 'Country TLD',
  region VARCHAR(50) NOT NULL COMMENT 'Geographic region',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_region (region)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- COPYRIGHT LAWS TABLE
-- ============================================================================
CREATE TABLE copyright_laws (
  law_id INT PRIMARY KEY AUTO_INCREMENT,
  jurisdiction_id INT NOT NULL,
  law_name VARCHAR(512) NOT NULL,
  protection_type VARCHAR(100) COMMENT 'Copyright, Related rights, Database rights, etc',
  term_of_protection TEXT COMMENT 'Duration (e.g., "author\'s life + 70 years")',
  author_rights TEXT COMMENT 'Economic & moral rights included',
  moral_rights TEXT COMMENT 'Specific moral rights protection',
  orphan_works TEXT COMMENT 'How orphan works are handled',
  digital_protection TEXT COMMENT 'DMCA/DRM protection level',
  fair_use_exceptions TEXT COMMENT 'Permitted exceptions/fair dealing',
  registration_required VARCHAR(255) COMMENT 'yes/no if registration is mandatory',
  enforcement_body VARCHAR(255),
  treaties_signatory VARCHAR(255) COMMENT 'Confirmed treaty memberships (Berne, TRIPS, WCT, WPPT)',
  treaties_not_party VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Treaties confirmed NOT joined; a treaty in neither list is unconfirmed',
  linked_resources VARCHAR(512) COMMENT 'Official documentation links',
  notes TEXT COMMENT 'Caveats about the data (disputed terms, pending amendments)',
  pending_change TEXT COMMENT 'A known upcoming change (bill, amendment, entry into force)',
  pending_date DATE NULL COMMENT 'When the pending change is expected, if known',
  data_status VARCHAR(20) NOT NULL DEFAULT 'curated' COMMENT 'verified | researched | curated',
  confidence VARCHAR(10) NOT NULL DEFAULT '' COMMENT 'high | medium | low (researched rows)',
  last_checked DATE NULL COMMENT 'When the row was last checked',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (jurisdiction_id) REFERENCES jurisdictions(jurisdiction_id) ON DELETE CASCADE,
  INDEX idx_protection_type (protection_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- FIELD SOURCES TABLE (field_sources.csv)
-- Where each value comes from and how sure it is: one source per law and field.
-- ============================================================================
CREATE TABLE field_sources (
  source_id INT PRIMARY KEY AUTO_INCREMENT,
  law_id INT NOT NULL,
  field VARCHAR(50) NOT NULL COMMENT 'Column of the law table the source backs',
  url TEXT NOT NULL,
  confidence VARCHAR(10) NOT NULL DEFAULT '' COMMENT 'high | medium | low',
  checked DATE NULL COMMENT 'When the source was last looked at',
  FOREIGN KEY (law_id) REFERENCES copyright_laws(law_id) ON DELETE CASCADE,
  UNIQUE KEY uq_law_field (law_id, field)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- LAW CHANGES TABLE (changes.csv)
-- What changed in each row and when. No foreign key: an entry outlives a law that was removed or renamed.
-- ============================================================================
CREATE TABLE law_changes (
  change_id INT PRIMARY KEY AUTO_INCREMENT,
  changed_on DATE NOT NULL,
  jurisdiction_code VARCHAR(2) NOT NULL,
  law_name VARCHAR(512) NOT NULL,
  field VARCHAR(50) NOT NULL COMMENT 'A column of the law table, or "row" for a law added or removed',
  old_value TEXT,
  new_value TEXT,
  INDEX idx_changed_on (changed_on),
  INDEX idx_jurisdiction_code (jurisdiction_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- VALUE TRANSLATIONS TABLE (value_translations.csv)
-- Machine translations of the descriptive values, keyed by the exact English text.
-- ============================================================================
CREATE TABLE value_translations (
  translation_id INT PRIMARY KEY AUTO_INCREMENT,
  lang CHAR(3) NOT NULL COMMENT 'spa | fra | deu | por',
  source_text TEXT NOT NULL,
  translated_text TEXT NOT NULL,
  INDEX idx_lang (lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- COMPARATIVE VIEWS
-- ============================================================================

-- View: All jurisdictions with copyright laws
CREATE VIEW v_jurisdictions_with_laws AS
SELECT
  j.jurisdiction_id,
  j.code,
  j.name,
  j.region,
  COUNT(cl.law_id) as law_count,
  GROUP_CONCAT(cl.law_name SEPARATOR ', ') as laws
FROM jurisdictions j
LEFT JOIN copyright_laws cl ON j.jurisdiction_id = cl.jurisdiction_id
GROUP BY j.jurisdiction_id
ORDER BY j.name;

-- View: Copyright protection terms by jurisdiction
CREATE VIEW v_protection_terms AS
SELECT
  j.code,
  j.name,
  j.region,
  cl.law_name,
  cl.term_of_protection,
  cl.protection_type
FROM jurisdictions j
JOIN copyright_laws cl ON j.jurisdiction_id = cl.jurisdiction_id
ORDER BY j.region, j.name;

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================
CREATE INDEX idx_copyright_laws_jurisdiction_type ON copyright_laws(jurisdiction_id, protection_type);
CREATE INDEX idx_copyright_laws_name ON copyright_laws(law_name);

-- ============================================================================
-- SAMPLE QUERIES
-- ============================================================================

-- Compare copyright terms across regions (years after the author's death; a term not given that way is left out of the average):
-- SELECT
--   j.region,
--   COUNT(DISTINCT j.jurisdiction_id) as jurisdictions,
--   GROUP_CONCAT(DISTINCT j.code) as codes,
--   AVG(CASE WHEN cl.term_of_protection LIKE '%life + %'
--     THEN CAST(SUBSTRING_INDEX(SUBSTRING(cl.term_of_protection, LOCATE('life + ', cl.term_of_protection) + 7), ' ', 1) AS UNSIGNED)
--   END) as avg_years
-- FROM jurisdictions j
-- JOIN copyright_laws cl ON j.jurisdiction_id = cl.jurisdiction_id
-- GROUP BY j.region;

