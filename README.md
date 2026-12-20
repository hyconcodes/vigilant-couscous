# Praxcamp

**Start from zero. Learn by building.** Small steps, real projects, a portfolio you can share.

Praxcamp is a Laravel + Livewire learning platform where beginners work through Builds, Courses, Playlists and Paths, then publish Showcases to a Portfolio.

- Product source of truth: `docs/PRODUCT.md`
- UI and design system: `.ai/skills/praxcamp-ui/`
- Laravel conventions: `AGENTS.md`

## Local development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
```

Use the Herd site configured for this project and keep `APP_URL` in `.env` in sync. Fonts are self-hosted; no Google Fonts or font CDN is used.
