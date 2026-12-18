# Abhivyakti Developer Guide

This guide explains how the Abhivyakti literary publication works, how its code is organized, which users can perform each operation, and how to develop, operate, and extend it safely. It describes the behavior currently enforced by the application code.

For production installation and release procedures, see [PRODUCTION_DEPLOYMENT.md](PRODUCTION_DEPLOYMENT.md).

## 1. Product overview

Abhivyakti is a bilingual-interface literary publication built with Laravel and Filament. It provides:

- A public publication website for literary works, essays, reviews, interviews, editorials, and announcements.
- Category, content-format, tag, author, search, and static-page archives.
- Featured content and editor-curated top picks on the homepage.
- A Filament editorial panel at `/admin`.
- Author, editor, and administrator roles.
- Draft, immediate publishing, scheduled publishing, archiving, preview, soft deletion, and revision restoration.
- A shared media library with optimized images and inline rich-content images.
- Moderated public comments.
- Newsletter subscription and token-based unsubscribe links.
- Scheduled advertisements in predefined page positions.
- Hindi and English interface switching.
- Sitemap, RSS feed, robots rules, canonical legacy URLs, and WordPress migration support.

The application is a server-rendered Laravel application. The public site uses Blade and Tailwind CSS. The admin panel uses Filament and Livewire. MySQL stores editorial data, sessions, cache entries, and queued jobs in the expected production configuration.

### 1.1 Brand mark

The Abhivyakti logo is deliberately multilingual. Its three letterforms are:

- **अ**: Hindi
- **D**: English
- **ب**: Urdu (Ba)

These three symbols and their combined arrangement are part of the publication identity. Do not replace the mark with a Hindi-only `अ`, translate one symbol into another script, or simplify it to a single-language monogram. The production master is `public/images/abhivyakti-logo.png`; favicon and social-card derivatives live beside the other public assets. The approved palette is deep burgundy `#981b2d` with antique gold `#e3c477`.

The logo image uses localized alternative text that identifies all three scripts. Featured media should have descriptive alternative text in the media library; public templates fall back to the work title when that field is blank.

## 2. Technology stack

| Area | Implementation |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Admin panel | Filament 5 and Livewire |
| Database | MySQL in development and production configuration |
| ORM | Laravel Eloquent |
| Public rendering | Blade templates |
| Styling | Tailwind CSS 4 with custom publication tokens |
| Asset build | Vite 7 and npm |
| Image processing | Intervention Image with GD |
| Authentication | Laravel session guard and Filament login |
| Authorization | Laravel model policies plus scoped Filament queries |
| Tests | Pest 4 |
| Queue, cache, sessions | Database drivers by default |
| Uploaded files | Laravel `public` filesystem disk |

The key dependency definitions are in `composer.json` and `package.json`. Do not infer the installed version from this guide; use `composer show` and `npm list` when exact installed versions matter.

## 3. High-level request flow

```text
Browser
  -> web server and public/index.php
  -> Laravel web middleware
       -> session and CSRF handling
       -> SetLocale
       -> SecurityHeaders
  -> route in routes/web.php
  -> controller or Filament panel
  -> policy and Eloquent query
  -> MySQL and public file storage
  -> Blade or Livewire response
```

`SetLocale` reads `locale` from the session and accepts only `hi` or `en`. `SecurityHeaders` adds content-type, frame, referrer, and browser-permissions protections to web responses.

Filament has its own middleware stack, also including the locale middleware, session middleware, CSRF protection, route binding, and authenticated-panel middleware.

## 4. Repository organization

