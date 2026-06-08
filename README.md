# Partner Directory — WordPress Plugin

A custom WordPress plugin for managing and displaying a directory of **Partner Organizations**. Built as a take-home assessment covering full-stack WordPress development and DevOps practices.

## Purpose

This plugin lets site administrators:

- Create and manage **Partner** records in the WordPress admin
- Assign a **logo**, **website URL**, and **category** (Education, Nonprofit, Corporate)
- Display partners on the front end using a **Gutenberg block**
- Expose partner data via a **custom REST API** for headless or integration use cases

---

## Features

| Feature | Description |
|---------|-------------|
| Custom Post Type | `partner` with custom capabilities (`edit_partner`, `edit_partners`, etc.) |
| Taxonomy | `partner_category` with default terms: Education, Nonprofit, Corporate |
| Meta fields | Logo (media library) and Website URL with nonce + capability checks |
| Gutenberg block | **Partner Directory** block with category filter and column controls |
| REST API | `GET /wp-json/custom/v1/partners` with optional `?category=` filter |
| Caching | WordPress transients (5-minute TTL, auto-flush on save/delete) |
| Rate limiting | 60 requests/minute per IP on the REST endpoint |
| CI | GitHub Actions workflow for PHP syntax checks |

---

## Local Development Setup

Two options are provided: **DDEV** (preferred) or **Docker Compose**.

### Prerequisites

