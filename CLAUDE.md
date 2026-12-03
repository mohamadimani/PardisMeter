# CLAUDE.md — handoff notes for any AI assistant working on bamboweb.ir

Read this first. It replaces the long explanations the owner would otherwise have
to repeat. Keep it up to date: when something below changes, edit this file in
the same commit.

## The owner and how to work with them

- Owner: Mehdi Mohammadi (مهدی محمدی), founder of **بامبو وب / Bamboo Web**, a
  small web agency that is becoming a team. Head office in **Takestan (Qazvin)**,
  a representative office in **Mashhad**.
- **Always reply in Persian.** Short, clear, useful. No long preambles. Lists are
  fine. Explain what was done and what (if anything) they must do in the panel.
- **Commit and push every finished step to `master` without asking.** One
  commit per task, Persian commit message in the style of `git log`. Run
  `git pull --rebase` before pushing (other sessions push too). Never commit
  `.claude/launch.json`. After pushing, wait ~2–3 min and check the live pages
  return 200.
- When the owner sends a quick follow-up mid-task ("push it", "also do X"),
  fold it in and keep going. They prefer you act rather than ask, unless a
  real business fact is missing (a price, a phone number, a name).
- Never invent business facts: prices, numbers of clients, delivery times,
  claims about competitors. Ask, or write it so it's true (e.g. "تماس بگیرید").
- Do not touch the FTP password in `.github/workflows/deploy.yml` unless asked
  (the owner deferred that).

## Stack and hosting

- Laravel 12, Filament 3 (admin panel at `/admin`), Livewire 3, Alpine,
  Tailwind 3, Vite. spatie/laravel-translatable (JSON per-locale fields).
- Locales: fa (default, RTL), en, ar, ur, ps. URLs are `/{locale}/...`.
- Production: shared cPanel host, **no terminal, no composer on the server**.
- **Deploy = push to master.** GitHub Actions runs `npm ci && npm run build`
  and syncs over FTP (`storage/**` is excluded). Takes ~2 min.
- **Code reaches the server before migrations run.** Anything reading a new
  column must not crash without it (guard with `Schema::hasColumn`, or only
  read attributes that may be null). A 500 on /pricing happened once because
  of this.
- After a deploy, if a PHP change "doesn't show", the cause is usually OPcache:
  the panel's «به‌روزرسانی دیتابیس» page has a «پاک کردن کش‌ها» button.

## How content and DB changes ship

- Everything data-related ships as an idempotent seeder
  `database/seeders/Add…Seeder.php` with a `public const LABEL = '…'` (Persian,
  shown in the panel). The owner runs migrations and seeders from the panel
  page **«به‌روزرسانی دیتابیس»** (`app/Filament/Pages/DatabaseTools.php`),
  which marks which seeders already ran.
- Seeders must be safe to run twice: match by slug/key, never duplicate,
  never overwrite something the owner edited in the panel (only fill empty
  values, or replace only text that is still the original — and back it up to
  `storage/app/seeder-backups`).
- Always tell the owner exactly which seeder label to run.

## Articles (blog) — the house recipe

- Seeder per article (see `AddClinicBookingArticleSeeder.php` as the latest
  template). Category `blog` («مقالات»). Fields: title, slug, excerpt, body,
  featured_image_alt, meta_title, meta_description, meta_keywords — all
  **fa + en**. Tags fa+en. `published_at ??= now()`.
- Persian voice: friendly, colloquial («می‌کنی», «می‌خوای»), addressing the
  reader as «تو». English: plain and natural.
- Structure: bold hook paragraph, H2 sections, lists, a comparison table when
  useful, common mistakes, FAQ (H3 questions), internal links to other
  articles and to the relevant product/service page. Be fair to competitors,
  name no platform you can't back up, state no fees as fact.
- **Cover image**: 1672×941 JPG, bright style matching the existing covers on
  `/fa/articles` (light background, wooden desk, green leaves, Bamboo Web logo
  top-left, big headline with coloured pill highlights, white "chips" with
  round icons on the sides, laptop/phone mockups in the middle, a playful line
  at the bottom). Never dark/moody. Build it as HTML with the site's Vazirmatn
  fonts (`public/fonts/vazirmatn`), render with headless Chrome
  (`"C:/Program Files/Google/Chrome/Application/chrome.exe" --headless=new
  --screenshot=out.png --window-size=1672,941 file:///…`), look at it, convert
  to JPG with GD. Put a copy on the owner's Desktop and in
  `database/seeders/assets/`; the seeder attaches it only if the article has
  no image. No emoji in images (they render badly) — use inline SVG.

## Site voice

- The company speaks as **«ما»** (a team), the visitor is **«تو»**.

## Map of notable features (where to look)

