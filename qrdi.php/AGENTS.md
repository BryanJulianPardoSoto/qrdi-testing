# AGENTS.md

## Project overview

This repository is a Laravel 12 application with a small PHP backend and Vite-based frontend assets. The app is organized around the standard Laravel conventions:

- `app/` for application logic, models, and controllers
- `routes/web.php` for HTTP routes
- `resources/views/` for Blade templates
- `resources/js/` and `public/css/` for frontend assets
- `database/migrations/` and `database/seeders/` for schema and seed data
- `tests/` for PHPUnit coverage

## Working conventions

- Prefer Laravel conventions over custom abstractions.
- Keep controller logic thin; put business logic in models/services when it makes sense.
- Blade views should primarily render HTML; avoid embedding heavy logic in templates.
- If a route is changed, ensure the corresponding Blade or controller behavior remains consistent.
- For frontend updates, prefer the existing Vite pipeline and avoid introducing unrelated build tooling.

## Commands to use

Use the project scripts from the repo root:

- Install dependencies and initialize the app:
  - `composer install`
  - `npm install`
- Run the Laravel app locally:
  - `php artisan serve`
  - or `npm run dev` for the Vite dev server
- Run the test suite:
  - `php artisan test`
- Build frontend assets:
  - `npm run build`

## Important project-specific notes

- This app appears to be a small, direct route-driven Laravel project rather than a large multi-service codebase.
- The default route in `routes/web.php` serves the `ingreso` view, so route changes and view names should stay aligned.
- Generated output under `storage/`, `bootstrap/cache/`, and vendor-managed artifacts should not be edited directly unless the task explicitly requires it.
- Keep changes minimal and scoped to the request; avoid broad repo-wide refactors unless necessary.

## Safety and operating rules

- Do not delete or rewrite database files, migrations, or seed data without explicit instruction.
- Do not modify environment configuration or secrets unless the task clearly calls for it.
- Prefer small, targeted edits over sweeping changes.
- Validate with the smallest relevant command (for example, `php artisan test` or `npm run build`) after a change.
- If a request is ambiguous, read the relevant Laravel file and route/view pair before making changes.

## When creating or editing code

- Match the existing Laravel and Blade style used in the project.
- Preserve current naming patterns and route/view structure.
- Favor incremental edits that adapt the existing architecture instead of introducing new frameworks or patterns.

## Suggested next customizations

If more guidance is needed later, the next useful additions would be:

- a frontend-specific instruction file for `resources/js/` and `public/css/`
- a backend instruction file for `app/`, `routes/`, and `database/`
- a test-focused prompt for Laravel validation workflows
