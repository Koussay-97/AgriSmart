# Règles métier implémentées

Les règles sont centralisées dans `controllers/BusinessRules.php` (requêtes SQL préparées) et appliquées **à la fois dans le Front Office et dans le Back Office**.
Chaque règle affiche un message d'erreur clair dans le formulaire concerné.

| N° | Module | Règle | Où la tester |
|---|---|---|---|
| RM1 | Exploitations (Koussay) | Un agriculteur ne peut pas avoir deux exploitations du même nom. | FO/BO : ajouter une exploitation « Ferme El Baraka » pour Ahmed |
| RM2 | Parcelles (Koussay) | Le nom d'une parcelle est unique dans son exploitation ; la surface totale d'une exploitation ne dépasse pas 1000 ha. | FO/BO : ajouter une parcelle « Parcelle Nord » à la Ferme El Baraka ; surface 2000 |
| RM3 | Exploitations / Parcelles (Koussay) | On ne supprime pas une exploitation ou une parcelle qui a encore des **irrigations planifiées**. | Supprimer l'exploitation « Domaine Trabelsi » (Fatma) ou la parcelle « Champ de blé » : une irrigation y est planifiée dans les données de démo |
| RM4 | Consultations (Israa) | Un agriculteur a au plus **3 consultations non clôturées** en même temps. | FO : envoyer 4 consultations sans en clôturer |
| RM5 | Consultations (Israa) | Un expert **indisponible** ne peut pas prendre une consultation en charge ; on ne peut pas ajouter de conseil à une consultation clôturée ; seul l'expert en charge donne des conseils. | Décocher « disponible » dans Mon profil expert, puis « Prendre en charge » |
| RM6 | Consultations / Conseils (Israa) | Une consultation « en cours » doit avoir un expert ; une consultation « ouverte » n'en a pas. Un conseil non sensible est publié automatiquement ; un conseil **sensible** n'est visible de l'agriculteur qu'après validation d'un administrateur. | BO : formulaire de consultation (statut « en cours » sans expert) ; BO > Conseils à valider |
| RM7 | Cultures (Beya) | Deux cultures ne peuvent pas se chevaucher dans le temps sur la même parcelle ; la récolte ne précède pas le semis. | FO/BO : ajouter une 2ᵉ culture sur la parcelle « Parcelle Nord » pendant la période de la première |
| RM8 | Irrigation (Beya) | La date d'une irrigation est comprise entre le semis et la récolte de sa culture ; la quantité d'eau ne dépasse pas **100 000 L par hectare** de la parcelle ; une irrigation « réalisée » ne peut pas être datée du futur. | FO/BO : irrigation avant le semis ; 900 000 L sur une parcelle de 4,5 ha |

Les contrôles d'accès (rôles, propriété des données) et la validation des champs sont décrits dans le README et `docs/TESTS.md`.
