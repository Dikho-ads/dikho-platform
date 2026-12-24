# Dikho platform "make it real and simple" — handoff

Everything a new Claude session needs to continue. Written 2026-12-18. The owner (user) tests each phase by hand and then says "go for phase N".
Work **one phase at a time**, report in plain words with a manual test list, and wait. Do not start many agents at once: three parallel batches
earlier hit the 5-hour usage limit twice.

## 1. What the user asked for

- Plan modules for v1: **Enquiries, Campaigns, Retention** (birthday wishes, offers, messages on the leads data), **Social media** (template posts and
  stories first; video and AI-generated content later), **Website** (category templates reused per business category, real photos), and
  **Reviews & feedback**. Customer data comes from offer pages and marketing tasks (customers do not scan a QR; they opt in with name + mobile).
  The shop owner's own WhatsApp Business number is used. **One customer dataset = contact list + leads** (never a separate leads table).
  A **Blogs** section (how to list on maps, Google Business, ...) is wanted later.
- The platform looked like a demo (static images, fake content) and was too complex for local business owners: make it real, much simpler, "next level".
- Landing-page designs: artifact "Business Presence Websites" (14 templates, slug `4b068a8d-cac0-4fb4-a281-12d1f04232dc`,
  https://claude.ai/artifact/AGLhEwvjni4yiyTzdn5uiK). Already converted to Vue (see Phase 2).
- Onboarding: **AI-based business category** picked from what the owner types, shown pre-selected; main category → sub-category; the final
  category drives the website template and everything else in the platform.
- Rename **prachar → dikho-platform** and use the Dikho brand everywhere.

## 2. Projects (all in `D:\Projects\dikho`)

| Project | What | Ports |
|---|---|---|
| `prachar/` (to become `dikho-platform`) | Laravel 13 JSON API (`app/`, `routes/api.php`) + Nuxt 4 owner app/public sites in `web/` | API 8100, web 3000 |
| `dikho-backend/` | Laravel; posters, AI orchestration, Redis queues, pgvector | 8200 |
| `dikho-ai-services/` | NestJS; the ONLY project that calls Claude | 8300 |
| `CanvaToHTML/` | design templates and rendering | 3100 |

Rule: only dikho-backend calls ai-services; the platform calls the backend. Contract: `dikho-backend/docs/ARCHITECTURE.md` ("change the contract first").
Start everything: `start.cmd` (or `powershell scripts\start.ps1 -NoBrowser -LocalOnly`); stop: `stop.cmd`. **After a PC restart services are down.**
Nuxt proxies `/api/*` → Laravel `/api/v1/*` (token in httpOnly cookie `dikho_token`) and `/storage/*` → Laravel.

Conventions: read `prachar/CLAUDE.md` (typed PHP, PHPDoc array shapes, `php artisan make:*`, PHPUnit feature tests, run
`vendor/bin/pint --dirty --format agent`). No new dependencies without approval. No docs unless asked. **Commit only when the user asks** (the repo has
many uncommitted changes, none made by commits from this work). i18n: en/hi/mr, files in `web/i18n/locales/{lang}/{area}.json`; escape `@ { } |`;
**validate JSON after every edit** (a broken file takes down the dev server). Hindi and Marathi must be natural, written natively.
Briefs used for sub-agents are saved in `docs/work/real-platform-build/briefs/` (BRIEF.md = design/contract rules; reuse it).

## 3. Phase status

| Phase | Outcome | Status |
|---|---|---|
| 1 | Smart onboarding with AI category picker | **Done, user was asked to test** |
| 2 | Website: 14 templates, publish/share/QR, photos, products, design picker | **Done, user was asked to test** |
| 3 | Customers (leads + enquiries inbox + import), Reviews, public feedback page | **Done, user was asked to test** |
| 4 | New Home (`GET today`), layout polish, Photo placeholder, landing page | **Started, agent stopped before finishing. Check files, then finish** |
| 5 | Posts (`/app/posts`) + simpler New post (`/app/create`) + PostCard | Not done (a half-built `pages/app/posts.vue`, `components/posts/*` exist from a stopped agent) |
| 6 | Remaining starter website text (see below), Blogs section, polish, rename folder | Not done |

Final steps after phase 6: full screenshot pass at 390 and 1440 (en + mr), full test run, then the folder rename (section 6).

### Phase 1 — onboarding (done)
`web/app/pages/setup.vue` (4 steps: name + what you do + city → category → contact/language → "website is ready" with live preview),
`components/BusinessTypePicker.vue`, `components/setup/*`. API: `GET business-types`, `POST shop/classify` (keywords first, AI via
`DikhoBackend::classifyBusiness` when weak). Types live in `config/business.php` (14 groups ↔ 14 templates, ~75 sub-types, en/hi/mr labels, keywords) and
`app/Services/BusinessTypes.php`. `shops.business_type` drives template, playbook (`shops.category` keeps the old playbook key), backend industry, schema.org
type. Tests: `BusinessTypeControllerTest`. Setup step 4 had a layout bug (fixed: `.rd{width:100%}` in `setup/Ready.vue`).
Not checked: onboarding in Hindi/Marathi, and at desktop width.

### Phase 2 — website (done)
Templates: `web/app/components/site/templates/{Circuit,Rasoi,Dukaan,Care,Glow,Counsel,Build,Vidya,Stay,Garage,Fit,Kirana,Krishi,Forge}.vue`,
sample data in `web/app/utils/site-fixtures/*.ts`, preview at `/preview/<key>` (`?sparse=1&lang=mr`). Public site: `/business/<slug>`
(`pages/business/[slug]/index.vue`, payload from `PublicSiteController` + `SitePresenter`). Owner page `/app/website` (`components/website/*`):
status card (share WhatsApp, copy, QR via `server/routes/qr.get.ts` using `uqr`, publish/unpublish), live preview iframe, design picker,
accordion editors (shop details, photos, products, highlights/FAQs, offer, social links, enquiry form). API: `SiteController`, `MediaController`,
`ProductController`, `MediaStore`, `StarterSite` (+ job `GenerateSiteCopy`, command `dikho:starter-sites [--ai] [--shop=] [--force] [--publish]`).
Uploads go through `web/server/api/media.post.ts` / `media.get.ts`; files are served by a Laravel route (`routes/web.php` StorageController), **not** the
`public/storage` symlink (deleted on purpose; do not recreate it; `filesystems.php` local disk `serve=false`).
Photo upload, list, delete verified in a browser. 123 PHP tests green at that point.
Known gaps: sample gallery tiles in Kirana/Forge/Fit/Krishi fixtures are plain coloured tiles (preview only); map embed not confirmed in screenshots.
**Starter website text** (`config/site_copy.php`) only has groups `fitness` and `auto`; others fall back to short generic text.
Drafts for 6 more groups are saved in `briefs/site_copy_a.partial.php` (food, grocery, electronics — retail, beauty, health NOT finished) and
`briefs/site_copy_c.partial.php` (education, hospitality, construction — services, agriculture, industrial NOT finished), written to
`briefs/site_copy_spec.md`. They are unreviewed and not merged. Remaining: finish the other 6 groups, verify with the php command in the spec,
review the Hindi/Marathi, merge into `config/site_copy.php` (`<?php return [ ... ];`), then run `php artisan dikho:starter-sites --force`
only for the demo shops (do NOT run it on every shop with `--publish`).

### Phase 3 — customers, reviews (done)
`pages/app/customers.vue` + `components/customers/*` (tabs: New enquiries / Follow up / All contacts, one-tap WhatsApp/Call, contact sheet, add, import with
preview), `pages/app/reviews.vue` + `components/reviews/*` (rating summary, needs-attention banner, filters, reply note, handled, show-on-website toggle,
Ask-for-reviews card with link/WhatsApp/QR; never gates low ratings), public `pages/business/[slug]/feedback.vue`. API: `CustomerController`,
`EnquiryController`, `FeedbackController`, `PublicEnquiryController`, `PublicFeedbackController`, `LeadService`, `ConsentText`; public forms throttled
(`public-site`, `public-forms` limiters). Tested end to end (public enquiry + feedback appear in the app; test rows deleted).
Not done: nothing tested in Hindi by the user yet; Retention automation (birthday wishes, offers) is only the data (birthday, follow_up_on, consent,
opted_out_at) and the Home "today" list — message sending flows are the older studio pages (see Phase 5/6 notes).

### Phase 4 — Home, layout, landing (NEXT; partly started)
Goal: `/app` rebuilt around `GET today` (greeting, "what to do today" cards with ONE big action each, small cards for website, enquiries, reviews, this
week's post; real data only, inviting empty states), layout/nav polish (nav already restructured: Home, Customers, Posts, Website, Reviews, Settings,
collapsed "More tools"; phone tabs Home, Customers, + New post, Posts, Website), `components/Photo.vue` hatched placeholder → clean tinted tile
(props unchanged), landing page `/` redesigned with live template previews (scaled lazy iframes linking to `/preview/<key>`), 3-step how-it-works, the 5
things it does, pricing teaser; **no fake posters, testimonials or customer counts**. Check what the stopped agent left in `pages/app/index.vue`,
`pages/index.vue`, `components/landing/{Header,Footer,SitePreview}.vue`, `layouts/app.vue`, `assets/css/owner.css`, locales `home/public/common`.
Click through every nav item looking for raw i18n keys (e.g. `website.title`) — the Website page showed raw keys once because locale files were empty.

### Phase 5 — Posts
`/app/posts` (Ready to share / Coming up / Shared; Share via Web Share API with image + caption, fallback download + wa.me; Posts/Stories chips; "Make a
new post"), `/app/create` simplified to: what is it about (today's offer, new product, festival wish, thank a customer/review, free text, voice if
present) → post or story → generate → results with Share/Edit. Keep existing generation APIs (`ContentController`, `ContentDesignController`);
studio pages (`pages/app/studio/*`, calendar, occasions) stay as "More tools". Remove jargon (angle, stage, funnel). `components/PostCard.vue` must
keep its props. Test one real generation (needs dikho-backend + ai-services + CanvaToHTML running).

### Phase 6 — finish
Starter text for all 14 groups (above); Blogs section (how to list on Google Maps / Google Business Profile, etc., en/hi/mr — needs the user's
approval of structure/content scope first); landing/pricing polish; remove the dev leftovers listed in section 5; final QA; rename.

## 4. AI pieces (done in dikho-ai-services / dikho-backend)
- ai-services: tasks `classify-business` (Haiku, low effort) and `site-copy`; endpoints `POST /v1/business/classify`, `POST /v1/site/copy`.
- backend: `POST /api/v1/classify/business`, `POST /api/v1/sites/copy`, `docs/ARCHITECTURE.md` updated first; synchronous, 6s/25s limits, 503
  `ai_unavailable` on failure, classify cached 24h.
- platform: `DikhoBackend::classifyBusiness()` / `siteCopy()` return null on failure → keyword fallback / starter text.
- ai-services must be running the **new build** (`npm run build` done; restart with `start.cmd`). Site copy on Sonnet may exceed 25s for Marathi/Hindi;
  if so set `AI_MODEL_SITE_COPY=claude-haiku-5-5`.

## 5. Environment, testing, gotchas
- Demo sign-in: `ramesh@saimobile.test` (Sai Mobile Point, Nashik, slug `sai-mobile-point`) or `sunita@kalesweets.test` (Kale Sweets, Pune). Local login
  page has "Open the demo shop". API: `POST /api/auth/request-code {email,purpose:'login'}` → `debug_code`, then `POST /api/auth/verify`.
  **Login is rate-limited**: sign in once and reuse a cookie/storage state (`briefs/auth_shoot.cjs`); `php artisan cache:clear` resets the limiter.
- Demo data: `php artisan dikho:reseed-demo` (rebuilds only the two demo owners' shops, same ids, realistic names/enquiries/reviews). Ramesh currently has
  76 contacts, 21 enquiries, 11 reviews. I accidentally deleted and then restored product id 17 "Samsung Galaxy A15 5G"; check no other leftovers.
- Six non-demo shops were published by mistake and then unpublished; verify with `Shop::whereNotNull('site_published_at')`.
- Tests: `php artisan test --compact` (SQLite memory; 123 passed). `phpunit.xml` blanks `DIKHO_BACKEND_*` so tests never hit real services; tests
  needing the backend opt in via `tests/Concerns/UsesDikhoBackend.php`. Seed `PackageSeeder` in tests that create shops.
- Screenshots: Playwright from `D:/Projects/dikho/CanvaToHTML/api/node_modules/playwright`. The Nuxt dev error badge ("2 warnings") intercepts clicks at the
  bottom: click via `page.evaluate(...)` or `{force:true}`. Git Bash rewrites URL paths that start with `/` — pass them without the leading slash.
- Do not stop processes you did not start; `start.cmd` starts everything and opens Windows Terminal tabs.
- Decided against using the 61 CanvaToHTML renders on marketing pages (overlapping text, possible real phone number).
- Public site renders in the shop's language through `useSiteCopy` (`web/app/utils/site.ts`), not the global i18n.
- A QR library `uqr` is used (already in `web/node_modules` as a transitive Nuxt dependency, not added to package.json) — tell the user / add properly if
  they want it as a direct dependency.

## 6. Rename prachar → dikho-platform (do last)
- Windows refused the rename while the editor's PHP language servers (and services) had files open. Close Cursor/VS Code windows on the folder and run
  `stop.cmd`, then rename `D:\Projects\dikho\prachar` → `D:\Projects\dikho\dikho-platform`, then `start.cmd`.
- `scripts/common.ps1` already looks for `dikho-platform` first, then `prachar`.
- Still to update after the rename: `README.md` (root; lines mentioning `prachar` path, run commands, env table, code map links),
  `dikho-backend/docs/ARCHITECTURE.md` (path in the projects table), `prachar/docs/PRODUCT.md` (history lines can stay), `dikho.code-workspace`
  if it lists folders, any absolute path in `.env` files; grep for `prachar` excluding `_backup`, `node_modules`, `vendor`. The `_backup/` folder is old code and
  can be ignored. Brand identity is "Dikho" ("The World Should See You"); logos are in `web/public/images/`.

## 7. Things the user should be reminded about at the end
Uncommitted git state (ask before committing); `uqr` transitive dependency; ai-services restart; folder rename needs Cursor closed; starter text coverage;
Blogs section scope; Hindi/Marathi review by a native speaker before launch.
