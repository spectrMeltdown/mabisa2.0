-- 004 - store the profile picture path relative to the repository root
--
-- The path used to be relative to the directory of the API script
-- ("../uploads/profile_1.png"), which broke the image on every page that is
-- not in the same directory. It is now "app/uploads/profile_1.png".
--
-- Apply to an existing deployment with:
--   mysql -u<user> -p mabisa2.0 < database/migrations/004_fix_profile_pic_paths.sql

UPDATE `users`
SET `profile_pic` = CONCAT('app/uploads/', SUBSTRING_INDEX(`profile_pic`, '/', -1))
WHERE `profile_pic` LIKE '../uploads/%';
