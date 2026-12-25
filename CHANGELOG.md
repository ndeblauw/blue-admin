# Changelog

All notable changes to `blue-admin` will be documented in this file

## 2.0.0 - 2026-12-25

- Breaking: requires PHP 8.4, Laravel 12 or 13, Livewire 3.8 or 4, and a Flux Pro licence. Other apps stay on the `v1.x` branch.
- The licence is `GPL-3.0-or-later`, as the licence file already said. `composer.json` said `GPL-2.0-or-later`.
- Breaking: the layout is rebuilt with Flux. Choose one of eight layouts with `layout.navigation` (`sidebar` or `header`), `layout.secondary` and `layout.inset` in the config. The navigation is white and the content area has the lightest shade of `theme.base`.
- Set the colours of the admin with `theme.base` and `theme.accent` in the config. A menu item, group or header can set its own `accent`: its pages and everything below it use that colour. The `color` key of 1.x menus is not used.
- Breaking: `fluxmenu` is replaced by `menu`, which now also takes `['separator' => true]`, links with a query string and external links. Menu icons are Heroicon names; `fa-*` names keep working.
- Breaking: the config keys `vite`, `livewire_v3`, `livewire_v4`, `flux-layout` and `flux-version` are gone. Set `assets` to the Vite entry points of the admin.
- Breaking: the empty `BlueAdmin` class and facade, the unused `rte-editor` Livewire component, and the config keys `details_for`, `record_of_type` and `create_new` are gone. `AdminController` has no constructor arguments any more.
- `<x-ba-button>` and `<x-ba-admin-button>` have the accent colour. A colour class on the tag, such as `bg-green-500`, always wins.
- Breaking: `<x-ba-admin-sidebar>`, `<x-ba-admin-topbar>` and `<x-ba-fluxadmin-header>` are removed.
- Breaking: the form fields, the index, create, edit and show pages and the delete button are rebuilt with Flux. Labels are left of the fields, set `layout.labels` to `top` to place them above. `<x-ba-divider>` runs to the frame of the form when it is not nested in another element. The fields post the same names and values as in 1.x.
- Breaking: Flux date and time pickers, searchable selects and tag fields show the required mark, but the browser no longer blocks an empty value. Make sure the form request has a `required` rule.
- Breaking: labels of radio buttons are escaped, so HTML in `options` shows as text.
- Breaking: the views `BlueAdminGeneric::old.*` are removed. `BlueAdminGeneric::flux.index_api` is removed too. The other `BlueAdminGeneric::flux.*` views still work but are deprecated: use `BlueAdminGeneric::index`, `create`, `edit` and `show`.
- Breaking: every resource uses the Livewire index table. A custom `admin.{models}.index` view, and the partials `_index_top` and `_index_bottom`, no longer receive `$models`: render `<livewire:ba-index-table :config-class="get_class($config)" />` in a custom view. Rename `index_livewire` views to `index`. `$use_livewire_index`, `$use_ajax_index`, custom `index_api` views, the endpoint `blueadmin.api.index`, the config key `route_middleware`, the `blueadmin.index.toggle-*` routes and `BlueAdminLayout::dataTables` are removed.
- Breaking: index columns that are not in the database, such as accessors, are shown but cannot be sorted or searched. Set `sortable` or `searchable` on the column to decide yourself, for example for a `withCount()` column. A column of a `belongsTo` relation, such as `author.name`, can be sorted. Override `applyIndexSort()` for your own sorting.
- A select, radio group, tag or checkbox field shows a current value that is not in its options, so saving no longer changes it. After a validation error on the generic pages, cleared tags and checkboxes stay cleared. Add `<input type="hidden" name="_blueadmin_form" value="1">` to your own form for the same behaviour.
- `<x-ba-tagselect disabled>` now works, and `<x-ba-checkboxes>` accepts an array of `values`.
- The delete button is an icon, with `button-text` as its tooltip, and asks for confirmation in place, as in 1.x. Escape or "No" cancels.
- The index has no breadcrumbs and opens a record when you click its row. The number of records, the pages and the page size are above the table, and a search also shows the total without the search. Set `$singular_name` on the config class for a "New target group" button and form title instead of "Create New", and `'align' => 'end'` on a column with numbers.
- The index always shows the key as first column, except with a custom `_index_row`. A search for `17` also finds keys that contain it, such as 117 and 171. Search for `#17` to find only that key. The table fits the page: long values are cut off, and a narrow table only keeps the key, the first column and the actions. A table with a custom `_index_row` can still scroll.
- The show page has its title and buttons in the header of the card, and cuts a long title off after one line. It has the key above the title, with buttons to copy the key and the link, and the dates in its footer. The key is no longer in the list, unless `$attributesToShow` names it. A value that is null or an empty string shows as "Empty".
- The create and edit forms have their title in the header of the card. The edit form shows the name of the record, with its key above it.
- Hide the breadcrumbs of your own page with `<x-ba-admin-layout :show-breadcrumbs="false">`.
- The show page leaves out the attributes that the model hides, such as a password. Name them in `$attributesToShow` to show them.
- Saving a form that was opened directly, or after logging in, returns to the index instead of the root of the site.
- The route `admin.logout` is only registered when the app has `App\Http\Controllers\Auth\AuthenticatedSessionController`. Without that class, `php artisan route:list` failed.
- The show page displays enums and arrays, and works for a user model without `isAdmin()`.
- Breaking: `<x-ba-textarea rte>` always uses the Flux editor. CKEditor and TinyMCE are gone, and the config keys `ckeditor` and `flux` are ignored. A field that is not edited posts the same HTML as before. An edit keeps images, figures, iframes, video, audio, tables, alignment and links, but drops `object`, `embed` and `div` elements, link titles, named anchors, ids, and other classes and inline styles.
- Breaking: `<x-ba-tinymceimage>` and its upload route are removed. Use `<x-ba-textarea rte>` on a rich text field, see below.
- Store rich text as markdown with the trait `HasRichText`. The generic pages convert the text when a record is saved, and `$model->richText('body')` returns safe HTML. Images are added with a button, paste or drop, and become media of the record in the collection `rich-text`. Your model needs `implements HasMedia`, and your app the `media` table of `spatie/laravel-medialibrary`: without it, saving fails. A custom create view needs `@bind(new Post)` around its fields, or the editor offers what markdown cannot store. Markdown has no underline, alignment, colours or merged cells, so those fields do not offer them.
- `php artisan blue-admin:check-rich-text` lists the records that would lose content as markdown. `php artisan blue-admin:import-rich-text` converts HTML from one column to markdown in another, and can download the images with `--images`.
- Breaking: `<x-ba-mediafile>` uses Flux instead of Filepond. Each file has buttons to remove it and to move it up or down, new files are added at the end, a field for one file only takes a new file after the old one is removed, and an empty field posts nothing. `accepted-file-types` now works.
- Uploaded files are saved together with the record: when a file is refused, nothing is saved or deleted and the form shows the error. After a validation error the form still has the files that were uploaded (#9).
- A media collection with a limit, such as `onlyKeepLatest(3)`, gives a validation error when a form adds more files. In 1.x the oldest files were deleted.
- `php artisan blue-admin:prune-uploads` removes uploads of forms that were never saved, older than `--hours=24`. It only removes folders with a name that an upload gets. Schedule it daily in your app.
- The upload routes use `filepond_temporary_files_disk` and `filepond_temporary_files_path` from `config/blue-admin.php` (#43).
- Menu items with a `permission` are now also hidden inside submenus, and the most specific matching link is the active one.
- Breadcrumbs use the `title_field` of the config class and no longer fail on a missing record.

- Security: the upload routes now need a login (#37, #38). Set `upload_middleware` in the config when the login check needs other middleware first, for example in a multi-tenant app.
- Security: a form can no longer change the order of files that belong to another record.
- Security: images for rich text must be JPEG, PNG, GIF or WebP files (#37).

- Add a paginated Livewire index table. Its search is meant for MySQL and SQLite; on PostgreSQL, set `searchable` to false for columns that are not text.
- Upgrade note: with `use_model_policies` enabled, `policyCheck()` now also enforces policies that Laravel resolves through the Gate (`Gate::policy()`, `#[UsePolicy]`, policy name guessing), not only `app/Policies/{Model}Policy.php`. Such policies were skipped before and can now return a 403.
- Upgrade note: `BlueAdminModel` gains the public methods `getLivewireIndexColumns()`, `getDefaultSortColumn()`, `getDefaultSortDirection()`, `indexQuery(Builder)`, `applyIndexSearch(Builder, string, string)`, `applyIndexSort(Builder, string, string)`, `pluralName()` and `singularName()`, and reads the optional properties `$defaultSortColumn`, `$defaultSortDirection` and `$singular_name`. A config class that already defines one of these with another signature, or as a private property, must be renamed.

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
