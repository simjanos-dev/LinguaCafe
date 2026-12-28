**IMPORTANT: Keep every reply very short. Include only the minimum necessary information.**

# LinguaCafe

Self-hosted language learning platform: read texts, look up unknown words, review vocabulary.

## Stack

- **Backend:** Laravel (`backend/laravel/`) — MySQL database, Redis (mainly for websockets, also Horizon queues).
- **NLP service:** Python (`backend/python/`) — tokenization, ebook/subtitle/YouTube processing, language package installs. Called by Laravel over HTTP.
- **Legacy frontend:** Vue 2 (`frontend/vue2/`) — **do not modify**.
- **New frontend:** Vue 3 + TypeScript + Nuxt UI (`frontend/vue3/`) — rewrite in progress. All new frontend work goes here.

## Workflow

- **Never commit anything.** The developer handles all git commits.
- No tests are written for now. Don't add tests unless asked. The existing tests were written by hand by the developer.
- Follow the root `.prettierrc` and `.eslintrc.js` formatting.
- Avoid comments, except for unusual solutions. There, only write why it was needed, short and concise, in English. Section separator comments in the script part of `.vue` files (e.g. `// table`) are fine, keep using them for readability. No comments in the template part.
- No i18n: UI text is hardcoded in English.
- Every frontend change must fit and work on mobile screens too, down to a reasonable screen size.
- Vue 3 rewrite work happens on the `vue3` branch.
- The Vue 3 dev watcher is already running (started by the developer). Do not start, restart, or build it yourself.
- Dev environment runs in Docker (`docker-compose-dev.yml`). Containers: `linguacafe-webserver-dev`, `linguacafe-database-dev`, `linguacafe-redis-dev`, `linguacafe-python-service-dev`.
- Run artisan / tests inside the container: `docker exec -t linguacafe-webserver-dev php artisan ...` (see `backend/laravel/tests/run_tests.sh`).

## Vue 3 frontend conventions

- Path aliases: `@src`, `@services`, `@store`, `@lctypes` (types).
- API calls live in class-based services under `src/services/<domain>/`, using axios and returning `ApiCallResult<T>`; validation errors go through `ApiCallService.getErrorMessages()`.
- Types live in `src/types/<domain>/`.
- Pages: `src/components/pages/<area>/`, popups: `src/components/popups/<domain>/`, shared components: `src/components/custom/`.
- Before writing custom UI logic, check the Nuxt UI docs for a built-in option and use it the way the docs show.
- Nuxt UI components and composables (e.g. `useToast`) are auto-imported. Theme overrides in `src/theme/`.
- Tooltips always open on top: `<UTooltip :content="{ side: 'top' }">`.
- Laravel serves the SPA via a catch-all route in `routes/web.php`; API routes are under `/api/...`.
- The Vue 3 frontend reuses the existing Laravel endpoints that the Vue 2 frontend uses. Don't create parallel endpoints for it.
