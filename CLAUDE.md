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
- TODO: where visitor copy lives (field registry, ACF, wp-admin).
- TODO: dark-mode class, design tokens file, anything agents must not change.

## Reference docs
Official sources and the verify-before-coding rule: `doc-references` skill (playbook). Project-specific docs: TODO.

## Ask first
DNS, PHP version, production database writes, deleting content/users/plugins, spending money, secrets.
