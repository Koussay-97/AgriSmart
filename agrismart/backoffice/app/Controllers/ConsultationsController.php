<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../controllers/BusinessRules.php';

/** Back Office - consultations : liste globale, détail, affectation à un expert, suppression. */
class ConsultationsController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $statut = (string) ($_GET['statut'] ?? '');
        $expertId = (int) ($_GET['expert'] ?? 0);
        $where = [];
        $params = [];
        if (in_array($statut, Consultation::STATUTS, true)) {
            $where[] = 'c.statut = :s';
            $params['s'] = $statut;
        }
        if ($expertId) {
            $where[] = 'c.expert_id = :e';
            $params['e'] = $expertId;
        }
        $sql = $this->select() . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '') . 'ORDER BY c.date_demande DESC, c.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $consultations = array_map(fn(array $r) => Consultation::fromArray($r), $stmt->fetchAll());
        $experts = users()->activeExperts();
        $this->render('consultations', compact('consultations', 'experts', 'statut', 'expertId'), 'Consultations', 'consultations');
    }

    public function show(): void
    {
        $this->requireAdmin();
        $stmt = $this->db->prepare($this->select() . 'WHERE c.id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('Consultation introuvable.', 'danger');
            redirect('consultations');
        }
        $consultation = Consultation::fromArray($row);
        $stmt = $this->db->prepare('SELECT k.*, u.nom AS expert_nom FROM conseil k LEFT JOIN utilisateur u ON u.id = k.expert_id WHERE k.consultation_id = :c ORDER BY k.date_envoi ASC, k.id ASC');
        $stmt->execute(['c' => $consultation->getId()]);
        $conseils = array_map(fn(array $r) => Conseil::fromArray($r), $stmt->fetchAll());
        $experts = users()->activeExperts();
        $this->render('consultation-show', compact('consultation', 'conseils', 'experts'), 'Détail consultation', 'consultations');
    }

    /** Ajout (au nom d'un agriculteur) ou modification complète d'une consultation. */
    public function form(): void
    {
        $this->requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $target = null;
        if ($id) {
            $stmt = $this->db->prepare('SELECT * FROM consultation WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $target = $row ? Consultation::fromArray($row) : null;
            if (!$target) {
                flash('Consultation introuvable.', 'danger');
                redirect('consultations');
            }
        }
        $agriculteurs = users()->listByRole(Utilisateur::ROLE_AGRICULTEUR);
        $experts = users()->activeExperts();
        $exploitations = $this->db->query('SELECT id, nom, agriculteur_id FROM exploitation ORDER BY nom ASC')->fetchAll();

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $agriId = (int) ($_POST['agriculteur_id'] ?? 0);
            $expertId = (int) ($_POST['expert_id'] ?? 0);
            $exploitationId = (int) ($_POST['exploitation_id'] ?? 0);
            $sujet = trim((string) ($_POST['sujet'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $statut = (string) ($_POST['statut'] ?? '');

            if (!in_array($agriId, array_map(fn($u) => $u->getId(), $agriculteurs), true)) {
                $errors['agriculteur_id'] = 'Choisissez un agriculteur.';
            }
            $len = mb_strlen($sujet);
            if ($len < 5 || $len > 150) {
                $errors['sujet'] = 'Le sujet doit contenir entre 5 et 150 caractères.';
            }
            $len = mb_strlen($description);
            if ($len < 10 || $len > 2000) {
                $errors['description'] = 'La description doit contenir entre 10 et 2000 caractères.';
            }
            if (!in_array($statut, Consultation::STATUTS, true)) {
                $errors['statut'] = 'Statut invalide.';
            }
            if ($expertId !== 0 && !in_array($expertId, array_map(fn($u) => $u->getId(), $experts), true)) {
                $errors['expert_id'] = 'Expert invalide.';
            }
            if ($exploitationId !== 0) {
                $ok = false;
                foreach ($exploitations as $x) {
                    if ((int) $x['id'] === $exploitationId && (int) $x['agriculteur_id'] === $agriId) {
                        $ok = true;
                    }
                }
                if (!$ok) {
                    $errors['exploitation_id'] = 'Cette exploitation n\'appartient pas à cet agriculteur.';
                }
            }
            // RM6 : cohérence statut / expert
            if (!isset($errors['statut']) && !isset($errors['expert_id'])) {
                if ($statut === Consultation::STATUT_EN_COURS && $expertId === 0) {
                    $errors['expert_id'] = 'Une consultation « en cours » doit avoir un expert.';
                } elseif ($statut === Consultation::STATUT_OUVERTE && $expertId !== 0) {
                    $errors['statut'] = 'Une consultation « ouverte » n\'a pas d\'expert : choisissez « en cours » ou retirez l\'expert.';
                }
            }
            // RM4 : au plus 3 consultations non clôturées par agriculteur (à la création)
            if (!$errors && !$id && $statut !== Consultation::STATUT_CLOTUREE
                && (new BusinessRules())->activeConsultations($agriId) >= BusinessRules::MAX_CONSULTATIONS_ACTIVES) {
                $errors['agriculteur_id'] = 'Cet agriculteur a déjà ' . BusinessRules::MAX_CONSULTATIONS_ACTIVES . ' consultations non clôturées.';
            }
            if (!$errors) {
                $params = ['a' => $agriId, 'e' => $expertId ?: null, 'x' => $exploitationId ?: null, 's' => $sujet, 'd' => $description, 'st' => $statut];
                if ($id) {
                    $stmt = $this->db->prepare('UPDATE consultation SET agriculteur_id = :a, expert_id = :e, exploitation_id = :x, sujet = :s, description = :d, statut = :st WHERE id = :id');
                    $stmt->execute($params + ['id' => $id]);
                    flash('Consultation modifiée.');
                    redirect('consultation-show', ['id' => $id]);
                }
                $stmt = $this->db->prepare('INSERT INTO consultation (agriculteur_id, expert_id, exploitation_id, sujet, description, statut) VALUES (:a, :e, :x, :s, :d, :st)');
                $stmt->execute($params);
                flash('Consultation ajoutée.');
                redirect('consultation-show', ['id' => (int) $this->db->lastInsertId()]);
            }
        }
        $this->render('consultation-form', compact('target', 'agriculteurs', 'experts', 'exploitations', 'errors'), $id ? 'Modifier une consultation' : 'Ajouter une consultation', 'consultations');
    }

    /** Affecte (ou retire) l'expert d'une consultation. expert_id = 0 : consultation remise « ouverte ». */
    public function assign(): void
    {
        $this->requireAdmin();
        $this->postOnly();
        $id = (int) ($_POST['id'] ?? 0);
        $expertId = (int) ($_POST['expert_id'] ?? 0);
        if ($expertId === 0) {
            $stmt = $this->db->prepare("UPDATE consultation SET expert_id = NULL, statut = 'ouverte' WHERE id = :id AND statut <> 'cloturee'");
            $stmt->execute(['id' => $id]);
        } else {
            $ids = array_map(fn($x) => $x->getId(), users()->activeExperts());
            if (!in_array($expertId, $ids, true)) {
                flash('Expert invalide.', 'danger');
                redirect('consultation-show', ['id' => $id]);
            }
            $stmt = $this->db->prepare("UPDATE consultation SET expert_id = :e, statut = 'en_cours' WHERE id = :id AND statut <> 'cloturee'");
            $stmt->execute(['e' => $expertId, 'id' => $id]);
        }
        $stmt->rowCount() > 0 ? flash('Affectation mise à jour.') : flash('Aucun changement (consultation clôturée ou déjà affectée à cet expert).', 'warning');
        redirect('consultation-show', ['id' => $id]);
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $this->postOnly();
        $stmt = $this->db->prepare('DELETE FROM consultation WHERE id = :id');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Consultation supprimée.') : flash('Consultation introuvable.', 'danger');
        redirect('consultations');
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('consultations');
        }
    }

    private function select(): string
    {
        return 'SELECT c.*, ua.nom AS agriculteur_nom, ue.nom AS expert_nom, ex.nom AS exploitation_nom,
                       (SELECT COUNT(*) FROM conseil k WHERE k.consultation_id = c.id) AS nb_conseils
                FROM consultation c
                JOIN utilisateur ua ON ua.id = c.agriculteur_id
                LEFT JOIN utilisateur ue ON ue.id = c.expert_id
                LEFT JOIN exploitation ex ON ex.id = c.exploitation_id ';
    }
}
