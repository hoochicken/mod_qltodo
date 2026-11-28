# mod_qltodo – notes for Claude

Site module for annotating pages while building a site: a todo list in a sidebar, each todo stores the
page URL / menu item it was created on, a severity and a workflow state.

## Structure

- Joomla 4+ module, namespace `Hoochicken\Module\Qltodo` (+ `\Site`), `services/provider.php`.
  `helper.php` (`ModQltodoHelper`) is a leftover.
- `src/Dispatcher/Dispatcher.php`: handles the tasks *and* renders. Tasks come as GET/POST params
  `qltodotask` / `qltodoid` (constants in `src/Helper/QltodoForm.php`):
  `todo.create`, `todo.edit`, `todo.save`, `todo.save.close`, `todo.close`, `todo.delete`,
  `todo.filter.current`, `todo.filter.all`, `todo.sidebar.open`, `todo.sidebar.close`.
  Write tasks (`save`, `save.close`, `delete`) need the form token (POST, or GET for the delete link).
  Access: param `display` = `always` (everybody) or `admin` (default): only users of `allowed_groups`
  (default Super Users; `core.admin` always), logged in on the frontend **or in the backend**
  (`QltodoHelper::getBackendUser()`: the backend session cookie also reaches the frontend, path `/`;
  any 32-hex cookie whose value is a valid, not expired `client_id=1` row in `#__session` counts –
  the cookie name is deliberately not computed). Otherwise nothing is rendered, ajax answers 403.
- Param `stability`: `php` (default) = no JavaScript at all, every click is a form post/link with reload
  (overlay is a link, too); `ajax` = `media/js/script.js` takes over all forms/links of the module and
  sends them to `QltodoHelper::taskAjax()` (com_ajax, `method=task`, `qltodo_module`, `Itemid`,
  `qltodo_page`), which renders the module through the normal dispatcher + layouts; the JS swaps the
  drawer HTML and falls back to a normal submit on any error. `UrlWizard::setContext()` replaces the
  com_ajax request url by the real page. Keep every feature working in both modes.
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

- `vendor/` is committed and built with `composer install --no-dev`; the manifest lists only
  `vendor/autoload.php`, `vendor/composer` and each package's `src/` (both `dbtable` and `datagrid` –
  `tmpl/default_list.php` uses `Hoochicken\Datagrid\Datagrid`). New package → add its `src/` to the
  manifest. Rebuild vendor outside the site and swap it in (skill `joomla-manifest-clean`).
- `_jupdate` targets Joomla 5 and 6 (`(5|6)\..*`); no tests yet.
- Local site only: the MariaDB data dir is a Windows bind mount (`lower_case_table_names=2`), where
  InnoDB copy-`ALTER`s fail ("Cannot rename … .ibd"). The migration catches that; test schema changes
  against a throwaway `mariadb` container on the `lily2` network instead.
- Assets are registered in `Dispatcher::loadWebAssets()` (not in the layouts: ajax renders without an
  HTML document) with the file mtime as version.
- `QltodoHelper::getTodoItemFromInput()` reads `menu_item_title` / `menu_item_id` from the `page_url`
  param (copy-paste); harmless only because that form field is `disabled` and never submitted.

## Tests

None yet. When adding them, copy the setup of mod_qlcontact (`phpunit.xml.dist`, `tests/bootstrap.php`
using the Joomla autoloader of the surrounding site, `PackageTest`).
