-- Usuarios MySQL con privilegios mínimos. NO se usa root ni ningún superusuario desde PHP.
--   mysql -u root -p < sql/02_usuarios_mysql.sql
--
-- p2fa_app    -> la aplicación: lee y escribe únicamente dentro de parcial2fa_db
-- p2fa_lector -> solo consulta (reportes, auditoría): únicamente SELECT
CREATE USER IF NOT EXISTS 'p2fa_app'@'localhost'    IDENTIFIED BY 'Fa2_App#Clavo2026';
CREATE USER IF NOT EXISTS 'p2fa_lector'@'localhost' IDENTIFIED BY 'Fa2_Lee#Clavo2026';

GRANT SELECT, INSERT, UPDATE, DELETE ON parcial2fa_db.* TO 'p2fa_app'@'localhost';
GRANT SELECT                         ON parcial2fa_db.* TO 'p2fa_lector'@'localhost';

FLUSH PRIVILEGES;
