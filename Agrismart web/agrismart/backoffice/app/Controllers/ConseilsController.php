<?php
require_once __DIR__ . '/../../../config/database.php';

/** Back Office - conseils : validation des conseils « sensibles » avant leur diffusion aux agriculteurs. */
class ConseilsController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Conseils sensibles en attente de validation */
    public function index(): void
    {
        $this->requireAdmin();
        $stmt = $this->db->query('SELECT k.*, u.nom AS expert_nom, c.sujet AS consultation_sujet, ua.nom AS agriculteur_nom
                                  FROM conseil k
                                  JOIN consultation c ON c.id = k.consultation_id
                                  JOIN utilisateur ua ON ua.id = c.agriculteur_id
                                  LEFT JOIN utilisateur u ON u.id = k.expert_id
                                  WHERE k.sensible = 1 AND k.valide = 0
                                  ORDER BY k.date_envoi ASC, k.id ASC');
        $conseils = array_map(fn(array $r) => Conseil::fromArray($r), $stmt->fetchAll());
        $this->render('conseils', compact('conseils'), 'Conseils à valider', 'conseils');
    }

    /** Ajout (?consultation=ID) ou modification (?id=ID) d'un conseil par l'administrateur. */
    public function form(): void
    {
        $this->requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $conseil = null;
        if ($id) {
            $stmt = $this->db->prepare('SELECT * FROM conseil WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $conseil = $row ? Conseil::fromArray($row) : null;
            $consultationId = $conseil ? $conseil->getConsultationId() : 0;
        } else {
            $consultationId = (int) ($_GET['consultation'] ?? 0);
        }
        $stmt = $this->db->prepare('SELECT * FROM consultation WHERE id = :id');
        $stmt->execute(['id' => $consultationId]);
        $row = $stmt->fetch();
        $consultation = $row ? Consultation::fromArray($row) : null;
        if (!$consultation || ($id && !$conseil)) {
            flash('Consultation ou conseil introuvable.', 'danger');
            redirect('consultations');
        }
        if (!$id && $consultation->getStatut() === Consultation::STATUT_CLOTUREE) {   // RM5
            flash('Impossible d\'ajouter un conseil à une consultation clôturée.', 'warning');
            redirect('consultation-show', ['id' => $consultationId]);
        }
        $experts = users()->activeExperts();

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $contenu = trim((string) ($_POST['contenu'] ?? ''));
            $expertId = (int) ($_POST['expert_id'] ?? 0);
            $sensible = !empty($_POST['sensible']);
            $len = mb_strlen($contenu);
            if ($len < 10 || $len > 3000) {
                $errors['contenu'] = 'Le conseil doit contenir entre 10 et 3000 caractères.';
            }
            if ($expertId !== 0 && !in_array($expertId, array_map(fn($u) => $u->getId(), $experts), true)) {
                $errors['expert_id'] = 'Expert invalide.';
            }
            if (!$errors) {
                // RM6 : un conseil non sensible est publié ; un conseil sensible l'est si l'administrateur le valide
                $valide = $sensible ? (!empty($_POST['valide']) ? 1 : 0) : 1;
                $p = ['k' => $consultationId, 'e' => $expertId ?: null, 'c' => $contenu, 's' => $sensible ? 1 : 0, 'v' => $valide];
                if ($id) {
                    $stmt = $this->db->prepare('UPDATE conseil SET expert_id = :e, contenu = :c, sensible = :s, valide = :v WHERE id = :id AND consultation_id = :k');
                    $stmt->execute($p + ['id' => $id]);
                    flash('Conseil modifié.');
                } else {
                    $stmt = $this->db->prepare('INSERT INTO conseil (consultation_id, expert_id, contenu, sensible, valide) VALUES (:k, :e, :c, :s, :v)');
                    $stmt->execute($p);
                    flash('Conseil ajouté.');
                }
                redirect('consultation-show', ['id' => $consultationId]);
            }
        }
        $this->render('conseil-form', compact('consultation', 'conseil', 'experts', 'errors'), $id ? 'Modifier un conseil' : 'Ajouter un conseil', 'consultations');
    }

    public function validate(): void
    {
        $this->requireAdmin();
        $this->postOnly();
        $stmt = $this->db->prepare('UPDATE conseil SET valide = 1 WHERE id = :id AND sensible = 1 AND valide = 0');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Conseil validé : il est maintenant visible par l\'agriculteur.') : flash('Conseil introuvable ou déjà validé.', 'warning');
        $this->back();
    }

    /** Rejet / suppression d'un conseil */
    public function delete(): void
    {
        $this->requireAdmin();
        $this->postOnly();
        $stmt = $this->db->prepare('DELETE FROM conseil WHERE id = :id');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Conseil supprimé.') : flash('Conseil introuvable.', 'danger');
        $this->back();
    }

    private function postOnly(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('conseils');
        }
    }

    /** Retour : détail de la consultation d'où vient l'action, sinon liste des conseils à valider. */
    private function back(): void
    {
        if (($_POST['from'] ?? '') === 'consultation') {
            redirect('consultation-show', ['id' => (int) ($_POST['consultation'] ?? 0)]);
        }
        redirect('conseils');
    }
}
