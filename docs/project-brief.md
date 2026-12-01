# Project brief — Bradley Goldsmith Law (bradleygoldsmithlaw.com)

Client facts for this repo only. The short agent brief is `CLAUDE.md` in the repo root; this file holds the audit behind it. Audited from the live site on 2026-11-30. Anything marked **CONFIRM** has not been verified with the client; do not publish it as fact.

## Build rules

- Sage 11 (Roots): Blade, Acorn, Tailwind v4, Vite. Matt changed this on 2026-11-30; the original brief asked for a block theme with no Sage. Content is still built from core blocks, with no page builders and no third-party block suites.
- PHP 8.3+, WordPress Coding Standards, Sage's default text domain `sage`. Sanitize early, escape late, nonce + `current_user_can()` on state changes, `permission_callback` on REST routes.
- Minimal vanilla JS, deferred. Design tokens live in `resources/css/tokens.css` and flow into the generated `theme.json`.
- Targets: Lighthouse 98+ (performance, accessibility, SEO), mobile LCP under 2s, WCAG 2.2 AA.
- Voice: plain English, grade 6–8, active voice, 2–3 sentence paragraphs. No gavels, scales of justice, or stiff stock photos.
- Never invent metrics, testimonials, awards, or client names.

## Decisions (2026-11-30)

