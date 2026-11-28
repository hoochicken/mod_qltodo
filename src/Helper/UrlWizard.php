<?php

namespace Hoochicken\Module\Qltodo\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class UrlWizard
{

    public function __construct(public string $httpDomain, public string $baseUrl, public string $separator)
    {

    }

    /** page the user is on; set for ajax requests, where the request url is com_ajax */
    private static ?string $pageUrlOverride = null;
    private static ?int $menuItemIdOverride = null;

    public static function setContext(?string $pageUrl, ?int $menuItemId): void
    {
        // only urls of this site, they are stored and rendered as links
        static::$pageUrlOverride = null !== $pageUrl && str_starts_with($pageUrl, Uri::root()) ? $pageUrl : null;
        static::$menuItemIdOverride = $menuItemId;
    }

    public function getDeleteUrl(int $id): string
    {
        return sprintf(
            '%s%s%s=%s&%s=%d&%s=1',
            $this->httpDomain,
            $this->separator,
            QltodoForm::PARAM_TODO_TASK,
            QltodoForm::TASK_DELETE,
            QltodoForm::PARAM_TODO_ID,
            $id,
            Session::getFormToken()
        );
    }

    public static function getSidebarCloseUrl(): string
    {
        $url = rtrim(static::getPageUrlCleanedUp(), '?&');
        return $url . (str_contains($url, '?') ? '&' : '?') . QltodoForm::PARAM_TODO_TASK . '=' . QltodoForm::TASK_SIDEBAR_CLOSE;
    }

    public function getEditUrl(int $id): string
    {
        return sprintf(
            '%s%s%s=%s&%s=%d',
            $this->baseUrl,
            $this->separator,
            QltodoForm::PARAM_TODO_TASK,
            QltodoForm::TASK_EDIT,
            QltodoForm::PARAM_TODO_ID,
            $id
        );
    }

    public static function getPageUrl(): string
    {
        return static::$pageUrlOverride ?? (Uri::getInstance())->toString();
    }

    public static function getPageUrlCleanedUp(): string
    {
        $pagelUrl = static::getPageUrl();
        $pagelUrl = preg_replace('~qltodoid=([0-9]*)~', '', $pagelUrl);
        $pagelUrl = preg_replace('~qltodotask=([0-9.a-zA-Z]*)~', '', $pagelUrl);
        // $pagelUrl = str_replace('?&','', $pagelUrl);
        return $pagelUrl;
    }

    public static function getMenuTitle(): string
    {
        $menu = Factory::getApplication()->getMenu();
        if (null !== static::$menuItemIdOverride) {
            return $menu->getItem(static::$menuItemIdOverride)->title ?? '';
        }
        return $menu->getActive()->title ?? '';
    }

    public static function getMenuItemId(): string
    {
        if (null !== static::$menuItemIdOverride) {
            return (string) static::$menuItemIdOverride;
        }
        return (string) (Factory::getApplication()->getMenu()->getActive()->id ?? 0);
    }
}