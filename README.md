# Daily Read

A private, installable reading app. Claude writes a reading every day through **MCP**; you read it in the app and **like** the ones you enjoy. Claude reads your likes back to learn your taste.

- Laravel 12 · Inertia 2 · React 19 · Tailwind 4 · SQLite
- List page with title search, detail page with Markdown, estimated reading time
- Light / dark / system theme
- Installable PWA, and readings you've opened before stay available offline
- Single owner account (no registration)
- MCP server (`laravel/mcp`) with reading CRUD, protected by a secret token

---

## Environment variables

| Variable | Required | Description |
| --- | --- | --- |
| `APP_KEY` | yes | Laravel encryption key. Generate: `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` |
| `APP_URL` | yes | Public URL, e.g. `https://read.example.com` |
| `APP_TIMEZONE` | recommended | Your timezone, e.g. `Asia/Jakarta`. Used as "today" when Claude creates a reading without a date. Default `UTC` |
| `OWNER_EMAIL` | yes | Your login email |
| `OWNER_PASSWORD` | yes | Your login password. To change it, update the variable and redeploy |
| `MCP_TOKEN` | yes | Secret for the MCP endpoint. Generate: `openssl rand -hex 32`. If empty, MCP is disabled |
| `SESSION_LIFETIME` | no | Minutes, default `43200` (30 days) |
| `SESSION_SECURE_COOKIE` | no | Default `true`. Set to `false` only when testing over plain HTTP |

Every time the container starts, it:
1. creates the SQLite database if it doesn't exist
2. runs migrations
3. syncs the owner account from `OWNER_EMAIL` / `OWNER_PASSWORD`
4. caches config and routes

---

## Deploy on Dokploy

1. Push this repository to GitHub (or GitLab, Gitea, etc.).
2. In Dokploy, open **Project → Create Service → Compose**.
   - Provider: your Git repository, branch `main`.
   - Compose path: `./docker-compose.yml`.
3. In the **Environment** tab, add the variables above:
   ```env
   APP_KEY=base64:...
   APP_URL=https://read.example.com
   APP_TIMEZONE=Asia/Jakarta
   OWNER_EMAIL=you@example.com
   OWNER_PASSWORD=a-long-password
   MCP_TOKEN=64-hex-characters...
   ```
4. In the **Domains** tab, add your domain:
   - Service: `app`
   - Container port: `8080`
   - HTTPS on (Let's Encrypt)
5. Click **Deploy**.

**Your data.** Readings live in the named volume `daily_read_data`, at `/var/www/html/database/data/database.sqlite` inside the container. Redeploys keep it. To back it up, copy that file (together with any `-wal`/`-shm` files).

---

## Connect Claude (MCP)

The endpoint is `https://<your-domain>/mcp`. It accepts the token in either of two forms:

- **Token in the URL:** `https://<your-domain>/mcp/<MCP_TOKEN>`. Use this for clients that can't send custom headers, such as custom connectors on Claude.ai or Claude Desktop.
- **Bearer header:** `Authorization: Bearer <MCP_TOKEN>`.

**Claude.ai / Claude Desktop**

Go to *Settings → Connectors → Add custom connector* and paste:

```
https://<your-domain>/mcp/<MCP_TOKEN>
```

**Claude Code**

```bash
claude mcp add --transport http daily-read https://<your-domain>/mcp \
  --header "Authorization: Bearer <MCP_TOKEN>"
```

> Treat the URL with the token like a password. If it leaks, change `MCP_TOKEN` and redeploy. Use a long random token (`openssl rand -hex 32`). The container's nginx log already hides the token. If you turn on request logging in Dokploy/Traefik, use the Bearer-header form instead, or keep those logs private.

### Tools

| Tool | What it does |
| --- | --- |
| `list_readings` | List newest first, with excerpts. Filters: `search` (title), `category`, `liked`, `date_from`, `date_to`, `page`, `per_page` |
| `get_reading` | One reading with its full Markdown content |
| `create_reading` | `title`, `category`, `content` (Markdown), optional `date` (defaults to today) |
| `update_reading` | Change any field by `id` |
| `delete_reading` | Delete by `id` |
| `list_categories` | Categories with reading counts and like counts |

### Example scheduled-task prompt

> Every morning at 06:00: use the Daily Read connector. First call `list_categories` and `list_readings` with `liked: true` to understand what I enjoy, and `list_readings` for the last 14 days to avoid repeating topics. Then write one new reading (5–8 minutes long, in English, well-structured Markdown with a few subheadings, no top-level title heading) on a topic I'm likely to enjoy, occasionally stretching into a related area. Save it with `create_reading` using today's date and a fitting existing category.

---

## Local development

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
# set OWNER_EMAIL / OWNER_PASSWORD / MCP_TOKEN in .env
touch database/data/database.sqlite
php artisan migrate --seed     # demo readings + owner account
composer run dev               # Laravel server + Vite
```

- Tests: `php artisan test`
- Regenerate PWA icons after editing `public/logo.svg`: `node scripts/generate-icons.mjs`
- Run the production image locally:
  ```bash
  APP_KEY=base64:$(openssl rand -base64 32) APP_URL=http://localhost:8080 \
  OWNER_EMAIL=me@example.com OWNER_PASSWORD=secret MCP_TOKEN=dev SESSION_SECURE_COOKIE=false \
  docker compose up --build
  ```
  `docker-compose.yml` only exposes port 8080 to Dokploy's network. To reach it from your machine, add `ports: ["8080:8080"]` temporarily.