| Path | Responsibility |
| --- | --- |
| `app/Models` | Database entities, relationships, casts, scopes, and model events |
| `app/Http/Controllers/Frontend` | Public website request handling |
| `app/Filament/Resources` | Admin CRUD screens, forms, tables, filters, and actions |
| `app/Filament/Widgets` | Editorial dashboard metrics and charts |
| `app/Policies` | Role and record-level authorization |
| `app/Observers` | Automatic post revisions and media thumbnails |
| `app/Support` | Slugs, reading time, media helpers, and promotion protection |
| `app/Console/Commands` | Import, backup, thumbnail, launch-check, and publishing commands |
| `resources/views/frontend` | Public Blade templates |
| `resources/css/app.css` | Public publication theme |
| `resources/css/filament/admin/theme.css` | Admin publication theme |
| `resources/js/app.js` | Cookie consent, analytics loading, and custom select controls |
| `routes/web.php` | Public, admin-support, discovery, health, and compatibility routes |
| `routes/console.php` | Scheduler configuration |
| `database/migrations` | Database schema history |
| `database/seeders` | Initial pages and menus |
| `lang/en` and `lang/hi` | Interface translations |
| `tests` | Feature and unit regression coverage |
| `docs` | Operations and developer documentation |

## 5. Users, roles, and access

### 5.1 Public reader

A reader does not need an account. Readers can:

- Browse published posts, pages, authors, categories, tags, and content formats.
- Search published content.
- Change the interface between Hindi and English.
- Submit comments for moderation.
- Subscribe to or unsubscribe from the newsletter.
- Read the RSS feed and sitemap.

Readers cannot access drafts, scheduled future content, archived content, admin screens, or post previews.

### 5.2 Admin-panel eligibility

`User::canAccessPanel()` permits users whose `role` is `admin`, `editor`, or `author`. Any other role is denied even if the user can authenticate.

The legacy `is_admin` column is synchronized automatically from `role`: it is `true` only when the role is `admin`. Current panel and policy checks use `role`, not `is_admin`, as the source of authority.

### 5.3 Permission matrix

| Capability | Administrator | Editor | Author |
| --- | --- | --- | --- |
| Open `/admin` | Yes | Yes | Yes |
| View all posts | Yes | Yes | No, own posts only |
| Create posts | Yes | Yes | Yes |
| Edit or soft-delete posts | Any post | Any post | Own posts only |
| Restore soft-deleted posts | Any post | Any post | Own posts only |
| Permanently delete posts | Yes | No | No |
| Assign a post author | Yes | Yes | No; save forces own user ID |
| Publish or schedule posts | Yes | Yes | Yes, for own posts |
| Feature a post or mark Top Pick | Yes | Yes | No |
| Set curated display order | Yes | Yes | No |
| Preview an editable post | Yes | Yes | Own posts only |
| Restore post revisions | Any post | Any post | Own posts only |
| View media library | All media | All media | Own media only |
| Create media | Yes | Yes | Yes |
| Edit or delete media | Any media | Any media | Own media only |
| Manage categories and tags | Yes | Yes | No |
| Manage navigation menus | Yes | Yes | No |
| Create and edit static pages | Yes | Yes | No |
| Delete static pages | Yes | No | No |
| View and moderate comments | Yes | Yes | No |
| Delete comments | Yes | No | No |
| View and update subscribers | Yes | Yes | No |
| Delete subscribers | Yes | No | No |
| Create and edit advertisements | Yes | Yes | No |
| Delete advertisements | Yes | No | No |
| Manage users and roles | Yes | No | No |
| Delete own user account in admin | No | Not applicable | Not applicable |

These permissions are enforced by policies under `app/Policies`. Post and media list queries also scope author records to the signed-in author's user ID.

### 5.4 Important editorial-policy behavior

The current application does not implement an editor-approval queue. Authors can set their own posts to `published` or `scheduled`. If the publication requires editors to approve every author submission, that is a future authorization and workflow change, not current behavior.

Authors cannot promote content. Even if a crafted form submission includes `is_featured`, `is_top_pick`, or `sort_order`, `EditorialPromotion::protect()` restores safe values before save.

## 6. Core data model

### 6.1 Users

`users` stores identity, login credentials, role, public author slug, biography, and avatar path.

Important relationships and behavior:

- One user has many posts.
- One user can own many media records.
- Public author URLs use `slug`.
- A slug is generated on creation if none is supplied.
- Passwords are hashed through an Eloquent cast.
- Deleting a user is restricted to administrators, and administrators cannot delete themselves through the policy.

