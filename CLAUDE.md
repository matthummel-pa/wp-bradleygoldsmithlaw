# wp-bradleygoldsmithlaw — agent brief

<!-- Keep this file under ~2 KB. Shared standards load from the ai-dev-standards-playbook (~/.claude)
     (rules, skills, /pb:ship /pb:fix /pb:plan /pb:review /pb:new-project /pb:new-theme /pb:dev).
     Put only project facts here. Do not copy the rule files into this repo. -->

Sage 11.2.1 (Roots), Blade, Tailwind v4, Vite, Acorn, PHP 8.3. Repo root = theme folder `wp-bradleygoldsmithlaw`.
Production: https://bradleygoldsmithlaw.com. Owner: Matt Hummel.

## How work ships
branch → PR (`/pb:ship`) → checks green → auto-merge (squash) → `deploy.yml` builds and swaps the theme over SSH →
health check → auto-rollback if unhealthy. Roll back by hand: Actions → Deploy → Run workflow with an older SHA.

## Commands
- Build: `npm run build` · Dev: `npm run dev` · PHP style: `vendor/bin/pint`
- Local WP: `bash ~/code/ai-dev-standards-playbook/scripts/wp-local.sh up` (WordPress Studio). After Blade edits: `wp-local.sh clear`. HMR: `wp-local.sh dev`.

## Project facts and hard no's
- Client facts (NAP, attorneys, brand colors, URL map, decisions): `docs/project-brief.md`. Lines marked CONFIRM are unverified; never publish them as fact.
- Every page section is a real block: core blocks, or custom blocks built in this theme (`block.json`, Tailwind, rendered through Blade). No Custom HTML blocks and no hard-coded section markup or copy in templates. Blade holds layout and UI chrome only.
- Design tokens: `resources/css/tokens.css` (brand palette, Vollkorn headings, Atkinson Hyperlegible Next body). No dark mode.
- Gold (`#fdd247`) is a fill with navy text only. Mist (`#b6c9db`) is never text on white.
- WCAG 2.2 AA, RTL-ready (logical properties), every page translatable. Languages are built into the theme, no multilingual plugin.
- SEO plugin is Rank Math. No page builders. Keep the current logo unchanged.
- Never invent metrics, testimonials, awards or client names. The repo is public: no credentials or client correspondence.

## Reference docs
Official sources and the verify-before-coding rule: `doc-references` skill (playbook). Project-specific docs: `docs/project-brief.md`.

## Ask first
DNS, PHP version, production database writes, deleting content/users/plugins, spending money, secrets.
