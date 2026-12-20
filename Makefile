COMPOSE ?= docker compose

.PHONY: setup apply-changes build-assets

setup:
	$(COMPOSE) up --detach --build --wait --wait-timeout 120
	$(MAKE) apply-changes

apply-changes:
	$(COMPOSE) exec -T php composer install --no-interaction
	$(COMPOSE) exec -T php php bin/console doctrine:migrations:migrate --no-interaction

build-assets:
	$(COMPOSE) exec -T php php bin/console cache:clear --env=prod --no-warmup
	$(COMPOSE) exec -T php php bin/console asset-map:compile --env=prod
