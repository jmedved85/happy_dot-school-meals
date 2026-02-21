-- Date: teachers-attendance
ALTER TABLE `school_class` ADD `category` VARCHAR(16) NOT NULL AFTER `name`;

UPDATE `school_class` SET `category` = 'student';