- Blocks: every page section is a real block, either a core block or a custom block built in this theme with Sage and Tailwind (`block.json`, Blade render). No Custom HTML blocks and no hard-coded section markup or copy in templates.
- SEO plugin: Rank Math replaces All in One SEO. Migrate titles, descriptions and redirects with Rank Math's importer before removing AIOSEO. One schema graph only: decide per type whether Rank Math or the theme emits it, never both.
- Local environment: repo at `~/code/wp-bradleygoldsmithlaw`, WordPress Studio site at `~/Studio/wp-bradleygoldsmithlaw`, created with the playbook's `new-theme.sh`.
- This repo stays public. Keep credentials, client emails, form submissions and anything not already on the public site out of it.
- Homepage direction: two-door hero with animated rings and a cut-out photo of kids (photo still to be supplied), Vollkorn headings, Atkinson Hyperlegible Next body, gold used only for the Free consultation button and small accents.
- Multi-page site, not a one-page scroller. Keep the blog page. Keep the current logo unchanged.
- Other languages are built in: translation-ready and RTL-ready theme (logical CSS properties, `dir` and `lang` set from locale), language switcher in the header. No multilingual plugin: languages are built into the theme and managed from theme settings (Matt's decision, 2026-11-30). Open design points: where translated content is stored, per-language URLs, hreflang, and how Rank Math handles each language. Which languages: **CONFIRM**.
- Attorney cards open a popup with a short summary and a "Read more" link to the full bio page. Build it with the native `<dialog>` element so focus is trapped and Escape closes it.
- Accessibility: visible hover and focus states on all links, skip link, one `main` landmark, pause control for any animation longer than 5 seconds, unique link text, `address` elements for offices. Page schema carries schema.org accessibility properties (`accessibilityFeature`, `accessMode`, `accessibilityHazard`, `accessibilitySummary`).
- Mockups: design canvas "Bradley Goldsmith Law — site mockups" (Home, Blog, practice area page, single post, attorney bio, Contact).

## Firm

- Legal name on site: Bradley Goldsmith Law, LLC (footer still says © 2023; several meta descriptions still say "Jennifer Bradley Law")
- Email: info@bradleygoldsmithlaw.com
- Facebook: https://www.facebook.com/BradleyGoldsmithLaw/
- Instagram: https://www.instagram.com/bradley_goldsmith_law/
- LinkedIn (Jennifer's personal profile, not a firm page): https://www.linkedin.com/in/jennifer-m-lukach-bradley-333bb391/
- Offer: free record review and free consultation, in person or by phone

## Offices (NAP)

| | Wyomissing — Special Education & School Law | Lansdale — Estate Planning |
|---|---|---|
| Address | RE/MAX Building, 1290 Broadcasting Road, Suite 4, Wyomissing, PA 19610 | 1690 Sumneytown Pike, Suite 250, Lansdale, PA — ZIP **CONFIRM** (not on site) |
| Phone | (610) 750-5565 | (267) 217-3810 |
| Fax | (610) 750-5575 | (610) 750-5575 per contact page — **CONFIRM** |
| Hours | Mon–Fri 8:30 AM–6:00 PM, Sat 9:00 AM–1:00 PM, Sun closed (site labels these "building hours" — **CONFIRM** they are office hours) | Not listed — **CONFIRM** |

Live-site errors to fix, not copy: contact page says "Sunnytown Pike" and "Landsdale"; footer lists (610) 750-5575 as a second phone when it is the fax.

## Attorneys

| Name | Pillar | Bio URL | Headshot |
|---|---|---|---|
| Jennifer Bradley | Special Education | /attorneys/jennifer-bradley/ | /wp-content/uploads/2024/10/jennifer-bradley.png |
| Heidi Goldsmith | Special Education | /attorneys/heidi-goldsmith/ | /wp-content/uploads/2024/10/heidi-goldsmith.png |
| Alissa Gorman | Estate Planning | /attorneys/alissa-gorman/ | /wp-content/uploads/2024/10/alissa-gorman.png |

- Jennifer Bradley: J.D. cum laude, Villanova 1999; B.A. Susquehanna. Former partner at McAndrews Law Offices (ran Wyomissing office ~12 years); former Berks County Assistant DA (7 years); adjunct at Albright College. Berks County and Pennsylvania Bar Associations. Bar admissions not actually listed on her page (the section repeats education) — **CONFIRM**.
- Heidi Goldsmith: J.D. Villanova 1999; B.A. University of Minnesota 1996. Admitted in Pennsylvania. 19 years at McAndrews, shareholder. Parent Attorney Representative, ODR Stakeholders Council.
- Alissa Gorman: B.A. Notre Dame 2002; J.D. Loyola Chicago 2010; LL.M. Taxation, Villanova 2016. Admitted in NJ and PA. Super Lawyers Rising Stars 2018–2020. Wills, powers of attorney, special needs trusts, guardianship. Her bio page currently shows the Wyomissing address.
- "Top Lawyer 2024" badge (/wp-content/uploads/2024/10/top-lawer-2024-award.png) names no awarding body. **CONFIRM** the source before reusing it or putting it in schema.

## Testimonial

- Sue W., parent, special education matter with Jennifer Bradley. Only testimonial on the site. Reuse the client-approved wording from the live page; do not paraphrase into new quotes.

## Brand tokens (from the live Elementor kit)

| Token | Hex | Use | Contrast |
|---|---|---|---|
| Brand blue | #1569AE | Links, primary buttons | 5.73:1 on white |
| Deep blue | #154D80 | Headings, dark bands | 8.73:1 on white |
| Mist | #B6C9DB | Borders, tints (never text) | — |
| Gold | #FDD247 | Accent / CTA fill on dark only | 6.02:1 on #154D80; 1.45:1 on white (fails) |
| Text | #545454 | Body copy | 7.57:1 on white |
| Grey | #8C8C8C | Decorative only | 3.36:1 on white (fails for text) |

- Type on the live site is inconsistent: the kit declares Vollkorn (headings), Source Serif Pro, Open Sans, but pages actually render Helvetica, Montserrat, Source Sans Pro, Josefin Sans.
- Logo: /wp-content/uploads/2019/01/cropped-bradley-goldsmith-law-logo-1.png (columned-building mark, serif small-caps wordmark, no alt text). Need a vector or high-res original from the client.
- Tagline in header: "A Child Miseducated is a Child Lost" — John F. Kennedy.

## Current stack (being replaced)

Page Builder Framework theme + WPBF Premium, Elementor + Elementor Pro, WPForms, All in One SEO, MonsterInsights, WP Mail SMTP Pro, Modern Events Calendar Lite, Boosted Elements. Admin bar shows "Purge SG Cache" (SiteGround Optimizer).

## URL map

Keep (no change):
- / · /about/ · /contact/ · /privacy-policy/
- /practice-areas/ (children are renamed below)
- /news/ (the blog index; page title is now "News")
- /attorneys/jennifer-bradley/ · /attorneys/heidi-goldsmith/ · /attorneys/alissa-gorman/
- /news/resources/ (category archive) and /news/resources/{category}/
- 23 posts at /resources/{category}/{post-slug}/ (permalink structure `/resources/%category%/%postname%/`, category base `news`)

Renamed (Matt's decision, 2026-11-30: keyword-forward slugs; 301 map in `app/redirects.php`):
- /practice-areas/special-education/ → /practice-areas/special-education-attorney/
- /practice-areas/discipline/ → /practice-areas/school-discipline-attorney/
- /practice-areas/bullying/ → /practice-areas/school-bullying-attorney/
- /practice-areas/truancy/ → /practice-areas/truancy-attorney/
- /practice-areas/juvenile-justice/ → /practice-areas/juvenile-justice-attorney/
- /practice-areas/advocacy/ → /practice-areas/iep-504-meeting-advocacy/
- The live site must get these 301s on cutover, and the sitemap and Search Console need the new URLs.

New:
- /resources/ (Resources hub; the post permalinks already sit under /resources/{category}/)
- /practice-areas/estate-planning-attorney/ (no estate planning page existed on the live site; this one is built from the bio and brief facts only)
- /attorneys/ index, if it does not already resolve — **CONFIRM**

301:
- /about/covid-19/ → /about/
- /calendar/ → /news/resources/ (**CONFIRM** no live events in Modern Events Calendar first)
- Any `//path/` double-slash internal links get fixed at the source

Check before launch: /news/ (page, 2018), /news/category/articles/ (footer link), post_tag archives, whether `attorneys` is a CPT or pages (it is absent from the page sitemap).
