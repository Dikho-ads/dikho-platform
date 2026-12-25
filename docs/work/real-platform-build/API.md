# Dikho API contract (Laravel `/api/v1`)

The Nuxt app calls these through its own server: `useApi()('dashboard')` → Nuxt `/api/dashboard` → Laravel
`/api/v1/dashboard` with the bearer token from the httpOnly cookie `dikho_token`. Pages never see the token.

Conventions
- Money is **paise** (`*_paise`, integers). Show with `inr(paise)` from `web/app/utils/format.ts`.
- Dates are `YYYY-MM-DD`; times are ISO 8601 with offset (Asia/Kolkata).
- Errors: `422 {message, errors:{field:[msg]}}`, `402 {message, code:'insufficient_credits'|'insufficient_wallet', needed, available}`,
  `409 {code:'no_shop'|'setup_incomplete'}`, `404`, `401`. In the web app these arrive as `ApiError` (`e.message`, `e.field('email')`, `e.code`).
- Lists returned by an Eloquent resource collection are wrapped: `{ data: [...] }`. A single resource returned on its own is wrapped
  too: `{ data: {...} }`. Objects and collections nested inside custom JSON responses (e.g. `dashboard.ready`, `item`, `plan`) are plain, not wrapped.
- Any response containing `account` carries the fresh AccountSummary; call `useAuth().set(res.account)` so the sidebar credits,
  wallet and counts update.

## AccountSummary (`GET /me`; also `account` in many responses)
```
{ user: {id, name, first_name, initials, email, phone, role, role_label},
  shop: Shop, package: {id, name, price_paise, credits},
  credits: {left, used, total, percent_left, resets_on},
  wallet_paise, counts: {auto_pending, workflows_active, campaigns_live, notifications_unread} }
```
Shop: `{id, name, name_local, short_name, initials, slug, category (mobile|kirana|sweets|salon|clinic|coaching), category_label, city, area,
address, landmark, pincode, whatsapp, phone, opens_at "HH:MM", closes_at, weekly_off (mon..sun|null), languages ['en'|'hi'|'mr'], since_year,
years, delivery_km, rating, reviews_count, goal, audience {types:[], hubs:[]}, brand {colors:[], tagline, feel}, logo_path, package_id,
setup_step, setup_complete, products?: [{id, name, price_paise, mrp_paise, offer, photo_slot, is_hero}]}`

Languages: `en` is shown as "Hinglish", `hi` "हिन्दी", `mr` "मराठी" (`LANG_LABEL`).

## Auth (no token)
- `POST auth/request-code` → `{sent, channel:'email'|'phone', email?|phone?, expires_in, debug_code?}`.
  Login: `{purpose:'login', email}` or `{purpose:'login', phone}` (10 digits, +91 implied; code goes by SMS).
  Signup: `{purpose:'signup', email, name, phone}` (code goes to the email; phone must be unused).
  `debug_code` exists only in local/testing: show it on the page as "Demo code: 123456" so the demo works without email.
  422 when the login email/phone has no account ("Create one instead") or the signup email/phone exists.
- `POST auth/verify` with the same identity fields plus `code` → `{account}` (Nuxt sets the cookie). Signup creates the user and a shop
  named "<Name>'s shop" with `setup_complete:false`.
- `POST auth/logout`. Use the store: `useAuth().requestCode()`, `.verify()`, `.logout()`.
- `GET packages` → `[{id, name, price_paise, credits, blurb, features:[]}]` (shuruaat 0/10, dukaan 19900/150, badhao 49900/400, dost 199900/1000).

## Shop & setup (token; works before setup is complete)
- `GET shop` → `{data: Shop}` with products. `PATCH shop {any Shop field except package_id}` → `{data: Shop}`.
- `POST shop/setup/{1..10}` with any Shop fields plus `products: [{name, price?: "₹1,200 – 4,500", price_paise?}]` → `{shop}`.
  Steps (Setup page): 1 basics (name, name_local, category, since_year), 2 location (city, area, address, landmark, pincode, delivery_km),
  3 contact (whatsapp, phone, opens_at, closes_at, weekly_off), 4 products, 5 audience ({types, hubs}, languages), 6 brand
  ({colors, tagline, feel}), 7 photos (nothing to send yet), 8 goal, 9 customers (optional, nothing to send yet), 10 package_id.
