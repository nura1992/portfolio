# Content guide

## Writing for this site

The design assumes a revenue-and-delivery story, not a list of technologies:

- Lead with the **outcome** (“collects revenue across 40 terminals”), then the
  stack.
- Keep case studies specific: the problem, the constraints, what you built,
  what changed.
- Testimonials: only real quotes, with the client's permission.
- Numbers earn trust — put them in statistics and experience highlights.

## Pages & sections

A page is a container; content comes from sections in order.

1. **Pages → New page** — title, slug, template (`default`, `full`,
   `landing`), status.
2. Open **Sections** for that page and add types: `hero`, `stats`,
   `about-split`, `services`, `projects`, `skills`, `experience-timeline`,
   `testimonials`, `blog-latest`, `cta`, `contact`… (30 in total).
3. For each section set background style and copy. Some types read live data
   (`projects`, `skills`, `testimonials`, `blog-latest`) — manage that data in
   its own module, not in the section.
4. Sections with **items** (stats, FAQs, feature grids) use the *Items*
   screen — drag-free ordering with arrows.

`background_style` options: `light` (white), `muted` (soft blue-grey),
`navy` (dark, for emphasis) and `grid` (blueprint texture).

## Projects

- **Title & slug** — slug must be unique; it is generated from the title when
  blank.
- **Tagline / short description** — shown on cards; keep it under ~180 chars.
- **Case study** — problem, solution, full description (basic HTML allowed).
- **Features** — one per line; rendered as a bullet list.
- **Stack** — comma-separated; also feeds CV project sections and skills
  cross-links.
- **Status** — `live`, `in_progress`, `completed`, `concept`, `archived`;
  archived projects stay accessible by URL but drop off listings.
- **Gallery** — screenshots, documents, logos. Alt text is required for
  accessibility.

## Blog

- Content field accepts HTML: headings, paragraphs, lists, quotes, code,
  links, images.
- Reading time auto-estimates at 220 wpm when left at 0.
- `scheduled` posts appear when `published_at` passes.
- Comments default to **pending**; approve them in **Blog → Comments**.

## CV versions

- Keep one version per target role. Duplicate is not needed — create a new
  version and select a different subset of experiences and projects.
- **Summary** can differ per version; leave it blank to inherit the master
  profile summary.
- `is_default` controls `/cv/download`; `is_public` controls `/cv/{slug}`.
- Templates and accent colours come from `cv_templates`; each version can
  override the accent.

## Media

- Prefer WebP/PNG under 500 KB for photos; SVG for logos and diagrams.
- Always fill alt text — it is used by screen readers and the SEO pipeline.
- Replacing a file keeps the same record and path, so nothing needs relinking.
- Folder names are free text (`projects`, `blog`, `team`, `cv`…).

## SEO checklist before publishing

1. Unique title (under 60 chars) and meta description (140–160 chars).
2. Cover/social image set (1200×630 ideal).
3. Internal links to at least one related page or post.
4. Descriptive alt text on every image.
5. Check the **SEO** screen for the “missing meta descriptions” list.
