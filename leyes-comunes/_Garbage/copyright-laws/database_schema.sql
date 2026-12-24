-- Taken out of copyright-laws/database_schema.sql on 2026-12-23: unused. Kept as a reference; nothing loads this file.
-- To bring a block back, return it to that file (tables before the views and indexes that read them).

-- ============================================================================
-- MATERIAL TYPE PROTECTION TABLE
-- ============================================================================
CREATE TABLE material_protections (
  material_id INT PRIMARY KEY AUTO_INCREMENT,
  law_id INT NOT NULL,
  material_type VARCHAR(100) COMMENT 'book, text, compilation, derivative, photograph, etc',
  protection_term VARCHAR(255) COMMENT 'Specific term for this material type',
  exclusive_rights TEXT COMMENT 'What rights are exclusive to this material type',
  exceptions TEXT COMMENT 'Specific exceptions for this material',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (law_id) REFERENCES copyright_laws(law_id) ON DELETE CASCADE,
  INDEX idx_law (law_id),
  INDEX idx_material_type (material_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TREATY MEMBERSHIPS TABLE
-- ============================================================================
CREATE TABLE treaty_memberships (
  membership_id INT PRIMARY KEY AUTO_INCREMENT,
  jurisdiction_id INT NOT NULL,
  treaty_name VARCHAR(255) COMMENT 'Berne Convention, TRIPS, WCT, WPPT, etc',
  treaty_code VARCHAR(50),
  signatory_date DATE,
  ratification_date DATE,
  status VARCHAR(50) COMMENT 'signatory, ratified, member',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (jurisdiction_id) REFERENCES jurisdictions(jurisdiction_id) ON DELETE CASCADE,
  INDEX idx_jurisdiction (jurisdiction_id),
  INDEX idx_treaty (treaty_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- AUTHOR RIGHTS TABLE
-- ============================================================================
CREATE TABLE author_rights (
  right_id INT PRIMARY KEY AUTO_INCREMENT,
  law_id INT NOT NULL,
  right_type VARCHAR(100) COMMENT 'reproduction, distribution, public_performance, adaptation, etc',
  right_holder VARCHAR(100) COMMENT 'author, publisher, performer, etc',
  transferable BOOLEAN COMMENT 'Whether right can be transferred',
  waivable BOOLEAN COMMENT 'Whether right can be waived',
  duration VARCHAR(255) COMMENT 'Duration of the right',
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (law_id) REFERENCES copyright_laws(law_id) ON DELETE CASCADE,
  INDEX idx_law (law_id),
  INDEX idx_type (right_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- View: Material-specific protections
CREATE VIEW v_material_protections_summary AS
SELECT
  mp.material_type,
  j.region,
  COUNT(DISTINCT j.jurisdiction_id) as jurisdiction_count,
  GROUP_CONCAT(DISTINCT j.code ORDER BY j.code SEPARATOR ', ') as jurisdictions,
  MIN(mp.protection_term) as shortest_term,
  MAX(mp.protection_term) as longest_term
FROM material_protections mp
JOIN copyright_laws cl ON mp.law_id = cl.law_id
JOIN jurisdictions j ON cl.jurisdiction_id = j.jurisdiction_id
GROUP BY mp.material_type, j.region
ORDER BY mp.material_type, j.region;

-- View: Treaty memberships overview
CREATE VIEW v_treaty_overview AS
SELECT
  tm.treaty_name,
  COUNT(DISTINCT tm.jurisdiction_id) as member_count,
  GROUP_CONCAT(DISTINCT j.code ORDER BY j.code SEPARATOR ', ') as members,
  MIN(tm.ratification_date) as first_ratification,
  MAX(tm.ratification_date) as latest_ratification
FROM treaty_memberships tm
JOIN jurisdictions j ON tm.jurisdiction_id = j.jurisdiction_id
GROUP BY tm.treaty_name
ORDER BY member_count DESC, tm.treaty_name;

-- Index of material_protections.
CREATE INDEX idx_material_protections_law_type ON material_protections(law_id, material_type);

-- Sample queries that read the empty tables.
-- Find all jurisdictions with book protection over 70 years:
-- SELECT DISTINCT j.code, j.name, cl.law_name, mp.protection_term
-- FROM jurisdictions j
-- JOIN copyright_laws cl ON j.jurisdiction_id = cl.jurisdiction_id
-- JOIN material_protections mp ON cl.law_id = mp.law_id
-- WHERE mp.material_type = 'book' AND mp.protection_term LIKE '%70%'
-- ORDER BY j.name;

-- List Berne Convention signatories:
-- SELECT j.code, j.name, j.region, tm.status, tm.ratification_date
-- FROM jurisdictions j
-- JOIN treaty_memberships tm ON j.jurisdiction_id = tm.jurisdiction_id
-- WHERE tm.treaty_name = 'Berne Convention'
-- ORDER BY j.region, j.name;

-- Column of v_protection_terms, always 0, with its join and the GROUP BY that only it needed.
--   COUNT(DISTINCT mp.material_id) as material_types
--   LEFT JOIN material_protections mp ON cl.law_id = mp.law_id
--   GROUP BY j.jurisdiction_id, cl.law_id

-- Indexes that another index already covered.
-- In jurisdictions: UNIQUE on `code` is already an index.
--   INDEX idx_code (code)
-- In copyright_laws: idx_copyright_laws_jurisdiction_type starts with the same column, and idx_copyright_laws_name is the same index.
--   INDEX idx_jurisdiction (jurisdiction_id)
--   INDEX idx_name (law_name)
