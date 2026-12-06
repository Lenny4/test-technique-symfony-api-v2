# Test technique – Développeur back-end Symfony

Squelette du test technique : Symfony 8.1, PHP 8.4, API Platform 4.4, Doctrine, Messenger, PostgreSQL 16 (RabbitMQ en option).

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

- http://localhost:8000/api : documentation API Platform (vide pour l'instant)
- http://localhost:15672 : console RabbitMQ (`guest` / `guest`), uniquement si vous utilisez RabbitMQ
- `make test` : vert

PostgreSQL écoute sur le port **5433** de votre machine (et non 5432), pour ne pas gêner une instance locale.

## Ce que contient le squelette

```
src/
  Entity/          vide, à vous de jouer (palier 1)
  ApiResource/     vide
  Controller/      vide
  Kyc/             KycCheckerInterface + RemoteKycChecker  ← fourni par la Conformité (paliers 4 et 5)
config/packages/   framework, doctrine, messenger (transport "async", Doctrine par défaut), api_platform, validator, monolog
tests/             SmokeTest.php (GET /api répond 200), Kyc/RemoteKycCheckerTest.php
docker/            initialisation de PostgreSQL
docker-compose.yml PostgreSQL 16 + RabbitMQ 4 (management)
Makefile           raccourcis
IA.md              journal d'utilisation de l'IA, à remplir
public/candidat.html  page d'accueil (/) : ce que nous attendons et comment aborder le test
SUJET.md           l'énoncé
```

Aucune entité métier n'est fournie, ni jeu de données : vous les écrivez au palier 1.

### Le service KYC

`App\Kyc\KycCheckerInterface::isUpToDate(string $investorEmail): bool` indique si le dossier KYC d'un investisseur est à jour. Son implémentation, `RemoteKycChecker`, simule l'appel au prestataire :

- chaque appel attend `KYC_LATENCY_MS` millisecondes (`1000` en dev, `0` en test) et écrit le log « Appel KYC facturé » ;
- les emails qui se terminent par `@kyc-expire.test` sont signalés comme **non à jour** ; tous les autres sont à jour.

Ce fichier appartient à l'équipe Conformité : **ne le modifiez pas**.

### Messenger

Le transport Messenger `async` est déjà configuré. Par défaut il utilise **PostgreSQL** (DSN `doctrine://default`, table `messenger_messages`) : rien à installer en plus. RabbitMQ est disponible dans Docker (`make up`) : pour l'utiliser, commentez le DSN Doctrine et décommentez le DSN `amqp://` dans `.env`. Les deux sont acceptés ; ce qui compte est que le message soit réellement asynchrone et consommé par un handler. Le routage de vos messages est à ajouter dans `config/packages/messenger.yaml` (un exemple est en commentaire). En environnement de test, le transport est remplacé par `in-memory://` (voir `.env.test`).

Pour consommer les messages : `make consume`.

## Livrable

Un dépôt Git (lien ou archive) contenant :

1. votre code, avec un historique de commits lisible ;
2. `IA.md` rempli ;
3. ce README complété : le palier atteint, le temps passé, ce que vous auriez fait ensuite, vos interprétations du sujet, **l'explication de votre choix au palier 5** si vous l'avez atteint, et vos commandes de lancement si elles changent.

`make test` doit être vert.
