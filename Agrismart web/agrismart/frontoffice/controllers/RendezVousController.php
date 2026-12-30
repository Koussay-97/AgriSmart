<?php
/**
 * frontoffice/controllers/RendezVousController.php
 * CRUD des rendez-vous de l'agriculteur connecté.
 * Utilise la table conseil_rdv et le modèle ConseilRdv (distinct de Consultation/Conseil).
 */
require_once __DIR__ . '/../../config/database.php';

class RendezVousController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $rendezVous = $this->listFor($user->getId());
        $this->render('rendez_vous', compact('rendezVous'));
    }

    public function form(): void
    {
        $user = $this->requireLogin();
        $id   = (int) ($_GET['id'] ?? 0);
        $rdv  = $id ? $this->findOwned($id, $user->getId()) : null;

        if ($id && !$rdv) {
            flash('Rendez-vous introuvable.', 'danger');
            redirect('rendez-vous');
        }

        if ($rdv && !$rdv->peutEtreModifie()) {
            flash('Ce rendez-vous ne peut plus être modifié (statut : ' . $rdv->getStatutLabel() . ').', 'warning');
            redirect('rendez-vous');
        }

        $errors = [];
        $experts = $this->listExperts();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $expertNom  = trim((string) ($_POST['expert_nom']  ?? ''));
            $dateHeure  = trim((string) ($_POST['date_heure']  ?? ''));
            $sujet      = trim((string) ($_POST['sujet']       ?? ''));
            $lieu       = trim((string) ($_POST['lieu']        ?? ''));
            $statut     = (string) ($_POST['statut'] ?? 'en_attente');
            $notes      = trim((string) ($_POST['notes']       ?? ''));

            if (mb_strlen($expertNom) < 2 || mb_strlen($expertNom) > 100) {
                $errors['expert_nom'] = 'Le nom de l\'expert doit contenir entre 2 et 100 caractères.';
            }
            if (!$this->validerDateHeure($dateHeure)) {
                $errors['date_heure'] = 'Date et heure obligatoires (format attendu : JJ/MM/AAAA HH:MM ou AAAA-MM-JJ HH:MM).';
            } else {
                if (!$id && strtotime($this->normaliserDateHeure($dateHeure)) < time()) {
                    $errors['date_heure'] = 'La date du rendez-vous ne peut pas être dans le passé.';
                }
            }
            if ($rdv && $statut === 'annule') {
                $errAnnulation = $rdv->validerAnnulation($notes);
                if ($errAnnulation !== '') {
                    $errors['notes'] = $errAnnulation;
                }
            }
            if (mb_strlen($sujet) < 5 || mb_strlen($sujet) > 255) {
                $errors['sujet'] = 'Le sujet doit contenir entre 5 et 255 caractères.';
            }
            if (mb_strlen($lieu) > 150) {
                $errors['lieu'] = 'Le lieu ne peut pas dépasser 150 caractères.';
            }
            if (!in_array($statut, RendezVous::STATUTS, true)) {
                $errors['statut'] = 'Statut invalide.';
            }
            if (mb_strlen($notes) > 1000) {
                $errors['notes'] = 'Les notes ne peuvent pas dépasser 1 000 caractères.';
            }

            if (!$errors) {
                $dtNormalisee = $this->normaliserDateHeure($dateHeure);
                $sqlDoublon = 'SELECT COUNT(*) FROM rendez_vous WHERE agriculteur_id = :a AND date_heure = :dh';
                $paramsDoublon = ['a' => $user->getId(), 'dh' => $dtNormalisee];
                if ($id) {
                    $sqlDoublon .= ' AND id != :id';
                    $paramsDoublon['id'] = $id;
                }
                $stmtDoublon = $this->db->prepare($sqlDoublon);
                $stmtDoublon->execute($paramsDoublon);
                if ((int) $stmtDoublon->fetchColumn() > 0) {
                    $errors['date_heure'] = 'Vous avez déjà un rendez-vous prévu à cette date et heure. Choisissez un autre créneau.';
                }
            }

            if (!$errors) {
                $dtNormalisee = $this->normaliserDateHeure($dateHeure);
                if ($id) {
                    $stmt = $this->db->prepare(
                        'UPDATE rendez_vous SET expert_nom=:en, date_heure=:dh, sujet=:su, lieu=:li, statut=:st, notes=:no
                         WHERE id=:id AND agriculteur_id=:a'
                    );
                    $stmt->execute([
                        'en' => $expertNom, 'dh' => $dtNormalisee, 'su' => $sujet,
                        'li' => $lieu,      'st' => $statut,       'no' => $notes,
                        'id' => $id,        'a'  => $user->getId(),
                    ]);
                    flash('Rendez-vous modifié avec succès.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO rendez_vous (agriculteur_id, expert_nom, date_heure, sujet, lieu, statut, notes)
                         VALUES (:a, :en, :dh, :su, :li, :st, :no)'
                    );
                    $stmt->execute([
                        'a'  => $user->getId(), 'en' => $expertNom, 'dh' => $dtNormalisee,
                        'su' => $sujet,         'li' => $lieu,      'st' => 'en_attente', 'no' => $notes,
                    ]);
                    flash('Rendez-vous créé avec succès.');
                }
                redirect('rendez-vous');
            }
        }

        $statuts = RendezVous::STATUTS;
        $this->render('rendez_vous_form', compact('rdv', 'errors', 'statuts', 'experts'));
    }

    public function delete(): void
    {
        $user = $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('rendez-vous');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $this->db->prepare('DELETE FROM rendez_vous WHERE id=:id AND agriculteur_id=:a');
        $stmt->execute(['id' => $id, 'a' => $user->getId()]);
        if ($stmt->rowCount() > 0) {
            flash('Rendez-vous supprimé (ainsi que ses conseils associés).');
        } else {
            flash('Rendez-vous introuvable.', 'danger');
        }
        redirect('rendez-vous');
    }

    /** @return RendezVous[] */
    public function listFor(int $agriculteurId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM rendez_vous WHERE agriculteur_id=:a ORDER BY date_heure DESC');
        $stmt->execute(['a' => $agriculteurId]);
        $list = array_map(fn(array $r) => RendezVous::fromArray($r), $stmt->fetchAll());
        $this->attachConseils($list);
        return $list;
    }

    public function findOwned(int $id, int $agriculteurId): ?RendezVous
    {
        $stmt = $this->db->prepare('SELECT * FROM rendez_vous WHERE id=:id AND agriculteur_id=:a LIMIT 1');
        $stmt->execute(['id' => $id, 'a' => $agriculteurId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $rdv = RendezVous::fromArray($row);
        $list = [$rdv];
        $this->attachConseils($list);
        return $rdv;
    }

    /** @param RendezVous[] $list */
    private function attachConseils(array $list): void
    {
        if (!$list) {
            return;
        }
        $ids   = array_map(fn(RendezVous $r) => $r->getId(), $list);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = $this->db->prepare(
            'SELECT * FROM conseil_rdv WHERE rendez_vous_id IN (' . $marks . ') ORDER BY priorite DESC, id ASC'
        );
        $stmt->execute($ids);
        $byRdv = [];
        foreach ($stmt->fetchAll() as $row) {
            $byRdv[(int) $row['rendez_vous_id']][] = ConseilRdv::fromArray($row);
        }
        foreach ($list as $rdv) {
            $rdv->setConseils($byRdv[$rdv->getId()] ?? []);
        }
    }

    /** Liste des noms d'experts enregistrés pour aider à la saisie. */
    private function listExperts(): array
    {
        $stmt = $this->db->query("SELECT nom, specialite FROM utilisateur WHERE role = 'expert' AND actif = 1 ORDER BY nom ASC");
        return $stmt->fetchAll();
    }

    private function validerDateHeure(string $v): bool
    {
        if ($v === '') {
            return false;
        }
        return (bool) strtotime($this->normaliserDateHeure($v));
    }

    private function normaliserDateHeure(string $v): string
    {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})\s(\d{2}:\d{2})$#', trim($v), $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]} {$m[4]}";
        }
        return str_replace('T', ' ', $v);
    }
}
