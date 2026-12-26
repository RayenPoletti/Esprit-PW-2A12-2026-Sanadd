<?php
/**
 * Petites fonctions d'affichage du Front Office.
 * (e() pour échapper les valeurs est définie dans config.php.)
 */

/** Renvoie 'active' si le lien correspond à la page en cours (menu). */
function navActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}

/** Classe Bootstrap « is-invalid » si le champ a une erreur côté serveur. */
function invalide(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ]) ? ' is-invalid" aria-invalid="true' : '';
}

/** Zone du message d'erreur d'un champ (remplie par PHP, puis par validation.js). */
function zoneErreur(array $erreurs, string $champ): string
{
    return '<div class="sanad-erreur" data-error-for="' . e($champ) . '">' . e($erreurs[$champ] ?? '') . '</div>';
}

/** Message flash (alerte Bootstrap) affiché une seule fois. */
function bandeauFlash(?array $flash): string
{
    if (!$flash) {
        return '';
    }
    $type = in_array($flash['type'], ['success', 'danger', 'info'], true) ? $flash['type'] : 'info';
    return '<div class="alert alert-' . $type . '" role="alert">' . e($flash['message']) . '</div>';
}

/** Formate un nombre « à la française » sans zéros inutiles (25,5 ; 350). */
function nombre(?float $n, int $decimales = 2): string
{
    $texte = number_format((float) $n, $decimales, ',', ' ');
    // Retire les zéros inutiles après la virgule (jamais ceux de la partie entière : 3 350 reste 3 350)
    return $decimales > 0 ? rtrim(rtrim($texte, '0'), ',') : $texte;
}

function dateFr(?string $date, bool $avecHeure = false): string
{
    if (!$date) {
        return '—';
    }
    return date($avecHeure ? 'd/m/Y à H:i' : 'd/m/Y', strtotime($date));
}

/** Jeton CSRF caché pour un formulaire. */
function champCsrf(string $csrf): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($csrf) . '">';
}

/** Icônes du fil, dont la couleur suit celle de leur bouton. */
function iconeCommunaute(string $nom): string
{
    $trace = match ($nom) {
        'ajouter' => 'M12 5v14M5 12h14',
        'adore' => 'M20.8 8.6c0 4.2-6 8.4-8.8 11-2.8-2.6-8.8-6.8-8.8-11a4.6 4.6 0 0 1 8.8-2 4.6 4.6 0 0 1 8.8 2Z',
        'pas_daccord' => 'M8 4H5a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h3m0-10h9.4a2 2 0 0 1 2 1.7l1.1 7a2 2 0 0 1-2 2.3h-3.7v4a2 2 0 0 1-2 2L8 14V4Z',
        'texte' => 'M4 6h16M4 12h16M4 18h10',
        'vocal' => 'M9 6a3 3 0 0 1 6 0v5a3 3 0 0 1-6 0zM5 10v1a7 7 0 0 0 14 0v-1m-7 8v3m-3 0h6',
        'photo' => 'M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm-2 13 5-5 4 4 3-3 6 5M15 9h.01',
        'repondre' => 'M9 10h8a4 4 0 0 1 0 8h-2M9 10l4-4M9 10l4 4',
        'commenter' => 'M20.5 11.5a7.5 7.5 0 0 1-7.5 7.5h-2l-5 2v-4.5a7.5 7.5 0 0 1 5-12.5h2a7.5 7.5 0 0 1 7.5 7.5Z',
    };
    return '<svg class="sanad-icone-fil" aria-hidden="true" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
        . '<path d="' . $trace . '"/></svg>';
}

/** Date relative (« il y a 3 h », « hier ») ; au-delà d'une semaine, la date complète. */
function dateRelative(?string $date): string
{
    if (!$date || ($t = strtotime($date)) === false) {
        return '';
    }
    $ecart = time() - $t;
    return match (true) {
        $ecart < 60 => 'à l’instant',
        $ecart < 3600 => 'il y a ' . intdiv($ecart, 60) . ' min',
        $ecart < 86400 => 'il y a ' . intdiv($ecart, 3600) . ' h',
        $ecart < 172800 => 'hier',
        $ecart < 604800 => 'il y a ' . intdiv($ecart, 86400) . ' jours',
        default => 'le ' . dateFr(substr($date, 0, 10)),
    };
}

/** Couleur d'avatar stable pour un membre (6 dégradés). */
function couleurAvatar(int $utilisateurId): string
{
    return 'sanad-avatar-c' . ($utilisateurId % 6);
}
