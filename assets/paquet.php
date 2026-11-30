<?php
// Regroupe les feuilles de style (ou les scripts) du site en UN fichier, compressé en gzip
// et mis en cache un an par le navigateur. L'URL contient la date de la dernière modification
// (voir paquet() dans config/boutique.php) : toute modification d'un fichier source change l'URL.
//   assets/paquet.php?type=css&v=…   |   assets/paquet.php?type=js&v=…

const PAQUETS = [
    'css' => ['css/style.css', 'css/glass.css', 'css/pages.css', 'css/typo.css', 'css/intro.css', 'css/effets.css'],
    'js' => ['js/app.js', 'js/intro.js', 'js/effets.js'],
];

$type = ($_GET['type'] ?? '') === 'js' ? 'js' : 'css';
$fichiers = array_map(fn($f) => __DIR__ . '/' . $f, PAQUETS[$type]);
$version = max(array_map('filemtime', $fichiers));
$etag = '"' . $type . '-' . $version . '"';

header('Content-Type: ' . ($type === 'css' ? 'text/css' : 'application/javascript') . '; charset=utf-8');
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $etag);
header('Vary: Accept-Encoding');

if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

// Compression gzip si le navigateur l'accepte (mod_deflate n'est pas actif sur XAMPP).
// Si le .htaccess a déjà activé zlib.output_compression, PHP compresse seul : pas de double gzip.
if (!ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}

foreach ($fichiers as $f) {
    $code = file_get_contents($f);
    if ($type === 'css') {
        $code = preg_replace('#/\*.*?\*/#s', '', $code);          // commentaires
        $code = preg_replace('/\s+/', ' ', $code);                 // espaces multiples
        $code = preg_replace('/\s*([{};,])\s*/', '$1', $code);     // autour des séparateurs
        echo $code, "\n";
    } else {
        // Les scripts sont des IIFE indépendantes : simple concaténation, sans réécriture risquée
        echo "/* ", basename($f), " */\n", $code, "\n;\n";
    }
}
