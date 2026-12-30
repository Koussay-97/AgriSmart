<?php
/**
 * models/RendezVous.php
 * Modèle pur : attributs + getters/setters + fabrique statique.
 * Aucune requête SQL ici — toute la logique métier est dans les contrôleurs.
 */
class RendezVous
{
    public const STATUTS = ['en_attente', 'confirme', 'annule', 'termine'];
    public const STATUTS_LABELS = [
        'en_attente' => 'En attente',
        'confirme'   => 'Confirmé',
        'annule'     => 'Annulé',
        'termine'    => 'Terminé',
    ];
    public const STATUTS_BADGE = [
        'en_attente' => 'text-bg-warning',
        'confirme'   => 'text-bg-success',
        'annule'     => 'text-bg-secondary',
        'termine'    => 'text-bg-primary',
    ];

    private int $id = 0;
    private int $agriculteurId = 0;
    private string $expertNom = '';
    private string $dateHeure = '';
    private string $sujet = '';
    private string $lieu = '';
    private string $statut = 'en_attente';
    private string $notes = '';
    private string $createdAt = '';

    /** @var ConseilRdv[] */
    private array $conseils = [];

    // --- Getters ---
    public function getId(): int             { return $this->id; }
    public function getAgriculteurId(): int  { return $this->agriculteurId; }
    public function getExpertNom(): string   { return $this->expertNom; }
    public function getDateHeure(): string   { return $this->dateHeure; }
    public function getSujet(): string       { return $this->sujet; }
    public function getLieu(): string        { return $this->lieu; }
    public function getStatut(): string      { return $this->statut; }
    public function getNotes(): string       { return $this->notes; }
    public function getCreatedAt(): string   { return $this->createdAt; }

    /** @return ConseilRdv[] */
    public function getConseils(): array     { return $this->conseils; }

    // --- Setters ---
    public function setId(int $id): void                     { $this->id = $id; }
    public function setAgriculteurId(int $id): void          { $this->agriculteurId = $id; }
    public function setExpertNom(string $nom): void          { $this->expertNom = $nom; }
    public function setDateHeure(string $dateHeure): void    { $this->dateHeure = $dateHeure; }
    public function setSujet(string $sujet): void            { $this->sujet = $sujet; }
    public function setLieu(string $lieu): void              { $this->lieu = $lieu; }
    public function setStatut(string $statut): void          { $this->statut = $statut; }
    public function setNotes(string $notes): void            { $this->notes = $notes; }
    public function setCreatedAt(string $v): void            { $this->createdAt = $v; }

    /** @param ConseilRdv[] $conseils */
    public function setConseils(array $conseils): void       { $this->conseils = $conseils; }

    // --- Règles métier ---
    public function peutAjouterConseil(): bool
    {
        return $this->statut !== 'annule';
    }

    public function peutEtreModifie(): bool
    {
        return !in_array($this->statut, ['termine', 'annule'], true);
    }

    public function getStatutLabel(): string
    {
        return self::STATUTS_LABELS[$this->statut] ?? $this->statut;
    }

    public function getStatutBadgeClass(): string
    {
        return self::STATUTS_BADGE[$this->statut] ?? 'text-bg-secondary';
    }

    public function estEnRetard(): bool
    {
        if (in_array($this->statut, ['termine', 'annule'], true)) {
            return false;
        }
        return $this->dateHeure !== '' && strtotime($this->dateHeure) < (time() - 86400);
    }

    public function getDelaiEnJours(): int
    {
        if ($this->dateHeure === '') {
            return 0;
        }
        return (int) ceil((strtotime($this->dateHeure) - time()) / 86400);
    }

    public function aConseilsNonAppliques(): bool
    {
        foreach ($this->conseils as $c) {
            if (!$c->isApplique()) {
                return true;
            }
        }
        return false;
    }

    public function getTauxApplication(): int
    {
        if (!$this->conseils) {
            return 0;
        }
        $appliques = count(array_filter($this->conseils, fn(ConseilRdv $c) => $c->isApplique()));
        return (int) round($appliques / count($this->conseils) * 100);
    }

    public function validerAnnulation(string $notes): string
    {
        if ($this->statut !== 'confirme') {
            return '';
        }
        if (mb_strlen(trim($notes)) < 10) {
            return 'Pour annuler un rendez-vous confirmé, vous devez indiquer une raison (au moins 10 caractères dans les notes).';
        }
        return '';
    }

    public function estUrgent(): bool
    {
        if (in_array($this->statut, ['termine', 'annule'], true)) {
            return false;
        }
        $delai = $this->getDelaiEnJours();
        return $delai >= 0 && $delai <= 2;
    }

    public static function fromArray(array $r): self
    {
        $rdv = new self();
        $rdv->setId((int) ($r['id'] ?? 0));
        $rdv->setAgriculteurId((int) ($r['agriculteur_id'] ?? 0));
        $rdv->setExpertNom((string) ($r['expert_nom'] ?? ''));
        $rdv->setDateHeure((string) ($r['date_heure'] ?? ''));
        $rdv->setSujet((string) ($r['sujet'] ?? ''));
        $rdv->setLieu((string) ($r['lieu'] ?? ''));
        $rdv->setStatut((string) ($r['statut'] ?? 'en_attente'));
        $rdv->setNotes((string) ($r['notes'] ?? ''));
        $rdv->setCreatedAt((string) ($r['created_at'] ?? ''));
        return $rdv;
    }
}