- Contact info / offices: `app/Support/Offices.php` — head office from
  `contact_address`/`contact_phone`, representatives from the `branches`
  setting (repeater in Settings → اطلاعات تماس). One box per office on the
  contact page and in the footer. No email is shown anywhere (owner's choice).
- Phone strings may hold several numbers: `app/Support/Phone.php`.
- Persian/Arabic digits: `app/Support/Digits.php`.
- SEO/meta/og:image: `app/Support/Seo.php`, `resources/views/partials/seo.blade.php`.
- Pricing calculator `/fa/pricing` (`PricingController`, Alpine in
  `pages/pricing.blade.php`). Modules can join ready-made packages via
  `pricing_features.package_tier` (1 شروع, 2 استاندارد, 3 حرفه‌ای).
  `pricing_tabs.is_standalone` = a tab used by its own product page, hidden
  from /pricing.
- **مطب یار (Matab Yar)** product page `/fa/matabyar` (`MatabyarController`,
  `pages/matabyar.blade.php`, images in `public/images/matabyar/`). Order
  options = the standalone pricing tab with slug `matabyar`; while its base
  price is 0 the page shows «تماس بگیرید». Demo: `https://matabyar.tizmiz.com`.
  Persian only (other locales redirect; menu link hidden via
  `MenuItem::LOCALE_ONLY_ROUTES`). It comes from the Dr. Shabani project; the
  owner has the right to sell the source, but **do not use Dr. Shabani's site
  as the Matab Yar sample** — use the owner's own demo.
- Mashhad landing page: CMS page slug `طراحی-سایت-در-مشهد`.
- Portfolio cards show a one-line `projects.outcome` (result for the client)
  instead of the tech stack.
- Admin: section permissions `app/Support/AdminPermissions.php`
  (SUPER_ADMIN_ONLY list), impersonation `app/Support/Impersonation.php`,
  activity log `app/Support/ActivityLogger.php` + `ActivityLogResource`.
- Analytics are cookieless; traffic/lead sources and campaign links
  (`CampaignLink`, `app/Support/Analytics/*`).
- Easter eggs exist (404 panda, offline Panda Runner game, Konami code, panda
  back-to-top climber, etc.). Don't break them.
- Festival orders (`FestivalOrderResource`) support review tracking via
  `is_reviewed`; migration `2026_11_22_000001_add_review_status_to_festival_orders.php`
  must be run from DatabaseTools after deployment.
- **Work manager + AI assistant** (super admin only, groups «مدیریت کارها» and
  «دستیار هوشمند»): models Client/WorkProject/WorkTask/WorkReminder/
  WorkTransaction, `AssistantChat` (OpenAI chat completions + tools; every
  write is a preview the owner must confirm), `work-reminders:notify` every
  minute. Setup: `docs/personal-work-manager-setup.md`. Times are stored UTC
  and always shown/entered as Tehran Jalali (`LocalizedDate`,
  `JalaliDate::todayBounds()/currentMonthRange()`); never use `today()` or
  `startOfMonth()` for the owner's "today"/"this month". `app.timezone` is
  pinned to UTC in `AppServiceProvider::register()` (the host had it set to
  Asia/Tehran outside the repo, which shifted reminders by 3.5h). Jalali
  date-time form fields convert on the page via
  `App\Filament\Concerns\ConvertsTehranDateTimes` (raw DB value ↔ Tehran).
  Each deploy stamps `bootstrap/deploy-id.txt`; the first request after it
  resets OPcache. After editing Blade,
  lint compiled views (`view:cache` then `php -l storage/framework/views/*`):
  a `\\App\\…` typo in a view once took the dashboard down with a 500.
- **Morning report / AI executive manager** (brief of 2026-11-12, phased):
  phase 1 done — `app/Support/ExecutiveReport/*` (ReportPeriod = Tehran day
  and Sat–Fri week; Task/Project/Financial/Reminder/CustomerFollowup/
  DailyPriority services; `MorningReportService` builds a JSON snapshot and
  stores one `daily_reports` row per Tehran day, Cache::lock against
  duplicates), page `MorningReport` («گزارش صبحگاهی»), command
  `morning-report:generate` at 09:00 Tehran. All sums are SQL; nothing is
  guessed — gaps go to `data_gaps`. Owner's decisions: no personal/work task
  field for now; a pending transaction's date is its due date; client
  follow-up tracking (last contact / next follow-up) = phase 3; Bale delivery
  = phase 4. Phase 2 done: `AIExecutiveAnalysisService` sends a compact copy
  of the snapshot (no DB, no tools) and stores the note in `ai_analysis`
  (`ai_status` pending/ok/failed/skipped; the page runs it via wire:init so
  numbers never wait; failures keep the stats + a retry); the chat gets today's
  report as `morning_report`. Phase 3 done: `client_followups` history +
  clients.last_contacted_at/next_followup_at/waiting_on (kept in step by
  ClientFollowup::booted; guarded by `Client::followupTracking()`), «پیگیری شد»
  action + history tab on clients, chat tool `log_client_followup`, and
  rule-based follow-up reasons in CustomerFollowupService. «طلب از مشتری‌ها»
  everywhere = `App\Support\Receivables` (contract balances + pending income
  outside contracts). Work create/edit pages return to the list
  (`RedirectsToIndex`); projects, tasks and reminders lists open on tabs. Shared AI HTTP + error text: `App\Support\Ai\AiClient`. Money-related JSON is read in PHP, never matched with LIKE (MySQL
  stores JSON as `{"a": 1}` with spaces).
- **Installable app (PWA)**, added 2026-10-29: `AppController` (launcher page
  `/{locale}/app` = `pages/app.blade.php`, and `/manifest.webmanifest`),
  icons in `public/images/app/`, install card `resources/js/app-install.js`.
  Opened from the home screen, `html.is-app` is set in the layout head and
  every public page shows a bottom tab bar (`partials/app-tabbar`);
  `--app-tabbar` lifts other bottom-fixed things above it (floating contact,
  the /pricing bar). The «ورود مدیر» button goes to `/admin/login` (panel
  login only for now). `public/sw.js` stays offline-page only.
- **Android APK** (TWA), built 2026-10-30 on pwabuilder.com: package id
  `ir.bamboweb.app`. APK, AAB, `signing.keystore` and its passwords are on
  the owner's Desktop in `BambooWeb-App/` (never commit the keystore).
  `public/.well-known/assetlinks.json` holds that key's SHA-256; without it
  the app shows a browser address bar. The APK only wraps the live site, so
  site changes need no new APK; rebuild (same keystore, higher version) only
  for icon/name/manifest changes. A later native app should reuse the same
  package id and keystore so it installs as an update.
- Article lists: 15 per page (`ArticleController::PER_PAGE`), custom
  pagination view `resources/views/partials/pagination.blade.php` (RTL,
  Persian digits) — use `->links('partials.pagination')` on public pages.
- Business plan / ideas: `bamboweb-roadmap-90d.md` (older 90-day plan; the
  owner no longer wants long roadmaps — see «Where we left off»).

## Local development (Windows, Git Bash)

- DB: XAMPP MariaDB. If `php artisan` says connection refused, start it in the
  background: `/c/xampp/mysql/bin/mysqld.exe --defaults-file=C:/xampp/mysql/bin/my.ini --standalone`.
- Dev server: `.claude/launch.json` → `laravel-8001` (`php artisan serve --port=8001`).
- After view/CSS changes that add Tailwind classes: `npm run build`.
- Git Bash rewrites `/fa/...` arguments into Windows paths: `export MSYS_NO_PATHCONV=1`.
- Prefer the Edit/Write tools for code. Never patch files with
  `php -r '… preg_replace …'` + `file_put_contents` — a failed regex returns
  null and **empties the file** (happened once). If you script a patch, check
  the result before writing.
- Testing: use only throwaway local accounts (e.g. `…@example.test`) and delete
  them (and their activity-log rows) afterwards. Local Bale/Rubika tokens are
  empty, so test form submissions send nothing; delete test records after.
- `php artisan tinker` with a file hangs; use `--execute="require base_path('…');"`.

## Where we left off (update this every session)

Last updated: 2026-10-27 (۵ آبان ۱۴۰۵).

**2026-10-29:** the PWA app was built (see the feature map). Next in line:
the scripts store and the next article (below). APK built 2026-10-30.

**2026-11-11 → 11-14:** the work manager / AI assistant was reviewed, fixed
and extended (see the feature map: morning report phases 1–3, follow-ups,
receivables, voice, GapGPT). Phase 4 (morning report to Bale, history page,
weekly report) is postponed by the owner. The owner keeps «تسویه‌ی کامل»
(bulk settle) on the project list.

**Two product projects on hold — the owner will pick them up later:**
1. **Scripts store** (`/fa/scripts`) — see «Decided, not built yet» below;
   still waiting on the three answers listed there.
2. **Matab Yar as a subscription site builder for doctors** (2026-11-14).
   Studied Portal.ir (25k+ stores, yearly plans ~4M–45M toman, Torob/SnappPay/
   Bale integrations) and Sazito/Webzi/Kamva/Vitrin: a *general* site builder
   is not viable for a one-person team (low price per customer, expensive
   acquisition, heavy support). A *vertical* one is: «سایت مطب در یک روز با
   اشتراک ماهانه» — booking built in, set up for the doctor by us, human
   local support. Agreed pilot, no new code first:
   - step 1 (2–3 days): the owner fixes the package (what's included: site,
     booking, hosting, domain, SMS reminders, support) and **monthly/yearly
     price + setup fee** (never invent these); then add a subscription
     section + «۷ روز رایگان» form to `/fa/matabyar` (lead to panel + Bale);
   - step 2 (3–4 weeks): ~5 personalised messages/day with a demo in the
     doctor's name/colours; track each doctor in panel → مشتریان + «پیگیری
     شد» (the morning report lists who to call); set each paying doctor up
     manually from the existing Matab Yar install;
   - decision at week 4: ≥5 subscribers → build automation (~2–3 weeks:
     sign-up, automatic site per doctor on a subdomain/own domain, ZarinPal
     subscription, renewals); 2–4 → change price/message, one more month;
     <2 after ~100 messages → drop the subscription model.
   - Open questions for the owner: price, package contents, whether each
     Matab Yar is a separate install on the host, ZarinPal merchant status.

**The owner's situation:** needs income **within ~25 days** (until the end of
the Persian month). Wants answers **short, practical, no long roadmaps or
essays** — tell them what to do next, in a few lines.

