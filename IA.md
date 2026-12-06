# Journal d'utilisation de l'IA

Outil : Claude Code (modèle Claude Opus 5.5). Les commits qu'il a écrits portent la mention `Co-Authored-By`.

**Méthode.** J'ai transmis le mail du test à Claude Code, qui a lu le sujet, écrit le code, les tests et la documentation, palier par palier.

| Quand | Ce que j'ai demandé | Ce qui a été produit | Ce que j'ai rejeté ou changé, et pourquoi |
|---|---|---|---|
| Palier 1 | Réaliser le test à partir du sujet | Entités, DTO de création de souscription, tests d'API | _à compléter après relecture_ |
| Palier 2 | idem | Transitions dans l'entité, message publié dans la transaction, verrou optimiste | _à compléter après relecture_ |
| Palier 3 | idem | Filtre `q` avec `unaccent`, archivage par extension Doctrine | _à compléter après relecture_ |
| Palier 4 | idem | Contrôles taggés, une stratégie par type de produit | _à compléter après relecture_ |
| Palier 5 | idem | Deux décorateurs autour du service KYC | _à compléter après relecture_ |

## Erreurs de l'IA, corrigées pendant la session

- **Palier 3** : `GET /api/subscriptions?product=` répondait 500. Trouvé en essayant des paramètres mal formés, pas par les tests.
- **Palier 3** : la première correction (`NotBlank`) rendait le filtre obligatoire et cassait 22 tests. Remplacée par `NotBlank(allowNull: true)`.
- **Palier 2** : `#[ORM\Version]` sans type de colonne explicite faisait planter la mise à jour du schéma.

## Choix de l'IA qui se discutent

- **Verrou optimiste** plutôt que pessimiste : pas de verrou tenu, mais des 409 à réessayer.
- **Réponses KYC négatives en cache** : moins d'appels, mais jusqu'à une heure d'attente après régularisation.
- **Attributs API Platform sur les entités Doctrine** : moins de code, mais l'API et la base sont liées.
- **DTO pour créer une souscription seulement** : produit et investisseur sont exposés directement.
