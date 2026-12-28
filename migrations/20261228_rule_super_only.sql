-- Align the rule flag with Pair's ACL model while preserving all existing privileges.
ALTER TABLE `rules` RENAME COLUMN `admin_only` TO `super_only`;
