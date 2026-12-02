# Grille de validation (séance notée)

| Exigence de l'énoncé | Où la montrer |
|---|---|
| **CRUD de deux entités liées par une jointure**, FO + BO | Koussay : Exploitations ↔ Parcelles (FO : *Mes exploitations* ; BO : *Exploitations*). Israa : Consultations ↔ Conseils (FO : *Consultations* ; BO : *Consultations*, *Conseils à valider*). Beya : Cultures ↔ Irrigations (FO : *Suivi agricole* ; BO : *Cultures*, *Irrigations*). Les listes affichent des colonnes issues de **jointures SQL** (ex. exploitation + agriculteur + nombre de parcelles). |
| **Validation des formulaires** (JS + PHP) | Tous les formulaires : attributs `data-rules` (`js/validate.js`) pour le contrôle immédiat, puis validation PHP dans le contrôleur (source de vérité). Montrer : champ vide, e-mail invalide, date incohérente, quantité négative. |
| **Intégration dans les templates** | FO : template eLEARNING recoloré (`frontoffice/css`, `views/includes`). BO : template admin (`backoffice/app/Views`). |
| **Règles métier** | `docs/REGLES_METIER.md` (RM1 à RM8), code dans `controllers/BusinessRules.php`. |
| **MVC** | Modèles = données seules (`models/`) ; contrôleurs = logique + SQL ; vues = HTML échappé. |
| **POO** | Héritage `Utilisateur` -> `Agriculteur` / `Expert` / `Administrateur`, composition `Exploitation` -> `Parcelle`, Singleton `Database`, classes de contrôleurs. |
| **PDO** | Requêtes préparées partout (`config/database.php`). |
| **Git** | Commits réguliers par fonctionnalité et par membre ; branches `feature/...` ; pull requests. |
| **GitHub Project Board** | Une carte par tâche, assignée, déplacée *To do -> In progress -> Done*. |

## Petit scénario de démonstration (5 minutes)
1. FO (agriculteur Ahmed) : ajouter une parcelle, créer une culture, planifier puis réaliser une irrigation.
2. Provoquer une règle métier (ex. irrigation avant le semis) et une erreur de validation.
3. FO (expert) : prendre une consultation, donner un conseil sensible.
4. BO (admin) : valider le conseil, modifier une exploitation et une culture, filtrer les irrigations.
