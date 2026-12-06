.PHONY: up down install db db-test serve consume test reset help

help: ## Liste les cibles
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

up: ## Démarre PostgreSQL et RabbitMQ
	docker compose up -d --wait

down: ## Arrête les conteneurs
	docker compose down

install: ## Installe les dépendances PHP
	composer install

db: ## Crée la base de dev et son schéma
	php bin/console doctrine:database:create --if-not-exists
	php bin/console doctrine:schema:update --force
	php bin/console messenger:setup-transports

db-test: ## Crée la base de test et son schéma
	php bin/console --env=test doctrine:database:create --if-not-exists
	php bin/console --env=test doctrine:schema:update --force

serve: ## Lance le serveur web local sur http://localhost:8000
	symfony serve -d || php -S localhost:8000 -t public

consume: ## Consomme les messages du transport async (PostgreSQL par défaut)
	php bin/console messenger:consume async -vv

test: db-test ## Lance les tests
	vendor/bin/phpunit

reset: ## Repart de zéro (base + schéma)
	php bin/console doctrine:database:drop --force --if-exists
	$(MAKE) db
