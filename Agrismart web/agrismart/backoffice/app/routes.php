<?php
/**
 * Routes Back Office — version intégrée complète.
 * clé de page => [Controller, méthode]
 */
return [
    // --- Authentification administrateur (seule page publique du Back Office) ---
    'login'               => ['AuthController', 'login'],
    'logout'              => ['AuthController', 'logout'],

    // --- Membre 1 : exploitations + parcelles (CRUD complet) ---
    'exploitations'       => ['ExploitationsController', 'index'],
    'exploitation-form'   => ['ExploitationsController', 'form'],
    'exploitation-delete' => ['ExploitationsController', 'delete'],
    'parcelles'           => ['ExploitationsController', 'parcelles'],
    'parcelle-form'       => ['ExploitationsController', 'parcelleForm'],
    'parcelle-delete'     => ['ExploitationsController', 'parcelleDelete'],

    // --- Gestion des utilisateurs (CRUD + rôles + statut) ---
    'dashboard'           => ['DashboardController',    'index'],
    'utilisateurs'        => ['UtilisateursController', 'index'],
    'utilisateur-show'    => ['UtilisateursController', 'show'],
    'utilisateur-form'    => ['UtilisateursController', 'form'],
    'utilisateur-delete'  => ['UtilisateursController', 'delete'],
    'utilisateur-toggle'  => ['UtilisateursController', 'toggle'],
    'utilisateur-role'    => ['UtilisateursController', 'role'],

    // --- Profil de l'administrateur connecté ---
    'profil'              => ['ProfilController', 'index'],
    'profil-password'     => ['ProfilController', 'password'],

    // --- Membre 2 : consultations & validation des conseils ---
    'consultations'       => ['ConsultationsController', 'index'],
    'consultation-show'   => ['ConsultationsController', 'show'],
    'consultation-form'   => ['ConsultationsController', 'form'],
    'consultation-assign' => ['ConsultationsController', 'assign'],
    'consultation-delete' => ['ConsultationsController', 'delete'],
    'conseils'            => ['ConseilsController',      'index'],
    'conseil-form'        => ['ConseilsController',      'form'],
    'conseil-validate'    => ['ConseilsController',      'validate'],
    'conseil-delete'      => ['ConseilsController',      'delete'],

    // --- Membre 2 (intégré) : rendez-vous & conseils de suivi ---
    'rendez-vous-bo'      => ['RendezVousController',    'index'],
    'rdv-show'            => ['RendezVousController',    'show'],
    'rdv-edit'            => ['RendezVousController',    'edit'],
    'rdv-statut'          => ['RendezVousController',    'statut'],
    'rdv-delete'          => ['RendezVousController',    'delete'],
    'conseils-rdv-bo'     => ['ConseilRdvController',    'index'],
    'conseil-rdv-delete-bo' => ['ConseilRdvController',  'delete'],
    'conseil-rdv-toggle-bo' => ['ConseilRdvController',  'toggle'],

    // --- Membre 3 : suivi agricole (cultures + irrigation + interventions) & météo ---
    'suivi'                     => ['SuiviController',         'index'],
    'culture-form'              => ['SuiviController',         'cultureForm'],
    'culture-delete'            => ['SuiviController',         'cultureDelete'],
    'irrigations'               => ['SuiviController',         'irrigations'],
    'irrigation-form'           => ['SuiviController',         'irrigationForm'],
    'irrigation-done'           => ['SuiviController',         'irrigationDone'],
    'irrigation-delete'         => ['SuiviController',         'irrigationDelete'],
    'interventions-bo'          => ['InterventionsController', 'index'],
    'intervention-admin-form'   => ['InterventionsController', 'form'],
    'intervention-admin-delete' => ['InterventionsController', 'delete'],
    'meteo-bo'                  => ['MeteoAdminController',    'index'],

    // --- Membre 4 (intégré) : communauté ---
    'communaute-publications-bo' => ['CommunauteAdminController', 'publications'],
    'communaute-signalements-bo' => ['CommunauteAdminController', 'signalements'],
    'communaute-statistiques-bo' => ['CommunauteAdminController', 'statistiques'],
    'communaute-categories-bo'   => ['CommunauteAdminController', 'categories'],
];
