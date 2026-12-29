-- LMS: local databases and accounts for XAMPP, MariaDB 10.11.20
--
-- For a development computer only. Never run this on the production server.
--
-- DO NOT TYPE A PASSWORD INTO THIS FILE. Git tracks it and the repository is public.
-- Copy the text into the SQL tab of phpMyAdmin and replace the two placeholders there:
--   REPLACE_WITH_LMS_DEV_PASSWORD
--   REPLACE_WITH_LMS_TEST_PASSWORD
-- Use two different passwords of at least 20 letters and digits, without spaces or symbols.
--
-- If a database or account already exists, the script stops with an error on purpose.
-- Do not delete anything to get past the error.

CREATE DATABASE `lms_laravel` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `lms_laravel_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'lms_dev'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_LMS_DEV_PASSWORD';
CREATE USER 'lms_test'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_LMS_TEST_PASSWORD';

-- The backslash matters: a plain underscore in a grant matches any character.
GRANT ALL PRIVILEGES ON `lms\_laravel`.* TO 'lms_dev'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `lms\_laravel\_test`.* TO 'lms_test'@'127.0.0.1';

-- Each account must show exactly two lines: USAGE on *.* and its own database.
SHOW GRANTS FOR 'lms_dev'@'127.0.0.1';
SHOW GRANTS FOR 'lms_test'@'127.0.0.1';
