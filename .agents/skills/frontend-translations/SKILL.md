---
name: frontend-translations
description: "Enforces strict internationalization (i18n) rules: all UI strings must be localized via Laravel translation files (e.g. lang/ar/keywords.php) and accessed using the t() hook. Strictly forbids hardcoded text (Arabic/English) in frontend code and bans fallback operators like t() || 'Fallback'."
license: MIT
metadata:
  author: mena-ehab
---

# Frontend Translations & Localization Rules

This skill enforces strict localization and translation guidelines across the entire codebase, working seamlessly with the `useTranslation` hook from `mena-ehab/laravel-inertia-toolkit`.

## Core Rules

1. **No Hardcoded Strings in Frontend**:
   - Never write literal Arabic or English text directly in JSX, TSX, React components, or Blade templates.
   - Every single user-visible label, button text, table header, tooltip, placeholder, confirmation alert, validation error, and empty state message **MUST** use the translation hook: `t('keywords.<key>')` or `t('<group>.<key>')`.

2. **Strictly Forbid Frontend Fallbacks (`|| '...'`)**:
   - **DO NOT** use inline fallbacks such as:
     ```tsx
     //  WRONG
     {t('keywords.name') || 'Name'}
     {t('keywords.no_data') || 'لا توجد بيانات'}
     ```
   - **ALWAYS** write clean translation calls:
     ```tsx
     //  CORRECT
     {t('keywords.name')}
     {t('keywords.no_data')}
     ```

3. **All Translations Must Exist in Backend Lang Files**:
   - Whenever a new key is used in frontend code, ensure it is added to `lang/ar/keywords.php` (and corresponding locale files).
   - Use descriptive `snake_case` keys:
     - `search`: 'بحث...'
     - `all_cities`: 'كل المدن'
     - `per_page`: 'العدد لكل صفحة'
     - `delete_confirm`: 'هل أنت متأكد من حذف ":name"؟'

4. **Dynamic Interpolation**:
   - Use parameters for dynamic content instead of string concatenation:
     ```php
     // lang/ar/keywords.php
     'delete_confirm' => 'هل أنت متأكد من حذف ":name"؟',
     ```
     ```tsx
     // In React
     confirm(t('keywords.delete_confirm', { name }))
     ```

5. **Page Headers & Common Components**:
   - Pass translated strings to reusable components:
     ```tsx
     <PageHeader
         title={t('keywords.sectors')}
         addLink={sectorRoutes.create.url()}
         addLabel={t('keywords.sector')}
     />
     ```
