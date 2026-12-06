# Sujet du test technique – Développeur back-end Symfony

## Cadre

- Vous travaillez chez vous, quand vous voulez.
- **Traitez les paliers dans l'ordre. Personne n'est censé tout finir : un palier propre vaut mieux que trois bâclés.** Arrêtez-vous quand vous le décidez, et dites dans le README où vous vous êtes arrêté et combien de temps vous y avez consacré.
- **L'IA est autorisée** : Claude Code, Copilot, ChatGPT ou autre, comme au quotidien chez nous. Une seule condition : tenez le journal `IA.md` (ce que vous avez demandé, gardé, rejeté). L'entretien s'appuiera dessus.
- Le squelette est décrit dans [README.md](README.md). `make test` doit être vert avant que vous commenciez, et à chaque palier terminé.
- Un entretien suivra, où nous parcourrons votre code ensemble. Il n'y a pas de question piège sur la syntaxe : on cherche à comprendre vos choix.

Le contexte métier est volontairement minuscule : un **investisseur** souscrit à un **produit** d'investissement. Une **souscription** naît en attente, puis est validée ou rejetée.

Le squelette ne contient aucune entité : vous construisez le projet pas à pas. **Tous les montants sont des entiers en centimes** (`int`) : 1 500 € s'écrit `150000`.

---

## Palier 1 – Le domaine et l'API

Modélisez et exposez avec API Platform :

| Ressource | Champs |
|---|---|
| `Product` | nom, type parmi `SCPI`, `FCPI`, `ASSURANCE_VIE`, montant minimum de souscription, plafond de collecte, total collecté |
| `Investor` | nom, email, date de naissance |
| `Subscription` | produit, investisseur, montant, statut (`PENDING`, `VALIDATED`, `REJECTED`), date de création, date du dernier changement de statut |

Règles métier :

- l'email d'un investisseur est valide et unique ;
- le nom d'un produit et celui d'un investisseur ne sont pas vides ;
- le montant d'une souscription est strictement positif et **au moins égal au montant minimum du produit** ;
- une souscription est créée en `PENDING` ; le client ne choisit ni son statut, ni ses dates, ni le total collecté d'un produit.

Attendu :

- créer, lire et lister (liste paginée) les trois ressources ; modifier un produit ou un investisseur ;
- `201` à la création, `422` avec la liste des erreurs quand une règle n'est pas respectée (le montant sous le minimum du produit est rapporté sur le champ `amount`) ;
- une souscription renvoie son produit et son investisseur sans boucle infinie ni données inutiles ;
- des tests qui couvrent ces règles.

Un jeu de données de démonstration est le bienvenu mais facultatif.

---

## Palier 2 – Cycle de vie et message asynchrone

| Opération | Comportement |
|---|---|
| `POST /api/subscriptions/{id}/validate` | `PENDING → VALIDATED` |
| `POST /api/subscriptions/{id}/reject` | `PENDING → REJECTED` |

Règles :

- toute autre transition renvoie **409 Conflict** ; un identifiant inconnu renvoie **404** ;
- les règles de transition vivent **dans le domaine** (entité ou objet métier), pas dans un contrôleur ni un processor ;
- chaque transition met à jour la date du dernier changement de statut de la souscription ;
- à la validation, le montant de la souscription s'ajoute au total collecté du produit ;
- à chaque changement de statut, un message `SubscriptionStatusChanged` (id, ancien statut, nouveau statut, date) est **publié de façon asynchrone** via Messenger sur le transport `async` (déjà configuré, routage à ajouter). Par défaut, ce transport utilise PostgreSQL (Doctrine) ; RabbitMQ est disponible dans Docker et peut être utilisé en changeant `MESSENGER_TRANSPORT_DSN`. Ce qui compte : le message n'est pas traité dans la requête HTTP, il est consommé par un handler (`make consume`) ;
- un **consommateur** enregistre chaque message dans une table `subscription_history`.

Attendu : des tests pour les deux transitions, le 409, le total collecté mis à jour et la publication du message (transport `in-memory` en test).

---

## Palier 3 – Rechercher et masquer

Trois demandes des conseillers sur `GET /api/subscriptions` :

1. « Nous voulons filtrer la liste des souscriptions par statut, par produit, et trier par date de création. »
2. « Nous voulons aussi un champ de recherche unique `?q=` qui cherche à la fois dans le nom et l'email de l'investisseur **et dans le nom du produit**, sans tenir compte des majuscules **ni des accents** : `?q=helene` trouve « Hélène ». »
3. « Une souscription rejetée depuis plus de 30 jours est archivée. Elle ne doit plus jamais apparaître dans l'API : ni dans la liste, ni en détail, ni dans le total de la pagination, quels que soient les filtres passés. »

Attendu :

