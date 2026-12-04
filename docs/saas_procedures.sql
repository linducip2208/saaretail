-- SaaS provisioning procedures — jalankan SEBAGAI root, PER server MySQL
-- (termasuk setiap server baru sebelum dipakai menampung tenant).
-- Akun provisioning hanya diberi: GRANT EXECUTE ON PROCEDURE <ini>.
-- Jangan berikan GRANT/CREATE USER/ALL PRIVILEGES ke akun provisioning.
--
-- Alasan EVENT: mysqldump --routines --events (backup/move) butuh hak EVENT
-- pada database tenant; tanpa itu mysqldump exit 2 walau data ter-dump.

DELIMITER //
DROP PROCEDURE IF EXISTS saas_central.saas_provision_tenant//
CREATE DEFINER=`root`@`localhost` PROCEDURE saas_central.saas_provision_tenant(
    IN p_db VARCHAR(64), IN p_user VARCHAR(64), IN p_pass VARCHAR(128)
)
BEGIN
    SET @q = CONCAT('CREATE DATABASE IF NOT EXISTS `', REPLACE(p_db, '`', ''), '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    PREPARE s1 FROM @q; EXECUTE s1; DEALLOCATE PREPARE s1;
    SET @hosts = '%,localhost,127.0.0.1';
    provision_loop: LOOP
        SET @h = SUBSTRING_INDEX(@hosts, ',', 1);
        SET @q = CONCAT('CREATE USER IF NOT EXISTS ''', REPLACE(p_user, '''', ''''''), '''@''', @h, ''' IDENTIFIED BY ''', REPLACE(p_pass, '''', ''''''), '''');
        PREPARE s2 FROM @q; EXECUTE s2; DEALLOCATE PREPARE s2;
        SET @q = CONCAT('ALTER USER ''', REPLACE(p_user, '''', ''''''), '''@''', @h, ''' IDENTIFIED BY ''', REPLACE(p_pass, '''', ''''''), '''');
        PREPARE s3 FROM @q; EXECUTE s3; DEALLOCATE PREPARE s3;
        SET @q = CONCAT('GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES, LOCK TABLES, EXECUTE, CREATE VIEW, SHOW VIEW, TRIGGER, EVENT ON `', REPLACE(p_db, '`', ''), '`.* TO ''', REPLACE(p_user, '''', ''''''), '''@''', @h, '''');
        PREPARE s4 FROM @q; EXECUTE s4; DEALLOCATE PREPARE s4;
        IF LOCATE(',', @hosts) = 0 THEN LEAVE provision_loop; END IF;
        SET @hosts = SUBSTRING(@hosts, LOCATE(',', @hosts) + 1);
    END LOOP;
END//
DELIMITER ;
DELIMITER //

DROP PROCEDURE IF EXISTS saas_central.saas_drop_tenant;
CREATE DEFINER=`root`@`localhost` PROCEDURE saas_central.saas_drop_tenant(IN p_db VARCHAR(64))
BEGIN
    SET @q = CONCAT('DROP DATABASE IF EXISTS `', REPLACE(p_db, '`', ''), '`');
    PREPARE s1 FROM @q; EXECUTE s1; DEALLOCATE PREPARE s1;
END//
DELIMITER ;
DELIMITER //

DROP PROCEDURE IF EXISTS saas_central.saas_rotate_tenant_password;
CREATE DEFINER=`root`@`localhost` PROCEDURE saas_central.saas_rotate_tenant_password(
    IN p_user VARCHAR(64), IN p_pass VARCHAR(128)
)
BEGIN
    SET @q = CONCAT('ALTER USER ''', REPLACE(p_user, '''', ''''''), '''@''%'' IDENTIFIED BY ''', REPLACE(p_pass, '''', ''''''), '''');
    PREPARE s1 FROM @q; EXECUTE s1; DEALLOCATE PREPARE s1;
    SET @q = CONCAT('ALTER USER ''', REPLACE(p_user, '''', ''''''), '''@''localhost'' IDENTIFIED BY ''', REPLACE(p_pass, '''', ''''''), '''');
    PREPARE s2 FROM @q; EXECUTE s2; DEALLOCATE PREPARE s2;
    SET @q = CONCAT('ALTER USER ''', REPLACE(p_user, '''', ''''''), '''@''127.0.0.1'' IDENTIFIED BY ''', REPLACE(p_pass, '''', ''''''), '''');
    PREPARE s3 FROM @q; EXECUTE s3; DEALLOCATE PREPARE s3;
END//
DELIMITER ;
DELIMITER //
