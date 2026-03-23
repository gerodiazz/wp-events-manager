# WP Events Manager

A full-featured WordPress events management plugin. Adds a custom post type for events, taxonomies, RSVP functionality, email notifications, REST API endpoints, and a search/filter system — all following WordPress coding standards and security best practices.

---

## Features

| Area | What's included |
|------|----------------|
| **Content** | `event` CPT + `event_type` (hierarchical) and `event_location` taxonomies |
| **Admin** | Meta boxes (date, time, venue, capacity, ticket URL, organizer); customizable list table with sortable date column; RSVPs admin page |
| **Front-end** | Archive and single templates (overridable from theme); CSS-styled card grid |
| **Shortcodes** | `[wpem_events]` listing, `[wpem_rsvp_form]` RSVP widget |
| **Filtering** | Archive filter form (keyword, type, location, date range) |
| **RSVP** | Capacity tracking, automatic waitlist, duplicate detection |
| **Notifications** | Email on publish/update (to existing RSVPs); RSVP confirmation email |
| **REST API** | Custom `/wpem/v1/events` endpoint + extra fields on `/wp/v2/events`; RSVP submit & list endpoints |
| **i18n** | All strings wrapped in `__()` / `_e()` / `_x()`; `.pot` file included |
| **Security** | Nonce verification, `current_user_can()`, `sanitize_*`, `esc_*` throughout |
| **Performance** | Object-cache wrapper (`WPEM\Cache`) with group invalidation |
| **Tests** | PHPUnit test suite covering CPT, meta boxes, RSVP logic, REST endpoints |

---

## Requirements

- WordPress 6.0+
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+

---

## Installation

### Option A — Upload via WordPress admin

1. Download or clone this repo and compress the folder as `wp-events-manager.zip`.
2. In your WP admin go to **Plugins → Add New → Upload Plugin**.
3. Upload the zip file, then click **Activate Plugin**.

### Option B — WP-CLI

```bash
wp plugin install /path/to/wp-events-manager.zip --activate
```

### Option C — Git into plugins folder

```bash
cd wp-content/plugins
git clone https://github.com/your-username/wp-events-manager.git
wp plugin activate wp-events-manager
```

After activation the plugin:
- Registers the `event` CPT and both taxonomies.
- Creates the `wp_wpem_rsvps` database table.
- Flushes rewrite rules so `/events/` URLs work immediately.

---

## Usage

### Adding an event

1. Go to **Events → Add New**.
2. Fill in the title, content, and featured image.
3. Complete the **Event Details** meta box (dates, venue, capacity, etc.).
4. Assign Event Types and Locations from the sidebar.
5. Publish.

### Displaying events

**Archive page** — available at `/events/` automatically.

**Shortcode — listing:**

```
[wpem_events limit="6" upcoming="yes" type="conference"]
```

| Attribute | Default | Description |
|-----------|---------|-------------|
| `limit` | `10` | Number of events |
| `type` | _(all)_ | `event_type` slug |
| `location` | _(all)_ | `event_location` slug |
| `upcoming` | `yes` | `yes` shows only future events |
| `order` | `ASC` | `ASC` or `DESC` |

**Shortcode — RSVP form:**

```
[wpem_rsvp_form event_id="42"]
```

### Overriding templates

Copy from `wp-content/plugins/wp-events-manager/public/templates/` into your theme root:

| Plugin file | Theme override |
|-------------|---------------|
| `public/templates/single-event.php` | `single-event.php` |
| `public/templates/archive-event.php` | `archive-event.php` |

---

## REST API

### Custom endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `GET` | `/wp-json/wpem/v1/events` | Public | Filtered event list |
| `POST` | `/wp-json/wpem/v1/events/{id}/rsvp` | Public | Submit RSVP |
| `GET` | `/wp-json/wpem/v1/events/{id}/rsvps` | Admin | List RSVPs for event |

**Query params for `GET /wpem/v1/events`:**

| Param | Example | Description |
|-------|---------|-------------|
| `per_page` | `10` | Results per page |
| `page` | `1` | Page number |
| `upcoming` | `true` | Only future events |
| `start_after` | `2025-06-01` | Events starting after date |
| `start_before` | `2025-12-31` | Events starting before date |
| `event_type` | `conference` | Filter by type slug |
| `event_location` | `buenos-aires` | Filter by location slug |

### Standard WP REST (`/wp/v2/events`)

Extra fields added automatically: `start_date`, `start_time`, `end_date`, `end_time`, `venue`, `address`, `capacity`, `ticket_url`, `organizer`, `rsvp_count`.

---

## Sample Data

Import three sample events with taxonomy terms:

```bash
wp db import sample-data.sql
wp rewrite flush
```

---

## Development & Testing

### Install dependencies

```bash
composer install
```

### Set up WP test suite

```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

### Run tests

```bash
./vendor/bin/phpunit
```

The test suite covers:
- CPT and taxonomy registration
- Meta box save sanitization and nonce/capability protection
- RSVP insert, duplicate detection, capacity/waitlist logic
- REST API responses, auth checks, and edge cases

---

## Translation

A `.pot` template is in `languages/wp-events-manager.pot`. To generate translations:

```bash
# Using WP-CLI
wp i18n make-pot . languages/wp-events-manager.pot

# Compile a .po to .mo after translating
msgfmt languages/wp-events-manager-es_ES.po -o languages/wp-events-manager-es_ES.mo
```

---

## File Structure

```
wp-events-manager/
├── wp-events-manager.php          Main plugin file & bootstrap
├── composer.json
├── phpunit.xml
├── sample-data.sql
├── README.md
├── bin/
│   └── install-wp-tests.sh
├── admin/
│   ├── class-admin.php            Admin assets + RSVPs page
│   └── admin.css
├── includes/
│   ├── class-post-types.php       CPT registration
│   ├── class-taxonomies.php       Taxonomy registration
│   ├── class-meta-boxes.php       Event detail fields
│   ├── class-admin-columns.php    List table columns
│   ├── class-rsvp.php             RSVP DB operations + AJAX
│   ├── class-notifications.php    Email notifications
│   ├── class-shortcodes.php       [wpem_events] + [wpem_rsvp_form]
│   ├── class-rest-api.php         Custom REST endpoints & fields
│   ├── class-query-filters.php    Archive filtering
│   └── class-cache.php            Object cache wrapper
├── public/
│   ├── class-frontend.php         Asset enqueueing + template loader
│   ├── public.css
│   ├── public.js
│   └── templates/
│       ├── single-event.php
│       └── archive-event.php
├── languages/
│   └── wp-events-manager.pot
└── tests/
    ├── bootstrap.php
    ├── test-post-types.php
    ├── test-meta-boxes.php
    ├── test-rsvp.php
    └── test-rest-api.php
```

---

## License

GPL-2.0-or-later — see [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html).
