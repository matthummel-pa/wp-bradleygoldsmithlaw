# Lead funnel and tracking

How a visitor becomes a consultation request on this site, what the site measures at each step, and what to set up in Google Tag Manager and Google Analytics 4 (GA4). Written from the code in this repo. No real traffic data exists yet, so nothing here reports results.

## The funnel

| Step | What the visitor is doing | Where it happens | What is measured |
| --- | --- | --- | --- |
| 1. Interest | Arrives from search or a link | Practice pages, articles, home | `page_view` with `page_type` |
| 2. Consideration | Reads, checks credibility | Key points, how it works, FAQ, attorney bios, testimonial, Google reviews, News and Resources | `review_open`, `map_load`, `social_click`, `directions_click` |
| 3. Intent | Decides to act | Header and page-header buttons, sidebar panel, end-of-article box, phone call bar, closing panel | `cta_click`, `phone_click`, `form_start` |
| 4. Lead | Sends the free consultation request | Contact page form | `generate_lead` (and `form_error` when it fails) |

Every page carries a free-consultation button in the header. Inner pages add one in the page header, the sidebar and the end of the page. Articles end with a call to action (`partials/article-cta`). On phones a fixed call bar offers both office numbers and the consultation button.

## Events the site sends

All names are `snake_case`. No names, phone numbers, emails or message text are sent. Editors and administrators are never measured.

| Event | When | Extra values |
| --- | --- | --- |
| `page_context` (data layer values) | Every page load | `page_type`, `content_name`, `language` |
| `cta_click` | A button or link to the consultation form | `link_location`, `cta_text`, `destination` |
| `phone_click` | A `tel:` link | `link_location`, `link_text` |
| `directions_click` | A Google Maps directions link | `link_location` |
| `social_click` | Facebook or Instagram link | `social_network`, `link_location` |
| `review_open` | "Read the full review" popup opened | `link_location` |
| `map_load` | A Contact page map is loaded on request | `office` |
| `form_start` | First focus inside the consultation form | `form_name` |
| `form_error` | The form was rejected | `form_name` |
| `generate_lead` | The request was sent and accepted | `form_name`, `legal_area` (the fixed answer chosen, for example "Estate planning") |

`link_location` is one of: `top_bar`, `header`, `page_header`, `hero`, `sidebar`, `closing_panel`, `call_bar`, `footer`, `form`, `content`.
`page_type` is one of: `home`, `practice`, `practice_index`, `article`, `news`, `attorney`, `attorney_index`, `about`, `resources`, `contact`, `search`, `not_found`, `page`.

## Turning it on

1. Theme Settings > Reviews and tracking: paste a Tag Manager container (`GTM-…`, recommended) or a GA4 measurement ID (`G-…`). Nothing is printed until one is saved.
2. If you use a cookie banner, tick "Wait for visitor consent". The site then starts Google consent mode as denied for analytics, and the banner must grant it. Advertising storage is always denied because the site runs no ads.

### In Tag Manager
- One GA4 Configuration (or Google tag) for the measurement ID.
- One GA4 Event tag per event above, triggered by a Custom Event trigger with the same name. Pass the extra values as event parameters from Data Layer Variables.
- Do not add another page view tag: the Google tag sends `page_view`.

### In GA4
- Admin > Events: mark `generate_lead` as a key event. It is the conversion. Also mark `phone_click` as a key event if you want phone intent counted as a lead.
- Admin > Custom definitions: add event-scoped dimensions `page_type`, `link_location`, `cta_text`, `legal_area`, `social_network`, `office`.
- Explore > Funnel exploration, four steps:
  1. `page_view` where `page_type` is `practice` or `article` or `home`
  2. `cta_click` or `phone_click` or `directions_click` (open the funnel so steps can be skipped)
  3. `form_start`
  4. `generate_lead`
- Useful reports: leads by `page_type`, `cta_click` by `link_location` (which button works), `generate_lead` by `legal_area`.

### Testing before launch
- Tag Manager preview mode, and GA4 DebugView, on a staging copy while logged out (editors are not measured).
- Click each button, press Show map, open a review popup, submit the form once with test text, and confirm each event and its values.
- Not yet tested here: a real form submission end to end (needs mail on the test site) and any real Tag Manager container.

## What the funnel review found

Done in this work:
- Articles had no call to action of their own on small screens. They now end with one.
- Every button is the same bold gold style, with an arrow, so the next step is easy to spot.
- Phone numbers and directions are one tap from every page.
- Reviews can be shown from Google (rating and quotes) and a long review opens in a popup.
- A funnel event for every step exists, so drop-off can be seen.

Recommended next, not built:
- **Phone calls are not measured, only taps.** Use call tracking or Google forwarding numbers if the firm wants to know how many calls become clients. The firm decides whether to use a tracking number, because it changes the number shown.
- **A reason to leave an email before asking for a consultation.** A short checklist such as "what to bring to an IEP meeting" would catch visitors who are not ready. It needs the firm's own content.
- **Email delivery.** The old site used an SMTP mail plugin. Confirm the new form's notification email reaches the firm on the live server before launch, and send a test from each legal area.
- **A thank-you step.** The form shows a message on the page. A separate thank-you page would let ad platforms or reports count it more simply, and could say what happens next and when.
- **Reply time.** Say how quickly the firm replies, but only once the firm confirms what it can promise.
- **Proof near the buttons.** Real Google reviews beside the consultation form on the Contact page, once the account is connected.
