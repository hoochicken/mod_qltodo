# mod_qltodo – notes for Claude

Site module for annotating pages while building a site: a todo list in a sidebar, each todo stores the
page URL / menu item it was created on, a severity and a workflow state.

## Structure

- Joomla 4+ module, namespace `Hoochicken\Module\Qltodo` (+ `\Site`), `services/provider.php`.
  `helper.php` (`ModQltodoHelper`) is a leftover.
- `src/Dispatcher/Dispatcher.php`: handles the tasks *and* renders. Tasks come as GET/POST params
  `qltodotask` / `qltodoid` (constants in `src/Helper/QltodoForm.php`):
  `todo.create`, `todo.edit`, `todo.save`, `todo.save.close`, `todo.close`, `todo.delete`,
  `todo.filter.current`, `todo.filter.all`.
- `src/Helper/QltodoRepository.php`: table `#__qltodo` (created on first use in one `CREATE TABLE`;
  `migrateTableQltodo()` brings older tables to the current column types/indexes on every request,
  driven by `COLUMN_TYPES` / `INDEXES` – extend those when changing the schema), built on
  **`hoochicken/dbtable`** (composer, `require`, not dev!) with its own PDO connection from the Joomla
  config. `Dispatcher` loads `modules/mod_qltodo/vendor/autoload.php` at runtime.
- `src/Helper/QltodoHelper.php`: todo CRUD for the dispatcher; `TodoItem`, `SeverityCollection`/`SeverityItem`,
  `SessionHelper` (sidebar visible, filter current page/all), `UrlWizard`.
- `tmpl/default.php` (sidebar + list), `default_list.php`, `default_form.php`; `media/` with
  `joomla.asset.json`, `css/styles.css`, `js/script.js`.
- Options: `message` (editor), item border width/color, layout, module class.

## Versioning and changelog

- **Every change that gets committed raises the version** (semver: patch = fix, minor = feature or
  schema change, major = breaking). Use the `joomla-version` skill; it keeps `mod_qltodo.xml`
  (`<version>`, `<creationDate>`), `_jupdate/mod_qltodo.xml` (`<version>`, `<downloadurl>` tag) and
  `media/joomla.asset.json` in sync.
- Add an entry to `CHANGELOG.md` for the new version (Added / Changed / Fixed / Removed).

## Known issues

- **No access control**: the module itself checks no permissions and the `form.token` rendered in the
  layouts is never verified (`Session::checkToken()` is missing); delete works via GET. Anybody who
  can see the module can create/edit/delete todos – restrict the module access and add checks.
- `vendor/` is not listed in the manifest `<files>`, so an installed zip lacks `hoochicken/dbtable`
  and the module fatals. Ship vendor or drop the dependency (Joomla's `DatabaseInterface` would do).
- `services` is listed twice in `<files>`; `_jupdate` targets Joomla `4.*`; no tests yet.
- `composer.json` has an `autoload-dev` pointing at a non-existent `_lab/` folder.
- Local site only: the MariaDB data dir is a Windows bind mount (`lower_case_table_names=2`), where
  InnoDB copy-`ALTER`s fail ("Cannot rename … .ibd"). The migration catches that; test schema changes
  against a throwaway `mariadb` container on the `lily2` network instead.
- `QltodoHelper::getTodoItemFromInput()` reads `menu_item_title` / `menu_item_id` from the `page_url`
  param (copy-paste); harmless only because that form field is `disabled` and never submitted.

## Tests

None yet. When adding them, copy the setup of mod_qlcontact (`phpunit.xml.dist`, `tests/bootstrap.php`
using the Joomla autoloader of the surrounding site, `PackageTest`).
