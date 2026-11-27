# Fulala (vanilla jQuery + PHP)

Flat PHP snapshot of Fulala with the front controller, SQLite stores, and canvas editor intact.

**Reviewed 2026-11-27** · 2026-08-20 → 2026-08-20 · 1 commit

- **What it is** — Single-directory Fulala build: PHP router, three SQL migrations, jQuery client, and a full canvas editor
- **Focus** — Keep the product deployable by `rsync` to any PHP host with no workspace tooling
- **Learning outcome** — Read every route, template, and migration in one afternoon without framework indirection
- **Innovation** — Menus come from SQLite and re-sync to every connected client every 30 seconds instead of living in HTML
- **Build** — one-day build, 1 commit

## Screenshots / evidence

No captured visual surface — flattened PHP snapshot with no committed screenshots

## Run

```bash
cd ~/Desktop/fulala-vanilla-jquery-php
php scripts/migrate.php up
php scripts/seed.php
cd public/ && php -S localhost:8080
open http://localhost:8080
php scripts/serve.php 8080
php scripts/migrate.php status
php scripts/migrate.php rollback
```

## Details

Default login `admin@fulala.local` / `admin123`; canvas autosaves every 5000 ms into `canvas_states`; deployment is one directory
