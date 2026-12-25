# Changelog

All notable changes to `blue-admin` will be documented in this file

## 1.2.1 - 2026-12-25

- Security: the Filepond and TinyMCE upload routes now need a login (#37, #38). Set `upload_middleware` in the config when the login check needs other middleware first, for example in a multi-tenant app.
- Security: TinyMCE uploads must be images and are stored under a generated filename (#37).
- Upgrade note: visitors without a login can no longer upload, also not with an editor or upload field on a public page.

## 1.2.0 - 2026-12-10

- Add an opt-in paginated Livewire index table (`$use_livewire_index = true`). Resources that do not opt in behave as before.
- Upgrade note: with `use_model_policies` enabled, `policyCheck()` now also enforces policies that Laravel resolves through the Gate (`Gate::policy()`, `#[UsePolicy]`, policy name guessing), not only `app/Policies/{Model}Policy.php`. Such policies were skipped before and can now return a 403.
- Upgrade note: `BlueAdminModel` gains the public methods `getUseLivewireIndex()`, `getLivewireIndexColumns()`, `getDefaultSortColumn()`, `getDefaultSortDirection()`, `indexQuery(Builder)` and `applyIndexSearch(Builder, string, string)`, and reads the optional properties `$defaultSortColumn` and `$defaultSortDirection`. A config class that already defines one of these with another signature, or as a private property, must be renamed.
- When opting in, a custom `admin.{models}.index` view is used as fallback for `index_livewire`. It no longer receives `$models`, so render `<livewire:ba-index-table>` in it or add an `index_livewire` view instead.

## 1.0.0 - 201X-XX-XX

- initial release
