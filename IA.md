# Journal d'utilisation de l'IA

Outil : Claude Code (modèle Claude Opus 5.5). Les commits qu'il a écrits portent la mention `Co-Authored-By`.

**Méthode.** J'ai transmis le mail du test à Claude Code, qui a lu le sujet, écrit le code, les tests et la documentation, palier par palier. J'ai ensuite relu le code en lui posant des questions, et fait modifier ce qui ne me convenait pas.

| Quand | Ce que j'ai demandé | Ce qui a été produit | Ce que j'ai rejeté ou changé, et pourquoi |
|---|---|---|---|
| Palier 1 | Réaliser le test à partir du sujet | Entités, DTO de création de souscription, tests d'API | DTO suffixé par `Dto` et enums sorties du dossier `Entity` : ce ne sont pas des entités Doctrine. |
| Palier 2 | idem | Transitions dans l'entité, message publié dans la transaction, verrou optimiste | Rien. |
| Palier 3 | idem | Filtre `q` avec `unaccent`, archivage par extension Doctrine | Condition d'archivage réécrite avec `expr()`, par préférence personnelle ; l'IA conseillait de garder la condition en texte. Classe `@internal` d'API Platform remplacée, après une alerte de mon IDE. |
| Palier 4 | idem | Contrôles taggés, une stratégie par type de produit | Services rangés dans `Service/`, par préférence personnelle ; l'IA conseillait de garder `Subscription/`. `CheckFailure` sorti des services : il ne fait que transporter des données. Dates en UTC au lieu de l'heure de Paris : avoir de l'UTC partout est une bonne pratique. |
| Palier 5 | idem | Deux décorateurs autour du service KYC | Configuration des décorateurs KYC en attributs plutôt que dans `services.yaml`, qui est redevenu celui du squelette. |
| Relecture | Expliquer le code, ajouter des logs, commenter les tests | Logs sans donnée personnelle, une phrase par test | `yield` remplacé par `return` dans les tests : je ne l'utilise pas d'habitude. Un test qui vérifiait le texte d'un log supprimé, après avoir demandé s'il y en avait d'inutiles. |

## Erreurs de l'IA, corrigées pendant la session

- **Palier 3** : `GET /api/subscriptions?product=` répondait 500. Trouvé en essayant des paramètres mal formés, pas par les tests.
- **Palier 3** : la première correction (`NotBlank`) rendait le filtre obligatoire et cassait 22 tests. Remplacée par `NotBlank(allowNull: true)`.
- **Palier 2** : `#[ORM\Version]` sans type de colonne explicite faisait planter la mise à jour du schéma.

## Choix de l'IA qui se discutent

- **Verrou optimiste** plutôt que pessimiste : pas de verrou tenu, mais des 409 à réessayer.
- **Réponses KYC négatives en cache** : moins d'appels, mais jusqu'à une heure d'attente après régularisation.
- **Attributs API Platform sur les entités Doctrine** : moins de code, mais l'API et la base sont liées.
- **DTO pour créer une souscription seulement** : produit et investisseur sont exposés directement.
