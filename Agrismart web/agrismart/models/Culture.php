<?php
/** Culture plantée sur une parcelle (Membre 3). Modèle pur. */
class Culture
{
    public const STATUTS = ['planifiee', 'en_cours', 'terminee'];
    public const STATUTS_LABELS = [
        'planifiee' => 'Planifiée',
        'en_cours'  => 'En cours',
        'terminee'  => 'Terminée',
    ];

    private int $id = 0;
    private int $parcelleId = 0;
    private string $nom = '';
    private string $typeCulture = '';
    private string $dateSemis = '';
    private ?string $dateRecolte = null;
    private string $statut = 'en_cours';
    // Données d'affichage (jointures)
    private string $parcelleNom = '';
    private string $exploitationNom = '';
    private float $eauTotale = 0.0;   // litres d'irrigations réalisées

    public function getId(): int { return $this->id; }
    public function getParcelleId(): int { return $this->parcelleId; }
    public function getNom(): string { return $this->nom; }
    public function getTypeCulture(): string { return $this->typeCulture; }
    public function getDateSemis(): string { return $this->dateSemis; }
    public function getDateRecolte(): ?string { return $this->dateRecolte; }
    public function getStatut(): string { return $this->statut; }
    public function getStatutLabel(): string { return self::STATUTS_LABELS[$this->statut] ?? $this->statut; }
    public function getParcelleNom(): string { return $this->parcelleNom; }
    public function getExploitationNom(): string { return $this->exploitationNom; }
    public function getEauTotale(): float { return $this->eauTotale; }

    public function setId(int $v): void { $this->id = $v; }
    public function setParcelleId(int $v): void { $this->parcelleId = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setTypeCulture(string $v): void { $this->typeCulture = $v; }
    public function setDateSemis(string $v): void { $this->dateSemis = $v; }
    public function setDateRecolte(?string $v): void { $this->dateRecolte = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setParcelleNom(string $v): void { $this->parcelleNom = $v; }
    public function setExploitationNom(string $v): void { $this->exploitationNom = $v; }
    public function setEauTotale(float $v): void { $this->eauTotale = $v; }

    public static function fromArray(array $r): self
    {
        $c = new self();
        $c->setId((int) ($r['id'] ?? 0));
        $c->setParcelleId((int) ($r['parcelle_id'] ?? 0));
        $c->setNom((string) ($r['nom'] ?? ''));
        $c->setTypeCulture((string) ($r['type_culture'] ?? ''));
        $c->setDateSemis((string) ($r['date_semis'] ?? ''));
        $c->setDateRecolte(!empty($r['date_recolte']) ? (string) $r['date_recolte'] : null);
        $c->setStatut((string) ($r['statut'] ?? 'en_cours'));
        $c->setParcelleNom((string) ($r['parcelle_nom'] ?? ''));
        $c->setExploitationNom((string) ($r['exploitation_nom'] ?? ''));
        $c->setEauTotale((float) ($r['eau_totale'] ?? 0));
        return $c;
    }
}