- `POST shop/setup/complete {package_id?}` → AccountSummary. Grants credits, makes 14 days of content, workflows, channel rows.

## Everything below needs a finished shop (409 setup_incomplete otherwise)

`GET dashboard` →
```
{ greeting: {name, date, city, summary},
  kpis: [{key:'views'|'chats'|'calls'|'qr_scans', value, previous, change(% or null)}],   // last 7 days vs the 7 before
  ready: ContentItem[] (today, status ready), posted_today,
  chats_per_day: [{date, views, chats, calls, qr_scans}] (7 days, oldest first),
  insights: {best_day, best_time, best_hook, cost_per_chat_paise},
  needs_you: [{kind:'plan'|'batch'|'winback'|'photos', title, detail, badge, link, credits?, items?: ContentItem[]}],
  coming_up: Occasion[] (with planned_items) }
```

ContentItem:
```
{id, type (post|status|carousel|reel|ad|whatsapp|google_post|print|sms|review_reply), type_label, angle (offer|trust|local|newness|festival|tip),
 stage (awareness|trust|buying|return), language, language_label, title, hook, subline, caption, cta, terms, ratio ('4:5'|'9:16'|'1:1'|'4:3'|'A5'),
 theme (brand|light|dark|festive), photo_slot, status (draft|ready|approved|scheduled|posted|skipped), source (auto|plan|manual),
 scheduled_at, posted_at, channels [], credits, trust_score, trust_checks [{key,label,ok,tip}], why,
 metrics {views, chats, calls, qr_scans}, plan_id, campaign_id, occasion? {id, slug, name}, product? {id, name}}
```
- `GET content?status=a,b&type=&source=auto|plan|manual&from=YYYY-MM-DD&to=&plan_id=&campaign_id=&limit=` → `{data: ContentItem[]}` by scheduled_at.
- `GET content/{id}` → `{data}`; `PATCH content/{id} {title, hook, subline, caption, cta, terms, language, ratio, theme, photo_slot, scheduled_at, channels}` → `{data}` (trust check recomputed).
- `POST content {type, language?, angle?, offer?, occasion_id?, product_id?, brief?, scheduled_at?}` → `201 {item, variants:[{key:'A'|'B'|'C', angle, language, hook, subline, caption, cta, terms, why, trust_score, trust_checks}], account}`.
  Spends the format's credits (post 2, status 2, carousel 5, reel 15, ad 6, whatsapp 3, google_post 2, print 4, sms 1). Picking another variant = PATCH the item with that variant's text (free).
- `POST content/{id}/approve` | `schedule {scheduled_at}` | `publish {channels?}` | `unpublish` (within 15 min) | `skip` → `{item, account}`.
  Credits are charged once per item, on the first of approve/schedule/publish; skip refunds. 402 if not enough credits.
- `POST content/approve-batch {ids:[]}` → `{items: ContentItem[], account}`.

Plans:
- `GET plans/{YYYY-MM}` → `{plan: Plan|null}`; `GET plans/id/{id}` → `{data: Plan}`.
- `POST plans {month?, goal?, goal_label?, current_enquiries?, target?, audience?, areas?, languages? ['en','hi','mr'], products?, occasions?, channels?, tone?, credits?, wallet_paise?, notes?}` → `{data: Plan}` (status review, items as drafts; costs nothing yet).
- `POST plans/{id}/approve` → `{plan, account}`; spends the plan's credits once, schedules every draft item.
- Plan: `{id, month 'YYYY-MM', status, brief, strategy: {goal {label,target,today}, kpis [{label,value,note}], reasons [{title,detail}], funnel [{key,name,label,share,count,formats}], wallet_split {meta_ads_paise, whatsapp_paise, sms_paise}|null}, credits_budget, wallet_budget_paise, version, approved_at, items: ContentItem[]}`

Occasions: `GET occasions?from&to` (default today → +4 months) → `{data: [{id, slug, name, name_hi, name_mr, kind (festival|local|season|national|moment), region, starts_on, ends_on, days_away, relevance (0..1 for this shop's category), rule, photo_slot, planned_items}]}`.

Campaigns: `GET campaigns` → `{data: Campaign[]}` (live first); `GET campaigns/{id}` → `{data}` with items + messages; `POST campaigns {name, starts_on, ends_on, goal?, offer?, occasion_id?, budget_paise?}`; `PATCH campaigns/{id}` (+status).
Campaign: `{id, name, goal, offer, status (draft|scheduled|live|ended), starts_on, ends_on, days, day, budget_paise, spent_paise, funnel {reach, enquiries, visits, sales}, cost_per_enquiry_paise, occasion?, items?, messages?}`

