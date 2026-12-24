# Changelog

All notable changes to `blue-admin` will be documented in this file

## Unreleased (2.0)

- Breaking: requires PHP 8.4, Laravel 12 or 13, Livewire 3.8 or 4, and a Flux Pro licence. Other apps stay on the `v1.x` branch.
- Breaking: the layout is rebuilt with Flux. Choose one of eight layouts with `layout.navigation` (`sidebar` or `header`), `layout.secondary` and `layout.inset` in the config.
- Breaking: `fluxmenu` is replaced by `menu`, which now also takes `['separator' => true]`, links with a query string and external links. Menu icons are Heroicon names; `fa-*` names keep working.
- Breaking: the config keys `vite`, `livewire_v3`, `livewire_v4`, `flux-layout` and `flux-version` are gone. Set `assets` to the Vite entry points of the admin.
- Breaking: `<x-ba-admin-sidebar>`, `<x-ba-admin-topbar>` and `<x-ba-fluxadmin-header>` are removed.
- Menu items with a `permission` are now also hidden inside submenus, and the most specific matching link is the active one.
- Breadcrumbs use the `title_field` of the config class and no longer fail on a missing record.

- Security: the Filepond and TinyMCE upload routes now need a login (#37, #38). Set `upload_middleware` in the config when the login check needs other middleware first, for example in a multi-tenant app.
- Security: TinyMCE uploads must be images and are stored under a generated filename (#37).

- Add an opt-in paginated Livewire index table (`$use_livewire_index = true`). Resources that do not opt in behave as before.
- Upgrade note: with `use_model_policies` enabled, `policyCheck()` now also enforces policies that Laravel resolves through the Gate (`Gate::policy()`, `#[UsePolicy]`, policy name guessing), not only `app/Policies/{Model}Policy.php`. Such policies were skipped before and can now return a 403.
- Upgrade note: `BlueAdminModel` gains the public methods `getUseLivewireIndex()`, `getLivewireIndexColumns()`, `getDefaultSortColumn()`, `getDefaultSortDirection()`, `indexQuery(Builder)` and `applyIndexSearch(Builder, string, string)`, and reads the optional properties `$defaultSortColumn` and `$defaultSortDirection`. A config class that already defines one of these with another signature, or as a private property, must be renamed.
- When opting in, a custom `admin.{models}.index` view is used as fallback for `index_livewire`. It no longer receives `$models`, so render `<livewire:ba-index-table>` in it or add an `index_livewire` view instead.

## 1.0.0 - 201X-XX-XX

- initial release
