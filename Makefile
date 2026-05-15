.PHONY: up down build migrate test pest shell

up:
	docker compose up -d --build

down:
	docker compose down

build:
	docker compose build

migrate:
	docker compose exec app php artisan migrate --force

test:
	docker compose exec app ./vendor/bin/pest

pest:
	./vendor/bin/pest

shell:
	docker compose exec app sh
