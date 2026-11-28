<?php
/**
 * @package     Hoochicken\Module\Qltodo
 *
 * @copyright   Copyright (C) 2026 Mareike Riegel. All rights reserved.
 * @license     GNU General Public License version 2 or later;
 */

namespace Hoochicken\Module\Qltodo\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\Input\Input;
use Joomla\Registry\Registry;
use RuntimeException;

class QltodoHelper
{

    private ?QltodoRepository $qltodoRepository;
    private ?SessionHelper $sessionHelper;

    public function __construct(array $config = [])
    {
        $this->qltodoRepository = $config[QltodoRepository::class] ?? null;
        $this->sessionHelper = $config[SessionHelper::class] ?? null;
    }
    /**
     * Ajax endpoint (stability "ajax"): index.php?option=com_ajax&module=qltodo&method=task&format=json
     * with qltodo_module=<module id>, Itemid, qltodo_page=<page url> and the usual qltodotask/qltodoid/form fields.
     * Renders the module through its normal dispatcher and returns the HTML; the JS swaps the drawer content.
     */
    public function taskAjax(): string
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        // getModuleById() only finds modules that are published and accessible for this user and Itemid
        $module = ModuleHelper::getModuleById((string) $input->getInt(QltodoForm::PARAM_MODULE_ID, 0));
        if (empty($module->id) || 'mod_qltodo' !== $module->module) {
            throw new RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }
        $params = new ParametersCustom(new Registry($module->params), $module);
        if (!$params->isAjax()) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        if (!static::isDisplayAllowed($params)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        return ModuleHelper::renderModule($module);
    }

    /**
     * Display "always": everybody. Display "admin": a user of the allowed groups is logged in, either on the
     * frontend or in the backend (the backend session cookie is sent to the frontend as well, cookie path "/").
     */
    public static function isDisplayAllowed(ParametersCustomInterface $params): bool
    {
        if ($params->isDisplayAlways()) {
            return true;
        }
        $groups = $params->getAllowedGroups();
        return static::isUserAllowed(Factory::getApplication()->getIdentity(), $groups)
            || static::isUserAllowed(static::getBackendUser(), $groups);
    }

    /** user of a valid, not expired backend session of this browser, or null */
    public static function getBackendUser(): ?User
    {
        $app = Factory::getApplication();
        // Joomla's session cookies: name = 32 hex chars, value = session id. Which one is the backend's is
        // not computed here (the name depends on Joomla internals); a cookie only counts if its value is a
        // valid backend session in #__session – which only the browser holding that cookie knows.
        $sessionIds = [];
        foreach ((array) $app->getInput()->cookie->getArray() as $name => $value) {
            if (preg_match('/^[0-9a-f]{32}$/', (string) $name) && is_string($value) && preg_match('/^[A-Za-z0-9,-]{16,256}$/', $value)) {
                $sessionIds[] = $value;
            }
        }
        $sessionIds = array_slice(array_unique($sessionIds), 0, 10);
        if ([] === $sessionIds) {
            return null;
        }
        $since = time() - max(1, (int) $app->get('lifetime', 15)) * 60;

        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select($db->quoteName('userid'))
            ->from($db->quoteName('#__session'))
            ->whereIn($db->quoteName('session_id'), $sessionIds, ParameterType::STRING)
            ->where($db->quoteName('client_id') . ' = 1')
            ->where($db->quoteName('guest') . ' = 0')
            ->where($db->quoteName('time') . ' >= :since')
            ->bind(':since', $since, ParameterType::INTEGER);
        $userId = (int) $db->setQuery($query, 0, 1)->loadResult();
        if (0 >= $userId) {
            return null;
        }
        $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);
        return !empty($user->id) && empty($user->block) ? $user : null;
    }

    /** @param int[] $allowedGroups */
    public static function isUserAllowed(?User $user, array $allowedGroups): bool
    {
        if (null === $user) {
            return false;
        }
        if (!empty($user->id) && $user->authorise('core.admin')) {
            return true;
        }
        return [] !== array_intersect($allowedGroups, $user->getAuthorisedGroups());
    }

    public function informPanelClosedAjax()
    {
        (new SessionHelper(Factory::getApplication()->getSession()))->setSidebarVisible(false);
        return json_encode([]);
    }

    public function isSessionCurrent(): bool
    {
        return $this->sessionHelper->isCurrent();
    }

    public function isSidebarVisible(): bool
    {
        return $this->sessionHelper->isSidebarVisible();
    }

    public function getQlTodoEntries(): array
    {
        return $this->getQltodoRepository()->getData();
    }

    public function getQlTodoEntriesCurrent(): array
    {
        $pageUrl = UrlWizard::getPageUrl();
        $menuItemId = UrlWizard::getMenuItemId();
        return $this->getQltodoRepository()->getCurrent([], 1000, $pageUrl, $menuItemId);
    }

    public function getQlTodoEntryById(int $id): ?TodoItem
    {
        return $this->getQltodoRepository()->getEntryById($id);
    }

    public function saveEntry(TodoItem $entry): TodoItem
    {
        $id = empty($entry->id)
            ? $this->createEntry($entry)
            : $this->updateEntry($entry);
        return $this->qltodoRepository->getEntryById($id);
    }

    public function deleteEntry(int $id): void
    {
        $this->qltodoRepository->delete($id);
    }

    public function createEntry(TodoItem $entry): int
    {
        return $this->qltodoRepository->create($entry->title, $entry->description, $entry->page_url, $entry->menu_item_title, $entry->menu_item_id, $entry->severity->level ?? 1);
    }

    public function updateEntry(TodoItem $entry): int
    {
        $this->qltodoRepository->update($entry);
        return $entry->id;
    }

    public function getTodoItemFromInput(Input $input): TodoItem
    {
        $item = new TodoItem();
        $item->id = $input->getInt(QltodoForm::PARAM_TODO_ID, 0);
        $item->title = (string) $input->getString('title', '');
        $item->description = (string) $input->getString('description', '');
        $item->severity = new SeverityItem($input->getInt('severity'));
        $item->page_url = $input->getString('page_url', UrlWizard::getPageUrlCleanedUp());
        $item->menu_item_title = $input->getString('page_url', UrlWizard::getMenuTitle());
        $item->menu_item_id = $input->getString('page_url', UrlWizard::getMenuItemId());
        return $item;
    }

    private function getQltodoRepository(): ?QltodoRepository
    {
        return $this->qltodoRepository;
    }
}