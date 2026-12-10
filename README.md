# DevTrack — Project & Issue Tracker

A full-stack project and issue-tracking web application built with **Laravel 12**, **Vue 3 + Nuxt UI**, and **PostgreSQL**.

## Tech Stack
- **Backend:** Laravel 12 (REST API, Sanctum Auth, Policies, API Resources, PHPUnit)
- **Frontend:** Vue 3 (Composition API), Pinia, Vue Router, Nuxt UI, Tailwind CSS, Axios
- **Database:** PostgreSQL (`ILIKE` case-insensitive search, `JSONB` audit logs, indexed queries)

## Key Features
- **Authentication & Authorization:** Token-based auth via Laravel Sanctum + Policy-enforced project ownership + one-click Demo Login.
- **Project & Task CRUD:** Create/delete projects, manage tasks with status, priority, due dates, assignees, and tags.
- **Server-Side Filtering & Search:** Debounced Vue search querying PostgreSQL via `ILIKE`, status/priority filters, and pagination.
- **Collaboration & Audit Log:** Task comments and automatic `JSONB` activity history tracking changes over time.

## Demo Account
- **Email:** `demo@devtrack.test`
- **Password:** `password`

## Local Setup

### 1. Backend (Laravel + PostgreSQL)
```bash
cd backend
composer install
cp .env.example .env
# Update DB_CONNECTION=pgsql and PostgreSQL credentials in .env
php artisan key:generate
php artisan migrate --seed
php artisan serve