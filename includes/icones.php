<?php
// Icônes SVG en ligne (trait 1.6, style de la maquette). Décoratives : aria-hidden.
function icone($nom, $taille = 20)
{
    $chemins = [
        'recherche' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'compte' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'panier' => '<path d="M5 8h14l-1.2 12H6.2L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'favori' => '<path d="M6 3h12v18l-6-4-6 4V3Z"/>',
        'favori-plein' => '<path d="M6 3h12v18l-6-4-6 4V3Z" fill="currentColor"/>',
        'fleche' => '<path d="M4 12h16"/><path d="m14 6 6 6-6 6"/>',
        'fleche-haut' => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
        'fleche-gauche' => '<path d="M20 12H4"/><path d="m10 6-6 6 6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'moins' => '<path d="M5 12h14"/>',
        'fermer' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'camion' => '<path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
        'retour' => '<path d="M4 9h11a5 5 0 0 1 0 10H8"/><path d="m8 5-4 4 4 4"/>',
        'outil' => '<path d="M14 6a4 4 0 0 0 5 5l-9 9a2 2 0 0 1-3-3l9-9a4 4 0 0 0-2-2Z"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4"/><circle cx="12" cy="12" r="3.5"/><circle cx="17" cy="7" r=".6" fill="currentColor"/>',
        'x' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'linkedin' => '<path d="M5 10v9M5 6v.5M10 19v-9M10 14c0-2.5 1.5-4 3.5-4S17 11.5 17 14v5"/>',
        'corbeille' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'etoile' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
    ];
    $d = $chemins[$nom] ?? '';
    return '<svg class="icone" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

// Étoiles d'une note (affichage seul, le texte est donné à part pour les lecteurs d'écran)
function etoiles($note)
{
    $html = '<span class="etoiles" aria-hidden="true">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="etoile' . ($i <= round($note) ? ' etoile--on' : '') . '">' . icone('etoile', 14) . '</span>';
    }
    return $html . '</span>';
}