Customers:
- `GET customers?stage=new|regular|at_risk|lapsed&q=&consent=1&per_page=&page=` → `{data: Customer[], meta {current_page,last_page,total,per_page}, summary {total,new,regular,at_risk,lapsed,whatsapp_consent,birthdays_this_month}}`.
- Customer: `{id, name, initials, phone, area, gender, birthday, whatsapp_consent, consent_at, stage, visits, spend_paise, first_visit_on, last_visit_on, days_since_visit, last_purchase, source, photo_slot, notes}`.
- `POST customers {name, phone (10 digits), area?, gender?, birthday?, whatsapp_consent?, source?, notes?}`; `PATCH customers/{id}`; `GET customers/{id}`.
- `POST customers/win-back {ids:[], offer?}` → `{message_id, sent_to, skipped_no_consent, cost_paise, account}`; wallet pays 86 paise per WhatsApp recipient (402 insufficient_wallet).

Messages: `GET messages` → `{data: Message[], audiences: [{key: all|regular|new|at_risk|lapsed, label, whatsapp, sms}], rates_paise {whatsapp:86, sms:25}}`;
`POST messages {channel: whatsapp|sms, name, body, template?, language?, buttons?, audience? {stage}, campaign_id?}` → `201 {data}` (recipients + cost computed; only consented people for WhatsApp);
`PATCH messages/{id}` (drafts); `POST messages/{id}/schedule {scheduled_at?}` → `{data, account}` (wallet charged now).
Message: `{id, channel, name, template, language, body, buttons, audience, status (draft|scheduled|sending|sent), scheduled_at, sent_at, recipients, delivered, read, replies, cost_paise, campaign_id}`.

Workflows: `GET workflows` → `{data: [{id, name, trigger, description, steps [{after:'3d', action:'whatsapp'|'sms', text}], active, sent_count, reply_count, last_run_at}]}`; `PATCH workflows/{id} {active?, name?, steps?}`.

Results: `GET results?range=week|last_week|month` →
`{range {key, from, to, days}, totals {views|chats|calls|qr_scans|offer_codes|ad_spend_paise: {value, previous, change}}, per_day [...], per_channel [{channel, views, chats, calls, qr_scans, ad_spend_paise}], top: ContentItem[], insights {...}, ads {spend_paise, chats}, win_back {sent, replies, cost_paise}, posted}`.

Billing: `GET billing` → `{account, subscription {package_id, status, autopay, autopay_upi, period_start, period_end, next_package_id}, packages [...], credit_packs [{credits, price_paise}], credit_history [{id, delta, balance_after, reason, description, created_at}], wallet_history [{id, amount_paise, balance_after_paise, reason, description, reference, created_at}]}`.
`POST billing/package {package_id}` (upgrade now + extra credits; downgrade at renewal) → same as GET billing. `POST credits/topup {credits: 50|150|400}` → `{account}`. `POST wallet/topup {amount_paise (10000..5000000)}` → `{account}`.
No payment gateway is wired yet: top-ups are recorded with a generated UPI reference. Say "Paid by UPI" in the UI, and confirm before spending.

Team & channels: `GET team` → `{data: [{id, name, phone, role, permissions, invited_at, joined_at}]}`; `POST team {name, phone, role: manager|staff}` (owner only).
`GET connections` → `{data: [{id, provider (whatsapp|instagram|facebook|google|meta_ads|upi), status (connected|pending|not_linked), account, connected_at}]}`; `PATCH connections/{provider} {account?, disconnect?}`.
Notifications: `GET notifications` → `{data, unread}`; `POST notifications/read`.

Studio: `GET studio` → `{brain [{key,label,done,link}], brain_percent, month {label,total,posted,by_type [{type,label,count}], by_stage {}}, counts {auto_waiting, drafts, scheduled, messages, workflows_active, workflows, campaigns_live}, formats [{type,label,credits,ratio}], languages [{code,label}]}`.

## Demo accounts (local)
- `ramesh@saimobile.test` — Sai Mobile Point, College Road, Nashik (mobile, Dukaan).
- `sunita@kalesweets.test` — Kale Sweets, Sadashiv Peth, Pune (sweets, Badhao).
Sign in with the email; the 6-digit code is shown on the page in local mode.

