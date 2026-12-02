<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../controllers/BusinessRules.php';

/**
 * Back Office - Suivi agricole (Membre 3) : CRUD complet des Cultures et des Irrigations (2 entités liées : 1 culture -> n irrigations).
 * Mêmes règles métier que le Front Office (BusinessRules : RM7, RM8).
 */
class SuiviController extends Controller
{
    private PDO $db;
    private BusinessRules $rules;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->rules = new BusinessRules();
    }

    // ===================== CULTURES =====================
    public function index(): void
    {
        $this->requireAdmin();
        $stats = [
            'cultures'    => (int) $this->db->query('SELECT COUNT(*) FROM culture')->fetchColumn(),
            'irrigations' => (int) $this->db->query('SELECT COUNT(*) FROM irrigation')->fetchColumn(),
            'planifiees'  => (int) $this->db->query("SELECT COUNT(*) FROM irrigation WHERE statut = 'planifiee'")->fetchColumn(),
            'eau'         => (float) $this->db->query("SELECT COALESCE(SUM(quantite_eau), 0) FROM irrigation WHERE statut = 'realisee'")->fetchColumn(),
        ];
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = "SELECT c.*, p.nom AS parcelle_nom, e.nom AS exploitation_nom, u.nom AS agriculteur_nom,
                       COALESCE((SELECT SUM(i.quantite_eau) FROM irrigation i WHERE i.culture_id = c.id AND i.statut = 'realisee'), 0) AS eau_totale
                FROM culture c
                JOIN parcelle p ON p.id = c.parcelle_id
                JOIN exploitation e ON e.id = p.exploitation_id
                JOIN utilisateur u ON u.id = e.agriculteur_id ";
        $params = [];
        if ($q !== '') {
            $sql .= 'WHERE c.nom LIKE :q1 OR u.nom LIKE :q2 ';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params = ['q1' => $like, 'q2' => $like];
        }
        $stmt = $this->db->prepare($sql . 'ORDER BY c.date_semis DESC, c.id DESC');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $cultures = array_map(fn(array $r) => Culture::fromArray($r), $rows);
        $proprietaires = [];
        foreach ($rows as $r) {
            $proprietaires[(int) $r['id']] = $r['agriculteur_nom'];
        }
        $this->render('suivi', compact('stats', 'cultures', 'proprietaires', 'q'), 'Suivi agricole', 'suivi');
    }

    public function cultureForm(): void
    {
        $this->requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $culture = null;
        if ($id) {
            $stmt = $this->db->prepare('SELECT * FROM culture WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $culture = $row ? Culture::fromArray($row) : null;
            if (!$culture) {
                flash('Culture introuvable.', 'danger');
                redirect('suivi');
            }
        }
        $parcelles = $this->allParcelles();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim((string) ($_POST['nom'] ?? ''));
            $parcelleId = (int) ($_POST['parcelle_id'] ?? 0);
            $semis = trim((string) ($_POST['date_semis'] ?? ''));
            $recolte = trim((string) ($_POST['date_recolte'] ?? ''));
            $len = mb_strlen($nom);
            if ($len < 2 || $len > 100) {
                $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
            }
            if (!in_array($parcelleId, array_map(fn($p) => (int) $p['id'], $parcelles), true)) {
                $errors['parcelle_id'] = 'Choisissez une parcelle.';
            }
            if (!self::isDate($semis)) {
                $errors['date_semis'] = 'Date de semis invalide.';
            }
            if ($recolte !== '') {
                if (!self::isDate($recolte)) {
                    $errors['date_recolte'] = 'Date de récolte invalide.';
                } elseif (self::isDate($semis) && $recolte < $semis) {
                    $errors['date_recolte'] = 'La récolte ne peut pas précéder le semis.';
                }
            }
            if (!$errors && $this->rules->cultureOverlap($parcelleId, $semis, $recolte !== '' ? $recolte : null, $id)) {
                $errors['parcelle_id'] = 'Cette parcelle porte déjà une culture sur cette période.';   // RM7
            }
            if (!$errors) {
                $r = $recolte !== '' ? $recolte : null;
                if ($id) {
                    $stmt = $this->db->prepare('UPDATE culture SET parcelle_id = :p, nom = :n, date_semis = :s, date_recolte = :r WHERE id = :id');
                    $stmt->execute(['p' => $parcelleId, 'n' => $nom, 's' => $semis, 'r' => $r, 'id' => $id]);
                    flash('Culture modifiée.');
                } else {
                    $stmt = $this->db->prepare('INSERT INTO culture (parcelle_id, nom, date_semis, date_recolte) VALUES (:p, :n, :s, :r)');
                    $stmt->execute(['p' => $parcelleId, 'n' => $nom, 's' => $semis, 'r' => $r]);
                    flash('Culture ajoutée.');
                }
                redirect('suivi');
            }
        }
        $this->render('culture-form', compact('culture', 'parcelles', 'errors'), $id ? 'Modifier une culture' : 'Ajouter une culture', 'suivi');
    }

    public function cultureDelete(): void
    {
        $this->requireAdmin();
        $this->postOnly('suivi');
        $stmt = $this->db->prepare('DELETE FROM culture WHERE id = :id');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Culture supprimée (ainsi que ses irrigations).') : flash('Culture introuvable.', 'danger');
        redirect('suivi');
    }

    // ===================== IRRIGATIONS =====================
    public function irrigations(): void
    {
        $this->requireAdmin();
        $cultureId = (int) ($_GET['culture'] ?? 0);
        $statut = (string) ($_GET['statut'] ?? '');
        $where = [];
        $params = [];
        if ($cultureId) {
            $where[] = 'i.culture_id = :c';
            $params['c'] = $cultureId;
        }
        if (in_array($statut, Irrigation::STATUTS, true)) {
            $where[] = 'i.statut = :s';
            $params['s'] = $statut;
        } else {
            $statut = '';
        }
        $sql = 'SELECT i.*, c.nom AS culture_nom, p.nom AS parcelle_nom, u.nom AS agriculteur_nom
                FROM irrigation i
                JOIN culture c ON c.id = i.culture_id
                JOIN parcelle p ON p.id = c.parcelle_id
                JOIN exploitation e ON e.id = p.exploitation_id
                JOIN utilisateur u ON u.id = e.agriculteur_id '
             . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '') . 'ORDER BY i.date_irrigation DESC, i.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $irrigations = array_map(fn(array $r) => Irrigation::fromArray($r), $rows);
        $proprietaires = [];
        foreach ($rows as $r) {
            $proprietaires[(int) $r['id']] = $r['agriculteur_nom'];
        }
        $cultures = $this->allCultures();
        $this->render('irrigations', compact('irrigations', 'proprietaires', 'cultures', 'cultureId', 'statut'), 'Irrigations', 'irrigations');
    }

    public function irrigationForm(): void
    {
        $this->requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $irrigation = null;
        if ($id) {
            $stmt = $this->db->prepare('SELECT * FROM irrigation WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $irrigation = $row ? Irrigation::fromArray($row) : null;
            if (!$irrigation) {
                flash('Irrigation introuvable.', 'danger');
                redirect('irrigations');
            }
        }
        $cultures = $this->allCultures();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cultureId = (int) ($_POST['culture_id'] ?? 0);
            $date = trim((string) ($_POST['date_irrigation'] ?? ''));
            $quantite = trim(str_replace(',', '.', (string) ($_POST['quantite_eau'] ?? '')));
            $methode = (string) ($_POST['methode'] ?? '');
            $dureeRaw = trim((string) ($_POST['duree'] ?? ''));
            $statut = (string) ($_POST['statut'] ?? '');
            if (!in_array($cultureId, array_map(fn($c) => (int) $c['id'], $cultures), true)) {
                $errors['culture_id'] = 'Choisissez une culture.';
            }
            if (!self::isDate($date)) {
                $errors['date_irrigation'] = 'Date invalide.';
            }
            if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $quantite) || (float) $quantite <= 0) {
                $errors['quantite_eau'] = 'Quantité d\'eau invalide (litres, nombre positif, 2 décimales maximum).';
            }
            if (!in_array($methode, Irrigation::METHODES, true)) {
                $errors['methode'] = 'Choisissez une méthode.';
            }
            if (!preg_match('/^\d{1,4}$/', $dureeRaw) || (int) $dureeRaw < 1 || (int) $dureeRaw > 1440) {
                $errors['duree'] = 'Durée : entier entre 1 et 1440 minutes.';
            }
            if (!in_array($statut, Irrigation::STATUTS, true)) {
                $errors['statut'] = 'Choisissez un statut.';
            }
            if (!isset($errors['date_irrigation']) && $statut === Irrigation::STATUT_REALISEE && $date > date('Y-m-d')) {
                $errors['date_irrigation'] = 'Une irrigation réalisée ne peut pas avoir une date dans le futur.';
            }
            if (!$errors) {
                $errors += $this->rules->irrigationErrors($cultureId, $date, (float) $quantite);   // RM8
            }
            if (!$errors) {
                $params = ['c' => $cultureId, 'd' => $date, 'q' => $quantite, 'm' => $methode, 'u' => (int) $dureeRaw, 's' => $statut];
                if ($id) {
                    $stmt = $this->db->prepare('UPDATE irrigation SET culture_id = :c, date_irrigation = :d, quantite_eau = :q, methode = :m, duree = :u, statut = :s WHERE id = :id');
                    $stmt->execute($params + ['id' => $id]);
                    flash('Irrigation modifiée.');
                } else {
                    $stmt = $this->db->prepare('INSERT INTO irrigation (culture_id, date_irrigation, quantite_eau, methode, duree, statut) VALUES (:c, :d, :q, :m, :u, :s)');
                    $stmt->execute($params);
                    flash('Irrigation ajoutée.');
                }
                redirect('irrigations');
            }
        }
        $this->render('irrigation-form', compact('irrigation', 'cultures', 'errors'), $id ? 'Modifier une irrigation' : 'Ajouter une irrigation', 'irrigations');
    }

    public function irrigationDone(): void
    {
        $this->requireAdmin();
        $this->postOnly('irrigations');
        $stmt = $this->db->prepare("UPDATE irrigation SET statut = 'realisee', date_irrigation = LEAST(date_irrigation, CURDATE()) WHERE id = :id AND statut = 'planifiee'");
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Irrigation marquée comme réalisée.') : flash('Irrigation introuvable ou déjà réalisée.', 'warning');
        redirect('irrigations');
    }

    public function irrigationDelete(): void
    {
        $this->requireAdmin();
        $this->postOnly('irrigations');
        $stmt = $this->db->prepare('DELETE FROM irrigation WHERE id = :id');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        $stmt->rowCount() > 0 ? flash('Irrigation supprimée.') : flash('Irrigation introuvable.', 'danger');
        redirect('irrigations');
    }

    // ---- accès aux données ----
    private function allParcelles(): array
    {
        return $this->db->query('SELECT p.id, p.nom, e.nom AS exploitation_nom, u.nom AS agriculteur_nom
                                 FROM parcelle p JOIN exploitation e ON e.id = p.exploitation_id JOIN utilisateur u ON u.id = e.agriculteur_id
                                 ORDER BY u.nom ASC, e.nom ASC, p.nom ASC')->fetchAll();
    }

    private function allCultures(): array
    {
        return $this->db->query('SELECT c.id, c.nom, p.nom AS parcelle_nom, u.nom AS agriculteur_nom
                                 FROM culture c JOIN parcelle p ON p.id = c.parcelle_id JOIN exploitation e ON e.id = p.exploitation_id JOIN utilisateur u ON u.id = e.agriculteur_id
                                 ORDER BY u.nom ASC, c.nom ASC')->fetchAll();
    }

    private function postOnly(string $backPage): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect($backPage);
        }
    }

    private static function isDate(string $s): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s;
    }
}
