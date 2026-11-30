-- ============================================================
-- furniteo v5 : compte administrateur. Idempotent.
--   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema-v5-admin.sql
-- Puis créer ton accès (le mot de passe est stocké haché avec password_hash) :
--   php -r "echo password_hash('ton-mot-de-passe', PASSWORD_DEFAULT);"
--   INSERT INTO admin (pseudo, email, motdepasse) VALUES ('toi', 'toi@exemple.fr', '<hash obtenu>');
-- ============================================================
CREATE TABLE IF NOT EXISTS admin (
  id INT NOT NULL AUTO_INCREMENT,
  pseudo VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  motdepasse VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
