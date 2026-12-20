# Daily Read — Multi-user, read status, categories, filters

Builds on `2026-12-20-daily-read-design.md`. Approved by owner in chat on 2026-12-20.

## Intent
The owner now uses Gemini (connected via the existing MCP endpoint) and wants others to use the app too. Readings stay one shared feed written by the AI; each user keeps their own likes and read status. Gemini learns from aggregate likes. Categories become managed entities (Gemini could not "create a category" before).

## Goals
- Open registration (name, email, password). No email verification, no password reset (no SMTP). Register is rate-limited.
- Owner account from env still synced; it no longer deletes other users.
- Per-user state table `reading_user` (`liked`, `read_at`).
- Read status: auto-marked when the user reaches the end of the article; manual "Mark as read / unread" toggle. Unread cards stand out, read cards are dimmed.
- List filters: category chips + status (All / Unread / Read / Liked), combinable with title search, kept in the URL.
- `categories` table (`name` unique case-insensitive, `description` nullable). Readings reference a category; `create_reading` rejects unknown categories (error lists available ones).
- MCP: new `create_category`, `update_category`, `delete_category` (refuse if it has readings unless `move_to` given). `list_readings`/`get_reading` expose `like_count`, `read_count`; `liked` filter means like_count > 0; `sort: newest|most_liked`. `list_categories` returns description + reading/like/read counts. `update_reading` no longer accepts `liked`.
- Readings stay login-only.
- Data migration: existing category strings become categories; existing `liked=true` become likes of the owner account (OWNER_EMAIL, else first user).

## Non-goals
Admin UI, per-user feeds/tokens, email features, public (guest) reading.

## Approaches
- Shared feed + per-user state (**picked**) vs per-user feeds with their own MCP tokens (rejected: platform-level complexity).
- Unknown category on create: reject (**picked, my recommendation, accepted**) vs auto-create.
