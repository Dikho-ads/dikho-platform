# Shared brief for every Dikho builder (read fully before starting)

Product: **Dikho** ("The World Should See You") — a marketing desk for small local businesses in India (shops, clinics, salons,
classes…). Owners are busy, often not tech-savvy, mostly on phones, in English/Hinglish, हिन्दी or मराठी. Goal of this round:
make the platform feel REAL (no demo look, no placeholder photo hatching, no fake numbers) and MUCH SIMPLER to use.

## Projects (all under D:\Projects\dikho)
- `prachar/` = **dikho-platform** (will be renamed later; refer to it as dikho-platform in any new text/comments, never "prachar").
  Laravel 13 JSON API at the root (`app/`, `routes/api.php`, `database/`), Nuxt 4 web app in `web/` (Vue 3, `<script setup lang="ts">`).
  Read `prachar/CLAUDE.md` (Laravel conventions: PHP 8 typed code, PHPDoc array shapes, `php artisan make:*`, PHPUnit feature tests,
  run `vendor/bin/pint --dirty --format agent` after PHP edits). Follow sibling-file conventions.
- `dikho-backend/` (Laravel; posters, AI orchestration) and `dikho-ai-services/` (NestJS; the ONLY project that calls Claude).
  Contract between them: `dikho-backend/docs/ARCHITECTURE.md`.

## Contracts already decided (do not change shapes without saying so in your report)
- API contract: `prachar/docs/work/real-platform-build/API.md`, section **"v2: business types, website, leads, feedback"** and the
  sections after it (Products, Website preview, Account summary additions). Routes are already registered in `prachar/routes/api.php`.
- Business types: `prachar/config/business.php` (14 main groups ↔ 14 website templates, ~75 sub-types) and
  `prachar/app/Services/BusinessTypes.php` (labels, templateFor, playbookFor, industryFor, schemaFor, columnsFor, catalog, match).
  A shop's `business_type` decides EVERYTHING downstream (template, copy playbook, backend industry, schema.org type).
  `shops.category` now holds the playbook key (mobile|kirana|sweets|salon|clinic|coaching|general) for old code.
- Migration already run: `prachar/database/migrations/2026_12_15_100000_add_business_types_sites_and_leads.php`
  (shops: business_type, main_category, site_template, site json, site_published_at; media; products.media_id/description/sort;
  customers lead fields: status new|contacted|interested|won|lost, interest, last_contacted_at, follow_up_on, consent_source,
  consent_text, opted_out_at, tags; enquiries; feedback). Models exist: Media, Enquiry, Feedback; Shop has media()/enquiries()/feedback().
- Customers table = ONE contact list for leads and customers (user decision). Never create a separate leads table.
- Public website: `web/app/pages/business/[slug]/index.vue` + `web/app/utils/site.ts` (PublicSite type, useSiteCopy, trackTap,
  siteJsonLd) + `web/app/components/site/{SiteEnquiry,SiteMap}.vue` + reference template `components/site/templates/Circuit.vue`.

## Owner-app design rules (web/app/assets/css/owner.css — use its `o-` classes; tokens in dikho.css)
- New navigation (already in `web/app/layouts/app.vue`): Home `/app`, Customers `/app/customers`, Posts `/app/posts`,
  Website `/app/website`, Reviews `/app/reviews`, Settings `/app/settings`; "More tools" (collapsed): monthly plan, festival calendar,
  offers & campaigns, automatic messages, send to many, results (the older studio pages). Phone tab bar: Home, Customers,
  + New post (`/app/create`), Posts, Website.
- Pages use `<div class="o-page">` (or `.o-page.wide/.narrow`) inside the app layout (`definePageMeta({ layout: 'app', title: 'common.nav.x' })`
  — check an existing page like `web/app/pages/app/customers.vue` for the exact meta pattern).
- Plain words a shop owner uses. NO mono "01 ·" eyebrows, no uppercase code labels, no jargon (no "funnel", "angle", "stage",
  "workflow", "cr"). Say "credits" only where money is involved. One main action per card. Touch targets ≥ 44px (48px on phone).
  Phone-first: everything must work at 390px wide; test both 390 and 1440.
- Real content only: never show the hatched `<Photo>` placeholder in new screens. If there's no photo, use a clean colour tile with an
  initial/icon, or an empty state that invites an upload.
- All user-facing text through i18n in **en, hi, mr** (`web/i18n/locales/{en,hi,mr}/<area>.json`, keys under the area name, e.g.
  `website.title`). Write natural Hindi and Marathi (Devanagari), not machine-literal. In locale JSON escape `@ { } |` as `{'@'}` etc.
  Use `useI18n()` `t()` in components; `tr()` from utils/i18n outside components.
- API calls: `useApi()` / `useApiData()` from `web/app/composables/useApi.ts` (paths without /api prefix, e.g. `api('site')`).
  Toasts: `useToast()`. Auth store: `useAuth()` (`auth.account`, `auth.shop`, `auth.set(account)`).
- Icons: inline SVG paths, stroke style (see ICON map in layouts/app.vue).

## Environment
- Everything is RUNNING already: Nuxt dev :3000 (hot reload), platform API :8100, backend :8200, ai-services :8300, Postgres, Redis.
  Do NOT stop or restart services you didn't start. Do not run `migrate:fresh` (the dev DB has data); `php artisan migrate` is fine.
- Demo sign-in: ramesh@saimobile.test (Sai Mobile Point, Nashik) or sunita@kalesweets.test (Kale Sweets, Pune). Get a code via
  `POST http://localhost:3000/api/auth/request-code {email, purpose:'login'}` → `debug_code`, then `POST /api/auth/verify`.
- Screenshot helper (Playwright, signs in as Ramesh): `node C:/Users/RUSHIKESH/AppData/Local/Temp/claude/s/382193944620/scratchpad/shoot.cjs <outDir> <tag> <width> <path-without-leading-slash>...`
  e.g. `... shoot.cjs C:/Users/RUSHIKESH/AppData/Local/Temp/claude/s/382193944620/scratchpad/shots x 390 app/website`. Write
  screenshots only under that scratchpad shots folder. Look at your screens at 390 and 1440 and fix what looks off.
- Git Bash on Windows: pass URL paths to node without a leading slash (MSYS path conversion). Use absolute paths.
- Tests: `php artisan test --compact <file>` in prachar (SQLite in memory). Type-check the web app with `cd prachar/web && npx nuxi typecheck` only if quick; at minimum make sure pages render (no 500) via curl or the screenshot helper.
- Don't commit, don't add npm/composer dependencies. `uqr` (QR → SVG) is already in web/node_modules and may be imported in Nuxt server code.
- ONLY edit files in your ownership list. If you need a change elsewhere, describe it in your final report instead.

## Final report (keep it short)
What you built (files), what you verified and how, anything not done or any contract deviation, and changes you need from others.
