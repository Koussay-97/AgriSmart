<?php
/**
 * controllers/BusinessRules.php
 * Règles métier PARTAGÉES par le Front Office et le Back Office (mêmes règles des deux côtés).
 * Chaque méthode est une requête SQL préparée qui répond à une question métier ; les contrôleurs décident quoi faire de la réponse.
 * Liste complète et explications : docs/REGLES_METIER.md
 */
require_once __DIR__ . '/../config/database.php';

class BusinessRules
{
    public const MAX_CONSULTATIONS_ACTIVES = 3;       // RM4
    public const MAX_SURFACE_EXPLOITATION   = 1000;   // RM2 (hectares)
    public const MAX_LITRES_PAR_HECTARE     = 100000; // RM8 (litres par irrigation et par hectare)

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---- RM1 : le nom d'une exploitation est unique pour un agriculteur ----
    public function exploitationNameTaken(int $agriculteurId, string $nom, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM exploitation WHERE agriculteur_id = :a AND nom = :n AND id <> :id LIMIT 1');
        $stmt->execute(['a' => $agriculteurId, 'n' => $nom, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    // ---- RM2 : le nom d'une parcelle est unique dans son exploitation, et la surface totale est limitée ----
    public function parcelleNameTaken(int $exploitationId, string $nom, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM parcelle WHERE exploitation_id = :e AND nom = :n AND id <> :id LIMIT 1');
        $stmt->execute(['e' => $exploitationId, 'n' => $nom, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    /** Surface totale (hectares) des parcelles de l'exploitation, en ignorant éventuellement une parcelle (modification). */
    public function exploitationSurface(int $exploitationId, int $exceptParcelleId = 0): float
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(surface), 0) FROM parcelle WHERE exploitation_id = :e AND id <> :id');
        $stmt->execute(['e' => $exploitationId, 'id' => $exceptParcelleId]);
        return (float) $stmt->fetchColumn();
    }

    // ---- RM3 : on ne supprime pas une parcelle / exploitation qui a encore des irrigations planifiées ----
    public function plannedIrrigationsOnParcelle(int $parcelleId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM irrigation i JOIN culture c ON c.id = i.culture_id WHERE c.parcelle_id = :p AND i.statut = 'planifiee'");
        $stmt->execute(['p' => $parcelleId]);
        return (int) $stmt->fetchColumn();
    }

    public function plannedIrrigationsOnExploitation(int $exploitationId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM irrigation i JOIN culture c ON c.id = i.culture_id JOIN parcelle p ON p.id = c.parcelle_id
                                    WHERE p.exploitation_id = :e AND i.statut = 'planifiee'");
        $stmt->execute(['e' => $exploitationId]);
        return (int) $stmt->fetchColumn();
    }

    // ---- RM4 : un agriculteur a au plus 3 consultations non clôturées en même temps ----
    public function activeConsultations(int $agriculteurId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM consultation WHERE agriculteur_id = :a AND statut <> 'cloturee'");
        $stmt->execute(['a' => $agriculteurId]);
        return (int) $stmt->fetchColumn();
    }

    // ---- RM7 : deux cultures ne se chevauchent pas sur la même parcelle ----
    public function cultureOverlap(int $parcelleId, string $semis, ?string $recolte, int $exceptId = 0): bool
    {
        $end = $recolte ?: '9999-12-31';   // sans date de récolte : culture en place sans limite (ex. oliviers)
        $stmt = $this->db->prepare("SELECT id FROM culture WHERE parcelle_id = :p AND id <> :id
                                    AND date_semis <= :fin AND COALESCE(date_recolte, '9999-12-31') >= :debut LIMIT 1");
        $stmt->execute(['p' => $parcelleId, 'id' => $exceptId, 'fin' => $end, 'debut' => $semis]);
        return (bool) $stmt->fetch();
    }

    /**
     * ---- RM8 : règles d'une irrigation ----
     *  - la date est comprise entre le semis et la récolte de la culture ;
     *  - la quantité d'eau ne dépasse pas 100 000 L par hectare de la parcelle.
     * @return array erreurs par champ (vide = conforme)
     */
    public function irrigationErrors(int $cultureId, string $date, float $litres): array
    {
        $stmt = $this->db->prepare('SELECT c.date_semis, c.date_recolte, p.surface FROM culture c JOIN parcelle p ON p.id = c.parcelle_id WHERE c.id = :id');
        $stmt->execute(['id' => $cultureId]);
        $c = $stmt->fetch();
        if (!$c) {
            return ['culture_id' => 'Culture introuvable.'];
        }
        $errors = [];
        if ($date < $c['date_semis']) {
            $errors['date_irrigation'] = 'La date précède le semis de la culture (' . $c['date_semis'] . ').';
        } elseif (!empty($c['date_recolte']) && $date > $c['date_recolte']) {
            $errors['date_irrigation'] = 'La date est postérieure à la récolte de la culture (' . $c['date_recolte'] . ').';
        }
        $max = (float) $c['surface'] * self::MAX_LITRES_PAR_HECTARE;
        if ($litres > $max) {
            $errors['quantite_eau'] = 'Quantité excessive : maximum ' . number_format($max, 0, ',', ' ') . ' L pour cette parcelle (' . self::MAX_LITRES_PAR_HECTARE . ' L par hectare).';
        }
        return $errors;
    }
}
