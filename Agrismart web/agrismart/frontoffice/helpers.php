<?php
/** Helpers propres au Front Office (e(), url(), redirect(), flash() sont dans ../core/helpers.php). */

/** Contrôleur utilisateurs partagé (une seule instance par requête). */
function users(): UserController
{
    static $controller = null;
    if ($controller === null) {
        $controller = new UserController();
    }
    return $controller;
}

/** Compte connecté au Front Office (agriculteur OU expert), relu en base, ou null. */
function currentAccount(): ?Utilisateur
{
    $u = users()->currentUser();
    return ($u instanceof Agriculteur || $u instanceof Expert) ? $u : null;
}

/** Agriculteur connecté, ou null. */
function currentUser(): ?Agriculteur
{
    $u = currentAccount();
    return $u instanceof Agriculteur ? $u : null;
}

/** Expert connecté, ou null. */
function currentExpert(): ?Expert
{
    $u = currentAccount();
    return $u instanceof Expert ? $u : null;
}

function isLoggedIn(): bool
{
    return currentAccount() !== null;
}

function isExpert(): bool
{
    return currentExpert() !== null;
}

/** Page d'accueil de l'espace connecté : tableau de bord (agriculteur) ou consultations (expert). */
function homeRoute(): string
{
    return isExpert() ? 'consultations' : 'dashboard';
}

/** Classe .active pour le lien de navbar correspondant à la page courante (workshop étape 5). */
function navActive(string $key, string $currentPage): string
{
    return $key === $currentPage ? ' active' : '';
}

/** Date SQL (AAAA-MM-JJ ou AAAA-MM-JJ hh:mm:ss) -> JJ/MM/AAAA ; "—" si vide. */
function fmtDate(?string $s): string
{
    if ($s === null || $s === '') {
        return '—';
    }
    $t = strtotime($s);
    return $t ? date('d/m/Y', $t) : '—';
}

/** Litres -> "1 234 L" (sans décimales inutiles). */
function fmtLitres(float $l): string
{
    return number_format($l, ($l == floor($l)) ? 0 : 1, ',', ' ') . ' L';
}

/** Pastille HTML du statut d'une consultation. */
function consultationBadge(Consultation $c): string
{
    $color = $c->getCouleur();
    $text = in_array($color, ['warning', 'info'], true) ? ' text-dark' : '';
    return '<span class="badge bg-' . e($color) . $text . '">' . e($c->getLibelle()) . '</span>';
}

// Constantes pour les uploads de photos du module Communauté
if (!defined('COMMUNAUTE_UPLOADS_URL')) {
    define('COMMUNAUTE_UPLOADS_URL', 'communaute/uploads/publications/');
}
if (!defined('COMMUNAUTE_UPLOADS_DIR')) {
    define('COMMUNAUTE_UPLOADS_DIR', __DIR__ . '/communaute/uploads/publications/');
}

/** Convertit une classe Bootstrap Icon (renvoyée par MeteoService) en icône Font Awesome locale (FO). */
function meteoIconFa(string $biIcon): string
{
    static $map = [
        'bi-sun'                  => 'fa-sun',
        'bi-brightness-high'      => 'fa-sun',
        'bi-cloud-sun'            => 'fa-cloud-sun',
        'bi-clouds'               => 'fa-cloud',
        'bi-cloud-fog2'           => 'fa-smog',
        'bi-cloud-drizzle'        => 'fa-cloud-rain',
        'bi-cloud-rain'           => 'fa-cloud-showers-heavy',
        'bi-cloud-snow'           => 'fa-snowflake',
        'bi-cloud-rain-heavy'     => 'fa-cloud-showers-heavy',
        'bi-cloud-lightning-rain' => 'fa-bolt',
        'bi-cloud'                => 'fa-cloud',
        'bi-snow'                 => 'fa-snowflake',
        'bi-thermometer-sun'      => 'fa-temperature-high',
        'bi-wind'                 => 'fa-wind',
        'bi-droplet-fill'         => 'fa-tint',
        'bi-droplet'              => 'fa-tint',
        'bi-bandaid'              => 'fa-leaf',
    ];
    return $map[$biIcon] ?? 'fa-cloud';
}