**What has / hasn't worked for getting projects:**
- Karlancer / Ponisha: ≈70–80 bids in total, **one** client accepted
  (2026-11-14). Writing each bid by hand takes too long; the owner asked how to
  automate it (see the reply of 2026-11-14: semi-automatic — fetch, filter,
  AI-drafted bid, the owner sends it himself; no auto-submitting).
- Divar ads in Mashhad and Takestan: only two enquiries, both went quiet even
  after a good explanation and follow-up. One last short message, then drop.
- Previous clients and friends/acquaintances: the owner is already
  negotiating and has asked people to refer clients for a commission.
- **Agreed approach now:** direct, personalised outreach to (1) busy doctors
  without a website (Mashhad via the marketer; Qazvin/Takestan by the owner)
  — send a Matab Yar demo set up with *that doctor's name and colours*; and
  (2) Instagram shops with real sales that take orders in DMs. About **5 good
  messages a day**, follow up on day 3 and day 7.
- A lead-tracking workbook was made for this, on the owner's Desktop:
  `لیست-مشتری-بامبو-وب.xlsx` (sheet 1: lead list with auto follow-up dates and
  a «کار امروز» column; sheet 2: message templates for doctors and shops plus
  two follow-ups). Built with PhpSpreadsheet in a temp folder (no Python or
  LibreOffice on this PC).