### 6.2 Posts

`posts` is the main publication entity. Important fields include:

- `user_id`: author.
- `featured_media_id`: optional featured Media Library image.
- `title`, `slug`, `excerpt`, and rich `content`.
- `post_type`: literary content format.
- `status` and `published_at`: publishing control.
- `views` and `reading_time`.
- `is_featured`, `is_top_pick`, and `sort_order`: homepage curation.
- `meta_title`, `meta_description`, `meta_keywords`, and `canonical_url`: SEO metadata.
- `deleted_at`: soft deletion.

Relationships:

- A post belongs to one user.
- A post optionally belongs to one featured media record.
- Posts and categories have a many-to-many relationship.
- Posts and tags have a many-to-many relationship.
- A post has many revisions and comments.

The public `published()` scope includes records whose status is `published` or `scheduled`, whose `published_at` is present, and whose publication time is not in the future. This means a due scheduled post is publicly visible even before the scheduler changes its status from `scheduled` to `published`.

### 6.3 Post content formats

New posts use these formats:

| Stored value | Meaning |
| --- | --- |
| `creative-work` | Poems, stories, satire, drama, and other creative literature |
| `essay` | Reflective, critical, or explanatory prose |
| `review` | Reviews of books or other literary works |
| `interview` | Author or literary interviews |
| `editorial` | Publication editorial material |
| `announcement` | Publication notices and announcements |

Legacy records may still use `article`, `analysis`, `explainer`, or `policy-brief`. They remain readable and filterable for compatibility, but the current post form presents only the literary formats.

### 6.4 Categories and tags

Categories are managed collections with a name, unique slug, description, active flag, and search-indexing flag. Inactive categories return 404 on their public page.

Tags are lightweight labels with a name and unique slug. Both categories and tags relate to posts through pivot tables.

The five original WordPress category slugs retain legacy URL shapes:

- `hasya-vyang`
- `kahani`
- `kavita-shayari`
- `natak`
- `stambha-column`

### 6.5 Media

`media` stores file ownership, original path, thumbnail path, MIME type, size, alt text, caption, and media type.

Image behavior:

- Public files are stored on the `public` disk under `storage/app/public`.
- Raster images use `media/YYYY/MM/{id-or-ulid}-{name}.webp`; thumbnails use the matching `media/thumbs/YYYY/MM` hierarchy.
- `php artisan storage:link` exposes them through `public/storage`.
- The media observer generates a WebP thumbnail up to 600 pixels wide when an image record is created.
- A featured image uploaded directly from a post is converted to WebP, limited to 1400 pixels wide, and receives a 500-pixel thumbnail.
- Inline rich-content uploads accept JPEG, PNG, WebP, or GIF up to 5 MB and create reusable media records.
- WordPress JPEG, PNG, and WebP imports are converted to WebP, limited to 1400 pixels wide, and placed in the source media month. Existing imports can be normalized with `media:migrate-wordpress`.
- Deleting a media record deletes its main and thumbnail files. Editors should confirm that an image is no longer referenced before deletion.

### 6.6 Pages

`pages` stores static publication content such as About, Disclaimer, and Cookie Policy pages. Each record has content, excerpt, SEO fields, and an `is_published` flag.

Unpublished pages return 404 publicly. `disclaimer` and `use-of-cookies` preserve their original top-level URLs; other pages use `/page/{slug}`.

### 6.7 Menus

`menu_items` drives the public navigation. Menu locations are:

- `header`
- `primary`
- `footer_about`
- `footer_policy`
- `footer_legal`

Items can link to home, a category, a page, a content format, the author directory, or a custom URL. Items support one parent-child nesting level in the standard layout, target selection, sort order, and active state.

The layout view composer loads active root items with their active children and groups them by location for every public layout request.

### 6.8 Comments

Comments belong to posts and can optionally reply to an approved parent comment on the same post. Status values are:

