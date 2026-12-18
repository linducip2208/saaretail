-- Provisioning tenant database + least-privilege user (MySQL 8.4).
-- Jalankan sebagai root/DB admin. App memanggil prosedur ini lewat akun provisioning
-- yang hanya memiliki hak EXECUTE (bukan CREATE USER / GRANT langsung).
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS saas_core_provision_tenant(
  IN p_database VARCHAR(64),
  IN p_username VARCHAR(64),
  IN p_password VARCHAR(128)
)
BEGIN
  DECLARE clean_db VARCHAR(64) DEFAULT REPLACE(p_database, '`', '');
  DECLARE clean_user VARCHAR(64) DEFAULT REPLACE(p_username, '`', '');
  IF clean_db NOT REGEXP '^c_[a-z0-9_]{2,60}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid tenant database name';
  END IF;
  SET @sql = CONCAT('CREATE DATABASE IF NOT EXISTS `', clean_db, '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  SET @sql = CONCAT('CREATE USER IF NOT EXISTS ''', clean_user, '''@''127.0.0.1'' IDENTIFIED BY ''', REPLACE(p_password, '''', '''''), '''');
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  SET @sql = CONCAT('ALTER USER ''', clean_user, '''@''127.0.0.1'' IDENTIFIED BY ''', REPLACE(p_password, '''', '''''), '''');
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  SET @sql = CONCAT('GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON `', clean_db, '`.* TO ''', clean_user, '''@''127.0.0.1''');
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
END//
DELIMITER ;
