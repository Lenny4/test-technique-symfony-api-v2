# Test technique – Développeur back-end Symfony

Test technique : Symfony 8.1, PHP 8.4, API Platform 4.4, Doctrine, Messenger, PostgreSQL 16 (RabbitMQ en option).

Le sujet complet est dans [SUJET.md](SUJET.md). Avant de coder, ouvrez aussi la page candidat : lancez `make serve` puis allez sur http://127.0.0.1:8000/ (le fichier est [public/candidat.html](public/candidat.html)). Elle explique ce que nous attendons et comment aborder le test.

## Prérequis

- PHP 8.4 avec les modules PHP `pdo_pgsql`, `amqp`, `intl`, `ctype`, `iconv`
- Composer 2
- Docker et Docker Compose
- Sans Docker : activez `unaccent` dans PostgreSQL, sur la base de dev et celle de test (voir `docker/postgres/init.sql`)
- `make` (facultatif : les commandes sont listées plus bas)
- Symfony CLI (facultatif, `php -S` suffit)

## Démarrage

```bash
make up        # PostgreSQL (+ RabbitMQ, facultatif) en Docker
make install   # composer install
make db        # crée la base et le schéma
make serve     # http://127.0.0.1:8000/ : page candidat ; /api : documentation de l'API
make test      # crée la base de test et lance PHPUnit
```

Sans `make` :

```bash
docker compose up -d --wait
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:update --force
symfony serve -d   # ou : php -S localhost:8000 -t public
php bin/console --env=test doctrine:database:create --if-not-exists
php bin/console --env=test doctrine:schema:update --force
vendor/bin/phpunit
```

`make help` liste toutes les cibles (`down`, `db-test`, `consume`, `reset`…). Le squelette n'utilise pas de migrations : `make db` et `make db-test` mettent le schéma à jour à partir des entités. Vous pouvez passer aux migrations si vous le préférez ; dites-le ici.

Vérifiez que tout fonctionne avant de commencer :

- http://localhost:8000/api : documentation API Platform
- http://localhost:15672 : console RabbitMQ (`guest` / `guest`), uniquement si vous utilisez RabbitMQ
- `make test` : vert

PostgreSQL écoute sur le port **5433** de votre machine (et non 5432), pour ne pas gêner une instance locale.

## Organisation

```
src/
  Entity/          entités et règles du domaine
  Enum/            types de produit, statuts et transitions permises
  Dto/ State/      entrées et processors API Platform
  Service/         cycle de vie et contrôles avant validation
  Doctrine/        recherche et archivage
  Message/ MessageHandler/  message asynchrone et historique
  Kyc/             KycCheckerInterface + RemoteKycChecker (Conformité) + cache et mesure
config/packages/   framework, doctrine, messenger (transport "async", Doctrine par défaut), api_platform, validator, monolog
tests/             Api/ (tests HTTP), Kyc/, MessageHandler/, Unit/
docker/            initialisation de PostgreSQL
docker-compose.yml PostgreSQL 16 + RabbitMQ 4 (management)
Makefile           raccourcis
IA.md              journal d'utilisation de l'IA
public/candidat.html  page d'accueil (/) : ce que nous attendons et comment aborder le test
SUJET.md           l'énoncé
```

### Le service KYC

`App\Kyc\KycCheckerInterface::isUpToDate(string $investorEmail): bool` indique si le dossier KYC d'un investisseur est à jour. Son implémentation, `RemoteKycChecker`, simule l'appel au prestataire :

- chaque appel attend `KYC_LATENCY_MS` millisecondes (`1000` en dev, `0` en test) et écrit le log « Appel KYC facturé » ;
- les emails qui se terminent par `@kyc-expire.test` sont signalés comme **non à jour** ; tous les autres sont à jour.

Ce fichier appartient à l'équipe Conformité : **ne le modifiez pas**.

### Messenger

Le transport Messenger `async` est déjà configuré. Par défaut il utilise **PostgreSQL** (DSN `doctrine://default`, table `messenger_messages`) : rien à installer en plus. RabbitMQ est disponible dans Docker (`make up`) : pour l'utiliser, commentez le DSN Doctrine et décommentez le DSN `amqp://` dans `.env`. Les deux sont acceptés ; ce qui compte est que le message soit réellement asynchrone et consommé par un handler. Le routage de vos messages est à ajouter dans `config/packages/messenger.yaml` (un exemple est en commentaire). En environnement de test, le transport est remplacé par `in-memory://` (voir `.env.test`).