---

# v2: business types, website, leads, feedback (2026-12-15)

Source of truth for business types: `config/business.php` (service `App\Services\BusinessTypes`). A shop's
`business_type` decides its website template, copy playbook, backend industry and schema.org type. `category` stays the
playbook key (`mobile|kirana|sweets|salon|clinic|coaching|general`) for older code; never set it directly, it follows the type.

## Shop additions
Shop resource gains: `business_type`, `business_type_label`, `main_category`, `main_category_label`, `site_template` (effective
design key), `site_url` (`/business/{slug}`), `site_published` (bool), `logo_url` (or null).
`PATCH shop` and `POST shop/setup/{step}` accept `business_type` (a key from the catalog) and `site_template` (a template key);
setting `business_type` also sets `main_category` and `category`.

## Business types (token not needed)
- `GET business-types` → `{groups:[{key, label, icon, template, types:[{key, label, template}]}], templates:[{key, name, for, groups, type?}]}`
  in the request language (`Accept-Language`). `templates` lists the 14 base layouts, then one design per business type
  (`key` = the type's key, `name` = the type's label, `type` set); `types[].template` is the type's own design, `groups[].template`
  the group's base layout.
- `POST shop/classify` (token) `{name, about?, city?}` → `{suggestions:[{type, label, group, group_label, template, confidence 0..1}],
  source:'keywords'|'ai'}`. Instant keyword match first; when the keyword match is weak (<0.6) or `about` is longer than a few words, the
  platform asks dikho-backend (`POST /api/v1/classify/business`, AI) with a 6-second limit and returns the AI answer when it comes.
  Results are cached per text for a day. Always returns at least one suggestion (`other` as the last resort).

## Photos (token)
- `GET media?kind=` → `{data:[Media]}`; Media: `{id, kind:'logo'|'cover'|'photo'|'product'|'section'|'certificate', url, width, height, caption, sort}`.
- `POST media` multipart `{file (jpg|png|webp, ≤ 8 MB), kind, caption?}` → `{data: Media}`. Images are resized to max 1600 px and
  stored as JPEG/WebP on the public disk under `shops/{shop_id}/`. A `logo` upload also sets `shops.logo_path`; one `cover` per shop
  (the newest wins). `section` photos stand in one section of the website and are never in the gallery (30 per shop).
- `PATCH media/{id}` `{caption?, sort?}`; `DELETE media/{id}`.
- URLs are relative (`/storage/shops/…`); the Nuxt server proxies `/storage/*` to Laravel.

## Website (token)
- `GET site` → `{data: SiteSettings, preview: PublicSite}`.
- `PATCH site` with any of SiteSettings' editable fields → same shape.
- `POST site/publish` / `POST site/unpublish` → same shape.
- `GET site/address/check?slug=` → `{slug (normalised), current, available, problem: null|'short'|'long'|'format'|'reserved'|'taken',
  message, suggestions: string[]}`. `PUT site/address {slug}` → same shape as `GET site` (422 on `slug` when it cannot be used). The
  address is made at sign-up from the name (Devanagari names in Latin letters) and settled at setup complete with the area / city when the
  name is taken, unless the owner chose one or the site was shared. Every old address stays in `shop_slug_redirects` and keeps working;
  no other business can take it (Final_phase-6).
SiteSettings: `{template, group, slug, old_addresses: string[], offer: {title, detail, ends_on}|null, published, published_at, url, views_30d, tagline, about, highlights:[{title, text}], services:[{name, detail,
price}], steps:[{title, text}], faqs:[{q, a}], brands:[string], hours:[{days, opens, closes, closed?}] (falls back to the shop's opens_at /
closes_at / weekly_off), socials:{instagram, facebook, youtube, website}, google_review_url, maps_url, lat, lng, cover_id, gallery_ids:[ ],
show_reviews:bool, show_prices:bool, show_enquiry:bool, faq_basics:bool (adds timings and address to the questions), enquiry_prompt,
legal, rates:[{en, hi, mr, price}], rates_updated_on, people:[{name, qualification, registration, timing}], rules, custom}`. New shops get starter content for their type in their first language at setup
complete (`App\Services\StarterSite`).
- Legal details (2026-12-24, `App\Services\SiteRules`, `config/site_rules.php`): `legal` is `{fssai (14 digits), rera:[{name, number, url}],
  rera_site, finance:{sebi, irdai, amfi}, grievance:{name, phone, email}, company:{name, cin, office, email, phone}}`. `rules` tells the
  editor what this type needs: `{fssai, rera, finance, rates, people, reviews, offers: bool, missing: string[]}`. For clinics, dentists,
  physiotherapists, Ayurveda, labs and advocates `reviews` and `offers` are false: PublicSite then has no rating, reviews, offers,
  Google review link or feedback link.