- `pending`
- `approved`
- `rejected`
- `spam`

Public submissions are always created as pending. Approval records the approval time and moderator. Removing approval clears `approved_at`. Only approved root comments and approved replies appear publicly.

Stored moderation data includes the commenter's email, IP address, and user agent. Treat these as personal data and limit database access accordingly.

### 6.9 Subscribers

`subscribers` stores normalized email, active state, subscription time, unsubscribe token, and unsubscribe time.

Submitting an existing address reactivates the subscriber and rotates the unsubscribe token. Unsubscribe links use the subscriber ID and a 48-character token. The application manages the subscriber list but does not currently provide a newsletter campaign composer or email broadcast engine.

### 6.10 Advertisements

Advertisements reference a Media Library item and support a destination URL, alt text, enabled state, start and end dates, and display order.

Available placements are:

- `header_banner`
- `homepage_sidebar`
- `post_after_content`
- `footer_banner`

An advertisement is visible only when active and inside its optional date window. The application does not currently track impressions or clicks.

### 6.11 Revisions and WordPress import mappings

`post_revisions` stores a JSON snapshot before tracked post fields change. Tracked fields are title, slug, excerpt, content, status, publication date, meta title, and meta description. Categories, tags, featured media, author, promotion flags, meta keywords, and canonical URL are not part of a revision snapshot.

The admin displays the most recent 20 revisions. Restoring a revision requires update permission on the post and itself creates normal update history through the observer.

`wordpress_imports` maps a source WordPress record to its local record. The importer uses this table to remain safe to run repeatedly.

## 7. Publishing workflow

### 7.1 Create and edit

The post form is divided into Content, Classification, Media, Publishing, and SEO tabs.

On title change, the form generates a unique slug and supplies a meta title when blank. On excerpt change, it supplies a meta description when blank. Rich-content changes calculate reading time.

At least one category is required. Tags and featured media are optional.

### 7.2 Statuses

| Status | Public behavior |
| --- | --- |
| `draft` | Never public; available to authorized admin users and signed preview |
| `published` | Public when `published_at` is present and due |
| `scheduled` | Public once `published_at` is due; scheduler later changes status to `published` |
| `archived` | Not returned by the public published scope |

If a post is saved as published without a publication date, the create and edit pages set the date to the current time.

### 7.3 Preview

The Edit Post screen generates a signed preview URL valid for one hour. The preview route requires both a valid signature and an authenticated session. A preview renders the post without requiring it to be public.

### 7.4 Homepage curation

Editors and administrators can control:

- Featured posts: the first four matching published records appear in the featured area.
- Top picks: the first five matching published records appear in the Top Picks area.
- Curated display order: lower `sort_order` values appear first, followed by newer publication dates.

The latest-post stream is independent of featured and top-pick flags.

### 7.5 Scheduled publication

`posts:publish-scheduled` changes due scheduled records to published. It runs every minute through the Laravel scheduler and uses `withoutOverlapping()`.

Production must run `php artisan schedule:run` once per minute. See the deployment guide for the cron entry.

## 8. Public website behavior

### 8.1 Homepage

The homepage loads:

- Up to four featured posts.
- Up to five top picks.
- A paginated latest-post stream of 12 records per page.
- Five recent posts.
- Six active categories ranked by published-post count.
- Five recently approved comments.

The old WordPress `?s=` search parameter redirects permanently to `/search?q=`.

### 8.2 Post page

A public post request:

1. Confirms the post is published and due.
2. Redirects to a legacy category URL when the post belongs to an original category.
3. Increments the `views` counter.
4. Loads author, categories, tags, featured media, and approved comment threads.
5. Selects up to four related posts sharing a category.
6. Finds chronologically previous and next posts.

### 8.3 Search and archives

Search accepts:

- `q`: title, excerpt, or rich-content text using SQL `LIKE`.
- `category`: category slug.
- `tag`: tag slug.
- `type`: stored post-format value.

