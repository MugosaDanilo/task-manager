# Task Manager

A Scrum-style project & task management application. Organize work into **projects**,
plan **sprints**, break work down into **tasks**, assign teammates, track time, discuss
in threaded comments, and follow progress through activity history, notifications and
statistics.

Built as a single-page app using **Laravel** on the backend and **Vue 3 + Inertia** on
the frontend (no separate REST client — Inertia bridges the two).

---

## Authors

| Area | Developer |
| --- | --- |
| **Backend** — Laravel API, database schema, business logic, authorization | repository owner [@MugosaDanilo](https://github.com/MugosaDanilo) |
| **Frontend** — Vue + Inertia UI, pages, components, styling | [@cbhud](https://github.com/cbhud) |

---

## Features

- **Projects** — create projects, add members, assign per-project roles, transfer/manage
  ownership.
- **Sprints** — plan time-boxed sprints inside a project and move tasks in and out of them.
- **Tasks** — priority, status, story points, deadlines, estimated time, task type, and a
  product-backlog area for unscheduled work.
- **Assignments** — assign one or more users to a task.
- **Time tracking** — log time against tasks and compare it to estimates.
- **Comments** — threaded comments (with replies) on tasks, editable and deletable.
- **Activity history** — every task change is recorded and viewable as an activity log.
- **Notifications** — in-app notifications for relevant events.
- **Archive & restore** — soft-deleted projects, sprints and tasks go to an archive and
  can be restored or permanently deleted.
- **Statistics** — overall and per-project statistics dashboards.
- **User management** — admins can create, edit and delete users (with full validation and
  inline error messages).
- **Authentication** — login, registration, email verification, and password reset
  (Laravel Breeze), plus role-based access control (`admin` / `user`).

---

## Tech stack

**Backend**
- PHP 8.2+ / [Laravel 12](https://laravel.com)
- Laravel Sanctum (API tokens), Laravel Breeze (auth scaffolding)
- Eloquent ORM with soft deletes, policies & gates for authorization
- Database: SQLite by default (any Laravel-supported DB works — MySQL/PostgreSQL)

**Frontend**
- [Vue 3](https://vuejs.org) + [Inertia.js](https://inertiajs.com)
- [Vite](https://vitejs.dev) build tooling
- [Tailwind CSS](https://tailwindcss.com)
- Ziggy (Laravel routes in JS)

**Testing**
- PHPUnit (backend), Cypress (end-to-end)

---

## Getting started

### Requirements

- PHP **8.2+**
- Composer **2.x**
- Node.js **18+** and npm

### Setup

```bash
# 1. Install dependencies
composer install
npm install

# 2. Create the environment file and app key
cp .env.example .env        # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

**3. Configure the database.** The simplest option is SQLite. In `.env` set:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/task-manager/database/database.sqlite
```

Then create the file and run the migrations:

```bash
# create the SQLite file
touch database/database.sqlite      # PowerShell: New-Item -ItemType File database/database.sqlite

php artisan migrate
```

> Prefer MySQL/PostgreSQL? Set the usual `DB_*` values in `.env` instead and skip the
> SQLite file.

**4. (Optional) Seed a starter admin user + demo project:**

```bash
php artisan db:seed
```

This creates an admin account:

| Email | Password | Role |
| --- | --- | --- |
| `admin@example.com` | `admin123` | admin |

### Run the app

```bash
composer run dev
```

This starts everything at once:

- **App** → http://localhost:8000
- Queue worker (background jobs)
- Vite dev server (hot-reloading assets)

Open **http://localhost:8000** and log in.

> To run the pieces separately: `php artisan serve`, `php artisan queue:listen`, and
> `npm run dev` in three terminals.

---

## Common commands

| Command | What it does |
| --- | --- |
| `composer run dev` | Run app + queue + Vite together (development) |
| `npm run dev` | Vite dev server only |
| `npm run build` | Build production frontend assets |
| `php artisan migrate` | Run database migrations |
| `php artisan migrate:fresh --seed` | Rebuild the DB from scratch and seed it |
| `php artisan test` | Run the PHPUnit test suite |
| `npx cypress open` | Open the Cypress E2E runner |

---

## Project structure

```
app/
  Http/Controllers/    Project, Sprint, Task, Comment, User, Statistics, Notification, Archive…
  Models/              Project, Sprint, Task, Comment, TaskHistory, TimeTracking, User
  Policies/            Authorization rules for projects/sprints/tasks/comments
database/
  migrations/          Schema (projects, sprints, tasks, assignees, comments, history, …)
  seeders/             DatabaseSeeder (starter admin + demo project)
routes/
  web.php              App routes (projects, sprints, tasks, users, statistics, archive)
  auth.php             Breeze auth routes
resources/js/
  Pages/               Inertia pages (Vue): Dashboard, Projects, Sprints, Users, Statistics…
  Components/          Shared Vue components
  Layouts/             App layouts
```

---

## License

Released under the [MIT License](https://opensource.org/licenses/MIT).