- Registrations and certificates (2026-12-25): `legal.certificates` is a list (at most 12) of `{kind, name, number, url, logo_id}`. Kinds and
  the fixed forms of some numbers are in `config/site_rules.php` (`certificates`), their words in `web/app/utils/certificates.ts`;
  `other` needs a `name`. `logo_id` and `legal.fssai_logo_id` are media of kind `certificate` (320 px); logos no longer used are deleted on
  save. The answer adds `logo` / `fssai_logo` links; PublicSite has `logo` without the id. An FSSAI number shows for every type once
  it is filled in. Without an upload, an official logo shows if its file is at `web/app/assets/legal/<kind>.svg|png|webp`.
- The shop's place on the map (2026-12-25, `App\Services\PlaceFinder`): `GET site/places?q=&lang=` → `{data:[{title, detail, lat, lng,
  zoom, exact}], problem: null|'none'|'link'|'busy'}`. `q` is words, coordinates or a Google Maps link (short links are followed, only on
  Google's own addresses); `exact` is true for a link's or typed point. `GET site/places/near?lat=&lng=&lang=` → `{data: {line, pincode}
  | null}`. 30 a minute per user. Settings `PLACES_URL`, `PLACES_KEY`, `PLACES_CONTACT`, `PLACES_GAP` and, for the map pictures,
  `NUXT_PUBLIC_MAP_TILES`. Both default to OpenStreetMap's free servers, which are for light use: at most one lookup a second for the
  whole platform, answers kept, no search while typing, "© OpenStreetMap" on the map
  (https://operations.osmfoundation.org/policies/nominatim/, https://operations.osmfoundation.org/policies/tiles/).
- The owner's own look (2026-12-24, `App\Services\SiteCustom`, `web/app/utils/site-sections.ts`): `custom` is `{accent, dark (#rrggbb),
  fonts, corners:'square'|'soft'|'round', mode:'light'|'dark', hero:{title, text, second:'products'|'services'|'call'|'visit'|'none',
  facts:bool, line:bool}, button:{text, short, to:'whatsapp'|'call'|'form'}, sections:[{key, on, title, text, look, tone:'plain'|'soft'|
  'night', photo_id, button, link}]}`. `PATCH site {custom}` changes only the parts it is sent; `null` puts a part back to the design's
  own and `custom: null` clears everything. Anything not set follows the design. `sections` is the whole list in the owner's order;
  keys are `about, products, services, trade, why, photos, steps, reviews, faq, ask, visit` or `own_…` (a section the owner wrote, at
  most 6). `trade` (rates, doctors, RERA) cannot be hidden. `photo_id: 0` means no photo. PublicSite has the same shape with `photo`
  (a link, or false) in place of `photo_id`, or null; the review page gets the colours and fonts only.
- The editor's preview is the website itself in a frame: `/app/website` posts `dikho:custom` and `dikho:show` to it, so changes show
  before they are saved.
- Products take an optional `label` for packed goods: `{net_quantity, unit_price, maker, origin, best_before}`.

## Public website (no token, throttled)
- `GET public/sites/{slug}` → `PublicSite` (404 when the slug is unknown or the site is unpublished, unless `?preview=<signed>` is
  valid; an old address of a published site answers `404 {code:'moved', slug, url}` and the web app redirects with 301). The forms and
  `tap` below accept old addresses too. Records a page view in `daily_metrics` (channel `website`, `views`; `qr_scans` too when `?src=qr`).
- `POST public/sites/{slug}/enquiries` `{name, phone (10 digits), message?, product_id?, source:'website'|'offer'|'qr', consent:bool,
  birthday? (YYYY-MM-DD), page?, website (honeypot, must be empty)}` → `201 {ok:true}`. Finds or creates the customer by phone
  (status `new`, consent recorded with text + source when `consent` is true), creates an enquiry, adds a notification for the owner.
  Throttle 5 per minute per IP and 3 per hour per phone.
- `POST public/sites/{slug}/feedback` `{rating 1..5, comment?, name?, phone?, source:'website'|'qr', website (honeypot)}` → `201 {ok:true,
  google_review_url}`. The Google link is returned for every rating (no review gating).
- `POST public/sites/{slug}/tap` `{kind:'call'|'whatsapp'|'directions'}` → `204`. Counts `calls` / `chats` in `daily_metrics` (channel
  `website`).
- `GET public/sites/{slug}/feedback` → the review page: `{slug, name, name_local, locale, logo_url, brand_color, google_review_url,
  type:{key, group, label}, city, template (the website's design, null when the business has no website: Free plan or not published), custom (its colours and fonts),
  site_url}`. Old addresses answer `404 {code:'moved', slug}`. Reviews (GET and POST `feedback`) work for every business that finished
  setup, with or without a published website.
- `GET public/sitemap` → `{urls: [{path, updated_at}]}`: published websites and blog guides; the web app serves `/sitemap.xml` and
  `/robots.txt`.
- Offers: `PublicSite.offers` lists the owner's banner (`key: 'main'`, from `PATCH site {offer}`) and live campaigns with an offer
  (`key: 'c<id>'`, picture = the campaign's latest final post), each `{key, title, detail, ends_on, ends_on_date, url, image_url}`;
  `offer` is the first. Each has its own page `/business/{slug}/offer/{key}`.
- Templates are style only: wording that depends on the business comes from `web/app/utils/site-words.ts` by type and group;
  `config/business.php` `templates.*.groups` says which groups a design was made for (the picker shows those first).
- Designs (2026-12-22): every business type has its own design under the type's key: one of the 14 base layouts with the type's
  colours and fonts (`web/app/utils/site-designs.ts`, set as custom properties on the layout's root). `template` anywhere in the API
  (site settings, PublicSite, review page, `site_template`) is a design key: a layout key or a type key. New websites start with their
  type's design; websites already live without a chosen design were pinned to the layout they showed (migration
  `keep_the_design_of_published_websites`). The picker's pictures: `public/images/site-designs/<type>.jpg` and `<layout>-<group>.jpg`
  (`web/scripts/site-previews.mjs`).
- Search: `seo.title` is "name – type in area, city" (shorter forms when over 65 characters), `seo.description` the owner's text cut
  at a sentence or word (max 160) plus "Call or WhatsApp +91 …" when it fits, `seo.opening_hours` `[{days:[Monday…], opens, closes}]`
  for JSON-LD. The page also sends LocalBusiness JSON-LD (hours, offer catalog of services and products, area served), FAQPage,
  Open Graph and Twitter tags. When a website goes live, goes offline or moves, `PingSearchEngines` sends the addresses to IndexNow
  (`INDEXNOW_KEY`; the web app serves the same key at `/indexnow-key.txt` from `NUXT_INDEXNOW_KEY`). Google finds websites through
  `/sitemap.xml` (listed in `/robots.txt`): submit it once in Google Search Console for the Dikho domain.
PublicSite:
```
{ slug, name, name_local, locale, languages, template, custom,
  type:{key, label, group, group_label, schema},
  tagline, about, since_year, years, logo_url, cover_url,
  contact:{phone, whatsapp, tel_link, whatsapp_link},              // whatsapp_link = https://wa.me/91XXXXXXXXXX?text=…
  address:{line, area, city, pincode, landmark, lat, lng, maps_url, directions_url},
  hours:[{days, time}], open_now:{open:bool, label} | null,          // label like "Open till 9:30 PM" / "Opens at 10:00 AM"
  rating:{value, count, source} | null,
  highlights:[{title, text}], services:[{name, detail, price}], steps:[{title, text}],
  products:[{id, name, description, price, mrp, offer, image_url, category, label}],   // price/mrp are display strings ("₹1,499") or null
  gallery:[{url, caption}], reviews:[{name, rating, text, when, source}], faqs:[{q, a}], faq_basics, show_enquiry, brands:[string],
  legal:{fssai, fssai_logo, rera, rera_site, finance, grievance, company, certificates:[{kind, name, number, url, logo}]}, rates:[{en, hi, mr, price}], rates_updated_on, people:[…],
  offer:{title, detail, ends_on} | null,
  socials:{instagram, facebook, youtube, website},
  google_review_url, feedback_url, enquiry_prompt, consent_text,
  seo:{title, description, canonical, image, opening_hours:[{days, opens, closes}]} }
```
Rules every template follows: a section with no data is left out (never placeholders); until the owner adds photos, licensed
stand-in photos show (`web/app/utils/site-photos`, credits in `docs/PHOTO_CREDITS.md`); header, hero and footer always show; the
phone sticky bar shows when a phone or WhatsApp exists; prices only when given.

## Contacts: leads and customers (token)
Customers are the one contact list. New fields on Customer resource: `status` (`new|contacted|interested|won|lost`), `status_label`,
`interest`, `last_contacted_at`, `follow_up_on`, `consent_source`, `opted_out` (bool), `tags`, `source_label`, `whatsapp_link`,
`latest_enquiry: {id, message, source, created_at} | null`.
- `GET customers` gains filters `status`, `source`, `follow_up` (`today|overdue`), `birthday` (`today|week|month`); `summary` gains
  `statuses:{new, contacted, interested, won, lost}`, `enquiries_new`, `follow_ups_today`, `birthdays_today`.
- `PATCH customers/{id}` accepts `status`, `interest`, `follow_up_on`, `notes`, `tags`, `birthday`, `whatsapp_consent`; setting status
  `contacted` stamps `last_contacted_at`.
- `POST customers/{id}/contacted` `{via:'call'|'whatsapp'}` → Customer (stamps `last_contacted_at`; a `new` lead becomes `contacted`).
- `POST customers/import` `{rows:[{name, phone, birthday?, tags?}], consent:bool}` → `{created, updated, skipped}` (paste-a-list import).
- `GET enquiries?status=new|replied|closed&source=` → paginated `{data:[Enquiry], meta, summary:{new, today, week}}`.
  Enquiry: `{id, source, source_label, name, phone, message, status, created_at, handled_at, product:{id,name}|null,
  customer:{id, name, status}|null, whatsapp_link, tel_link}`.
- `PATCH enquiries/{id}` `{status}` → Enquiry (replied/closed stamps `handled_at`).

## Feedback (token)
- `GET feedback` → `{data:[Feedback], summary:{count, average, last_30d, unresolved}}`. Feedback: `{id, rating, comment, name, phone,
  source, show_on_site, reply, resolved_at, created_at, customer:{id,name}|null}`.
- `PATCH feedback/{id}` `{show_on_site?, reply?, resolved?}` → Feedback.
- `GET feedback/links` → `{feedback_url, google_review_url, qr_url}` (the QR is an SVG served by the Nuxt app at `/qr?data=`).

## Home (token): `GET today`
The simplified Home. `{greeting_name, date, todo:[Todo], week:{enquiries, calls, chats, views, new_contacts}, site:{url, published,
views_7d}, next_occasion:{name, date, days} | null}` where Todo is `{key, kind, title, detail, count, action:{label, to}, tone:'urgent'|'normal'|'done'}`.
Kinds in priority order: `enquiries_new` (new enquiries to answer), `follow_ups` (leads to call back today), `posts_ready` (posts to
share today), `birthdays` (customers with a birthday today), `festival` (an occasion within 10 days without an approved post),
`feedback_low` (1–3 star feedback not resolved), `site_incomplete` (website missing photos/products/about), `plan_month` (next month
not planned after the 20th).

## Products (token; works during setup)
- `GET products` → `{data:[Product]}` ordered by `sort`. Product: `{id, name, description, price_paise, mrp_paise, offer, category,
  image_url, media_id, is_hero, sort}`.
- `POST products` `{name, description?, price_paise?, mrp_paise?, offer?, media_id?, is_hero?}` → `{data: Product}` (max 60 per shop).
- `PATCH products/{id}` any of those plus `sort` → `{data: Product}`; `DELETE products/{id}` → `204`.

## Website preview
`GET site` also returns `preview_url`: `/business/{slug}?preview=<signed token valid 1 day>` so the owner sees the site before it is
published (the public endpoint accepts `preview` and then ignores the published flag, never counts views, and the page is noindex).
`PATCH site` accepts `template` to switch design (any layout key or business type key) and `published`.

## Account summary additions
`counts` gains `enquiries_new` (enquiries with status new) and `feedback_new` (feedback in the last 14 days with rating ≤ 3 and not
resolved).