- [DDEV](https://ddev.com/get-started/) **or** Docker + Docker Compose
- Git

### Option A — DDEV (Recommended)

```bash
git clone <your-repo-url>
cd partner-directory

ddev start
```

On first start, DDEV will:

1. Download WordPress into `web/`
2. Symlink this plugin into `web/wp-content/plugins/`
3. Run a fresh WordPress install
4. Activate the Partner Directory plugin

**Access the site:**

| | |
|---|---|
| URL | https://partner-directory.ddev.site |
| Admin | `/wp-admin` |
| Username | `admin` |
| Password | `admin` |

**Useful commands:**

```bash
ddev wp plugin list
ddev wp post list --post_type=partner
ddev launch wp-admin
ddev stop
```

### Option B — Docker Compose

```bash
git clone <your-repo-url>
cd partner-directory

docker compose up -d
```

Wait for the containers to become healthy, then open:

| | |
|---|---|
| URL | http://localhost:8080 |
| Admin | http://localhost:8080/wp-admin |

Complete the WordPress installation wizard, then activate **Partner Directory** under **Plugins**.

To stop:

```bash
docker compose down
```

---

## How to Use the Plugin

### 1. Add partners (Admin)

1. Log in to **wp-admin**
2. Go to **Partners → Add New**
3. Enter the **partner name** (post title)
4. In **Partner Details**, set the **Website URL** and upload a **Logo**
5. Assign a **Partner Category** (Education, Nonprofit, or Corporate)
6. Click **Publish**

### 2. Display partners (Front end)

1. Edit any page or post in the block editor
2. Click **+** and search for **Partner Directory**
3. Insert the block
4. Use the sidebar **Display Settings** to:
   - Filter by category (optional)
   - Adjust column count (1–6)
5. Publish the page

Each partner shows their logo, name (linked to their website), and category.

### 3. REST API

**Endpoint:**

```
GET /wp-json/custom/v1/partners
GET /wp-json/custom/v1/partners?category=education
```

**Example response:**

```json
{
  "partners": [
    {
      "id": 12,
      "name": "Acme Foundation",
      "logo_url": "https://example.com/wp-content/uploads/logo.png",
      "website_url": "https://acme.org",
      "category": "Nonprofit",
      "category_slug": "nonprofit"
    }
  ],
  "total": 1
}
```

**Headers:**

- `X-Partner-Directory-Cache: HIT|MISS` — indicates transient cache status
- Returns `429 Too Many Requests` when rate limit (60 req/min/IP) is exceeded

**Test with curl:**

```bash
curl -s "https://partner-directory.ddev.site/wp-json/custom/v1/partners" | jq
curl -s "https://partner-directory.ddev.site/wp-json/custom/v1/partners?category=corporate"
```

---

## Architecture

```
wp-content/plugins/partner-directory/
├── partner-directory.php          # Bootstrap
├── includes/
│   ├── class-partner-directory.php # Component coordinator
│   ├── class-partner-cpt.php       # CPT + taxonomy registration
│   ├── class-partner-meta.php      # Admin meta boxes + save handlers
│   ├── class-partner-helpers.php   # Query/format utilities
│   ├── class-partner-rest-api.php  # REST route, cache, rate limit
│   └── class-partner-block.php      # Gutenberg block render
├── blocks/partner-directory/       # Block metadata, editor JS, styles
└── assets/                         # Admin CSS/JS (media uploader)
```

### Design decisions

- **Taxonomy for categories** instead of a plain meta field — enables native WP filtering, admin UI, and REST extensibility.
- **Custom capabilities** on the CPT (`partner` / `partners`) for role-based access control without a separate permissions plugin.
- **Server-side block rendering** — partners always reflect current data; no stale client-side cache in the block output.
- **Shared `Partner_Helpers`** — one query/format path used by both the block and REST API (DRY, consistent output).
- **Transient caching on REST only** — admin and block reads stay fresh; API gets performance benefits where it matters most.

### Security practices

- Nonce verification on meta box save
- Capability checks (`edit_post`, custom partner caps)
- Input sanitization (`esc_url_raw`, `absint`, `sanitize_title`)
- Output escaping (`esc_html`, `esc_url`, `esc_attr`)
- Attachment ID validation before save
- Rate limiting on public REST endpoint

---

## Tradeoffs

| Decision | Rationale | Tradeoff |
|----------|-----------|----------|
| IP-based rate limiting | Simple, no auth required for public read | Less accurate behind proxies; production would use reverse-proxy limits |
| Transient cache (5 min) | Easy win for API performance | Slight delay before changes appear in API (block is uncached) |
| No `@wordpress/scripts` build | Zero npm step for reviewers | Editor JS uses legacy `wp.*` globals instead of modern JSX build |
| DDEV + Docker Compose | DDEV preferred per brief; Compose as fallback | Two setup paths to maintain |

---

## What I Would Improve With More Time

1. **PHPUnit / WP integration tests** for REST API, meta save, and capability checks
2. **Object cache** (Redis) instead of transients in production
3. **Proper API authentication** (Application Passwords or JWT) for write operations
4. ** `@wordpress/scripts` build pipeline** for the Gutenberg block editor
5. **WP-CLI seed command** to populate sample partners for demos
6. **Production deployment notes** — managed WP, env-specific config, CDN for logos

### Production deployment outline

1. Build artifact: plugin zip or Git deploy to `wp-content/plugins/`
2. Run `wp plugin activate partner-directory` via deploy hook
3. Configure object cache + reverse-proxy rate limiting
4. Set up staging → production promotion with database migration excluding dev users
5. Monitor REST endpoint via uptime checks on `/wp-json/custom/v1/partners`

---

## AI Usage Notes

### Tools Used

- **Cursor** (AI-assisted IDE) with Claude for scaffolding, architecture, and documentation

### How You Used AI

- Initial plugin file structure and class separation
- Boilerplate for CPT registration, meta boxes, and REST route registration
- Gutenberg block editor script using WordPress JS APIs
- DDEV configuration hooks and README structure
- GitHub Actions CI workflow outline

### What You Changed or Reviewed

- **REST API permissions**: AI initially suggested a fully public endpoint without rate limiting; added IP-based throttling and cache headers
- **Meta save handler**: Verified nonce field name matches render output; added attachment type validation for logo IDs
- **Block registration**: Ensured dynamic block `save()` returns `null` and PHP `render_callback` handles output (AI sometimes generates client-side save HTML that would stale)
- **Category modeling**: Changed from a plain select meta field to a registered taxonomy for better WordPress integration
- **DDEV hooks**: Added symlink step so the plugin path works with `docroot: web` without duplicating files

### How You Verified Correctness

- PHP syntax lint on all plugin files (`php -l`)
- Manual review of sanitization/escaping on every user-facing output path
- CI workflow validates file structure and PHP syntax on push
- Documented curl commands for REST API manual testing
- Checked WordPress coding patterns: `register_post_meta` auth callbacks, `map_meta_cap`, `register_rest_route` args

### AI Limitations or Mistakes

- AI suggested using `register_post_type` supports `'custom-fields'` with ACF-style meta instead of explicit meta boxes — rejected in favor of native WordPress meta box + media API for zero dependency footprint
- Initial Gutenberg block code used deprecated `wp.blocks.ServerSideRender` import path; corrected to `wp.serverSideRender` for bundled scripts without a build step

### Security & Maintainability Review

- **Specific check**: Reviewed all `$_POST` access in `class-partner-meta.php` for nonce verification, capability checks, and sanitization before `update_post_meta` — AI-generated save handlers often skip `DOING_AUTOSAVE` or miss capability checks

---

## License

GPL-2.0-or-later
