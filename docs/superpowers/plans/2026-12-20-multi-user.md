# Multi-user Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans (owner chose native execution). Steps use checkbox (`- [ ]`) syntax.

**Goal:** Shared AI-written feed with per-user likes/read status, open registration, managed categories, and list filters.

**Architecture:** New `categories` and `reading_user` tables; `readings.category` → `category_id`, `readings.liked` dropped (moved to owner's state). `ReadingState` model for `reading_user`. Controllers compute per-user flags via subselects; MCP reports aggregates.

**Tech Stack:** as before (Laravel 12, Inertia 2, React 19, laravel/mcp, PHPUnit).

**Spec:** `docs/superpowers/specs/2026-12-20-multi-user-design.md`

## Global Constraints
- UI copy English. Owner sync must never delete users.
- Status filter values: `all|unread|read|liked`. Category filter by category id (`?category=<id>`).
- Category names unique case-insensitively; lookups by name are case-insensitive.
- Migration must preserve existing production data (readings, categories, owner likes).

## Review Focus
- Migration on an existing DB with readings + likes keeps everything and links likes to the owner (manual check on local DB copy + test).
- User A's like/read never shows for user B. (Task 3 test)
- Status filters with no state rows (new user) → all readings unread. (Task 3 test)
- Deleting a category with readings without `move_to` is refused. (Task 2 test)
- Register throttle and duplicate email validation. (Task 4 test)

---

### Task 1: Schema + models + data migration
Files: migrations `create_categories_table`, `create_reading_user_table`, `move_category_and_likes`; `app/Models/{Category,ReadingState}.php`; modify `Reading`, `User`, factories; tests `ReadingModelTest`, new `DataMigrationTest`.
Interfaces: `Category{name, description}` hasMany readings, `Category::findByName(string): ?Category`; `Reading` belongsTo category, hasMany `states`; `Reading::scopeWithStats()` adds `like_count`, `read_count`; `Reading::scopeWithUserState(User)` adds `is_liked`, `read_at`; `Reading::scopeStatus(User, string)`; `ReadingState{user_id, reading_id, liked, read_at}`.
- [ ] Tests (RED), migrations/models, tests GREEN, commit.

### Task 2: MCP update
Files: `app/Mcp/Tools/*` (+ `CreateCategory`, `UpdateCategory`, `DeleteCategory`), server instructions; `tests/Feature/McpTest.php`.
- [ ] Tests for: create_reading unknown category → error listing categories; category CRUD; delete refusal + move_to; counts in list; sort most_liked. RED → GREEN, commit.

### Task 3: Web per-user state + filters
Files: `ReadingController` (index filters, show state, `like`, `read`), routes, `ReadingPagesTest`.
- [ ] Tests: isolation between users, status filters, category filter, read toggle. RED → GREEN, commit.

### Task 4: Registration + owner sync
Files: restore `RegisteredUserController`, `register.tsx`, routes; `SyncOwner`; `OwnerAuthTest`, `RegistrationTest`.
- [ ] Tests: register works and logs in, duplicate email rejected, throttle, owner:sync keeps other users. RED → GREEN, commit.

### Task 5: Frontend
Files: `pages/readings/{index,show}.tsx`, `components/{reading-card,filter-bar,read-toggle}.tsx`, login/register links, types.
- [ ] Filter chips + status segmented control, unread styling, auto-read sentinel, mark read/unread button; tsc + build; browser check; commit.

### Task 6: Docs + final review
- [ ] README (registration, categories, MCP tool table, scheduled prompt), docker build smoke test with migration on a copy of an old-schema DB, final reviewer, fixes.
