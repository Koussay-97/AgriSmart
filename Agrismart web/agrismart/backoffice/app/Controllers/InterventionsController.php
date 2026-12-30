<?php
require_once dirname(__DIR__, 3) . '/config/database.php';

/** Back Office : administration des interventions agricoles (CRUD complet). */
class InterventionsController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $q = $this->db->query(
            'SELECT i.*, c.nom AS culture_nom, p.nom AS parcelle_nom
             FROM intervention i
             INNER JOIN culture c ON c.id = i.culture_id
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             ORDER BY i.date_intervention DESC, i.id DESC'
        );
        $interventions = $q->fetchAll();
        $this->render('suivi-interventions', compact('interventions'), 'Gestion des interventions', 'interventions');
    }

    public function form(): void
    {
        $this->requireAdmin();
        $id     = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($id) {
            $q = $this->db->prepare('SELECT * FROM intervention WHERE id = ?');
            $q->execute([$id]);
            $target = $q->fetch();
            if (!$target) {
                flash('Intervention introuvable.', 'danger');
                redirect('interventions-bo');
            }
        }
        $cultures = $this->db->query(
            'SELECT c.id, c.nom, p.nom AS parcelle_nom
             FROM culture c
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             ORDER BY c.nom'
        )->fetchAll();

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $c    = (int) ($_POST['culture_id'] ?? 0);
            $t    = (string) ($_POST['type_intervention'] ?? '');
            $d    = (string) ($_POST['date_intervention'] ?? '');
            $desc = trim((string) ($_POST['description'] ?? ''));
            $qr   = trim(str_replace(',', '.', (string) ($_POST['quantite'] ?? '')));
            $u    = trim((string) ($_POST['unite'] ?? ''));

            $q = $this->db->prepare('SELECT date_semis, statut FROM culture WHERE id = ?');
            $q->execute([$c]);
            $cult = $q->fetch();

            if (!$cult) {
                $errors['culture_id'] = 'Culture invalide.';
            }
            if (!in_array($t, ['irrigation', 'fertilisation', 'traitement', 'autre'], true)) {
                $errors['type_intervention'] = 'Type invalide.';
            }
            $dt = DateTime::createFromFormat('!Y-m-d', $d);
            if (!$dt || $dt->format('Y-m-d') !== $d || ($cult && $d < $cult['date_semis'])) {
                $errors['date_intervention'] = 'Date invalide ou antérieure au semis.';
            }
            if (mb_strlen($desc) < 5 || mb_strlen($desc) > 500) {
                $errors['description'] = 'Description : 5 à 500 caractères.';
            }
            if ($qr !== '' && (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $qr) || (float) $qr <= 0)) {
                $errors['quantite'] = 'Quantité positive attendue.';
            }
            if ($qr !== '' && ($u === '' || mb_strlen($u) > 30)) {
                $errors['unite'] = 'Unité obligatoire (30 caractères maximum).';
            }
            if (!$id && $cult && $cult['statut'] === 'terminee') {
                $errors['general'] = 'Une culture terminée ne reçoit plus d’intervention.';
            }

            if (!$errors) {
                $data = [$c, $t, $d, $desc, $qr !== '' ? $qr : null, $u];
                if ($id) {
                    $data[] = $id;
                    $q = $this->db->prepare('UPDATE intervention SET culture_id=?, type_intervention=?, date_intervention=?, description=?, quantite=?, unite=? WHERE id=?');
                    $q->execute($data);
                    flash('Intervention modifiée.');
                } else {
                    $q = $this->db->prepare('INSERT INTO intervention (culture_id, type_intervention, date_intervention, description, quantite, unite) VALUES (?, ?, ?, ?, ?, ?)');
                    $q->execute($data);
                    flash('Intervention ajoutée.');
                }
                redirect('interventions-bo');
            }
        }
        $this->render('suivi-intervention-form', compact('target', 'cultures', 'errors'), 'Intervention', 'interventions');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('interventions-bo');
        }
        $q = $this->db->prepare('DELETE FROM intervention WHERE id = ?');
        $q->execute([(int) ($_POST['id'] ?? 0)]);
        flash($q->rowCount() ? 'Intervention supprimée.' : 'Intervention introuvable.', $q->rowCount() ? 'success' : 'danger');
        redirect('interventions-bo');
    }
}
