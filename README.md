# TrendScope AI — Final hPanel Edition v2.0

A PHP/MySQL cross-platform keyword intelligence portal for **public or otherwise authorized data**. It is designed to upload directly to a standard hPanel `public_html` directory without Node.js or Python on the server.

## Included live connectors
- **YouTube Data API v3** — keyword video search + views/likes/comments.
- **X API v2** — recent public post search + public metrics, subject to X access/credits.
- **Instagram / Meta Graph API** — approved hashtag/public-content search using an Instagram Professional Account ID and approved Meta token.
- **Facebook Pages API** — searches posts from configured Pages available to the token; supports managed Pages and public Pages when your app has the required Meta approval.
- **Reddit Data API OAuth** — keyword search for registered/approved Data API apps.
- **GDELT News/Web** — built-in public news index.
- **RSS/Atom** — monitor any configured public feeds.
- **CSV Import** — for licensed/exported datasets or platforms where API access is unavailable.

## Fast installation on Hostinger hPanel
1. Create a **MySQL/MariaDB database** in hPanel.
2. Open **File Manager → public_html**.
3. Upload this ZIP and extract it directly into `public_html`.
4. Open your domain; the installer appears automatically.
5. Enter the database credentials and create the admin account.
6. Log in → **API Connectors & Settings**.
7. Paste only the credentials you have been granted and use **Test connection**.
8. Use **Demo dataset** in New Search if you want to test all dashboards before API approval.

## Meta / Instagram
Default Graph API version in this build is **v26.0**. The version is editable in Settings.

Instagram keyword collection is implemented through the approved hashtag/public-content flow:
1. Keyword is normalized to a hashtag (example `E-Waste` → `ewaste`).
2. `ig_hashtag_search` resolves the hashtag ID using your Instagram Professional Account ID.
3. `recent_media` and `top_media` are requested.
4. Available caption, date, likes, comments and permalink are normalized into TrendScope.
5. Sentiment, hashtags, location inference and engagement analytics run locally.

Meta controls approval and field availability. If your token lacks the required feature, the portal displays the API error rather than fabricating results.

## Facebook
Facebook does **not** provide unrestricted global keyword search of every user's posts. TrendScope therefore monitors a user-configured list of Page IDs/usernames and filters those Page posts for the selected keyword. Your token/app must be allowed to read those Pages. For Pages you do not manage, Meta may require **Page Public Content Access** through App Review.

## Reddit
TrendScope uses OAuth client credentials and `oauth.reddit.com`; unauthenticated scraping is not used. Use the connector only if Reddit has registered/approved your Data API app and your use complies with Reddit's current Developer/Data API terms.

## Secret storage
API keys/tokens entered after installation are encrypted with AES-256-GCM using an installation-specific `app_key` saved in `config.php`. Secret fields are never pre-filled back into HTML. Keep `config.php` private and backed up; changing its `app_key` will make previously stored secrets unreadable.

## Analytics included
- Mentions and unique accounts
- Likes/reactions, comments, shares, reposts/retweets, quotes, views/impressions
- Engagement snapshots and weighted engagement
- Top posts and accounts
- Positive/neutral/negative sentiment + confidence
- Hindi/English/Hinglish starter sentiment logic
- Location provenance and text inference
- Geographic map
- Timeline, peak date and spike alerts
- Hashtags and related terms
- Keyword comparison
- AI-style dataset insights/Q&A
- CSV export and printable report
- Scheduled monitoring via `cron_collect.php`

## Weighted engagement
`likes + 2*comments + 3*(shares + reposts) + 3*quotes`

## Requirements
- PHP 8.1+
- PDO MySQL (recommended) or PDO SQLite
- cURL
- mbstring
- OpenSSL
- SimpleXML for RSS
- HTTPS recommended

## Important data semantics
- **Observed**: supplied by a platform/API/source.
- **Calculated**: derived totals, rates, scores, rankings and trends.
- **AI-inferred**: sentiment, inferred place and related semantic interpretation.
- Missing source metrics are stored/displayed as unavailable/zero where the source does not provide them; TrendScope does not invent platform metrics.

## v2.0.1 database collision fix

All TrendScope database tables now use the `trendscope_` prefix. This prevents an
existing table such as `users` from another CMS/application from being mistaken
for the TrendScope schema during installation. The installer is also safe to rerun
against partially created TrendScope tables: the administrator record and default
settings are updated/upserted instead of blindly duplicated.
# trendscope-ai-final-hpanel
