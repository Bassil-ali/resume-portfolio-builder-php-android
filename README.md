# Resume & Portfolio Builder with AI Agent (PHP / Android)

PHP app to build resumes and portfolios with AI agent help, Android-ready (mobile web / wrapper).

One page is built and pushed every day.

## Pages
- Day 1: Home page (`index.php`)
- Day 2: Resume form with validation, session draft and live preview (`resume.php`)
- Day 3: Portfolio templates with style picker and draft preview (`templates.php`)
- Day 4: AI agent chat with quick prompts, session history and offline assistant fallback (`ai.php`)
- Day 5: Export page with completeness checklist, print / save as PDF, and .txt / .html downloads (`export.php`)
- Day 6: Public profile page with social links, availability badge, skills and featured projects (`profile.php`)
- Day 7: Settings page with language (English/Arabic RTL), theme, default template, privacy toggles, export page size, AI status and clear-data control (`settings.php`)
- Day 8: Projects page to add, edit, delete, search and feature portfolio projects with tech tags and live/code links (`projects.php`)
- Day 9: Skills page to add, edit, delete, search and filter skills by category, level and years, import from the resume draft, and sync strongest-first back to the resume (`skills.php`)
- Day 10: Experience page to add, edit, delete and search work roles with start/end months, current-role flag, duration totals, and sync current-first back to the resume (`experience.php`)
- Day 11: Education page to add, edit, delete and search qualifications with degree level, field, institution, start/graduation years, currently-studying flag and grade, and sync current-first back to the resume (`education.php`)

## AI configuration
Set `AI_API_KEY`, `AI_API_URL` (OpenAI-compatible chat completions endpoint) and
`AI_MODEL` as server environment variables. Never commit API keys. Without them,
`ai.php` answers with its built-in assistant using your saved resume draft.
