<?php
require_once __DIR__ . '/../../config/database.php';

/**
 * Module Interventions (Membre 3 - intégré) :
 * CRUD Front Office des interventions (irrigation, fertilisation, traitement, autre) par culture.
 * Utilise les cultures principales de agrismart-updated sans modifier CultureController/IrrigationController.
 */
class InterventionController extends Controller
{
    private PDO $db;
    private const TYPES_INTERVENTION = ['irrigation', 'fertilisation', 'traitement', 'autre'];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Liste des interventions d'une culture (?culture=ID) */
    public function index(): void
    {
        $user = $this->requireLogin();
        $cultureId = (int) ($_GET['culture'] ?? 0);
        if (!$cultureId) {
            $cultures = $this->ownedCultures($user->getId());
            if (!$cultures) {
                flash('Ajoutez d\'abord une culture pour enregistrer des interventions.', 'info');
                redirect('cultures');
            }
            $cultureId = (int) $cultures[0]['id'];
        }
        $culture = $this->findOwnedCulture($cultureId, $user->getId());
        if (!$culture) {
            flash('Culture introuvable.', 'danger');
            redirect('cultures');
        }
        $cultures = $this->ownedCultures($user->getId());
        $stmt = $this->db->prepare(
            'SELECT i.*, c.nom AS culture_nom
             FROM intervention i
             INNER JOIN culture c ON c.id = i.culture_id
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             INNER JOIN exploitation e ON e.id = p.exploitation_id
             WHERE i.culture_id = :cid AND e.agriculteur_id = :uid
             ORDER BY i.date_intervention DESC, i.id DESC'
        );
        $stmt->execute(['cid' => $cultureId, 'uid' => $user->getId()]);
        $interventions = $stmt->fetchAll();
        $this->render('interventions', compact('culture', 'cultures', 'interventions'));
    }

    /** Création ou modification d'une intervention (?culture=ID[&id=ID]) */
    public function form(): void
    {
        $user = $this->requireLogin();
        $cultureId = (int) ($_GET['culture'] ?? $_POST['culture_id'] ?? 0);
        $culture = $this->findOwnedCulture($cultureId, $user->getId());
        if (!$culture) {
            flash('Culture introuvable.', 'danger');
            redirect('cultures');
        }
        $id = (int) ($_GET['id'] ?? 0);
        $intervention = null;
        if ($id) {
            $stmt = $this->db->prepare(
                'SELECT i.* FROM intervention i
                 INNER JOIN culture c ON c.id = i.culture_id
                 INNER JOIN parcelle p ON p.id = c.parcelle_id
                 INNER JOIN exploitation e ON e.id = p.exploitation_id
                 WHERE i.id = :id AND e.agriculteur_id = :uid'
            );
            $stmt->execute(['id' => $id, 'uid' => $user->getId()]);
            $row = $stmt->fetch();
            if (!$row || (int) $row['culture_id'] !== $cultureId) {
                flash('Intervention introuvable.', 'danger');
                redirect('interventions', ['culture' => $cultureId]);
            }
            $intervention = Intervention::fromArray($row);
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $type = (string) ($_POST['type_intervention'] ?? '');
            $date = trim((string) ($_POST['date_intervention'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $qRaw = trim(str_replace(',', '.', (string) ($_POST['quantite'] ?? '')));
            $unite = trim((string) ($_POST['unite'] ?? ''));

            if (!in_array($type, self::TYPES_INTERVENTION, true)) {
                $errors['type_intervention'] = 'Choisissez un type d’intervention.';
            }
            if (!$this->validDate($date) || $date < $culture->getDateSemis()) {
                $errors['date_intervention'] = 'La date doit être valide et ne pas précéder le semis.';
            }
            if (mb_strlen($description) < 5 || mb_strlen($description) > 500) {
                $errors['description'] = 'La description doit contenir entre 5 et 500 caractères.';
            }
            if ($qRaw !== '' && (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $qRaw) || (float) $qRaw <= 0)) {
                $errors['quantite'] = 'La quantité doit être un nombre positif.';
            }
            if ($qRaw !== '' && ($unite === '' || mb_strlen($unite) > 30)) {
                $errors['unite'] = 'Précisez une unité (30 caractères maximum).';
            }
            if (!$id && $culture->getStatut() === 'terminee') {
                $errors['general'] = 'Impossible d’ajouter une intervention à une culture terminée.';
            }

            if (!$errors) {
                $params = [
                    'c'    => $cultureId,
                    't'    => $type,
                    'd'    => $date,
                    'desc' => $description,
                    'q'    => ($qRaw !== '' ? $qRaw : null),
                    'u'    => $unite,
                ];
                if ($id) {
                    $stmt = $this->db->prepare(
                        'UPDATE intervention SET type_intervention=:t, date_intervention=:d, description=:desc, quantite=:q, unite=:u
                         WHERE id=:id AND culture_id=:c'
                    );
                    $params['id'] = $id;
                    $stmt->execute($params);
                    flash('Intervention modifiée.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO intervention (culture_id, type_intervention, date_intervention, description, quantite, unite)
                         VALUES (:c, :t, :d, :desc, :q, :u)'
                    );
                    $stmt->execute($params);
                    flash('Intervention ajoutée.');
                }
                redirect('interventions', ['culture' => $cultureId]);
            }
        }
        $types = self::TYPES_INTERVENTION;
        $this->render('intervention_form', compact('culture', 'intervention', 'errors', 'types'));
    }

    public function delete(): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('cultures');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $cultureId = (int) ($_POST['culture_id'] ?? 0);
        $stmt = $this->db->prepare(
            'DELETE i FROM intervention i
             INNER JOIN culture c ON c.id = i.culture_id
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             INNER JOIN exploitation e ON e.id = p.exploitation_id
             WHERE i.id = :id AND i.culture_id = :cid AND e.agriculteur_id = :uid'
        );
        $stmt->execute(['id' => $id, 'cid' => $cultureId, 'uid' => $user->getId()]);
        flash($stmt->rowCount() ? 'Intervention supprimée.' : 'Intervention introuvable.', $stmt->rowCount() ? 'success' : 'danger');
        redirect('interventions', ['culture' => $cultureId]);
    }

    private function ownedCultures(int $uid): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.nom, p.nom AS parcelle_nom, e.nom AS exploitation_nom
             FROM culture c
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             INNER JOIN exploitation e ON e.id = p.exploitation_id
             WHERE e.agriculteur_id = :uid
             ORDER BY c.date_semis DESC, c.id DESC'
        );
        $stmt->execute(['uid' => $uid]);
        return $stmt->fetchAll();
    }

    private function findOwnedCulture(int $id, int $uid): ?Culture
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, p.nom AS parcelle_nom, e.nom AS exploitation_nom
             FROM culture c
             INNER JOIN parcelle p ON p.id = c.parcelle_id
             INNER JOIN exploitation e ON e.id = p.exploitation_id
             WHERE c.id = :id AND e.agriculteur_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $uid]);
        $row = $stmt->fetch();
        return $row ? Culture::fromArray($row) : null;
    }

    private function validDate(string $date): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
