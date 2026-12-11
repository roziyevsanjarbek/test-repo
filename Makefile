.PHONY: help migrate fresh queue logs

help:
	@echo "Mavjud komandalar:"
	@echo "  make migrate - migratsiya"
	@echo "  make fresh   - bazani tozalab qayta migratsiya"
	@echo "  make queue   - queue worker"
	@echo "  make logs    - loglarni kuzatish"
	@echo "  make generate-key - kluch generatsiya qilish"
	@echo "  make controller name=<ControllerName> - controller yaratish"
	@echo "  make model name=<ModelName> - model yaratish"
	@echo "  make install - composer install"
	@echo "  make cache-clear - cache va optimize fayllarni tozalash"
	@echo "  make optimize-clear - optimize fayllarni tozalash"
	@echo "  make migrate-status - migratsiya statusini ko'rish"
	@echo "  make help - yordam"


migrate:
	php artisan migrate

fresh:
	php artisan migrate:fresh --seed

migrate-status:
	php artisan migrate:status

queue:
	php artisan queue:work --tries=3

logs:
	tail -f storage/logs/laravel.log

optimize-clear:
	php artisan optimize

cache-clear:
	php artisan cache:clear
	php artisan config:clear

controller:
	php artisan make:controller $(name)

model:
	php artisan make:model $(name) -m

install:
	composer install

generate-key:
	php artisan key:generate

make view name=<ViewName>:
	php artisan make:view $(name)
