---
name: project-crud-architecture
description: "Enforces the project's standardized CRUD architecture, code style, and conventions across Laravel models, controllers, requests, permissions, seeders, and React Inertia frontend components."
license: MIT
metadata:
  author: mena-ehab
---

# Project CRUD Architecture & Coding Standards

This skill defines the mandatory coding style, patterns, and architecture for all CRUD operations, models, requests, controllers, and frontend pages using `mena-ehab/laravel-inertia-toolkit`.

> **Generator First**: Run `php artisan make:crud <ModelName> --all --columns="..."` to scaffold models, migrations, requests, controllers, TypeScript types, React Inertia pages, translation keys, and permissions automatically before customizing.

---

## 1. Eloquent Models Standards

- **PHP 8.3 Attribute for Fillable**:
  Always use the `#[Fillable([...])]` attribute instead of the legacy `protected $fillable` property.
  ```php
  namespace App\Models;

  use Illuminate\Database\Eloquent\Attributes\Fillable;
  use Illuminate\Database\Eloquent\Model;
  use Illuminate\Database\Eloquent\Relations\BelongsTo;
  use MenaEhab\InertiaToolkit\Concerns\Filterable;
  use MenaEhab\InertiaToolkit\Concerns\HasActivityLog;
  use MenaEhab\InertiaToolkit\Concerns\Searchable;
  use MenaEhab\InertiaToolkit\Concerns\Selectable;

  #[Fillable(['name', 'sector_id'])]
  class Group extends Model
  {
      use Filterable, HasActivityLog, Searchable, Selectable;

      public function sector(): BelongsTo
      {
          return $this->belongsTo(Sector::class);
      }
  }
  ```
- **Toolkit Traits**: Use `Filterable`, `Searchable`, `Selectable`, and `HasActivityLog` from `MenaEhab\InertiaToolkit\Concerns`.

---

## 2. Form Requests & Validation

- Always organize Form Requests inside `app/Http/Requests/<PluralModelName>/`:
  - `Store<Model>Request.php`
  - `Update<Model>Request.php`
  - `Search<Model>Request.php`

- **Example `Search<Model>Request`**:
  ```php
  namespace App\Http\Requests\Groups;

  use Illuminate\Foundation\Http\FormRequest;
  use MenaEhab\InertiaToolkit\Rules\PerPageRule;

  class SearchGroupRequest extends FormRequest
  {
      public function authorize(): bool
      {
          return true;
      }

      public function rules(): array
      {
          return [
              'search' => ['nullable', 'string', 'max:255'],
              'sector_id' => ['nullable', 'exists:sectors,id'],
              'per_page' => ['nullable', 'integer', new PerPageRule],
          ];
      }
  }
  ```

---

## 3. Resource Controllers

- Implement `HasMiddleware` to protect actions with Spatie permissions:
  ```php
  namespace App\Http\Controllers;

  use App\Http\Requests\Groups\SearchGroupRequest;
  use App\Http\Requests\Groups\StoreGroupRequest;
  use App\Http\Requests\Groups\UpdateGroupRequest;
  use App\Models\Group;
  use App\Models\Sector;
  use Illuminate\Http\RedirectResponse;
  use Illuminate\Routing\Controllers\HasMiddleware;
  use Illuminate\Routing\Controllers\Middleware;
  use Inertia\Response;

  class GroupController extends Controller implements HasMiddleware
  {
      public static function middleware(): array
      {
          return [
              new Middleware('permission:view_groups', only: ['index', 'show']),
              new Middleware('permission:add_groups', only: ['create', 'store']),
              new Middleware('permission:update_groups', only: ['edit', 'update']),
              new Middleware('permission:delete_groups', only: ['destroy']),
          ];
      }

      public function index(SearchGroupRequest $request): Response
      {
          $validated = $request->validated();

          $groups = Group::with('sector')
              ->filter(['sector_id' => $validated['sector_id'] ?? null])
              ->search($validated['search'] ?? '', 'name')
              ->paginate($validated['per_page'] ?? 10);

          $sectors = Sector::all();
          $filters = $validated;

          return inertia('groups/index', compact('groups', 'sectors', 'filters'));
      }

      public function create(): Response
      {
          $sectors = Sector::all();

          return inertia('groups/create', compact('sectors'));
      }

      public function store(StoreGroupRequest $request): RedirectResponse
      {
          $validated = $request->validated();

          Group::create($validated);

          return to_route('groups.index')->with('success', __('keywords.created_successfully'));
      }

      public function edit(Group $group): Response
      {
          $sectors = Sector::all();

          return inertia('groups/edit', compact('group', 'sectors'));
      }

      public function update(UpdateGroupRequest $request, Group $group): RedirectResponse
      {
          $validated = $request->validated();

          $group->update($validated);

          return to_route('groups.index')->with('success', __('keywords.updated_successfully'));
      }

      public function destroy(Group $group): RedirectResponse
      {
          $group->delete();

          return to_route('groups.index')->with('success', __('keywords.deleted_successfully'));
      }
  }
  ```

---

## 4. Permissions & Seeders Standards

- Add standard permissions in `PermissionSeeder` (`view_`, `add_`, `update_`, `delete_`):
  - `view_<resources>`
  - `add_<resources>`
  - `update_<resources>`
  - `delete_<resources>`
- **Always clear permission cache** at the beginning of seeders:
  ```php
  app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
  ```

---

## 5. Frontend Architecture & React Conventions

### A. TypeScript Definitions (`resources/js/types/<resources>/index.ts`)
Define resource model, filter types, form data types, and page props:
```ts
export type Group = {
    id: number;
    name: string;
    sector_id: number;
    sector?: Sector;
    created_at?: string;
    updated_at?: string;
};

export type GroupFilters = {
    sector_id?: number | string | null;
    search?: string | null;
    per_page?: number | string | null;
    [key: string]: any;
};
```

### B. Shared Form Component (`resources/js/components/forms/<resource>-form.tsx`)
- Uses `useForm` from `@inertiajs/react`.
- Uses `FormCard` component with `cancelHref` and `submitLabel`.
- Uses `useTranslation` (`t('keywords.key')`).
- Disables inputs and shows `errors.<field>` on validation failure.

### C. Index Page (`resources/js/pages/<resources>/index.tsx`)
- Uses `usePermission` to evaluate permissions:
  - `const canEdit = can('update_<resources>');`
  - `const canDelete = can('delete_<resources>');`
- Uses toolkit components (published via `inertia-toolkit-ui`):
  - `PageHeader` with `permission="add_<resources>"`.
  - `TableFilters` with search and `SearchableSelect` filters.
  - `DataTable` (with built-in pagination and `per_page` selector). Omit action column if neither `canEdit` nor `canDelete` is true.
  - `CardTable` for card-based table wrappers, `ExportDropdown` for PDF/Excel links, and `DatePicker` for date filters.
  - `DeleteConfirmDialog` for delete confirmation.
  - `useFlashToast` in layout/pages for flash notifications.

### D. Strict Translation Rule
- **NEVER** hardcode English or Arabic strings in JSX/TSX.
- **NEVER** use fallbacks like `t('keywords.key') || 'Fallback'`.
- All translation keys must exist in `lang/ar/<translation_prefix>.php` (default `keywords.php`, configurable via `config('inertia-toolkit.translation_prefix')`).
