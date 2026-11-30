-- ============================================================
-- furniteo : schéma e-commerce (sans paiement)
-- Idempotent : peut être relancé sans casser les données existantes.
--   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema.sql
-- ============================================================

SET NAMES utf8mb4;

ALTER DATABASE furniteo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------- Catégories ----------
CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60)  NOT NULL UNIQUE,
  nom         VARCHAR(80)  NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  image       VARCHAR(255) NOT NULL DEFAULT '',
  position    INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Produits (table existante enrichie) ----------
ALTER TABLE produits CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE produits
  MODIFY nom   VARCHAR(120) NOT NULL,
  MODIFY prix  DECIMAL(10,2) NOT NULL,
  ADD COLUMN IF NOT EXISTS slug         VARCHAR(140) NULL AFTER nom,
  ADD COLUMN IF NOT EXISTS categorie_id INT NULL,
  ADD COLUMN IF NOT EXISTS reference    VARCHAR(20)  NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS sous_titre   VARCHAR(160) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS badge        VARCHAR(40)  NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS matiere      VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS dimensions   VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS stock        INT NOT NULL DEFAULT 10,
  ADD COLUMN IF NOT EXISTS en_vedette   TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS actif        TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- ---------- Clients ----------
CREATE TABLE IF NOT EXISTS clients (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  prenom      VARCHAR(80)  NOT NULL,
  nom         VARCHAR(80)  NOT NULL,
  email       VARCHAR(190) NOT NULL UNIQUE,
  motdepasse  VARCHAR(255) NOT NULL,
  telephone   VARCHAR(30)  NOT NULL DEFAULT '',
  adresse     VARCHAR(255) NOT NULL DEFAULT '',
  code_postal VARCHAR(20)  NOT NULL DEFAULT '',
  ville       VARCHAR(100) NOT NULL DEFAULT '',
  pays        VARCHAR(80)  NOT NULL DEFAULT 'France',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Panier persistant des clients connectés ----------
CREATE TABLE IF NOT EXISTS panier_items (
  client_id  INT NOT NULL,
  produit_id INT NOT NULL,
  quantite   INT NOT NULL DEFAULT 1,
  PRIMARY KEY (client_id, produit_id),
  CONSTRAINT fk_panier_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE CASCADE,
  CONSTRAINT fk_panier_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Favoris ----------
CREATE TABLE IF NOT EXISTS favoris (
  client_id  INT NOT NULL,
  produit_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (client_id, produit_id),
  CONSTRAINT fk_fav_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE CASCADE,
  CONSTRAINT fk_fav_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Commandes (aucun paiement : statut "en_attente_paiement") ----------
CREATE TABLE IF NOT EXISTS commandes (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  numero          VARCHAR(20)  NOT NULL UNIQUE,
  client_id       INT NULL,
  email           VARCHAR(190) NOT NULL,
  prenom          VARCHAR(80)  NOT NULL,
  nom             VARCHAR(80)  NOT NULL,
  telephone       VARCHAR(30)  NOT NULL DEFAULT '',
  adresse         VARCHAR(255) NOT NULL,
  code_postal     VARCHAR(20)  NOT NULL,
  ville           VARCHAR(100) NOT NULL,
  pays            VARCHAR(80)  NOT NULL,
  livraison       VARCHAR(30)  NOT NULL,
  note            VARCHAR(500) NOT NULL DEFAULT '',
  sous_total      DECIMAL(10,2) NOT NULL,
  frais_livraison DECIMAL(10,2) NOT NULL,
  total           DECIMAL(10,2) NOT NULL,
  statut          VARCHAR(30)  NOT NULL DEFAULT 'en_attente_paiement',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cmd_client (client_id),
  CONSTRAINT fk_cmd_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les lignes gardent une copie du nom et du prix : supprimer un produit ne casse pas l'historique
CREATE TABLE IF NOT EXISTS commande_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  produit_id  INT NULL,
  nom         VARCHAR(120) NOT NULL,
  image       VARCHAR(500) NOT NULL DEFAULT '',
  prix        DECIMAL(10,2) NOT NULL,
  quantite    INT NOT NULL,
  INDEX idx_items_produit (produit_id),
  CONSTRAINT fk_items_cmd     FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_produit FOREIGN KEY (produit_id)  REFERENCES produits(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Avis clients ----------
CREATE TABLE IF NOT EXISTS avis (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  produit_id  INT NOT NULL,
  client_id   INT NOT NULL,
  note        TINYINT NOT NULL,
  commentaire VARCHAR(1000) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_avis (produit_id, client_id),
  CONSTRAINT fk_avis_produit FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
  CONSTRAINT fk_avis_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Newsletter ----------
CREATE TABLE IF NOT EXISTS newsletter (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Données de démonstration
-- ============================================================
INSERT INTO categories (slug, nom, description, image, position) VALUES
 ('assises',    'Assises',    'Fauteuils, chaises, canapés et bancs.',     'assets/img/serein-living.jpg', 1),
 ('tables',     'Tables',     'Tables de repas, basses et d''appoint.',     'assets/img/cat-tables.jpg',    2),
 ('luminaires', 'Luminaires', 'Lampadaires, suspensions et lampes.',        'assets/img/cat-lighting.jpg',  3),
 ('objets',     'Objets',     'Vases, céramiques et pièces à poser.',       'assets/img/vase-ondine.jpg',   4)
ON DUPLICATE KEY UPDATE nom = VALUES(nom), description = VALUES(description), image = VALUES(image), position = VALUES(position);

-- Le produit déjà présent reçoit un slug et une catégorie
UPDATE produits SET slug = CONCAT('produit-', id) WHERE slug IS NULL OR slug = '';
UPDATE produits SET categorie_id = (SELECT id FROM categories WHERE slug = 'assises') WHERE categorie_id IS NULL;

ALTER TABLE produits MODIFY slug VARCHAR(140) NOT NULL;
-- Index ajoutés une seule fois
SET @x := (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'produits' AND index_name = 'uniq_slug');
SET @q := IF(@x = 0, 'ALTER TABLE produits ADD UNIQUE KEY uniq_slug (slug), ADD INDEX idx_categorie (categorie_id)', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = 'produits' AND constraint_name = 'fk_produit_categorie');
SET @q := IF(@x = 0, 'ALTER TABLE produits ADD CONSTRAINT fk_produit_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

INSERT INTO produits (slug, nom, image, prix, description, categorie_id, reference, sous_titre, badge, matiere, dimensions, stock, en_vedette) VALUES
 ('arc-no-02-canape-modulable', 'Arc No. 02 Canapé modulable', 'assets/img/hero-arc-sofa.jpg', 6800,
  'Une courbe continue qui organise la pièce sans la cloisonner. Les modules s''assemblent en arc ou en ligne, recouverts d''un bouclé de laine dense qui vieillit avec douceur.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 002', 'Dune bouclé', 'Nouveau', 'Bouclé de laine, structure en hêtre', 'L 340 × P 110 × H 72 cm', 4, 0),
 ('solace-fauteuil-lounge', 'Solace Fauteuil lounge', 'assets/img/solace-lounge-chair.jpg', 2950,
  'Une coque en cuir pleine fleur posée sur un piètement traîneau en chêne teinté. Assise profonde, accoudoirs enveloppants : un fauteuil pour lire longtemps.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 021', 'Cuir cognac', 'Nouveau', 'Cuir pleine fleur, chêne massif', 'L 78 × P 82 × H 84 cm', 8, 1),
 ('fold-table-de-repas', 'Fold Table de repas', 'assets/img/fold-dining-table.jpg', 4400,
  'Un plateau ovale en pierre de lave sur un pied sculpté d''un seul geste. Six convives, aucune jambe dans le passage.',
  (SELECT id FROM categories WHERE slug='tables'), 'VLR 034', 'Pierre de lave', 'Édition de 40', 'Pierre de lave, finition adoucie', 'L 220 × P 100 × H 74 cm', 3, 1),
 ('raku-lampadaire', 'Raku Lampadaire', 'assets/img/raku-floor-lamp.jpg', 1250,
  'Une tige de bronze coulée à la main qui porte un diffuseur en albâtre. Chaque pièce est unique : la pierre décide de la lumière.',
  (SELECT id FROM categories WHERE slug='luminaires'), 'VLR 017', 'Bronze et albâtre', 'Réassort', 'Bronze patiné, albâtre', 'Ø 40 × H 168 cm', 12, 1),
 ('arc-banquette', 'Arc Banquette', 'assets/img/arc-bench.jpg', 2100,
  'La courbe du canapé Arc ramenée à l''échelle d''une entrée ou d''un pied de lit, sur un socle en noyer.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 029', 'Bouclé ivoire', 'Nouveau', 'Bouclé de laine, noyer massif', 'L 150 × P 62 × H 68 cm', 6, 1),
 ('serein-canape-cuir', 'Serein Canapé trois places', 'assets/img/canape-serein.jpg', 7900,
  'Pièce maîtresse de la collection Serein : des volumes généreux en cuir végétal posés sur un socle bas en bois.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 040', 'Cuir végétal', '', 'Cuir tanné végétal, chêne fumé', 'L 260 × P 105 × H 70 cm', 2, 0),
 ('pebble-fauteuil', 'Pebble Fauteuil', 'assets/img/fauteuil-pebble.jpg', 1890,
  'Un galet de bouclé, sans angle ni couture apparente. Il se pose près d''une fenêtre et appelle la sieste.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 044', 'Bouclé écru', '', 'Bouclé de laine, mousse haute résilience', 'L 90 × P 85 × H 70 cm', 9, 0),
 ('nord-chaise', 'Nord Chaise', 'assets/img/chaise-nord.jpg', 640,
  'Dossier courbé en noyer massif, assise en jonc tressé à la main. Une chaise de repas qui se répare plutôt qu''elle ne se remplace.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 011', 'Noyer et jonc', '', 'Noyer massif, jonc naturel', 'L 50 × P 52 × H 76 cm', 24, 0),
 ('linea-chaise', 'Línea Chaise', 'assets/img/linea-chair.jpg', 1180,
  'Une seule ligne continue à travers le chêne massif. Édition de lancement 2026.',
  (SELECT id FROM categories WHERE slug='assises'), 'VLR 050', 'Édition de lancement · 2026', 'Édition limitée', 'Chêne massif huilé', 'L 48 × P 50 × H 78 cm', 15, 0),
 ('ovale-table-de-repas', 'Ovale Table de repas', 'assets/img/table-ovale.jpg', 5200,
  'Plateau ovale en noyer et piètement entrelacé taillé dans la masse. Les veines du bois courent d''un bout à l''autre.',
  (SELECT id FROM categories WHERE slug='tables'), 'VLR 036', 'Noyer massif', '', 'Noyer massif FSC, finition huile', 'L 240 × P 110 × H 75 cm', 2, 0),
 ('colonne-table-appoint', 'Colonne Table d''appoint', 'assets/img/table-colonne.jpg', 690,
  'Un fût cannelé en travertin, juste assez grand pour une tasse, un livre et une branche d''eucalyptus.',
  (SELECT id FROM categories WHERE slug='tables'), 'VLR 038', 'Travertin', '', 'Travertin, finition adoucie', 'Ø 45 × H 50 cm', 11, 0),
 ('lune-suspension', 'Lune Suspension', 'assets/img/suspension-lune.jpg', 480,
  'Une sphère de papier washi tendue sur une structure en bambou. Une lumière chaude et diffuse, jamais éblouissante.',
  (SELECT id FROM categories WHERE slug='luminaires'), 'VLR 019', 'Papier washi', '', 'Papier washi, bambou', 'Ø 55 cm', 20, 0),
 ('ondine-vase', 'Ondine Vase', 'assets/img/vase-ondine.jpg', 160,
  'Grès tourné à la main, émail mat couleur sable. Chaque vase porte la trace du tour.',
  (SELECT id FROM categories WHERE slug='objets'), 'VLR 061', 'Grès sable', '', 'Grès émaillé', 'Ø 14 × H 24 cm', 30, 0),
 ('atelier-ensemble-ceramique', 'Atelier Ensemble céramique', 'assets/img/newsletter-chair.jpg', 220,
  'Une tasse et un linge de lin posés sur une chaise : l''ensemble d''objets du quotidien façonnés par nos ateliers.',
  (SELECT id FROM categories WHERE slug='objets'), 'VLR 064', 'Grès et lin', '', 'Grès, lin lavé', 'Tasse Ø 9 × H 10 cm', 25, 0)
ON DUPLICATE KEY UPDATE nom = VALUES(nom);
