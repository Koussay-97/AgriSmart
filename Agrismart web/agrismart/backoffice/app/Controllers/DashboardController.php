<?php
require_once __DIR__ . '/../../../config/database.php';

/** Tableau de bord administrateur : statistiques globales. */
class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $db = Database::getConnexion();

        $stats = [
            'total'         => users()->countAll(),
            'agriculteurs'  => users()->countByRole(Utilisateur::ROLE_AGRICULTEUR),
            'admins'        => users()->countByRole(Utilisateur::ROLE_ADMIN),
            'experts'       => users()->countByRole(Utilisateur::ROLE_EXPERT),
            'consultations_ouvertes' => (int) $db->query("SELECT COUNT(*) FROM consultation WHERE statut = 'ouverte'")->fetchColumn(),
            'conseils_a_valider'     => (int) $db->query('SELECT COUNT(*) FROM conseil WHERE sensible = 1 AND valide = 0')->fetchColumn(),
            'bloques'       => users()->countBlocked(),
            'exploitations' => (int) $db->query('SELECT COUNT(*) FROM exploitation')->fetchColumn(),
            'parcelles'     => (int) $db->query('SELECT COUNT(*) FROM parcelle')->fetchColumn(),
            'surface'       => (float) $db->query('SELECT COALESCE(SUM(surface), 0) FROM parcelle')->fetchColumn(),
        ];
        $recent = users()->recent(5);
        $byRegion = users()->countByRegion();

        // Données des diagrammes
        $roles = ['Agriculteurs' => $stats['agriculteurs'], 'Experts' => $stats['experts'], 'Administrateurs' => $stats['admins']];
        $labels = ['ouverte' => 'Ouvertes', 'en_cours' => 'En cours', 'cloturee' => 'Clôturées'];
        $consultations = [];
        foreach ($db->query('SELECT statut, COUNT(*) FROM consultation GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR) as $statut => $n) {
            $consultations[$labels[$statut] ?? $statut] = (int) $n;
        }

        $this->render('dashboard', compact('roles', 'consultations', 'stats', 'recent', 'byRegion'), 'Tableau de bord', 'dashboard');
    }
}