Search is limited to 30 requests per minute per IP. Results and category, tag, content-format, and author archives show only published content and paginate at 12 posts, except the author directory, which paginates at 24 authors.

### 8.4 Comments

Comment submission is limited to five requests per minute per IP. Validation requires a name, valid email, and 3–5000 characters of content. A hidden `company` honeypot quietly accepts bot submissions without storing them.

Replies are accepted only when the parent is an approved comment on the same post.

### 8.5 Newsletter

Newsletter subscription is limited to three requests per minute per IP. The public confirmation does not reveal whether an address was already present.

### 8.6 Discovery and compatibility

- `/sitemap.xml` includes published posts, active indexable categories, tags with posts, and published pages.
- `/feed.xml` exposes the newest 30 published posts.
- `/robots.txt` allows the public site and disallows `/admin`.
- `/health` verifies the database connection and public storage disk before returning JSON.
- Laravel also exposes its framework health endpoint at `/up`.
- Legacy home, author, feed, category, post, disclaimer, and cookie-policy routes preserve search-engine and bookmark compatibility.

### 8.7 Public route reference

| Method and path | Route name | Purpose and protection |
| --- | --- | --- |
| `GET /` | `home` | Publication homepage |
| `POST /language/{locale}` | `language.switch` | Store `hi` or `en` in the session; normal web CSRF protection applies |
| `GET /post/{post:slug}` | `post.show` | Canonical fallback post route; only published and due posts render |
| `POST /post/{post:slug}/comments` | `comments.store` | Submit a pending comment; comment rate limiter applies |
| `GET /category/{category:slug}` | `category.show` | Active category archive |
| `GET /type/{postType}` | `post-type.show` | Content-format archive |
| `GET /tag/{tag:slug}` | `tag.show` | Tag archive |
| `GET /search` | `search` | Filtered published-post search; search rate limiter applies |
| `GET /authors` | `author.index` | Authors who have published posts |
| `GET /author/{user:slug}` | `author.show` | Public author profile and posts |
| `GET /page/{page:slug}` | `page.show` | Published static page |
| `POST /newsletter` | `newsletter.store` | Subscribe or reactivate an email; newsletter rate limiter applies |
| `GET /newsletter/unsubscribe/{subscriber}/{token}` | `newsletter.unsubscribe` | Token-authorized unsubscribe |
| `GET /preview/post/{post:slug}` | `post.preview` | One-hour signed URL plus authenticated session |
| `GET /sitemap.xml` | `sitemap` | XML sitemap |
| `GET /feed.xml` | `feed` | RSS feed |
| `GET /robots.txt` | `robots` | Crawler rules and sitemap pointer |
| `GET /health` | `health` | Application database and public-storage health check |
| `POST /admin/post-revisions/{revision}/restore` | `post-revisions.restore` | Authenticated and policy-authorized revision restore |
| `GET /admin/*` | Filament-generated | Authenticated editorial panel and resources |

Compatibility routes also handle `/page/{pageNumber}`, `/author/{slug}/page/{pageNumber}`, `/feed`, `/comments/feed`, `/disclaimer`, `/use-of-cookies`, original category slugs, and original category/post URL pairs. Their order at the end of `routes/web.php` prevents broad legacy patterns from shadowing current application routes.

## 9. Multilingual behavior

Hindi is the default locale and English is the fallback. `POST /language/{locale}` stores `hi` or `en` in the session and returns the visitor to the previous page. The same session setting affects the public site and admin panel.

Translations are organized as:

- `lang/hi.json`: JSON translations used by Laravel or Filament phrases.
- `lang/hi/ui.php`: application UI keys in Hindi.
- `lang/en/ui.php`: application UI keys in English.

The publication name is `अभिव्यक्ति` in Hindi and `Abhivyakti` in English.

The language switch changes interface labels and messages. Posts, pages, categories, tags, menus, biographies, SEO text, and comments currently store one value each; there are no `*_hi`/`*_en` columns or translation records. Adding fully bilingual editorial content requires a data-model, form, routing, SEO, and fallback strategy.