- les filtres et `q` se combinent entre eux et avec la pagination, et `totalItems` reste juste ;
- « depuis plus de 30 jours » se lit strictement : la souscription est archivée quand plus de 30 jours se sont écoulés depuis la date de son rejet ; rejetée il y a exactement 30 jours, elle est encore visible ;
- toute requête qui vise une souscription archivée par son identifiant répond **404** ;
- les paramètres sont visibles dans la documentation `/api` ;
- des tests, dont un sur l'archivage à une date maîtrisée (pas « aujourd'hui moins 31 jours » au moment où le test tourne).

---

## Palier 4 – Contrôles avant validation

Le besoin :

« Avant de passer une souscription en `VALIDATED`, deux contrôles : le KYC de l'investisseur est à jour (service `KycCheckerInterface` fourni), le plafond de collecte du produit n'est pas dépassé. Si un contrôle échoue, la réponse liste **tous** les contrôles en échec (422). »

« Chaque type de produit a en plus son propre contrôle d'éligibilité. »

| Type de produit | Contrôle d'éligibilité |
|---|---|
| `SCPI` | l'investisseur est majeur (18 ans révolus) à la date de validation |
| `FCPI` | le montant est un multiple de 100 € |
| `ASSURANCE_VIE` | aucun |

Précisions :

- plafond de collecte : la souscription est refusée si le total collecté du produit, augmenté de son montant, dépasse le plafond ; l'atteindre exactement est permis ;
- `KycCheckerInterface` répond « non à jour » pour les emails qui se terminent par `@kyc-expire.test` ; en test, il répond sans délai.

Attendu :

- `422` dont le corps liste chaque contrôle en échec (un code stable et un message par contrôle), pas seulement le premier ;
- en cas d'échec, la souscription reste `PENDING`, le total collecté ne bouge pas et aucun message n'est publié ;
- une souscription qui n'est pas `PENDING` répond toujours **409**, même si ses contrôles échoueraient aussi ;
- des tests, dont un pour plusieurs échecs à la fois (la réponse liste tous les codes en échec) et un pour le 409 qui prime sur les contrôles.

**Seconde étape.** Une fois ces contrôles en place, la Conformité vous transmet ses nouvelles exigences. Ajoutez-les dans un commit dédié dont le message commence par « palier 4 – nouvelles exigences » :

- deux nouveaux contrôles pour toutes les souscriptions :
  - le montant d'une souscription ne dépasse pas 100 000 € (code `max_amount`) ; l'atteindre exactement est permis ;
  - un investisseur ne peut pas avoir deux souscriptions validées sur le même produit (code `duplicate_subscription`) ;
- un nouveau type de produit, le Girardin industriel (`GIRARDIN`), validable seulement du 1er septembre au 15 décembre inclus, à la date de validation (code `eligibility_girardin_period`).

Attendu : le `422` liste toujours tous les contrôles en échec, anciens et nouveaux ; les nouveaux comportements sont couverts par des tests, la date de validation y étant maîtrisée pour le Girardin.

---

## Palier 5 – Le service KYC

« En recette, valider 50 souscriptions prend une minute et nous coûte 50 appels facturés au prestataire KYC, souvent pour le même investisseur. La Conformité accepte qu'une réponse KYC soit réutilisée pendant une heure. Elle veut aussi connaître la durée de chaque appel réel. Le fichier `RemoteKycChecker` appartient à l'équipe Conformité : vous ne pouvez pas le modifier. Que faites-vous ? Codez-le, puis expliquez votre choix dans le README. »

---

## Pour l'entretien

Pas de code à produire. Réfléchissez-y, nous en parlerons à partir de votre travail :

1. Un partenaire connecté ne doit voir que ses propres souscriptions. Où mettez-vous cette règle ?
2. Quelle différence entre ce que vous avez fait au palier 4 pour les contrôles communs et pour ceux propres à chaque type de produit ?
3. Au palier 5, comment testez-vous la mise en cache sans appeler le prestataire ? Que se passe-t-il si le KYC répond « non à jour » : le cachez-vous aussi ?
4. Le message part dans la file, puis la transaction échoue. Que se passe-t-il ? Que changeriez-vous ?
5. Toutes nos entités doivent porter `createdAt` et `updatedAt`. Comment éviter de le réécrire dans chaque entité ?
6. Montrez-nous, dans `IA.md`, une proposition de l'IA que vous avez refusée.

Si vous n'avez pas atteint un palier, nous en parlerons quand même : dites-nous comment vous l'auriez abordé.

---

## Ce que nous évaluons

| Axe | Poids |
|---|---|
| Palier atteint et qualité de ce qui est livré | 40 % |
| Tests, README, commits lisibles | 20 % |
| Entretien : profondeur des réponses, recul sur l'IA | 40 % |

Bon courage.
