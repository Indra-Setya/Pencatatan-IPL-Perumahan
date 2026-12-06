.DEFAULT_GOAL := help

PHP ?= php
COMPOSER ?= composer
NPM ?= npm

.PHONY: help setup dev serve build migrate fresh fresh-prod clean-month test lint check clear key neon-migrate neon-fresh neon-clean-month neon-clean-keep-residents commit commit-files deploy push

help: ## Tampilkan daftar perintah Makefile LokaIPL
	@echo ""
	@echo "  LokaIPL — Perintah Cepat (Makefile)"
	@echo "  ===================================="
	@grep -E '^[a-zA-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[32m%-16s\033[0m %s\n", $$1, $$2}'
	@echo ""

setup: ## Setup awal project lokal (install dependensi, .env, DB SQLite, build)
	$(COMPOSER) install
	$(NPM) install
	@if [ ! -f .env ]; then cp .env.example .env && $(PHP) artisan key:generate; fi
	@touch database/database.sqlite
	$(PHP) artisan migrate:fresh --seed
	$(NPM) run build

dev: ## Jalankan server lokal Laravel + Vite bersamaan
	$(COMPOSER) run dev

serve: ## Jalankan server Laravel saja di http://localhost:8000
	$(PHP) artisan serve

build: ## Build aset frontend (CSS/JS) untuk produksi
	$(NPM) run build

migrate: ## Jalankan migrasi database lokal
	$(PHP) artisan migrate

fresh: ## Reset database lokal + isi data contoh (24 warga, 6 bulan transaksi)
	$(PHP) artisan migrate:fresh --seed

fresh-prod: ## Reset database lokal bersih (hanya kategori & pengaturan, tanpa data dummy)
	$(PHP) artisan migrate:fresh
	$(PHP) artisan db:seed --class=ProductionSeeder

clean-month: ## Bersihkan data impor PDF & bulan lama di lokal, sisakan bulan ini saja
	$(PHP) artisan ipl:clean-keep-month --reset-opening --force

test: ## Jalankan seluruh pengujian otomatis PHPUnit
	$(PHP) artisan test --compact

lint: ## Rapikan format kode PHP dengan Laravel Pint
	./vendor/bin/pint

check: ## Cek lengkap sebelum push (build Vite + Pint + PHPUnit)
	$(NPM) run build
	./vendor/bin/pint --test
	$(PHP) artisan test --compact

clear: ## Bersihkan semua cache Laravel (config, route, view, cache)
	$(PHP) artisan optimize:clear

key: ## Generate APP_KEY baru (untuk disalin ke Vercel Environment Variables)
	$(PHP) artisan key:generate --show

neon-migrate: ## Migrasi aman ke Neon PostgreSQL: make neon-migrate DB_URL="postgresql://..."
	@if [ -z "$(DB_URL)" ]; then echo "Error: isi DB_URL (Direct Connection Neon tanpa -pooler)."; echo 'Contoh: make neon-migrate DB_URL="postgresql://..."'; exit 1; fi
	DB_CONNECTION=pgsql DB_URL="$(DB_URL)" $(PHP) artisan migrate --force

neon-fresh: ## Reset bersih & seed ProductionSeeder di Neon: make neon-fresh DB_URL="postgresql://..."
	@if [ -z "$(DB_URL)" ]; then echo "Error: isi DB_URL (Direct Connection Neon tanpa -pooler)."; echo 'Contoh: make neon-fresh DB_URL="postgresql://..."'; exit 1; fi
	DB_CONNECTION=pgsql DB_URL="$(DB_URL)" $(PHP) artisan migrate:fresh --force
	DB_CONNECTION=pgsql DB_URL="$(DB_URL)" $(PHP) artisan db:seed --class=ProductionSeeder --force

neon-clean-month: ## Bersihkan data PDF & bulan lama di Neon (fresh, sisakan bulan ini saja): make neon-clean-month DB_URL="postgresql://..."
	@if [ -z "$(DB_URL)" ]; then echo "Error: isi DB_URL (Direct Connection Neon tanpa -pooler)."; echo 'Contoh: make neon-clean-month DB_URL="postgresql://..."'; exit 1; fi
	DB_CONNECTION=pgsql DB_URL="$(DB_URL)" $(PHP) artisan ipl:clean-keep-month --reset-opening --force

neon-clean-keep-residents: ## Bersihkan transaksi PDF & bulan lama di Neon tapi simpan daftar warga aktif: make neon-clean-keep-residents DB_URL="postgresql://..."
	@if [ -z "$(DB_URL)" ]; then echo "Error: isi DB_URL (Direct Connection Neon tanpa -pooler)."; echo 'Contoh: make neon-clean-keep-residents DB_URL="postgresql://..."'; exit 1; fi
	DB_CONNECTION=pgsql DB_URL="$(DB_URL)" $(PHP) artisan ipl:clean-keep-month --keep-residents --reset-opening --force

commit: ## Commit lokal cepat tanpa push ke Vercel: make commit MSG="feat: ..."
	@if [ -z "$(MSG)" ]; then echo 'Error: isi pesan commit. Contoh: make commit MSG="feat(ui): perbaiki form"'; exit 1; fi
	git add -A
	git commit -m "$(MSG)"

commit-files: ## Commit file/folder tertentu (atomic commit): make commit-files FILES="resources/" MSG="feat(ui): ..."
	@if [ -z "$(FILES)" ] || [ -z "$(MSG)" ]; then echo 'Error: isi FILES dan MSG. Contoh: make commit-files FILES="resources/" MSG="feat(ui): update tampilan"'; exit 1; fi
	git add $(FILES)
	git commit -m "$(MSG)"

deploy: ## Cek build & test lalu push semua commit lokal sekali saja ke GitHub/Vercel
	$(MAKE) check
	git push origin main

push: ## Cek build & test, lalu commit & push langsung ke GitHub main: make push MSG="pesan commit"
	@if [ -z "$(MSG)" ]; then echo 'Error: isi pesan commit. Contoh: make push MSG="feat: update tampilan"'; exit 1; fi
	$(MAKE) check
	git add -A
	git commit -m "$(MSG)"
	git push origin main
