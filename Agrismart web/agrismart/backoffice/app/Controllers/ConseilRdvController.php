<?php
/**
 * backoffice/app/Controllers/ConseilRdvController.php
 * Gestion des conseils de rendez-vous côté Back Office (table conseil_rdv).
 * Distinct de ConseilsController (validation des conseils de consultations).
 */
require_once dirname(__DIR__, 3) . '/config/database.php';

class ConseilRdvController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->requireAdmin();

        $q        = trim((string) ($_GET['q'] ?? ''));
        $priorite = trim((string) ($_GET['priorite'] ?? ''));
        $applique = ($_GET['applique'] ?? '') !== '' ? (int) ($_GET['applique'] ?? 0) : null;
        $page     = max(1, (int) ($_GET['p'] ?? 1));
        $perPage  = 15;
        $offset   = ($page - 1) * $perPage;

        $where  = ['1=1'];
        $params = [];

        if ($q !== '') {
            $where[]     = '(c.titre LIKE :q OR r.sujet LIKE :q OR u.nom LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($priorite !== '' && in_array($priorite, ConseilRdv::PRIORITES, true)) {
            $where[]      = 'c.priorite = :pr';
            $params['pr'] = $priorite;
        }
        if ($applique !== null) {
            $where[]      = 'c.applique = :ap';
            $params['ap'] = $applique;
        }

        $sql = 'FROM conseil_rdv c
                JOIN rendez_vous r ON r.id = c.rendez_vous_id
                JOIN utilisateur u ON u.id = r.agriculteur_id
                WHERE ' . implode(' AND ', $where);

        $stmtCount = $this->db->prepare('SELECT COUNT(*) ' . $sql);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmtRows = $this->db->prepare(
            'SELECT c.*, r.sujet AS rdv_sujet, r.agriculteur_id, u.nom AS agriculteur_nom ' . $sql .
            ' ORDER BY c.priorite DESC, c.created_at DESC LIMIT :lim OFFSET :off'
        );
        foreach ($params as $k => $v) {
            $stmtRows->bindValue(':' . $k, $v);
        }
        $stmtRows->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmtRows->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmtRows->execute();
        $rows = $stmtRows->fetchAll();

        $filters = compact('q', 'priorite', 'applique');
        $result  = compact('rows', 'total', 'page', 'pages');

        $this->render('conseils-rdv', compact('result', 'filters'), 'Conseils de rendez-vous', 'conseils-rdv');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('conseils-rdv-bo');
        }
        $id   = (int) ($_POST['id'] ?? 0);
        $stmt = $this->db->prepare('DELETE FROM conseil_rdv WHERE id=:id');
        $stmt->execute(['id' => $id]);
        flash(
            $stmt->rowCount() > 0 ? 'Conseil supprimé.' : 'Conseil introuvable.',
            $stmt->rowCount() > 0 ? 'success' : 'danger'
        );
        redirect('conseils-rdv-bo');
    }

    public function toggle(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('conseils-rdv-bo');
        }
        $id  = (int) ($_POST['id'] ?? 0);
        $val = !empty($_POST['applique']) ? 1 : 0;

        $stmtCheck = $this->db->prepare('SELECT id FROM conseil_rdv WHERE id=:id LIMIT 1');
        $stmtCheck->execute(['id' => $id]);
        if (!$stmtCheck->fetch()) {
            flash('Conseil introuvable.', 'danger');
            redirect('conseils-rdv-bo');
        }

        $stmt = $this->db->prepare('UPDATE conseil_rdv SET applique=:ap WHERE id=:id');
        $stmt->execute(['ap' => $val, 'id' => $id]);
        flash($val ? 'Conseil marqué comme appliqué.' : 'Conseil démarqué.');
        redirect('conseils-rdv-bo');
    }
}
