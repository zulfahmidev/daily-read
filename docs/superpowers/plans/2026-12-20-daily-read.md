# Daily Read Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A private, installable reading PWA whose readings are written by Claude over MCP and liked by the owner on the web.

**Architecture:** Laravel 12 app (React starter kit: Inertia + React + TS + Tailwind) with a single `readings` table in SQLite. Web side: owner-only login, list + detail pages, like toggle. MCP side: `laravel/mcp` server on `/mcp` guarded by a static token. Shipped as one Docker image for Dokploy.

**Tech Stack:** PHP 8.4, Laravel 12, Inertia 2, React 19, TypeScript, Tailwind 4, laravel/mcp, Pest, SQLite, serversideup/php:8.4-fpm-nginx.

**Spec:** `docs/superpowers/specs/2026-12-20-daily-read-design.md`

## Global Constraints

- UI copy in English.
- Single owner, credentials from `.env`: `OWNER_EMAIL`, `OWNER_PASSWORD`. No registration, password reset, email verification, or profile-delete routes.
- MCP auth token from `.env`: `MCP_TOKEN`. Accept `Authorization: Bearer <token>` or `/mcp/{token}`. Empty `MCP_TOKEN` ⇒ MCP disabled (401/404).
- Reading time = `max(1, ceil(words / 200))` minutes.
- Content is Markdown; rendered without raw HTML.
- SQLite file at `database/data/database.sqlite` (directory mounted as Docker volume).

## Review Focus

- Wrong or missing MCP token → 401, never data. (Task 3 test)
- Search with `%`/`_` or empty string behaves sanely (literal match / no filter). (Task 4 test)
- Markdown containing `<script>` is not executed — rendered as text. (Task 5: react-markdown without rehype-raw)
- `create_reading` with invalid date or empty title returns a tool error, not a 500. (Task 3 test)
- Container restart keeps readings and the owner account isn't duplicated (seed is idempotent `updateOrCreate`). (Task 2 test)

---

### Task 1: Scaffold + Reading model

**Files:**
- Create: Laravel React starter kit in repo root; `app/Models/Reading.php`; `database/migrations/xxxx_create_readings_table.php`; `database/factories/ReadingFactory.php`
- Test: `tests/Unit/ReadingTest.php`

**Interfaces:**
- Produces: `Reading` model — fillable `date, title, category, content, liked`; casts `date:date`, `liked:boolean`; accessor `reading_time` (int, minutes) appended; `toMcpArray(bool $withContent = true): array`; scope `search(?string $q)` (title LIKE, escaped).

- [ ] Step 1: `laravel new` with React starter kit (Pest, SQLite), `git init`, commit.
- [ ] Step 2: Test: 400-word content ⇒ `reading_time === 2`; 10 words ⇒ 1; search `"50%"` only matches titles containing literal `50%`.
- [ ] Step 3: Migration (indexes on `date`, `category`, `liked`), model, factory. Point `DB_DATABASE` default to `database/data/database.sqlite`.
- [ ] Step 4: `php artisan test` PASS; commit.

### Task 2: Owner-only auth

**Files:** Modify `routes/auth.php`, `routes/settings.php`, auth pages, `config/auth.php`; Create `app/Console/Commands/SyncOwner.php` (`owner:sync`); Test `tests/Feature/AuthTest.php`

- [ ] Step 1: Tests: `/register` 404; guest `/` redirects to `/login`; `owner:sync` twice yields exactly one user with `OWNER_EMAIL`, password checks against `OWNER_PASSWORD`.
- [ ] Step 2: Remove register/reset/verify/profile-delete; keep login (remember me checked by default), logout, appearance settings. `owner:sync` = `User::updateOrCreate(['email'=>…], ['name'=>'Owner','password'=>…])`, no-op if env missing. Set `SESSION_LIFETIME` long (e.g. 525600).
- [ ] Step 3: Tests PASS; commit.

### Task 3: MCP server

**Files:** Create `app/Mcp/Servers/DailyReadServer.php`, `app/Mcp/Tools/{ListReadings,GetReading,CreateReading,UpdateReading,DeleteReading,ListCategories}.php`, `app/Http/Middleware/McpToken.php`, `routes/ai.php`; Test `tests/Feature/McpTest.php`

