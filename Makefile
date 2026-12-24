.PHONY: up down dev logs migrate seed export-seed fresh shell lint

up:
	docker compose up -d --build

down:
	docker compose down

dev:
	docker compose -f compose.yaml -f compose.dev.yaml up -d --build

logs:
	docker compose logs -f app nginx

migrate:
	docker compose exec app php bin/migrate.php

seed:
	docker compose exec app php bin/seed.php

export-seed:
	docker compose exec app php bin/export-seed.php

fresh:
	docker compose down -v
	docker compose up -d --build

shell:
	docker compose exec app sh

lint:
	docker compose exec app sh -c 'find app bin bootstrap config routes public -name "*.php" -print0 | xargs -0 -n1 php -l'
