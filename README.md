# Bradley Goldsmith Law

Sage 11.2.1 theme (Blade, Tailwind v4, Vite, Acorn, PHP 8.3). Repo root is the theme folder `wp-bradleygoldsmithlaw`.
Site: https://bradleygoldsmithlaw.com

## Local development

Needs PHP 8.3, Composer, Node 22, and the WordPress Studio CLI (`npm install -g wp-studio`).

```bash
bash ~/code/ai-dev-standards-playbook/scripts/wp-local.sh up     # Studio site + theme linked and active
bash ~/code/ai-dev-standards-playbook/scripts/wp-local.sh dev    # Vite hot reload
```

Build for production: `npm run build`. PHP style: `vendor/bin/pint`.
Project notes for AI agents are in `CLAUDE.md`.
