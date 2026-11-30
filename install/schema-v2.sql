-- ============================================================
-- furniteo v2 : collections, galeries, codes promo, alertes stock,
-- messages de contact, réinitialisation de mot de passe.
-- À lancer APRÈS schema.sql. Idempotent.
--   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema-v2.sql
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS collections (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60)  NOT NULL UNIQUE,
  nom         VARCHAR(80)  NOT NULL,
  saison      VARCHAR(80)  NOT NULL DEFAULT '',
  accroche    VARCHAR(255) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  histoire    TEXT NOT NULL,
  image       VARCHAR(255) NOT NULL DEFAULT '',
  image_2     VARCHAR(255) NOT NULL DEFAULT '',
  image_3     VARCHAR(255) NOT NULL DEFAULT '',
  position    INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE produits
  ADD COLUMN IF NOT EXISTS collection_id INT NULL,
  ADD COLUMN IF NOT EXISTS designer VARCHAR(80) NOT NULL DEFAULT 'Studio furniteo',
  ADD COLUMN IF NOT EXISTS delai_jours INT NOT NULL DEFAULT 7;

CREATE TABLE IF NOT EXISTS produit_images (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  image      VARCHAR(500) NOT NULL,
  alt        VARCHAR(255) NOT NULL DEFAULT '',
  position   INT NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_img (produit_id, image(191)),
  CONSTRAINT fk_img_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS codes_promo (
  code         VARCHAR(30) PRIMARY KEY,
  type         ENUM('pourcent','montant') NOT NULL,
  valeur       DECIMAL(10,2) NOT NULL,
  minimum      DECIMAL(10,2) NOT NULL DEFAULT 0,
  description  VARCHAR(160) NOT NULL DEFAULT '',
  actif        TINYINT(1) NOT NULL DEFAULT 1,
  expire_le    DATE NULL,
  utilisations INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE commandes
  ADD COLUMN IF NOT EXISTS code_promo VARCHAR(30) NULL AFTER livraison,
  ADD COLUMN IF NOT EXISTS remise DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER sous_total;

CREATE TABLE IF NOT EXISTS alertes_stock (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  email      VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_alerte (produit_id, email),
  CONSTRAINT fk_alerte_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  sujet      VARCHAR(60)  NOT NULL,
  commande   VARCHAR(20)  NOT NULL DEFAULT '',
  message    TEXT NOT NULL,
  lu         TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reinitialisations (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  client_id  INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expire_le  DATETIME NOT NULL,
  utilise    TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_reinit_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Contenu
-- ============================================================
INSERT INTO collections (slug, nom, saison, accroche, description, histoire, image, image_2, image_3, position) VALUES
 ('serein', 'Serein', 'Édition 04 · A/H 2026',
  'Une géométrie douce pour des pièces qui respirent.',
  'Serein est une étude d''horizons bas, de courbes généreuses et de matières qui embellissent au toucher. Chaque pièce occupe l''espace sans le remplir.',
  'La collection est née entre Copenhague et Minorque, dans une maison de béton brut ouverte sur la mer. Nous voulions des volumes qui se posent comme des galets : rien ne dépasse, tout invite à s''asseoir. Les cuirs sont tannés végétalement en Toscane, les bouclés tissés au Portugal, les plateaux de travertin extraits à moins de 300 km de l''atelier qui les façonne. Trois ans de prototypes, vécus chez nos clients avant d''entrer en production.',
  'assets/img/serein-living.jpg', 'assets/img/pebble-chair.jpg', 'assets/img/canape-serein.jpg', 1),
 ('arc', 'Arc', 'Édition 02 · Collection permanente',
  'Une courbe continue qui organise la pièce sans la cloisonner.',
  'Arc part d''un seul geste : une courbe tirée au compas, déclinée du canapé modulable à la banquette d''entrée.',
  'Chaque structure Arc est façonnée à la main à Cantù, en Italie, dans un atelier qui travaille le hêtre massif depuis trois générations. Les modules s''assemblent par des connecteurs mécaniques : on ajoute un élément, on en remplace un autre, on recouvre sans jeter.',
  'assets/img/hero-arc-sofa.jpg', 'assets/img/arc-bench.jpg', 'assets/img/arc-detail.jpg', 2),
 ('linea', 'Línea', 'Édition de lancement · 2026',
  'Une seule ligne continue, du chêne au bronze.',
  'La première collection de Philippe Starck pour furniteo suit une ligne continue à travers le chêne massif, le jonc tressé et le bronze coulé à la main.',
  'Línea réunit des assises qui se démontent sans outil et se transmettent. Le bois est cintré à la vapeur puis assemblé par tenons apparents : chaque pièce montre comment elle tient debout.',
  'assets/img/designer-atelier.jpg', 'assets/img/linea-chair.jpg', 'assets/img/papillon-tabouret.jpg', 3)
ON DUPLICATE KEY UPDATE nom = VALUES(nom), saison = VALUES(saison), accroche = VALUES(accroche), description = VALUES(description),
  histoire = VALUES(histoire), image = VALUES(image), image_2 = VALUES(image_2), image_3 = VALUES(image_3), position = VALUES(position);

-- Remplacement des deux produits dont l'image faisait doublon par deux tabourets de la collection Línea
UPDATE produits SET slug = 'papillon-tabouret', nom = 'Papillon Tabouret', image = 'assets/img/papillon-tabouret.jpg',
  sous_titre = 'Chêne cintré', reference = 'VLR 052', matiere = 'Chêne cintré, tenons en hêtre', dimensions = 'L 45 × P 32 × H 44 cm', prix = 520,
  description = 'Deux ailes de chêne cintré à la vapeur, assemblées par des tenons apparents. Se démonte sans outil, se transmet sans effort.'
  WHERE slug = 'nord-chaise';
UPDATE produits SET slug = 'ruban-tabouret-haut', nom = 'Ruban Tabouret haut', image = 'assets/img/ruban-tabouret.jpg',
  categorie_id = (SELECT id FROM categories WHERE slug = 'assises'), sous_titre = 'Chêne cintré', reference = 'VLR 053',
  matiere = 'Chêne cintré', dimensions = 'L 40 × P 36 × H 75 cm', prix = 690, badge = 'Nouveau',
  description = 'Un ruban de chêne plié une seule fois, du sol à l''assise. Hauteur de comptoir, stable et silencieux.'
  WHERE slug = 'atelier-ensemble-ceramique';
UPDATE produits SET image = 'assets/img/linea-chair.jpg', description = 'Dossier courbé en noyer massif, assise en jonc tressé à la main. Une seule ligne continue, du pied arrière à l''accoudoir. Édition de lancement 2026.',
  matiere = 'Noyer massif, jonc naturel' WHERE slug = 'linea-chaise';

UPDATE produits SET collection_id = (SELECT id FROM collections WHERE slug = 'serein')
  WHERE slug IN ('serein-canape-cuir', 'pebble-fauteuil', 'colonne-table-appoint', 'ondine-vase', 'lune-suspension');
UPDATE produits SET collection_id = (SELECT id FROM collections WHERE slug = 'arc')
  WHERE slug IN ('arc-no-02-canape-modulable', 'arc-banquette');
UPDATE produits SET collection_id = (SELECT id FROM collections WHERE slug = 'linea'), designer = 'Philippe Starck'
  WHERE slug IN ('linea-chaise', 'papillon-tabouret', 'ruban-tabouret-haut');
UPDATE produits SET delai_jours = 21 WHERE slug IN ('arc-no-02-canape-modulable', 'serein-canape-cuir', 'ovale-table-de-repas', 'fold-table-de-repas');

-- Galeries (l'image principale du produit reste en première position)
INSERT IGNORE INTO produit_images (produit_id, image, alt, position)
SELECT p.id, g.image, g.alt, g.position FROM produits p JOIN (
  SELECT 'arc-no-02-canape-modulable' s, 'assets/img/arc-detail.jpg' image, 'Détail de la courbe en bouclé' alt, 1 position
  UNION ALL SELECT 'arc-no-02-canape-modulable', 'assets/img/arc-bench.jpg', 'La même courbe en banquette', 2
  UNION ALL SELECT 'serein-canape-cuir', 'assets/img/serein-living.jpg', 'Le canapé Serein dans un salon en béton', 1
  UNION ALL SELECT 'pebble-fauteuil', 'assets/img/pebble-chair.jpg', 'Le fauteuil Pebble près d''une fenêtre', 1
  UNION ALL SELECT 'pebble-fauteuil', 'assets/img/matiere-boucle.jpg', 'Gros plan sur le bouclé', 2
  UNION ALL SELECT 'colonne-table-appoint', 'assets/img/pebble-chair.jpg', 'La table Colonne à côté du fauteuil Pebble', 1
  UNION ALL SELECT 'ondine-vase', 'assets/img/pebble-chair.jpg', 'Le vase Ondine sur une table en travertin', 1
  UNION ALL SELECT 'ovale-table-de-repas', 'assets/img/table-ovale-dessus.jpg', 'Le plateau vu de dessus', 1
  UNION ALL SELECT 'ovale-table-de-repas', 'assets/img/cat-tables.jpg', 'Plateau et piètement', 2
  UNION ALL SELECT 'lune-suspension', 'assets/img/cat-lighting.jpg', 'La suspension Lune allumée le soir', 1
  UNION ALL SELECT 'linea-chaise', 'assets/img/newsletter-chair.jpg', 'La chaise Línea dans la lumière du matin', 1
  UNION ALL SELECT 'papillon-tabouret', 'assets/img/designer-atelier.jpg', 'Les tabourets Papillon et Ruban en atelier', 1
  UNION ALL SELECT 'ruban-tabouret-haut', 'assets/img/designer-atelier.jpg', 'Les tabourets Ruban en atelier', 1
  UNION ALL SELECT 'fold-table-de-repas', 'assets/img/matiere-pierre.jpg', 'Le pied sculpté en pierre de lave', 1
  UNION ALL SELECT 'solace-fauteuil-lounge', 'assets/img/matiere-cuir.jpg', 'Le cuir pleine fleur qui se patine', 1
) g ON g.s = p.slug;

INSERT INTO codes_promo (code, type, valeur, minimum, description, actif, expire_le) VALUES
 ('BIENVENUE10', 'pourcent', 10, 0,    '10 % sur ta première commande', 1, NULL),
 ('ATELIER150', 'montant',  150, 1500, '150 € dès 1 500 € d''achat',    1, NULL),
 ('HIVER2025',  'pourcent', 15, 0,    'Offre expirée (pour tester)',   1, '2025-12-31')
ON DUPLICATE KEY UPDATE description = VALUES(description);
