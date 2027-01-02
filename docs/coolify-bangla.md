# A Bangla newsroom on Coolify

One container runs nginx, PHP-FPM, Horizon, Reverb and the scheduler; PostgreSQL and Redis run beside it. Plan for at least 2 vCPU and 4 GB of memory (the image build is the heaviest part).

## Deploy

1. In Coolify: **New resource → your repository → branch `bangla` → build pack Docker Compose**, file `/docker-compose.yml`.
2. Set the domain of the `app` service to `https://your-domain` (container port 80), and point the domain's DNS at the server.
3. Set the variables below. `REVERB_APP_KEY` and `SITE_DOMAIN` must also be available at **build** time.

   | Variable | Value |
   |---|---|
   | `SITE_DOMAIN` | `news.example.com` (no `https://`) |
   | `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` |
   | `DB_PASSWORD` | `openssl rand -hex 24` |
   | `REVERB_APP_KEY` | `openssl rand -hex 16` |
   | `REVERB_APP_SECRET` | `openssl rand -hex 32` |
   | `APP_NAME`, `MAIL_*` | the newsroom's name and mail server |
   | `GOOGLE_ANALYTICS_ID` | the GA4 Measurement ID (`G-…`), or empty for none |

   Keep `APP_KEY` safe and never change it: stored credentials are encrypted with it.
4. Deploy, then read the setup token in the app's log and open `https://your-domain/install`. Choose **bn** as the main language: it cannot be changed later.
5. Set up two-factor authentication at the first sign-in.

Later deploys run the migrations by themselves. Back up the `db` and `storage` volumes; `storage` holds the images and the marker that says the site is installed.

After the first deploy that adds JPEG share cards, generate the missing crops once (Horizon in the same container runs the jobs):

```bash
php artisan media:share-conversions
```

Safe to run again: images that already have the JPEG are skipped. Until a crop exists, a shared story still uses its WebP size, so nothing breaks.

## Drafts from n8n

Make a key in **Settings → API and webhooks** with *write* for articles and images, then:

```http
POST https://your-domain/api/v1/articles
Authorization: Bearer <key>
Content-Type: application/json

{"headline": "…", "standfirst": "…", "body_html": "<p>…</p>", "locale": "bn", "slug": "short-english-address", "category_id": 1, "tags": ["…"]}
```

The API makes drafts. A key with `articles:write` whose owner may publish can then call `POST /api/v1/articles/{id}/publish` (empty body) to put the draft live, the same way as **Publish now** in the editor.

## What the Bangla edition adds

- `NEWSFORGE_LOCALES` chooses the languages a site can publish in.
- Reader-facing text in `lang/bn`, including the front-page labels (`আরও খবর`, `সর্বাধিক পঠিত`, `:name-এর সব খবর`), the homepage share title and portal description, the reader account pages (`/account/sign-in`), and the footer pages (`/corrections`, `/events`, `/classifieds`, `/jobs`, `/tips`, `/questions`, `/send-photos`, `/cookies`) with the cookie banner. Anything missing there, and the admin, is shown in English.
- The homepage share card is `public/images/og-default.png` (1200×630 PNG). Stories share a JPEG of their lead photo (`og:image` / `twitter:image`); the page itself still uses AVIF and WebP. After deploy, run `php artisan media:share-conversions` once so existing photos get that JPEG.
- The site favicon and touch icons are the crimson `#B42318` rounded-square white `২৪` set in `public/` (`favicon.ico`, `favicon.svg`, `favicon-16x16.png`, `favicon-32x32.png`, `favicon-48x48.png`, `apple-touch-icon.png`, `android-chrome-192x192.png`, `android-chrome-512x512.png`). **Settings → Newsroom** has logos for the header, not a favicon upload.
- Noto Sans and Noto Serif Bengali, self-hosted.
- Readable addresses from Bangla headlines (`App\Support\Bangla`).
- PostgreSQL search that finds a word's longer forms and both spellings of য়, ড় and ঢ়. It matches word beginnings; it is not a full stemmer.
- Bangla digits and month names in dates, and Bangla digits for counts, prices, calendar days and the Most read ranks.
- Optional Google Analytics 4: set `GOOGLE_ANALYTICS_ID` to the Measurement ID (`G-…`). Empty means the public site loads no `gtag.js`. When it is set, the tag loads on every public page, and never on `/admin`, sign-in or the tip page.