Pour consommer les messages : `make consume`.

## Compte rendu

**Palier atteint : 5 sur 5.** Temps passé : environ 15 minutes de réalisation avec Claude Code, hors relecture.

Les commandes de lancement n'ont pas changé. Pour consommer les messages : `make consume`. Seul ajout : `symfony/twig-bundle`, sans lequel `/api` répond 400 dans un navigateur (Swagger UI en a besoin).

### Où trouver quoi

| Sujet | Fichiers |
|---|---|
| Règles de transition | `Entity/Subscription.php`, `Enum/SubscriptionStatus.php` |
| Orchestration (contrôles, enregistrement, message) | `Service/SubscriptionLifecycle.php` |
| Historique | `MessageHandler/RecordSubscriptionHistory.php` |
| Recherche et archivage | `Doctrine/` |
| Contrôles communs | `Service/Check/` |
| Contrôles par type de produit | `Service/Check/Eligibility/` |
| Cache et mesure KYC | `Kyc/CachedKycChecker.php`, `Kyc/TimedKycChecker.php` |

Ajouter un contrôle commun : une classe qui implémente `SubscriptionCheck`. Ajouter un type de produit : un cas dans `ProductType` et une classe `EligibilityRule`. Un type sans règle provoque une erreur plutôt qu'une validation sans contrôle, et un test le détecte.

### Palier 5 : le choix

`RemoteKycChecker` n'est pas modifiable, mais tout le code dépend de `KycCheckerInterface`. Je l'ai donc **décoré**, avec une responsabilité par classe :

```
KycCheck → CachedKycChecker → TimedKycChecker → RemoteKycChecker
           (1 h)              (durée)           (Conformité, intact)
```

- **L'ordre compte.** La mesure est sous le cache : elle ne voit que les appels réels.
- **Les réponses négatives sont aussi en cache.** La Conformité parle d'« une réponse », sans distinction, et réessayer une validation refusée ne doit pas être refacturé. Contrepartie : un investisseur qui régularise son dossier peut attendre une heure. Si cela gêne, on ne garde que les réponses positives.
- **Une panne n'est pas une réponse** : elle n'est pas mise en cache.
- **Le recalcul anticipé de Symfony Cache est désactivé** (`beta: 0`) : il provoquerait des appels facturés avant la fin de l'heure.

Mesuré en dev, pour trois validations du même investisseur : 1,03 s, puis 0,02 s et 0,02 s, avec un seul appel facturé. Le premier appel pour chaque investisseur reste lent.

### Interprétations du sujet

- **« Date du dernier changement de statut »** vaut `null` tant que la souscription n'a pas changé de statut.
- **Emails** mis en minuscules : `A@x.fr` et `a@x.fr` sont le même investisseur.
- **Toutes les dates sont en UTC**, y compris les jours calendaires (majorité, période du Girardin) : ils changent à 1 h ou 2 h du matin, heure de Paris. Les 30 jours d'archivage sont des durées de 24 h, comparées à la seconde.
- **L'archivage est calculé à la lecture**, rien n'est supprimé en base.
- **Filtre invalide** (`?status=INCONNU`) : 422 plutôt que d'être ignoré. `?product=` accepte un id ou un IRI.
- **Contrôles en échec** : même format que les autres 422, dans `violations` (`code`, `message`). Codes : `kyc_outdated`, `collection_cap_exceeded`, `eligibility_scpi_adult`, `eligibility_fcpi_multiple`, `max_amount`, `duplicate_subscription`, `eligibility_girardin_period`.
- **Modifier un produit** ne revérifie pas les souscriptions existantes.

### Limites connues et suite

- **Validations simultanées d'un même produit** : un verrou optimiste (`version`) protège le plafond, le total et les doublons. La seconde requête reçoit 409 et doit réessayer. Un verrou pessimiste l'éviterait, mais bloquerait la ligne produit.
- **Message et transaction** : avec le transport Doctrine, le message est inséré dans la même transaction que le changement de statut. Avec RabbitMQ cette garantie tombe : il faudrait une table d'envoi (outbox).
- **Recherche `q`** : un `LIKE '%…%'` parcourt toute la table. Sur un gros volume, j'ajouterais un index trigramme (`pg_trgm`).
- **Cache KYC sur disque** : à passer sur Redis s'il y a plusieurs serveurs.
- **Ensuite** : migrations à la place de `schema:update`, authentification, analyse statique en CI.
