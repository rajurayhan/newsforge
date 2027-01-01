# Audience

Newsforge counts how often each story is read, on your own server. It keeps one number per story per day and nothing about readers: no cookie, no IP address, no browser. That is why these counts need no consent. Search engines, link previews, monitors and scripts are not counted, and neither are pages the browser only prefetches.

## Reports

**Audience** in the menu (*See page counts and reports*: editor-in-chief, desk editors, audience and ad managers):

- Pick **Today**, **7 days**, **30 days** or **90 days**, or a range of dates (at most a year), and an edition when you have several.
- **By day**: the total for the period and each day's views.
- **Most read stories**: the top 25, with their authors and section.
- **By section** and **by author**: stories and views. A story by two authors counts for each.

Each table downloads as **CSV** with its full contents (up to 100 stories).

## Most read on the site

The *Most read* block on the front page and section fronts uses the same counts. Every five minutes (*Settings → Scheduled tasks → Most read*) Newsforge works out the most read stories per edition for three periods: **today and yesterday**, the **last 7 days** and the **last 30 days**. Unpublished stories never appear.

## Google Analytics 4

The newsroom's own counts stay on this server. A site that also wants Google Analytics sets `GOOGLE_ANALYTICS_ID` in `.env` to the GA4 Measurement ID (`G-…`) and restarts PHP so the new value is read. Leave it empty and the public site loads no Google tag.

When the ID is set, the cookie banner offers **Google Analytics**. The `gtag.js` snippet is added to public pages only after the reader agrees. It is never added on `/admin`, the sign-in screens or the confidential tip page.
