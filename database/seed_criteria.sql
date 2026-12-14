-- MABISA 2.0 reference data (non-sensitive)
--
-- Part 2: the criteria structure.
--
-- A small but complete set of governance areas, indicators, minimum
-- requirements and one active criteria version, so that a fresh database is
-- usable right away. It follows the SGLGB structure (areas -> indicators ->
-- minimum requirements -> criteria setup).
SET NAMES utf8mb4;
USE `mabisa2.0`;

INSERT INTO `maintenance_category` (`code`, `short_def`, `description`, `trail`) VALUES
('A', 'Financial Mgmt', 'Financial Management', ''),
('B', 'Service Deliv.', 'Service Delivery', '');

INSERT INTO `maintenance_area` (`keyctr`, `description`, `trail`) VALUES
(1, 'Financial Management', ''),
(2, 'Service Delivery', '');

INSERT INTO `maintenance_area_description` (`keyctr`, `description`, `trail`) VALUES
(1, 'Budgeting and financial reporting', ''),
(2, 'Citizen''s charter and service delivery', '');

INSERT INTO `maintenance_governance` (`keyctr`, `cat_code`, `area_keyctr`, `desc_keyctr`, `trail`) VALUES
(1, 'A', 1, 1, ''),
(2, 'B', 2, 2, '');

INSERT INTO `maintenance_area_indicators` (`keyctr`, `governance_code`, `desc_keyctr`, `area_description`, `indicator_code`, `indicator_description`, `min_requirement`, `trail`) VALUES
(1, 1, 1, 'Budgeting and financial reporting', 'A-1', 'The LGU prepares an annual budget', 1, ''),
(2, 2, 2, 'Citizen''s charter and service delivery', 'B-1', 'The LGU publishes its citizen''s charter', 1, '');

INSERT INTO `maintenance_area_mininumreqs` (`keyctr`, `indicator_keyctr`, `reqs_code`, `relevance_definition`, `description`, `sub_mininumreqs`, `trail`) VALUES
(1, 1, 'A-1-1', 'The budget reflects the needs of the barangay and is approved by the council.', 'The approved annual budget is posted in conspicuous places', 1, ''),
(2, 2, 'B-1-1', 'The charter tells the public which services exist and how to avail of them.', 'The citizen''s charter is published and updated', 1, '');

INSERT INTO `maintenance_area_mininumreqs_sub` (`keyctr`, `mininumreq_keyctr`, `indicator_keyctr`, `reqs_code`, `description`, `trail`) VALUES
(1, 1, 1, 'A-1-1-1', 'The budget is posted in at least three conspicuous places', ''),
(2, 2, 2, 'B-1-1-1', 'The charter is posted online and in the front desk', '');

INSERT INTO `maintenance_document_source` (`keyctr`, `srccode`, `srcdesc`, `trail`) VALUES
(1, 'D-1', 'Official records and documents of the LGU', '');

INSERT INTO `maintenance_criteria_version` (`keyctr`, `short_def`, `description`, `active_yr`, `active_`, `duration`, `is_accepting_response`, `trail`) VALUES
(1, 'SGLGB 2026', 'SGLGB assessment cycle 2026', '2026', 1, '2026', 1, '');

INSERT INTO `maintenance_criteria_setup` (`keyctr`, `version_keyctr`, `indicator_keyctr`, `minreqs_keyctr`, `sub_minimumreqs`, `movdocs_reqs`, `template`, `data_source`, `trail`) VALUES
(1, 1, 1, 1, 0, '[]', '[]', 1, ''),
(2, 1, 2, 2, 0, '[]', '[]', 1, '');
