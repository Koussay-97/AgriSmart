<?php
/**
 * AgriSmart - Front Office - point d'entrée / routeur intégré.
 * Base : agrismart-updated + modules intégrés (Rendez-vous, Conseils RDV, Interventions, Météo, Chatbot IA, Communauté).
 * Test local : php -S localhost:8000   puis   http://localhost:8000/index.php?page=home
 */
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/security.php';
secure_session_start('AGRISMART_FO');   // cookie de session propre au Front Office
send_security_headers();

require_once __DIR__ . '/../models/bootstrap.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/controllers/Controller.php';

$page = (string) ($_GET['page'] ?? 'home');

// Les endpoints JSON du chatbot vérifient le jeton CSRF depuis le corps JSON ou l'en-tête X-CSRF-Token.
$jsonCsrfRoutes = ['chatbot-reply', 'chatbot-reset'];
if (!in_array($page, $jsonCsrfRoutes, true)) {
    csrf_guard(); // toute requête POST formulaire doit porter un jeton CSRF valide
}

// clé de page => [Controller, méthode]
$routes = [
    // --- Accueil, Authentification, Profil & Exploitations (Membre 1) ---
    'home'                => ['HomeController',         'index'],
    'login'               => ['AuthController',         'login'],
    'register'            => ['AuthController',         'register'],
    'logout'              => ['AuthController',         'logout'],
    'password-forgot'     => ['PasswordController',     'forgot'],
    'password-reset'      => ['PasswordController',     'reset'],
    'dashboard'           => ['DashboardController',    'index'],
    'profile'             => ['ProfileController',      'index'],
    'profile-password'    => ['ProfileController',      'password'],
    'profile-delete'      => ['ProfileController',      'delete'],
    'exploitations'       => ['ExploitationController', 'index'],
    'exploitation-form'   => ['ExploitationController', 'form'],
    'exploitation-delete' => ['ExploitationController', 'delete'],
    'parcelles'           => ['ParcelleController',     'index'],
    'parcelle-form'       => ['ParcelleController',     'form'],
    'parcelle-delete'     => ['ParcelleController',     'delete'],

    // --- Membre 2 : Consultations et conseils (agriculteur + expert) ---
    'consultations'       => ['ConsultationController', 'index'],
    'consultation'        => ['ConsultationController', 'show'],
    'consultation-form'   => ['ConsultationController', 'form'],
    'consultation-delete' => ['ConsultationController', 'delete'],
    'consultation-close'  => ['ConsultationController', 'close'],
    'consultation-take'   => ['ConsultationController', 'take'],
    'conseil-form'        => ['ConseilController',      'form'],
    'conseil-delete'      => ['ConseilController',      'delete'],

    // --- Membre 2 (intégré) : Rendez-vous et conseils de suivi ---
    'rendez-vous'         => ['RendezVousController',   'index'],
    'rendez-vous-form'    => ['RendezVousController',   'form'],
    'rendez-vous-delete'  => ['RendezVousController',   'delete'],
    'conseils-rdv'        => ['ConseilRdvController',   'index'],
    'conseil-rdv-form'    => ['ConseilRdvController',   'form'],
    'conseil-rdv-delete'  => ['ConseilRdvController',   'delete'],
    'conseil-rdv-toggle'  => ['ConseilRdvController',   'toggle'],

    // --- Membre 3 : Suivi agricole (cultures, irrigation, interventions) & Météo ---
    'cultures'            => ['CultureController',      'index'],
    'culture-form'        => ['CultureController',      'form'],
    'culture-delete'      => ['CultureController',      'delete'],
    'irrigations'         => ['IrrigationController',   'index'],
    'irrigation-form'     => ['IrrigationController',   'form'],
    'irrigation-done'     => ['IrrigationController',   'done'],
    'irrigation-delete'   => ['IrrigationController',   'delete'],
    'interventions'       => ['InterventionController', 'index'],
    'intervention-form'   => ['InterventionController', 'form'],
    'intervention-delete' => ['InterventionController', 'delete'],
    'meteo'               => ['MeteoController',        'index'],

    // --- Assistant IA (Chatbot) ---
    'chatbot'             => ['ChatbotController',      'index'],
    'chatbot-reply'       => ['ChatbotController',      'reply'],
    'chatbot-reset'       => ['ChatbotController',      'reset'],

    // --- Membre 4 (intégré) : Communauté ---
    'communaute'             => ['CommunauteController', 'index'],
    'communaute-publication' => ['CommunauteController', 'show'],
    'communaute-ajouter'     => ['CommunauteController', 'ajouter'],
    'communaute-modifier'    => ['CommunauteController', 'modifier'],
    'communaute-mes'         => ['CommunauteController', 'mes'],
];

if (!isset($routes[$page])) {
    http_response_code(404);
    (new Controller404())->index();
    exit;
}

[$class, $method] = $routes[$page];
require_once __DIR__ . "/controllers/$class.php";
(new $class())->$method();
