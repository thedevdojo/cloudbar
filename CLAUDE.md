# Cloudbar — Laravel Cloud menu bar app (NativePHP)

macOS menu bar app: Laravel 13 + Livewire 4 + Tailwind v4 + NativePHP (nativephp/desktop). The panel is one full-page Livewire component (`App\Livewire\Menubar`) served at `/`, rendered inside a NativePHP MenuBar window.

## Commands

- `composer native:dev` — run the desktop app (Electron) + Vite
- `composer test` — pint + phpstan + pest (all must pass)
- `php artisan db:seed --class=DemoSeeder` — fake data for UI work at http://cloud.test
- `php artisan app:make-icons` — regenerate all icons (GD-drawn; no binary assets)

## Key conventions

- **Never call NativePHP facades directly** — go through `App\Support\NativeBridge`, which no-ops outside the Electron shell (browser dev, tests).
- Tray icon state lives in `App\Support\Tray` (priority: failed > deploying > success-flash > idle). Call `Tray::sync()` after anything that changes deployment state.
- All Laravel Cloud API access goes through `App\Services\Cloud\CloudClient` (JSON:API parsing via `JsonApiDocument`). Base URL is `config('services.cloud.url')` — never hardcode.
- Deployment status enums are exact API strings (`build.running`, `deployment.succeeded`, …). Terminal-failure set lives on `App\Models\Deployment::FAILED_STATUSES`.
- Cloud keeps env status `running` during zero-downtime redeploys — never rely on env status to detect deploys. `SyncService::discoverDeployments` (newest-first list per env, throttled ~55s, forced on panel open/refresh) is the detection mechanism; `watched` on a deployment is auto-managed in `upsertDeployment` (active ⇒ watched).
- Menu bar pill icons (colored bar + text, e.g. "Deploying") are generated at runtime by `App\Support\TrayIconFactory` into `storage/app/tray/`; the idle state is the template cloud.
- In tests, `Http::fake` stubs **stack** — call the `resetHttp()` helper (tests/Pest.php) before re-faking a URL pattern already stubbed.
- API tokens are org-scoped and stored encrypted on the `organizations` row.
