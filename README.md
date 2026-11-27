# mod_qltodo

Joomla module for annotating a website while building it: a todo list in a sidebar on every page.
Each todo remembers the page (URL and menu item) it was created on, has a severity and a state.

## Usage

1. Publish the module in a position present on all pages (e.g. `body`).
2. **Set the module access to a restricted level (e.g. Special or Super Users).** The module does not
   check permissions itself; everybody who can see it can create, edit and delete todos.
3. On the frontend open the sidebar, create todos for the current page, filter between
   *current page* and *all*, edit or delete them.

The todos are stored in the table `#__qltodo`, which is created automatically on first use.

## Options

- **Message**: text shown above the list
- **Item border width / color**: look of the todo items
- Layout, module class

## Requirements

- Joomla 4+, PHP 8.0+ (required by `hoochicken/dbtable`)
- composer packages `hoochicken/dbtable` and `hoochicken/datagrid` in `vendor/` (`composer install`)

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
