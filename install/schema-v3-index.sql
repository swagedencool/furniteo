-- ============================================================
-- furniteo v3 : index pour les requêtes les plus fréquentes.
-- Idempotent (CREATE INDEX IF NOT EXISTS, MariaDB 10.1+).
--   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema-v3-index.sql
-- ============================================================

-- Catalogue : produits en ligne triés par mise en avant puis nouveauté (accueil, boutique, recommandations)
CREATE INDEX IF NOT EXISTS idx_produits_vitrine ON produits (actif, en_vedette, created_at);
-- Pages de collection et « Compléter avec… »
CREATE INDEX IF NOT EXISTS idx_produits_collection ON produits (collection_id, actif);
-- Page designer
CREATE INDEX IF NOT EXISTS idx_produits_designer ON produits (designer, actif);
-- Recommandations « achetés ensemble » : on part des produits pour retrouver les commandes
CREATE INDEX IF NOT EXISTS idx_items_produit_commande ON commande_items (produit_id, commande_id);
-- Historique client et filtres admin par statut
CREATE INDEX IF NOT EXISTS idx_commandes_client_date ON commandes (client_id, created_at);
CREATE INDEX IF NOT EXISTS idx_commandes_statut_date ON commandes (statut, created_at);
-- Messages non lus en premier (admin)
CREATE INDEX IF NOT EXISTS idx_messages_lu ON messages (lu, created_at);
-- Avis d'un produit, du plus récent au plus ancien
CREATE INDEX IF NOT EXISTS idx_avis_produit_date ON avis (produit_id, created_at);
