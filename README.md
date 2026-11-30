# Laravel Inertia Toolkit

A collection of reusable Laravel + Inertia.js + React tools, CRUD generators, Eloquent query traits, UI components, hooks, seeders, and AI agent skills.

## Requirements

- PHP `^8.3`
- Laravel `^11.0 | ^12.0 | ^13.0`

## Installation

```bash
composer require mena-ehab/laravel-inertia-toolkit
```

Run the interactive installer to publish assets, install optional ecosystem packages (`spatie/laravel-permission`, `spatie/laravel-medialibrary`, `spatie/laravel-sluggable`, `spatie/laravel-activitylog`, `maatwebsite/excel`, `carlos-meneses/laravel-mpdf`, `laravel-lang/common`), and generate starter `PermissionSeeder`, `AdminSeeder`, and `keywords.php` files:

```bash
php artisan inertia-toolkit:install
```

## Publish Tags

You can also publish specific asset groups individually:

| Tag | Description |
| --- | --- |
| `inertia-toolkit-config` | `config/inertia-toolkit.php` |
| `inertia-toolkit-theme` | Base Tailwind v4 theme colors, Cairo font & dark mode (`resources/css/app.css`) |
| `inertia-toolkit-layout` | `AppLayout`, `AppSidebarLayout`, and navigation config (`resources/js/layouts/`, `resources/js/config/navigation.ts`) |
| `inertia-toolkit-dashboard` | Starter KPI Dashboard page (`resources/js/pages/dashboard.tsx`) |
| `inertia-toolkit-ui` | React components, hooks, and base TypeScript types (`resources/js/`) |
| `inertia-toolkit-components` | React UI components only (`DataTable`, `CardTable`, `TableFilters`, `PageHeader`, `SearchableSelect`, `DeleteConfirmDialog`, `ExportDropdown`, `DatePicker`) |
| `inertia-toolkit-hooks` | React hooks (`useTranslation`, `usePermission`, `useFlashToast`, `useDateFormatter`, `useAppearance`) |
| `inertia-toolkit-types` | Base TypeScript types (`pagination.ts`, `ui.ts`) |
| `inertia-toolkit-seeders` | `PermissionSeeder` and `AdminSeeder` |
| `inertia-toolkit-lang` | Starter `ar` and `en` `keywords.php` translation files |
| `inertia-toolkit-skills` | AI agent skills (`.agents/skills/`) |

## Usage

### 1. CRUD Generator

Generate a full CRUD stack (migration, model, factory, form requests, resource controller, TypeScript types, React Inertia pages, translation keys, and permissions):

```bash
php artisan make:crud Project --all --columns="name:string,budget:decimal:nullable,branch_id:foreignId"
```

### 2. Eloquent Concerns & Validation Rules

```php
use Illuminate\Database\Eloquent\Model;
use MenaEhab\InertiaToolkit\Concerns\Filterable;
use MenaEhab\InertiaToolkit\Concerns\HasActivityLog;
use MenaEhab\InertiaToolkit\Concerns\Searchable;
use MenaEhab\InertiaToolkit\Concerns\Selectable;

class Project extends Model
{
    use Filterable, HasActivityLog, Searchable, Selectable;
}
```

Use `PerPageRule` in your search FormRequests:

```php
use MenaEhab\InertiaToolkit\Rules\PerPageRule;

'per_page' => ['nullable', 'integer', new PerPageRule],
```

### 3. Share Inertia Data (`HandleInertiaRequests`)

Use `SharesInertiaToolkitData` in `app/Http/Middleware/HandleInertiaRequests.php` to automatically share `auth.permissions`, `flash`, `locale`, and `translations` with React:

```php
use Illuminate\Http\Request;
use Inertia\Middleware;
use MenaEhab\InertiaToolkit\Concerns\SharesInertiaToolkitData;

class HandleInertiaRequests extends Middleware
{
    use SharesInertiaToolkitData;

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            ...$this->toolkitSharedData($request),
        ];
    }
}
```

## License

MIT
