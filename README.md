# Procurement Service (Laravel 12 + Vue 3 + Vuexy)

Enterprise-grade Procurement microservice built with **Laravel 12** (API) + **Vue 3** (SPA) using the **Vuexy Vertical Menu** template.  
Designed for **multi-tenant ERP microservices** with **JWT / gateway payload auth**, and a **workbench-style UI** for efficient operations.

---

## Table of Contents

- [Overview](#overview)
- [Key Features](#key-features)
- [Tech Stack](#tech-stack)
- [Repository Structure](#repository-structure)
- [Prerequisites](#prerequisites)
- [Local Setup (End-to-End)](#local-setup-end-to-end)
- [Environment Variables](#environment-variables)
- [Auth Modes (JWT / Payload / Dev)](#auth-modes-jwt--payload--dev)
- [Database & Seeding](#database--seeding)
- [Running the App](#running-the-app)
- [Using the UI](#using-the-ui)
- [API Reference (High-Level)](#api-reference-high-level)
- [Multi-Tenancy Rules](#multi-tenancy-rules)
- [Vuexy Template Setup](#vuexy-template-setup)
- [Troubleshooting](#troubleshooting)
- [Deployment Notes](#deployment-notes)
- [Enhancement Roadmap](#enhancement-roadmap)
- [Contributing](#contributing)
- [License](#license)

---

## Overview

This service implements the procurement domain for an ERP platform:

- Dashboard & analytics
- Requisitions
- RFQs & bidding
- Bid evaluation
- Purchase Orders (PO)
- Goods Receipt Note (GRN) & Quality Control (QC)
- Payments & finance hooks
- Vendors, Contracts
- Inventory & Warehouses
- Budgets and Fixed Assets scaffolding
- Procurement portal scaffolding (future add-on)

The service is built as a microservice and supports multi-tenancy by `company_id`, derived from the authenticated context.

---

## Key Features

- **Laravel 12 API** with tenant isolation (`company_id` scoped everywhere)
- **JWT support** (Bearer token) OR **gateway payload support** (`X-Auth-Payload`)
- **Dev auth mock** (`/dev/login`) for local development across browsers
- **Vuexy Vertical Menu SPA** with clean layout alignment
- **Workbench UX** foundation (tab-based flow can be enhanced further)
- **Sheet-like line entry** foundation for documents with item lines (PR/RFQ/PO/GRN)
- Simple install and run for local enhancements

---

## Tech Stack

- Backend: **Laravel 12**, PHP 8.2+
- Frontend: **Vue 3**, **Vite**, Vue Router, Pinia
- Template/UI: **Vuexy** (Vertical Menu Template), Bootstrap-based
- Auth: JWT (HS256) + Payload (base64 JSON)
- DB: MySQL / MariaDB / PostgreSQL (SQLite works for quick dev)

---

## Repository Structure

> Key folders/files

- `app/Http/Middleware/*`  
  Auth + tenant resolution middleware.
- `app/Http/Controllers/Api/*`  
  API controllers (Dashboard, core modules).
- `routes/api.php`  
  Protected API routes (`/api/v1/*`).
- `routes/web.php`  
  SPA shell + dev login.
- `resources/views/app.blade.php`  
  Vuexy HTML shell (loads Vuexy CSS/JS + Vite assets).
- `resources/js/*`  
  Vue SPA (router, views, layout components).
- `public/assets/*`  
  Vuexy static assets (CSS/JS/fonts/vendor libs).

---

## Prerequisites

Install these on your machine:

- PHP **8.2+**
- Composer **2.x**
- Node.js **18+** (recommended) + npm
- MySQL/MariaDB or PostgreSQL (optional: SQLite for dev)
- Git

---

## Local Setup (End-to-End)

### 1) Clone / Extract project

If you have the project in a folder already, skip this step.

```bash
git clone <your-repo-url> procurement-service
cd procurement-service
```


### 2) Install backend dependencies

```bash
composer install
```
### 2) Install backend dependencies

3) Install frontend dependencies
npm install
4) Copy environment file
cp .env.example .env
php artisan key:generate
5) Configure DB (in .env)

Example for MySQL:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=procurement_service
DB_USERNAME=root
DB_PASSWORD=

6) Migrate and seed
php artisan migrate --seed

7) Clear caches
php artisan optimize:clear
Environment Variables
Procurement Service .env (important keys)
APP_NAME="Procurement Service"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

# Session (dev-friendly)
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
SESSION_DOMAIN=null

# Microservices integration
SERVICE_SECRET=shared-service-secret-key
AUTH_SERVICE_URL=http://auth-service.test

# JWT verification (if using Bearer tokens)
JWT_SECRET=your-jwt-secret-key

# Dev mock payload (base64 JSON)
# Example JSON:
# { "user_id": 1, "company_id": 1, "access_token": "dev", "token_type": "bearer", "expires_in": 3600 }
PROCUREMENT_DEV_AUTH_PAYLOAD=BASE64_JSON_HERE
Auth Modes (JWT / Payload / Dev)

This service supports three authentication paths, in priority order:

1) Gateway Payload (recommended for microservices)

Send header:

X-Auth-Payload: <base64-encoded JSON>

Example decoded JSON:
```bash
{
  "user_id": 1,
  "company_id": 1,
  "access_token": "token-or-reference",
  "token_type": "bearer",
  "expires_in": 3600
}
```
The middleware stores this in the request context + session.

2) JWT Bearer Token

Send header:

Authorization: Bearer <jwt>

The service verifies HS256 signature using JWT_SECRET.

IMPORTANT: JWT must contain company_id.
user_id is typically from sub claim.

3) Dev Login (local only)

Open:

http://127.0.0.1:8000/dev/login

This reads PROCUREMENT_DEV_AUTH_PAYLOAD from .env, stores it in session, then redirects to /.

Use this if some browsers show Tenant not resolved.

```bash
php artisan tenant:backfill --company=1 --dry-run
php artisan tenant:backfill --company=1
```


Running the App

Start backend:

php artisan serve

Start frontend dev server:

npm run dev

Open:

http://127.0.0.1:8000