**Decided, not built yet — a scripts store on bamboweb.ir** (from the session
«دو ایده درآمدزایی»): sell the owner's own ready-made **Laravel scripts for the
Iranian market** (booking, Bale bot, Iranian gateway/SMS) — a niche the big
markets (Rastchin, Zhaket — WordPress-dominated) leave open. A general
freelance marketplace or a third generic theme market was judged not viable.
- Lives inside the main site at **`/fa/scripts`** (not a subdomain), built so
  it can be split into its own site later (once 10+ products sell monthly).
- Proposed v1 (≈2–3 days): products list, product page (description,
  screenshots, demo, features, licence e.g. one domain, FAQ), guest checkout
  with ZarinPal, after payment a private time-limited download link + Bale
  notification, upsells «نصب توسط ما» and «پشتیبانی یک‌ساله», admin
  «محصولات» and «فروش‌ها».
- Be honest with the owner: script sales start slowly; outreach above is
  what brings money this month.
- **Waiting on the owner's answers before building:**
  1. Which products first? Candidates: مطب یار (ready: zip package, install
     guide and screenshots exist in the DrShabani project / Desktop),
     نوبت‌یار, the 100-question party game, the multilingual CMS this site is
     built on. Only sell what the owner owns — client projects (Fanamoozan,
     Takestan portal, shops) only with permission.
  2. Is a ZarinPal merchant already active for bamboweb.ir?
  3. Real prices, or «تماس بگیرید» first like Matab Yar?

**Small open items (owner will do them himself when he has time):**
- Assign pricing modules to packages (column «پکیج آماده»); Matab Yar
  prices are still «تماس بگیرید».
- The Uniq Electronic project text claims two-way Basalam sync; the code is
  one-way. Text needs correcting.
- When the Matab Yar Rastchin listing is live, add its link to the Matab Yar
  FAQ («سورس کد را هم می‌فروشید؟»).
- Next article (planned for the weekend): «سایت پزشک چه امکاناتی باید داشته
  باشد؟» or «طراحی سایت پزشکی در مشهد», linking to /fa/matabyar. Cover image
  in the house style above.
- Strategy: sell Matab Yar first; productise an online shop only after 2–3
  Matab Yar sales, as a niche product (Instagram sellers + Basalam/Torob).

All seeders and migrations written so far have been run on the live site
(owner confirmed on 2026-10-26).
