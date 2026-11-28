<?php
/**
 * @package     Hoochicken\Module\Qltodo
 *
 * @copyright   Copyright (C) 2026 Mareike Riegel. All rights reserved.
 * @license     GNU General Public License version 2 or later;
 */

namespace Hoochicken\Module\Qltodo\Site\Helper;

defined('_JEXEC') or die;

class QltodoForm
{
    public const MODULE_PREFIX = 'mod_qltodo';
    public const PARAM_TODO_ID = 'qltodoid';
    public const PARAM_TODO_TASK = 'qltodotask';
    public const TASK_CLOSE = 'todo.close';
    public const TASK_CREATE = 'todo.create';
    public const TASK_EDIT = 'todo.edit';
    public const TASK_SAVE = 'todo.save';
    public const TASK_FILTER_CURRENT = 'todo.filter.current';
    public const TASK_FILTER_ALL = 'todo.filter.all';
    public const TASK_SAVE_AND_CLOSE = 'todo.save.close';
    public const TASK_DELETE = 'todo.delete';
    public const TASK_SIDEBAR_OPEN = 'todo.sidebar.open';
    public const TASK_SIDEBAR_CLOSE = 'todo.sidebar.close';

    /** ajax requests: id of the module instance and the page the request comes from */
    public const PARAM_MODULE_ID = 'qltodo_module';
    public const PARAM_PAGE_URL = 'qltodo_page';
    public const PARAM_ITEMID = 'Itemid';

    /** tasks that change data, they need a valid form token */
    public const TASKS_WRITE = [self::TASK_SAVE, self::TASK_SAVE_AND_CLOSE, self::TASK_DELETE];

    public static function isTaskWrite(?string $task): bool
    {
        return in_array($task, self::TASKS_WRITE, true);
    }

    public static function isTaskSidebarOpen(?string $task): bool
    {
        return $task === self::TASK_SIDEBAR_OPEN;
    }

    public static function isTaskSidebarClose(?string $task): bool
    {
        return $task === self::TASK_SIDEBAR_CLOSE;
    }

    public static function isTaskEdit(?string $task): bool
    {
        return $task === self::TASK_EDIT;
    }

    public static function isTaskCreate(?string $task): bool
    {
        return $task === self::TASK_CREATE;
    }

    public static function isTaskClose(?string $task): bool
    {
        return $task === self::TASK_CLOSE;
    }

    public static function isTaskDelete(?string $task): bool
    {
        return $task === self::TASK_DELETE;
    }

    public static function isTaskSave(?string $task): bool
    {
        return $task === self::TASK_SAVE || self::isTaskSaveAndClose($task);
    }

    public static function isTaskSaveAndClose(?string $task): bool
    {
        return $task === self::TASK_SAVE_AND_CLOSE;
    }

    public static function isTaskFilterAll(?string $task): bool
    {
        return $task === self::TASK_FILTER_ALL;
    }

    public static function isTaskFilterCurrent(?string $task): bool
    {
        return $task === self::TASK_FILTER_CURRENT;
    }
}
