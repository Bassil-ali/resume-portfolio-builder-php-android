# Resume & Portfolio Builder with AI Agent (PHP / Android)

PHP app to build resumes and portfolios with AI agent help. It is being migrated
page by page to Laravel with NativePHP for Mobile for the Android build; the
plain-PHP pages keep working until each replacement lands.

One page is built and pushed every day.

## Pages
- Home page (`index.php`)
- Resume form with validation, session draft and live preview (`resume.php`)
- Portfolio templates with style picker and draft preview (`templates.php`)
- AI agent chat with quick prompts, session history and offline assistant fallback (`ai.php`)
- Export page with completeness checklist, print / save as PDF, and .txt / .html downloads (`export.php`)
- Public profile page with social links, availability badge, skills and featured projects (`profile.php`)
- Settings page with language (English/Arabic RTL), theme, default template, privacy toggles, export page size, AI status and clear-data control (`settings.php`)
- Projects page to add, edit, delete, search and feature portfolio projects with tech tags and live/code links (`projects.php`)
- Skills page to add, edit, delete, search and filter skills by category, level and years, import from the resume draft, and sync strongest-first back to the resume (`skills.php`)
- Experience page to add, edit, delete and search work roles with start/end months, current-role flag, duration totals, and sync current-first back to the resume (`experience.php`)
- Education page to add, edit, delete and search qualifications with degree level, field, institution, start/graduation years, currently-studying flag and grade, and sync current-first back to the resume (`education.php`)

## NativePHP for Mobile (Android)
The home and resume pages are migrated: `routes/web.php`,
`app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php`,
`app/Http/Controllers/ResumeController.php` (validation, session draft) and
`resources/views/resume.blade.php` (form with live preview), with `composer.json` requiring
`nativephp/mobile` and the app identity in `config/nativephp.php`.
In a full Laravel checkout: `composer install`, copy `.env.example` to `.env`,
then `php artisan native:install` and `php artisan native:run` for Android.
No Android build is committed to this repository.

## AI configuration
Set `AI_API_KEY`, `AI_API_URL` (OpenAI-compatible chat completions endpoint) and
`AI_MODEL` as server environment variables. Never commit API keys. Without them,
`ai.php` answers with its built-in assistant using your saved resume draft.