## 10. Admin panel

The Filament panel is configured in `app/Providers/Filament/AdminPanelProvider.php` and mounted at `/admin`.

The dashboard contains:

- Published-post, draft, view, and subscriber overview statistics.
- Publishing trend chart.
- Top-post table.
- Category-performance widget.

Admin resources cover posts, media, categories, tags, pages, menu items, comments, subscribers, advertisements, and users. Resource visibility and actions come from Laravel policies, so new resources must have an appropriate policy before release.

The panel uses the publication's burgundy, gold, parchment, and ink theme. Users can open the public website or switch Hindi and English from the user menu.

## 11. Security and privacy controls

Current controls include:

- Session-based authentication for the admin panel.
- CSRF protection on state-changing web requests.
- Laravel policies for resource operations.
- Signed, time-limited post preview URLs plus authentication.
- Per-IP rate limits for comments, newsletter subscription, and search.
- Comment honeypot protection.
- Hashed passwords and hidden password fields in serialization.
- Exact-token comparison for unsubscribe links.
- Security headers: `nosniff`, same-origin framing, strict referrer behavior, and disabled camera, microphone, and geolocation permissions.
- Soft deletion for posts and administrator-only force deletion.
- Analytics loaded only after consent when an analytics ID is configured.

Operational requirements:

- Use HTTPS in production and secure session cookies.
- Never commit `.env`, credentials, database exports, or private backups.
- Restrict production database and storage access.
- Treat subscriber emails and comment metadata as personal data.
- Review uploads, logs, pending comments, failed jobs, and staff access regularly.

## 12. Frontend and assets

`resources/css/app.css` defines the public literary theme and Tailwind source paths. `resources/css/filament/admin/theme.css` extends Filament's theme for the editorial panel.

`resources/js/app.js` provides:

- Browser-local analytics consent.
- Deferred Google Analytics loading with anonymized IP configuration.
- Accessible custom select controls used by public filters.

Vite builds both public and admin assets. Any change to CSS or JavaScript requires:

```bash
npm run build
```

Production serves generated files from `public/build` using `public/build/manifest.json`.

## 13. Local development

### 13.1 Requirements

- PHP 8.3 or newer with the required Laravel extensions.
- Composer 2.
- Node.js and npm.
- MySQL reachable on the configured host and port.
- GD or Imagick for image processing; current code explicitly uses GD for featured-image conversion.

### 13.2 Initial setup

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

On Linux or macOS, replace `copy` with `cp`.

Set the local database values in `.env`. The supplied development example expects MySQL at `127.0.0.1:3306`, database `abhivyakti_laravel`, and user `root` with no password; change these to match the local system.

### 13.3 Run the application

The Composer development script starts the application server, queue listener, and Vite development server:

```bash
composer run dev
```

They can also be run separately:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

### 13.4 Create the first administrator

Create users through a trusted database seed, Tinker session, or an existing administrator. The required authority is:

```text
role = admin
```

The model synchronizes `is_admin` automatically when the user is saved. Do not create a user by setting only `is_admin=true`; panel access checks the role.

## 14. Tests and quality checks

GitHub Actions runs `.github/workflows/ci.yml` for every push and pull request, and it can also be started manually. The workflow runs two linked jobs:

- The frontend job installs production PHP dependencies and a clean Node.js 22 dependency tree, builds the Vite assets, and uploads `public/build` as a short-lived workflow artifact. Composer dependencies are required because the admin stylesheet imports Filament's theme source from `vendor`.
- The PHP test job waits for that build, downloads it into `public/build`, and then runs the suite on PHP 8.4 with SQLite in memory using the test environment from `phpunit.xml`.

The artifact handoff is required because GitHub-hosted jobs use isolated filesystems; building assets in one job does not otherwise make the Vite manifest available to another. The PHP job validates `composer.json` and `composer.lock`, installs locked dependencies, prepares an application key, and runs the complete Laravel test suite. The frontend job uses `npm ci`, so `package.json` and `package-lock.json` must remain synchronized.

