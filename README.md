# Daily Read

An installable reading app. An AI assistant (Gemini, Claude, or any MCP client) writes a reading every day through **MCP**. Everyone reads the same feed, and each reader keeps their own **likes** and **read / unread** status. The AI reads the combined likes and reads back to learn what people enjoy.

- Laravel 12 · Inertia 2 · React 19 · Tailwind 4 · SQLite
- List page with title search, category chips, and status filter (All / Unread / Read / Liked)
- Detail page with Markdown and estimated reading time. A reading is marked read automatically when you reach the end, and you can mark it read or unread by hand
- Open registration. Likes and read status are per user
- Light / dark / system theme
- Installable PWA, and readings you've opened before stay available offline
- MCP server (`laravel/mcp`) for managing readings and categories, protected by a secret token

---

## Environment variables

| Variable | Required | Description |
| --- | --- | --- |
| `APP_KEY` | yes | Laravel encryption key. Generate: `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` |
| `APP_URL` | yes | Public URL, e.g. `https://read.example.com` |
| `APP_TIMEZONE` | recommended | Your timezone, e.g. `Asia/Jakarta`. Used as "today" when Claude creates a reading without a date. Default `UTC` |
| `OWNER_EMAIL` | yes | Owner login email. This account is created or updated on every start. Anyone else can sign up at `/register` |
| `OWNER_PASSWORD` | yes | Owner login password. To change it, update the variable and redeploy |
| `MCP_TOKEN` | yes | Secret for the MCP endpoint. Generate: `openssl rand -hex 32`. If empty, MCP is disabled |
| `READING_RETENTION_DAYS` | no | Delete readings older than this many days when `POST /api/readings/prune` is called, e.g. `90`. Empty = disabled |
| `READING_PRUNE_KEEP_LIKED` | no | Default `true`: old readings that someone liked are kept. Set `false` to delete them too |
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

## Connect your AI (MCP)

The endpoint is `https://<your-domain>/mcp`. It accepts the token in either of two forms:

- **Token in the URL:** `https://<your-domain>/mcp/<MCP_TOKEN>`. Use this for clients that can't send custom headers, such as custom connectors on Claude.ai or Claude Desktop.
- **Bearer header:** `Authorization: Bearer <MCP_TOKEN>`.

**Gemini (web app)**

Open *Settings → Apps* (Connected apps), add a custom app, and paste the token URL below. This feature is English-only and depends on your account and region.

```
https://<your-domain>/mcp/<MCP_TOKEN>
```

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
| `list_readings` | List with excerpts, `like_count` and `read_count` (summed over all readers). Filters: `search` (title), `category`, `liked` (liked by at least one reader), `date_from`, `date_to`. `sort`: `newest` or `most_liked`. Paging: `page`, `per_page` |
| `get_reading` | One reading with its full Markdown content and counts |
| `create_reading` | `title`, `category` (must already exist), `content` (Markdown), optional `date` (defaults to today) |
| `update_reading` | Change title, category, content or date by `id` |
| `delete_reading` | Delete by `id` |
| `list_categories` | Categories with description, reading count, like count and read count |
| `create_category` | `name` and an optional `description`, which tells the AI what to write in that category |
| `update_category` | Rename (`new_name`) or change the `description` |
| `delete_category` | Delete a category. If it still has readings, pass `move_to` to move them to another category first |

### Example scheduled-task prompt

> Every morning at 06:00: use the Daily Read app. First call `list_categories` to read each category's description and see which categories get the most likes and reads. Then call `list_readings` with `sort: "most_liked"` to see what readers enjoy, and again for the last 14 days to avoid repeating topics. Write one new reading: 5–8 minutes long, in English, well-structured Markdown with a few subheadings, no top-level title heading. Follow the chosen category's description. Save it with `create_reading`, using today's date and an existing category.

Set up the categories first, for example: *"Create a category News with the description: neutral summary of today's most important tech news, 3–5 minutes."*

---

## Cleanup API

Delete old readings from your own cron job (cron-job.org, Dokploy Schedules, etc.):

```bash
curl -X POST https://<your-domain>/api/readings/prune \
  -H "Authorization: Bearer <MCP_TOKEN>" -H "Accept: application/json"
```

The response looks like `{"deleted":3,"retention_days":90,"cutoff_date":"2026-09-21","kept_liked":true}`.

- A reading's age is measured from its `date`.
- Readings dated before `cutoff_date` (today minus `READING_RETENTION_DAYS`) are deleted, together with every reader's like and read status for them.
- If `READING_RETENTION_DAYS` is not set, the call returns `422` and deletes nothing.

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
