# AI readiness

What the site exposes to AI agents and AI search, what it deliberately does not, and how each piece was checked.

## WordPress Abilities API (app/abilities.php)

Needs WordPress 6.9 or newer (checked against the code in WordPress 7.1.5). On older versions the file does nothing.

Five public, read-only abilities in the category `bgl-firm`. They return only what the site already publishes.

| Ability | Returns |
| --- | --- |
| `bgl/get-firm-info` | Name, URL, tagline, summary (the About page excerpt), contact page URL, service area, languages |
| `bgl/list-offices` | Each office: practice, address, phone, fax, hours, map link (read from the Contact page) |
| `bgl/list-practice-areas` | Practice pages with title, URL, summary |
| `bgl/list-attorneys` | Name, practice, office, phone, summary, bio URL |
| `bgl/search-articles` | Optional `query`, `category` (slug) and `limit` (1 to 20); title, URL, date, topic, summary |

Call one anonymously (GET only):

```
GET /wp-json/wp-abilities/v1/abilities/bgl/list-offices/run
GET /wp-json/wp-abilities/v1/abilities/bgl/search-articles/run?input[query]=IEP&input[limit]=3
```

How core behaves, as tested on this site:
- Running a named ability works without a login, because each ability's permission check returns true.
- Listing all abilities (`/wp-abilities/v1/abilities`) needs a logged-in user, so agents must already know the names.
- A POST is refused ("Read-only abilities require GET method").
- Input is validated by the schema: `limit=999` returns a 400.

### Deliberately not exposed
- The consultation form, submissions, visitor data and anything behind a login.
- Any ability that writes, sends or changes content.
- The MCP adapter is not installed. Adding it would publish these abilities to MCP clients; decide that separately.

## Structured data
`app/schema.php` prints LegalService (with each office), Person for attorneys, Article for posts and FAQPage from the page's Details blocks. With Rank Math active the theme prints none of its own and hands Rank Math the FAQ entity instead (untested against Rank Math until it is installed on staging).

## Not done, and why
- `llms.txt`: Google Search ignores it, so it has no ranking value there. Other tools may read it. Low priority.
- `robots.txt` changes for AI crawlers: needs the firm's decision on whether to allow or block each crawler.