**Interfaces:**
- Tools (names snake_case):
  - `list_readings(search?, category?, liked?, date_from?, date_to?, page?=1, per_page?=20≤100)` → items via `toMcpArray(false)` + pagination meta.
  - `get_reading(id)`; `create_reading(title, category, content, date?=today)`; `update_reading(id, title?, category?, content?, date?, liked?)`; `delete_reading(id)`; `list_categories()` → `[{category, count, liked_count}]`.
- Server instructions explain purpose and that `liked=true` reflects the owner's taste.

- [ ] Step 1: Tests via `DailyReadServer::tool(...)`: create then get returns same title; list with `liked:true` returns only liked; invalid date errors; delete removes. HTTP: POST `/mcp` without token → 401; with wrong token → 401; with `Bearer` correct token → not 401; `/mcp/{token}` correct → not 401.
- [ ] Step 2: Implement; `hash_equals` token compare; exclude `/mcp*` from CSRF.
- [ ] Step 3: Tests PASS; commit.

### Task 4: Web routes + controllers

**Files:** Create `app/Http/Controllers/ReadingController.php`; Modify `routes/web.php`; Test `tests/Feature/ReadingPagesTest.php`

**Interfaces:**
- `GET /` → Inertia `readings/index` props `{readings: paginator(12) of {id,date,title,category,excerpt,reading_time,liked}, filters:{search}}`, ordered `date desc, id desc`.
- `GET /readings/{reading}` → `readings/show` props `{reading: {id,date,title,category,content,reading_time,liked}}`.
- `POST /readings/{reading}/like` → toggles `liked`, redirects back.

- [ ] Step 1: Tests for each (auth required, search filters, toggle flips).
- [ ] Step 2: Implement; tests PASS; commit.

### Task 5: Frontend pages, theme, logo

**Files:** Create `resources/js/pages/readings/{index,show}.tsx`, `resources/js/layouts/reader-layout.tsx`, `resources/js/components/{reading-card,like-button,theme-toggle,app-logo-icon}.tsx`, `public/logo.svg`; delete dashboard/unused starter pages.

- [ ] Step 1: `npm i react-markdown remark-gfm @tailwindcss/typography`.
- [ ] Step 2: List: header (logo, search with debounce → `router.get` preserveState, theme toggle light/dark/system, logout), cards (date, category badge, `N min read`, heart), pagination, empty state. Detail: back link, meta, prose content (`prose dark:prose-invert`), like button (optimistic).
- [ ] Step 3: `npm run build` + `npm run types` clean; commit.

### Task 6: PWA

**Files:** Create `public/manifest.webmanifest`, `public/sw.js`, `public/icons/*.png` (192, 512, maskable 512, apple-touch 180), `public/favicon.svg`; Modify `resources/views/app.blade.php`, `resources/js/app.tsx`

- [ ] Step 1: Render PNGs from logo SVG (e.g. `rsvg-convert` or a node script with sharp).
- [ ] Step 2: Manifest (`name: "Daily Read"`, `display: standalone`, theme colors); SW: cache-first `/build/*` & icons, network-first navigations with offline fallback to cache; register in `app.tsx` in production.
- [ ] Step 3: Test: `GET /manifest.webmanifest` 200 & JSON; commit.

### Task 7: Docker / Dokploy

**Files:** Create `Dockerfile`, `docker-compose.yml`, `.dockerignore`, `docker/entrypoint.d/50-daily-read.sh`, `.env.example` updates, `README.md`

- [ ] Step 1: Multi-stage: `node:22` builds assets (needs PHP for wayfinder ⇒ build stage uses composer image deps or `--skip` wayfinder generation using committed files); final `serversideup/php:8.4-fpm-nginx` with vendor + build. Entry script: ensure sqlite file, `migrate --force`, `owner:sync`, cache config/routes/views.
- [ ] Step 2: Compose: service `app`, port 8080, env from Dokploy, named volume `daily_read_data:/var/www/html/database/data`.
- [ ] Step 3: `docker compose build` and run locally; `curl` login page 200 and MCP 401 without token; commit.
- [ ] Step 4: README: Dokploy setup, env vars, connecting Claude (URL `https://<domain>/mcp/<MCP_TOKEN>` or Bearer header), example scheduled-task prompt.
