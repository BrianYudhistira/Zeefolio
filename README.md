<div align="center">

# ZeeFolio

**Multi-User Developer Portfolio & Content Management Platform**

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![React](https://img.shields.io/badge/React-18-61DAFB?style=flat-square&logo=react&logoColor=black)](https://react.dev)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-2.0-9553E9?style=flat-square&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Sanctum](https://img.shields.io/badge/Sanctum-4-0EA5E9?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com/docs/sanctum)
[![License: MIT](https://img.shields.io/badge/License-MIT-10B981?style=flat-square)](https://opensource.org/licenses/MIT)

</div>

---

## Overview

**ZeeFolio** is a full-stack multi-user portfolio platform built with **Laravel 13**, **Inertia.js v2**, and **React 18**. Each user receives an SEO-ready public portfolio under `/{slug}` paired with a dual-theme management dashboard, time-series view analytics, real-time notifications, role-based access control, and Sanctum-backed API authentication.

---

## Key Features

- **Multi-Tenant Public Portfolios** — Customizable landing page, project archive, and project detail galleries under `/{slug}`, with visibility controls (`Active`/`Draft`), canonical redirects, dynamic `/sitemap.xml`, and queued contact messaging.
- **Content Management Dashboard** — Dedicated modules for managing profile & hero content, projects & showcase media, tech stack skills, career experiences, and public contact links.
- **Automated Media & Performance Pipeline** — Server-side WebP conversion, EXIF orientation normalization, proportional resizing, versioned portfolio caching, and Vite vendor code-splitting.
- **Analytics & Real-Time Notifications** — Deduplicated portfolio view tracking with interactive time-range charts, Server-Sent Events (SSE) live notifications, and an auditable activity log with automatic retention pruning.
- **RBAC & Member Administration** — Granular Spatie permissions, custom roles, Eloquent authorization policies, member account moderation with immediate session/token revocation, and global skill catalog management.
- **REST API Authentication** — Stateless token-based `/api/*` endpoints powered by Laravel Sanctum with standardized JSON responses.

---

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Backend** | PHP 8.3+, Laravel 13, Spatie Permission, Laravel Sanctum |
| **Frontend** | React 18, Inertia.js v2, Tailwind CSS, Headless UI, Vite 7 |
| **Database & Queue** | MySQL / MariaDB (or SQLite), Laravel Database Queue |
| **Testing** | Pest 4 |

---

## Getting Started

### Prerequisites

- PHP >= 8.3 (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- Composer >= 2.x
- Node.js >= 20.x & NPM
- MySQL / MariaDB or SQLite

### Installation

```bash
# 1. Clone the repository and install dependencies
git clone https://github.com/BrianYudhistira/Zeee-Hub.git
cd Zeee-Hub
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Run migrations and link public storage
php artisan migrate
php artisan storage:link
```

Update `DB_*`, `APP_NAME`, `APP_URL`, and `MAIL_*` values in `.env` to match your environment.

### Running Locally

```bash
composer run dev
```

This starts the Laravel server, queue worker, Pail log tailer, and Vite dev server concurrently.

### Production Build

```bash
npm run build
php artisan optimize
```

---

## Project Structure

```text
├── app/
│   ├── Http/           # Admin, API, and Portfolio controllers, middleware, form requests & resources
│   ├── Mail/           # Queued mailables
│   ├── Models/         # Eloquent models & prunable records
│   ├── Policies/       # Resource authorization policies
│   └── Services/       # Business logic (portfolio, media optimization, analytics, SEO, auth, logs)
├── config/             # Application, portfolio, RBAC, and API configuration
├── database/           # Migrations & factories
├── resources/
│   ├── css/            # Global & modular admin design-token stylesheets
│   ├── js/             # Inertia pages, layouts, components, contexts, hooks & utilities
│   └── views/          # Root Blade/SEO template & mail templates
└── routes/             # Modular web, API, and console routes
```

---

## Testing & Maintenance

```bash
# Run test suite
composer test

# Prune expired logs, notifications, and analytics records
php artisan model:prune

# Clear application & permission caches
php artisan permission:cache-reset
php artisan optimize:clear
```

---

## License

Licensed under the [MIT License](https://opensource.org/licenses/MIT).