Run the complete test suite:

```bash
php artisan test --compact
```

Run code formatting:

```bash
vendor/bin/pint
```

Build production assets:

```bash
npm run build
```

Tests cover publishing, authorization, user-resource URLs, localization, navigation, menus, comments, advertisements, WordPress migration, launch checks, inline media, structured publication behavior, and legacy URLs.

Production exception reporting is configured through `config/monitoring.php`. `SERVER_IDENTITY` supplies the stable node name included in failure-email subjects and bodies; `FAILURE_EMAIL_ENABLED` and `FAILURE_EMAIL_TO` control delivery. The reporter runs only when `APP_ENV=production`, omits query strings from request details, and logs notification-delivery failures without replacing the original exception report.

When changing a permission, add or update policy and feature tests. When changing a public URL, add redirect and canonical behavior tests. When changing publishing logic, test draft, future, due, published, archived, and soft-deleted records separately.

## 15. Commands and scheduled work

| Command | Purpose |
| --- | --- |
| `posts:publish-scheduled` | Mark due scheduled posts as published |
| `media:generate-thumbnails` | Generate missing WebP thumbnails; use `--force` to regenerate |
| `media:migrate-wordpress` | Convert legacy `media/wordpress` images to dated WebP files, update references, and privately back up originals; use `--dry-run` first |
| `abhivyakti:backup --keep=14` | Create a compressed editorial JSON backup and retain the newest files |
| `aatmabhivyakti:import-wordpress` | Import or update records from the WordPress REST API |
| `aatmabhivyakti:launch-check` | Validate application key, build, database, migrations, publication data, storage, and environment |

The WordPress importer supports:

- `--url=` to select the WordPress root.
- `--per-page=` from 1 to 100.
- `--dry-run` to fetch and count without writes.
- `--skip-media` to avoid media metadata and downloads.
- `--allow-external-media` to permit downloads from other hostnames.
- `--insecure` only for controlled local migration environments.

The import is designed to be rerunnable through the `wordpress_imports` mapping table.

`media:migrate-wordpress` chooses the earliest linked post publication month for featured images and falls back to the media creation month for unlinked assets. Before deleting an old public file it copies the original and previous thumbnail under `storage/app/private/media-migration-backups/{timestamp}`. `--keep-public-originals` retains the old public copies when required for a staged cutover.

Scheduled tasks are:

- `posts:publish-scheduled` every minute without overlap.
- `abhivyakti:backup` daily at 02:00 without overlap.

The JSON backup includes users without passwords, posts, category and tag relationships, categories, comments, advertisements, tags, media metadata, menu items, and subscribers. It does not include media file contents, pages, revisions, WordPress mapping records, sessions, jobs, cache records, or application configuration. Production disaster recovery therefore also requires database and uploaded-file backups.

## 16. Configuration

Important environment variables include:

