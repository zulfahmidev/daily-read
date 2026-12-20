# Daily Read — Design

## Intent
Personal PWA to read daily articles written by the owner's Claude. Claude runs a scheduled task, writes a reading, and stores it via MCP. The owner reads on the web and "likes" readings; Claude reads likes back via MCP to learn the owner's taste.

## Goals
- List page (search by title, pagination) and detail page.
- Reading: date, title, category, content (Markdown), liked. Reading time computed (words / 200 wpm).
- MCP server with CRUD over readings (+ list categories, filter by liked).
- Installable PWA with own logo; light/dark/system theme; modern, clean UI; UI in English.
- Deploy on Dokploy via Docker Compose.

## Non-goals
- Multi-user, registration, comments, public sharing.
- Editing readings from the web UI (writing is Claude's job via MCP).

## Constraints
- Laravel + Inertia + React + SQLite (owner's choice).
- Data must survive redeploys (SQLite on a Docker volume).

## Approaches
- Deploy: shared hosting + .htaccess → GitHub Actions build → **Dokploy + Docker (picked by owner)**.
- MCP auth: OAuth (heavy) vs **static secret token via Bearer header or URL segment (my call; works from Claude.ai, Desktop, Claude Code)**.
- Access: public vs **private single-owner login (my call, approved)** so likes stay the owner's signal.

## Decisions
- Laravel 12, Inertia 2, React 19 + TypeScript, Tailwind 4, `laravel/mcp`.
- Single owner account seeded from `.env` (`OWNER_EMAIL`, `OWNER_PASSWORD`); no register/reset routes; long remember-me session.
- `readings` table: id, date, title, category, content (markdown), liked (bool), timestamps. Reading time is derived.
- Markdown rendered client-side with sanitization (no raw HTML).
- MCP endpoint `/mcp` (Bearer `MCP_TOKEN`) and `/mcp/{token}` alias. Tools: list_readings, get_reading, create_reading, update_reading, delete_reading, list_categories.
- PWA: manifest + service worker (network-first for pages, cache-first for build assets); SVG logo + PNG icons.
- Docker: multi-stage (node build, composer, serversideup/php 8.4 fpm-nginx), volume for `database/`, migrate + owner seed on start.

## Left to the builder
Exact visual styling, component structure, icon rendering method.
