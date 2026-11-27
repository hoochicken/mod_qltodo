# Changelog

All notable changes to mod_qltodo. Versions follow [semver](https://semver.org/);
the version lives in `mod_qltodo.xml`, `_jupdate/mod_qltodo.xml` and `media/joomla.asset.json`.

## [2.2.2] - 2026-11-27

### Fixed
- Browsers kept the old cached `script.js`/`styles.css` after an update (the URL only carried Joomla's
  global media version), so the drawer did not open (old JS looked for the old button id) and the
  create button was not green. Assets are now versioned by their file modification time.
- Create button stays green on hover/active (Bootstrap button variables set).

## [2.2.1] - 2026-11-27

### Fixed
- Drawer could not be closed while the form was shown: the overlay was not active when the page was
  loaded with the drawer open (click outside did nothing), and the form's "Close" button was blocked
  by the browser validation of the required title (now `formnovalidate`).

## [2.2.0] - 2026-11-27

### Added
- Small square "+" button `qltodoCreateSidebarBtn` next to the open button: opens the sidebar
  directly with the create form. Both buttons sit in the fixed bar `#qltodoToggleBar`, which is hidden
  while the sidebar is open.

### Changed
- Button id `qltodoopenSidebarBtn` renamed to `qltodoOpenSidebarBtn` (adjust custom CSS/JS).

### Fixed
- New todos stored severity 1 regardless of the selection (severity was not passed on create).
- Saving without a `title`/`description` param threw "Cannot assign null to property" (500).

## [2.1.0] - 2026-11-27

### Changed
- Table `#__qltodo`: `state`, `workflow` and `severity` are `tinyint unsigned NOT NULL DEFAULT 1`
  (were `varchar(255)`), `menu_item_id` is `int` (was `varchar(255)`), so they sort and filter as numbers.
- `description` is `text` (was `varchar(255)`, longer descriptions were cut off or rejected depending
  on the SQL mode), `page_url` is `varchar(2048)`.
- New tables are created in a single `CREATE TABLE` statement (primary key, auto increment and
  indexes inline) instead of `CREATE` + two `ALTER`s.

### Added
- Indexes `idx_menu_item_id` and `idx_deleted_at`.
- Automatic migration of existing tables (`QltodoRepository::migrateTableQltodo()`, runs on every
  request, does nothing once the table is up to date). Values that can't be converted are reset first
  (`state`/`workflow`/`severity` → 1, `menu_item_id` → NULL). If an `ALTER` fails, the module keeps
  working with the old column type and tries again on the next request.

## [2.0.0] - 2026-11-20

- Joomla 4+ module with namespace `Hoochicken\Module\Qltodo`, dispatcher, filter (current page / all),
  severity, counter button. See the git history for details.
