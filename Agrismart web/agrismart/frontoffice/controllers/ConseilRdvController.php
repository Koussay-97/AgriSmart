<?php
/**
 * frontoffice/controllers/ConseilRdvController.php
 * CRUD des conseils liés à un rendez-vous (table conseil_rdv).
 * Distinct de ConseilController (liés aux consultations).
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/RendezVousController.php';

class ConseilRdvController extends Controller
{
    private PDO $db;
    private RendezVousController $rdvCtrl;

    public function __construct()
    {
        $this->db      = Database::getConnexion();
        $this->rdvCtrl = new RendezVousController();
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $rdv  = $this->ownedRdv((int) ($_GET['rdv'] ?? 0), $user);
        $this->render('conseils_rdv', compact('rdv'));
    }

    public function form(): void
    {
        $user    = $this->requireLogin();
        $rdv     = $this->ownedRdv((int) ($_GET['rdv'] ?? $_POST['rdv_id'] ?? 0), $user);
        $id      = (int) ($_GET['id'] ?? 0);
        $conseil = null;

        if ($id) {
            foreach ($rdv->getConseils() as $c) {
                if ($c->getId() === $id) {
                    $conseil = $c;
                }
            }
            if (!$conseil) {
                flash('Conseil introuvable.', 'danger');
                redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
            }
        }

        if (!$id && !$rdv->peutAjouterConseil()) {
            flash('Impossible d\'ajouter un conseil à un rendez-vous annulé.', 'danger');
            redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titre     = trim((string) ($_POST['titre']      ?? ''));
            $contenu   = trim((string) ($_POST['contenu']    ?? ''));
            $priorite  = (string) ($_POST['priorite'] ?? 'moyenne');
            $dateSuivi = trim((string) ($_POST['date_suivi'] ?? ''));
            $applique  = !empty($_POST['applique']) ? 1 : 0;

            if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
                $errors['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
            }
            if (mb_strlen($contenu) < 10 || mb_strlen($contenu) > 2000) {
                $errors['contenu'] = 'Le contenu doit contenir entre 10 et 2 000 caractères.';
            }
            if (!in_array($priorite, ConseilRdv::PRIORITES, true)) {
                $errors['priorite'] = 'Priorité invalide.';
            }
            if ($dateSuivi !== '' && !$this->validerDate($dateSuivi)) {
                $errors['date_suivi'] = 'Format de date invalide (attendu : AAAA-MM-JJ).';
            }

            if (!$errors) {
                $dtSuivi = $dateSuivi !== '' ? $dateSuivi : null;
                if ($id) {
                    $stmt = $this->db->prepare(
                        'UPDATE conseil_rdv SET titre=:ti, contenu=:co, priorite=:pr, date_suivi=:ds, applique=:ap
                         WHERE id=:id AND rendez_vous_id=:rdv'
                    );
                    $stmt->execute([
                        'ti' => $titre, 'co' => $contenu, 'pr' => $priorite,
                        'ds' => $dtSuivi, 'ap' => $applique, 'id' => $id, 'rdv' => $rdv->getId(),
                    ]);
                    flash('Conseil modifié.');
                } else {
                    if (!$rdv->peutAjouterConseil()) {
                        flash('Impossible d\'ajouter un conseil à un rendez-vous annulé.', 'danger');
                        redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
                    }
                    $stmt = $this->db->prepare(
                        'INSERT INTO conseil_rdv (rendez_vous_id, titre, contenu, priorite, date_suivi, applique)
                         VALUES (:rdv, :ti, :co, :pr, :ds, :ap)'
                    );
                    $stmt->execute([
                        'rdv' => $rdv->getId(), 'ti' => $titre, 'co' => $contenu,
                        'pr'  => $priorite,     'ds' => $dtSuivi, 'ap' => $applique,
                    ]);
                    flash('Conseil ajouté.');
                }
                redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
            }
        }

        $priorites = ConseilRdv::PRIORITES;
        $this->render('conseil_rdv_form', compact('rdv', 'conseil', 'errors', 'priorites'));
    }

    public function delete(): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('rendez-vous');
        }
        $rdv = $this->ownedRdv((int) ($_POST['rdv_id'] ?? 0), $user);
        $id  = (int) ($_POST['id'] ?? 0);

        $stmt = $this->db->prepare('SELECT applique FROM conseil_rdv WHERE id=:id AND rendez_vous_id=:rdv LIMIT 1');
        $stmt->execute(['id' => $id, 'rdv' => $rdv->getId()]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('Conseil introuvable.', 'danger');
            redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
        }
        if ((bool) $row['applique']) {
            flash('Ce conseil est marqué comme appliqué. Décochez-le avant de le supprimer.', 'warning');
            redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
        }

        $stmt = $this->db->prepare('DELETE FROM conseil_rdv WHERE id=:id AND rendez_vous_id=:rdv');
        $stmt->execute(['id' => $id, 'rdv' => $rdv->getId()]);
        flash('Conseil supprimé.');
        redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
    }

    public function toggle(): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('rendez-vous');
        }
        $rdv = $this->ownedRdv((int) ($_POST['rdv_id'] ?? 0), $user);
        $id  = (int) ($_POST['id'] ?? 0);
        $val = !empty($_POST['applique']) ? 1 : 0;

        $stmt = $this->db->prepare('UPDATE conseil_rdv SET applique=:ap WHERE id=:id AND rendez_vous_id=:rdv');
        $stmt->execute(['ap' => $val, 'id' => $id, 'rdv' => $rdv->getId()]);
        flash($val ? 'Conseil marqué comme appliqué.' : 'Conseil démarqué.');
        redirect('conseils-rdv', ['rdv' => $rdv->getId()]);
    }

    private function ownedRdv(int $id, Agriculteur $user): RendezVous
    {
        $rdv = $id ? $this->rdvCtrl->findOwned($id, $user->getId()) : null;
        if (!$rdv) {
            flash('Rendez-vous introuvable.', 'danger');
            redirect('rendez-vous');
        }
        return $rdv;
    }

    private function validerDate(string $v): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }
}
