# Admin guide

Sign in at `/admin/login`. The sidebar only shows screens your role may open.
Every list screen supports search, and most support filtering and pagination.

## Workspace

**Dashboard** — latest activity, content counts, drafts, unread messages,
recent CV downloads and quick links. Everything on it is permission-filtered.

**Analytics** — privacy-friendly traffic. Views, unique visitors, 7/30/90/365
day ranges, daily chart, top pages, popular posts, CV downloads, devices,
browsers and referrers. IP addresses are hashed; no cookies are used.

## Website content

**Pages** — create/edit/publish/duplicate/delete. A page owns an ordered list
of **sections** (hero, about, stats, projects, skills, blog, contact…). Set
the home page, template, hero copy and SEO per page. Publishing snapshots the
previous version first.

**Sections** — the page builder. Pick a type from the registry (30 types),
then edit its copy, background style (`light`, `muted`, `navy`, `grid`),
buttons and settings. Each section renders through
`resources/views/sections/{type}.php`. Repeatable content (testimonials,
stats, FAQs…) is managed as **items** per section.

**Profile & bio** — four tabs: profile (name, title, positioning, summary,
photo, availability, languages, résumé), social links, statistics, and
account details.

**Experience / Skills / Education** — structured résumé data reused by the
CV builder. Experience stores highlights as JSON (one per line in the form);
skills are grouped by category and feed the public skills grid.

**Projects** — case studies with a three-column form (identity, narrative,
stack) plus publish/social cards. Key features are one-per-line and stored as
JSON. Gallery media uploads through the media service. Categories are
unlimited and sortable.

**CV builder** — versions (e.g. “Fullstack”, “Data engineer”). Each version
has sections (summary, experience, projects, skills, education,
certifications, achievements, languages, custom). For record-backed sections,
choose exactly which experiences/projects/skills appear. One version is the
default for `/cv/download`; public versions render at `/cv/{slug}` and
download as Dompdf PDFs. Downloads and views are counted.

**Blog & insights** — posts with category, tags, cover image, excerpt, HTML
body, reading time (auto-estimated), scheduled publishing, featured flag,
comments toggle and SEO. Categories are edited inline; comments arrive as
pending and must be approved before they appear.

**Media** — drag-free upload (multi-file), folder organisation, search, alt
text and captions, in-place replace, delete. Click the copy button to get the
stored path for any content field.

**Testimonials** — client quotes (only publish real ones), services with a
deliverable list, and FAQs, all managed in one screen with tabs.

## Communication

**Messages** — contact-form inbox with status filters (new/read/replied/
archived/spam), starring, sender history, reply-by-email, CSV export.

**Newsletter** — subscribers, manual add, unsubscribe/resubscribe, delete,
CSV export.

## Appearance & SEO

**Navigation** — five seeded menus (header, mobile, footer explore, footer
services, footer legal). Edit labels/URLs inline, nest under a parent, mark
links highlighted, move with arrows, add or delete links, create new menus.

**Theme** — every colour token, font stack, radius, header height, logo and
favicon. Values become CSS variables on the public site; no CSS edits needed.

**SEO settings** — default title/description, social image, robots directive,
verification tokens, analytics ID, structured data toggle. Surfaces pages and
posts missing meta descriptions, and links to the generated `sitemap.xml` and
`robots.txt`.

**Settings** — website identity and contact details, behaviour switches
(analytics, comments, maintenance, default CV), email delivery (driver, from
address, SMTP), and a **System health** tab (PHP, PDO, GD, Dompdf, writable
paths, install lock, HTTPS).

## System

**Admin users** — invite by creating an account with a temporary password;
assign one of five roles; deactivate; delete (the last super admin is
protected).

**Roles & permissions** — a matrix of 46 permissions grouped by module.
Super admin always holds everything.

**Activity log** — read-only audit trail of every auth event, create, update,
delete, download and restore, with user, IP and subject. CSV export available.

**Backups** — create a full SQL dump, download, delete, prune to the last 15,
or restore (type `RESTORE`; a safety backup is taken automatically).

**Revisions** — every edit can snapshot the previous row. Browse by content
type, inspect the stored JSON, restore with one click (which itself snapshots
first, so restores are reversible).