| Variable | Purpose |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY` | Core Laravel environment and encryption |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Interface language defaults |
| `DB_*` | MySQL connection |
| `SESSION_*` | Session storage, lifetime, encryption, and cookie behavior |
| `CACHE_STORE` | Cache driver |
| `QUEUE_CONNECTION` | Queue driver |
| `FILESYSTEM_DISK` | Default non-public storage disk |
| `MAIL_*` | Outbound mail transport |
| `PUBLICATION_*` | Name, tagline, description, contact address, and social URLs |
| `DEVELOPER_NAME`, `DEVELOPER_URL` | Optional footer developer credit; a blank name disables it |
| `ANALYTICS_ID` | Enables consent-gated analytics when set |

Publication metadata is read through `config/publication.php`. Analytics is read through `config/services.php`. After changing production environment values, rebuild Laravel's caches with `php artisan optimize`.

## 17. Queues, cache, sessions, and storage

The default queue connection is `database`. The current features are mostly synchronous, but production should run a supervised queue worker when queued jobs are added or enabled.

Database cache and sessions require the framework cache and session tables created by migrations. The session lifetime defaults to 120 minutes.

The `local` disk points to `storage/app/private` and stores compressed application backups. The `public` disk points to `storage/app/public` and stores publication media and avatars. Keep both persistent across deployments.

## 18. Adding or changing functionality

### 18.1 Add a new admin-managed entity

1. Create a migration and Eloquent model.
2. Define fillable fields, casts, relationships, and deletion effects.
3. Create a policy with explicit behavior for admin, editor, and author.
4. Create the Filament resource and rely on the policy for visibility and actions.
5. Add public routes and controllers only if the entity is public.
6. Add translations for reader-facing or editor-facing text.
7. Add feature tests for each role and important validation rule.
8. Update this guide and the deployment guide if operations change.

### 18.2 Add a new content format

1. Add the stored value to `Post::TYPES`.
2. Add Hindi and English labels in the `post_type_labels` translation arrays.
3. Confirm filters, badges, menus, archives, sitemap behavior, and migration mapping.
4. Add tests for the admin form and `/type/{postType}` archive.

### 18.3 Add a new language

1. Add the locale to the allowlists in `SetLocale` and the language-switch route.
2. Create the locale translation files.
3. Add a Filament user-menu language action and public language control.
4. Decide whether the change is interface-only or requires translated content records.
5. Test HTML language attributes, session persistence, fallback behavior, and admin labels.

### 18.4 Change permissions

Authorization changes must be made in policies or the model capability helpers, not only by hiding buttons. Server-side checks remain necessary because hidden form fields and actions can be submitted directly.

For author-owned resources, also verify list-query scoping and save-time ownership enforcement. Update the permission matrix and authorization tests in the same change.

### 18.5 Change publishing rules

Keep these layers consistent:

- Admin form options and field visibility.
- Create and edit data mutation.
- `PostPolicy` authorization.
- `Post::published()` public visibility.
- Scheduled command behavior.
- Preview behavior.
- Homepage, archive, feed, and sitemap queries.
- Tests and this guide.

## 19. Production operations

Before a release:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan aatmabhivyakti:launch-check --strict
```

After deployment, verify `/health`, `/admin`, the homepage, a category, a post, search, language switching, media delivery, comments, newsletter subscription, sitemap, feed, scheduler, logs, and SMTP.

Use [PRODUCTION_DEPLOYMENT.md](PRODUCTION_DEPLOYMENT.md) for server configuration, cron, queue supervision, release steps, rollback, and the full post-deployment checklist.

## 20. Current limitations and design boundaries

Developers should account for these current boundaries:

- Interface localization does not provide translated post or page variants.
- Guest writers can submit work without an account. Submissions are private records until an admin or editor reviews them and uses **Approve and create draft**. Approval creates or reuses an internal author profile and creates an unpublished post draft; normal post editing and publishing permissions then apply.
- Newsletter list management exists, but campaign composition and delivery do not.
- Advertisement display exists, but impression and click reporting do not.
- Search uses database `LIKE`, not a language-aware full-text search service.
- Post views increment on each rendered public request and are not unique-visitor analytics.
- Revision snapshots cover only selected scalar post fields.
- Media deletion removes physical files and has no recycle bin.
- The application has no public JSON API or reader accounts.
- The built-in compressed backup is an editorial-data supplement, not a complete disaster-recovery backup.

Treat these as explicit product decisions when planning future work rather than silently assuming the capability already exists.

## 21. Source-of-truth files

When this guide and code disagree, the executable source is authoritative. Start investigations in:

- `routes/web.php` for public behavior.
- `app/Models` for data and visibility scopes.
- `app/Policies` for permissions.
- `app/Filament/Resources` for admin behavior.
- `app/Http/Controllers/Frontend` for public queries and validation.
- `routes/console.php` and `app/Console/Commands` for scheduled and operational work.
- `database/migrations` for the database schema.
- `tests` for expected behavior and regression coverage.

Update this guide whenever roles, workflows, routes, content types, operational commands, storage, or deployment requirements change.
