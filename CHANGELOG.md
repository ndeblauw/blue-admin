# Changelog

All notable changes to `blue-admin` will be documented in this file

## Unreleased (2.0)

- Breaking: requires PHP 8.4, Laravel 12 or 13, Livewire 3.8 or 4, and a Flux Pro licence. Other apps stay on the `v1.x` branch.
- Breaking: the layout is rebuilt with Flux. Choose one of eight layouts with `layout.navigation` (`sidebar` or `header`), `layout.secondary` and `layout.inset` in the config. The navigation is white and the content area has the lightest shade of `theme.base`.
- Set the colours of the admin with `theme.base` and `theme.accent` in the config. A menu item, group or header can set its own `accent`: its pages and everything below it use that colour. The `color` key of 1.x menus is not used.
- Breaking: `fluxmenu` is replaced by `menu`, which now also takes `['separator' => true]`, links with a query string and external links. Menu icons are Heroicon names; `fa-*` names keep working.
- Breaking: the config keys `vite`, `livewire_v3`, `livewire_v4`, `flux-layout` and `flux-version` are gone. Set `assets` to the Vite entry points of the admin.
- Breaking: `<x-ba-admin-sidebar>`, `<x-ba-admin-topbar>` and `<x-ba-fluxadmin-header>` are removed.
- Breaking: the form fields, the index, create, edit and show pages and the delete button are rebuilt with Flux. Labels are left of the fields, set `layout.labels` to `top` to place them above. `<x-ba-divider>` runs to the frame of the form when it is not nested in another element. The fields post the same names and values as in 1.x.
- Breaking: Flux date and time pickers, searchable selects and tag fields show the required mark, but the browser no longer blocks an empty value. Make sure the form request has a `required` rule.
- Breaking: labels of radio buttons are escaped, so HTML in `options` shows as text.
- Breaking: the views `BlueAdminGeneric::old.*` are removed. `BlueAdminGeneric::flux.index_api` is removed too. The other `BlueAdminGeneric::flux.*` views still work but are deprecated: use `BlueAdminGeneric::index`, `create`, `edit` and `show`. `BlueAdminGeneric::flux.index` still accepts your own `$models` and goes in 3.0.
- Breaking: every resource uses the paginated index table. `$use_ajax_index` and custom `index_api` views are ignored. The partials `_index_top` and `_index_bottom` no longer receive `$models`. `$use_livewire_index` only decides whether a custom index view receives `$models`.
- Breaking: index columns that are not in the database, such as accessors, are shown but cannot be sorted or searched. Set `sortable` or `searchable` on the column to decide yourself, for example for a `withCount()` column.
- The AJAX index endpoint `blueadmin.api.index` is deprecated and will be removed in 3.0.
- A select, radio group, tag or checkbox field shows a current value that is not in its options, so saving no longer changes it. After a validation error on the generic pages, cleared tags and checkboxes stay cleared. Add `<input type="hidden" name="_blueadmin_form" value="1">` to your own form for the same behaviour.
- `<x-ba-tagselect disabled>` now works, and `<x-ba-checkboxes>` accepts an array of `values`.
- The delete button asks for confirmation in a dialog.
- The show page displays enums and arrays, and works for a user model without `isAdmin()`.
- The config key `flux` now only selects the rich text editor.
- Menu items with a `permission` are now also hidden inside submenus, and the most specific matching link is the active one.
- Breadcrumbs use the `title_field` of the config class and no longer fail on a missing record.

- Security: the Filepond and TinyMCE upload routes now need a login (#37, #38). Set `upload_middleware` in the config when the login check needs other middleware first, for example in a multi-tenant app.
- Security: TinyMCE uploads must be images and are stored under a generated filename (#37).

- Add a paginated Livewire index table. Its search is meant for MySQL and SQLite; on PostgreSQL, set `searchable` to false for columns that are not text.
- Upgrade note: with `use_model_policies` enabled, `policyCheck()` now also enforces policies that Laravel resolves through the Gate (`Gate::policy()`, `#[UsePolicy]`, policy name guessing), not only `app/Policies/{Model}Policy.php`. Such policies were skipped before and can now return a 403.
- Upgrade note: `BlueAdminModel` gains the public methods `getUseLivewireIndex()`, `getLivewireIndexColumns()`, `getDefaultSortColumn()`, `getDefaultSortDirection()`, `indexQuery(Builder)` and `applyIndexSearch(Builder, string, string)`, and reads the optional properties `$defaultSortColumn` and `$defaultSortDirection`. A config class that already defines one of these with another signature, or as a private property, must be renamed.
- With `$use_livewire_index = true`, a custom `admin.{models}.index` view is used as fallback for `index_livewire`. It no longer receives `$models`, so render `<livewire:ba-index-table>` in it or add an `index_livewire` view instead.

## 1.0.0 - 201X-XX-XX

- initial release
