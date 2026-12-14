-- 006 - clearer names for the permission tables
--
--   user_roles          -> user_global_permissions
--   user_roles_barangay -> user_barangay_permissions
--
-- The column "user_roles_barangay_id" is dropped: the barangay permissions
-- are looked up with the user id directly, the column was never used.
--
-- Apply to an existing deployment with:
--   mysql -u<user> -p mabisa2.0 < database/migrations/006_rename_permission_tables.sql

RENAME TABLE `user_roles` TO `user_global_permissions`;
RENAME TABLE `user_roles_barangay` TO `user_barangay_permissions`;

ALTER TABLE `user_global_permissions`
  DROP COLUMN IF EXISTS `user_roles_barangay_id`,
  DROP INDEX IF EXISTS `user_roles_barangay_id`;
