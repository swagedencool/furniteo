<?php
// Modèle : copier en config/identifiants.php et remplir.
// Créer l'utilisateur (en tant qu'administrateur MySQL, une seule fois) :
//   CREATE USER 'furniteo_app'@'localhost' IDENTIFIED BY 'mot-de-passe-long-et-aleatoire';
//   GRANT SELECT, INSERT, UPDATE, DELETE ON furniteo.* TO 'furniteo_app'@'localhost';
// Aucun droit CREATE / ALTER / DROP / GRANT : les migrations (install/*.sql) se lancent
// à part, avec un compte administrateur.
return [
    'hote' => 'localhost',
    'base' => 'furniteo',
    'utilisateur' => 'furniteo_app',
    'motdepasse' => 'A_REMPLACER',
];
