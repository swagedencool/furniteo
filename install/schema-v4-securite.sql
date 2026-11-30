-- ============================================================
-- furniteo v4 : sécurité. Journal des tentatives (connexion, suivi de commande,
-- mot de passe oublié, contact…) compté par adresse IP. Idempotent.
--   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema-v4-securite.sql
-- ============================================================
CREATE TABLE IF NOT EXISTS tentatives (
  id    BIGINT AUTO_INCREMENT PRIMARY KEY,
  ip    VARCHAR(45) NOT NULL,
  cle   VARCHAR(30) NOT NULL,
  quand DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentatives (ip, cle, quand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
