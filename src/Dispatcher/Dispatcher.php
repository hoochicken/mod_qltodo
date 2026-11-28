<?php
/**
 * @package     Hoochicken\Module\Qltodo
 *
 * @copyright   Copyright (C) 2026 Mareike Riegel. All rights reserved.
 * @license     GNU General Public License version 2 or later;
 */

namespace Hoochicken\Module\Qltodo\Site\Dispatcher;

defined('_JEXEC') or die;

use Exception;
use Hoochicken\Module\Qltodo\Site\Helper\DisplayData;
use Hoochicken\Module\Qltodo\Site\Helper\DisplayDataInterface;
use Hoochicken\Module\Qltodo\Site\Helper\ParametersCustom;
use Hoochicken\Module\Qltodo\Site\Helper\QltodoForm;
use Hoochicken\Module\Qltodo\Site\Helper\QltodoRepository;
use Hoochicken\Module\Qltodo\Site\Helper\SessionHelper;
use Hoochicken\Module\Qltodo\Site\Helper\TodoItem;
use Hoochicken\Module\Qltodo\Site\Helper\UrlWizard;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Hoochicken\Module\Qltodo\Site\Helper\QltodoHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Registry\Registry;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    public const HELPER_NAME = 'QltodoHelper';
    private ?Registry $params = null;
    private QltodoRepository $qltodoTable;

    public function dispatch()
    {
        try {
            $app = Factory::getApplication();
            $input = $app->getInput();
            $isAjaxRequest = static::isAjaxRequest();

            $params = new ParametersCustom(new Registry($this->module->params ?? ''), $this->module);
            if (!QltodoHelper::isUserAllowed($params->getAllowedGroups())) {
                return;
            }

            if ($isAjaxRequest) {
                // the request url is com_ajax: take page and menu item from the request
                UrlWizard::setContext($input->getString(QltodoForm::PARAM_PAGE_URL, ''), $input->getInt(QltodoForm::PARAM_ITEMID, 0));
            } else {
                static::loadWebAssets($params->isAjax());
            }
            $this->loadLanguage();
            $session = new SessionHelper($app->getSession());

            $qltodoId = $input->getInt(QltodoForm::PARAM_TODO_ID, 0);
            $qltodoTask = $input->getString(QltodoForm::PARAM_TODO_TASK);

            // data changing tasks need the form token (post, or get for the delete link)
            if (QltodoForm::isTaskWrite($qltodoTask) && !Session::checkToken('post') && !Session::checkToken('get')) {
                $app->enqueueMessage(Text::_('JINVALID_TOKEN_NOTICE'), 'warning');
                $qltodoTask = '';
            }

            // working on gui tasks
            if (QltodoForm::isTaskSidebarOpen($qltodoTask)) {
                $session->setSidebarVisible(true);
            } elseif (QltodoForm::isTaskSidebarClose($qltodoTask)) {
                $session->setSidebarVisible(false);
            } elseif (QltodoForm::isTaskDelete($qltodoTask)) {
                $session->setSidebarVisible(true);
            } elseif (QltodoForm::isTaskFilterCurrent($qltodoTask)) {
                $session->setCurrent();
                $session->setSidebarVisible(true);
            } elseif (QltodoForm::isTaskFilterAll($qltodoTask)) {
                $session->setAll();
                $session->setSidebarVisible(true);
            }

            /** @var QltodoHelper $helper */
            $config = Factory::getContainer()->get('config');
            $qltodoRepository = static::getDbQltodoRepository($config);
            $helper = $this->getHelperFactory()->getHelper(static::HELPER_NAME, [
                QltodoRepository::class => $qltodoRepository,
                SessionHelper::class => $session,
            ]);
            if (QltodoForm::isTaskSave($qltodoTask)) {
                $entry = $helper->getTodoItemFromInput($input);
                $helper->saveEntry($entry);
            } elseif (QltodoForm::isTaskDelete($qltodoTask)) {
                $helper->deleteEntry($qltodoId);
                if (!$isAjaxRequest) {
                    $rootUrl = Uri::root();
                    header('location: ' . $rootUrl);
                    exit;
                }
            }

            // display data preparation
            $displayList =
                !QltodoForm::isTaskCreate($qltodoTask)
                && (
                    0 >= $qltodoId
                    || QltodoForm::isTaskSaveAndClose($qltodoTask)
                    || QltodoForm::isTaskClose($qltodoTask)
                    || QltodoForm::isTaskDelete($qltodoTask)
                    || '' === (string) $qltodoTask
                );
            $displayData = $this->getLayoutDataAdvanced($helper, $qltodoId, $displayList);
            $path = ModuleHelper::getLayoutPath('mod_qltodo', $displayData->getParams()->getLayout());
            require $path;
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }

    public static function isAjaxRequest(): bool
    {
        return 'com_ajax' === Factory::getApplication()->getInput()->getCmd('option');
    }

    protected function isProperDisplayCustom(array $displayData): bool
    {
        return empty($displayData) || !isset($displayData['data']) || ParametersCustom::class !== get_class($displayData['data']);
    }

    protected function getLayoutDataAdvanced(QltodoHelper $helper, int $qltodoId = 0, $displayList = true): DisplayDataInterface
    {
        $data = parent::getLayoutData();
        $this->params = new Registry($data['params']);
        $params = new ParametersCustom($this->params ?? null, $this->module);

        // create display data object
        $displayData = new DisplayData($params);
        $displayData->setSidebarVisible($helper->isSidebarVisible());

        if ($displayList) {
            // list of entries
            $list = $helper->isSessionCurrent()
                ? $helper->getQlTodoEntriesCurrent()
                : $helper->getQlTodoEntries();
            $displayData->setQltodoEntries($list);
            return $displayData;
        }

        // single entry given by get params
        $entry = 0 < $qltodoId
            ? $helper->getQlTodoEntryById($qltodoId) :
            (new TodoItem())
                ->setPageUrl(UrlWizard::getPageUrlCleanedUp())
                ->setMenuItemTitle(UrlWizard::getMenuTitle())
                ->setMenuItemId(UrlWizard::getMenuItemId())
        ;
        $displayData->setDisplayForm();
        $displayData->setQltodoEntry($entry);
        return $displayData;
    }

    public static function getDbQltodoRepository(Registry $config): QltodoRepository
    {
        require_once JPATH_BASE . '/modules/mod_qltodo/vendor/autoload.php';
        $tableName = str_replace('#__', $config->get('dbprefix', ''), QltodoRepository::TABLE_NAME);
        $table = new QltodoRepository($config->get('host', ''), $config->get('db', ''), $config->get('user', ''), $config->get('password', ''), $config->get('port', 3306));
        $table->setTable($tableName);
        // $table->create('test' . rand(1,1000), 'description');
        if ($table->tableExistsQltodo()) {
            return $table->migrateTableQltodo();
        }
        return $table->createTableQltodo();
    }

    private static function getMediaFileVersion(string $file): string
    {
        $mtime = @filemtime(JPATH_ROOT . '/media/mod_qltodo/' . $file);
        return $mtime ? substr(md5((string) $mtime), 0, 8) : 'auto';
    }

    private static function loadWebAssets(bool $withScript): void
    {
        /** @var WebAssetManager $wa */
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        // version = file modification time, so browsers load changed files at once
        // (Joomla's global media version only changes on install/update)
        $wa->registerAndUseStyle('mod_qltodo', 'mod_qltodo/styles.css', ['version' => static::getMediaFileVersion('css/styles.css')]);
        if ($withScript) {
            // stability "ajax" only; "php" works without any JavaScript
            $wa->registerAndUseScript('mod_qltodo', 'mod_qltodo/script.js', ['version' => static::getMediaFileVersion('js/script.js')], ['defer' => true]);
        }
    }
}
