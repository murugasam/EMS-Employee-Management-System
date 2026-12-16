-- Required once for databases created from the older EMS schema.
-- Back up the database before applying this migration.
ALTER TABLE `tblemployee` MODIFY `password` VARCHAR(255) NOT NULL;
ALTER TABLE `tblemployee` MODIFY `phone` VARCHAR(30) NOT NULL;
ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL;
