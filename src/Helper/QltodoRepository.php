<?php

namespace Hoochicken\Module\Qltodo\Site\Helper;

use DateTimeImmutable;
use PDO;
use PDOException;
use Hoochicken\Dbtable\Database;

class QltodoRepository extends Database
{
    const TABLE_NAME = '#__qltodo';
    const DB_DATE_FORMAT = 'Y-m-d H:i:s';
    const COLUMN_ID = 'id';
    const COLUMN_TITLE = 'title';
    const COLUMN_DESCRIPTION = 'description';
    const COLUMN_PAGE_URL = 'page_url';
    const COLUMN_MENU_ITEM_ID = 'menu_item_id';
    const COLUMN_MENU_ITEM_TITLE = 'menu_item_title';
    const COLUMN_STATE = 'state';
    const COLUMN_WORKFLOW = 'workflow';
    const COLUMN_SEVERITY = 'severity';
    const COLUMN_CREATED_AT = 'created_at';
    const COLUMN_CREATED_BY = 'created_by';
    const COLUMN_MODIFIED_AT = 'modified_at';
    const COLUMN_MODIFIED_BY = 'modified_by';
    const COLUMN_DELETED_AT = 'deleted_at';
    const COLUMN_DELETED_BY = 'deleted_by';
    const DB_HOST = 'host';
    const DB_DATABASE = 'database';
    const DB_USER = 'user';
    const DB_PASSWORD = 'password';
    const DB_PORT = 'port';

    private $config;

    protected static array $definition = [];

    public function __construct(string $host, string $database, string $user, string $password, int $port = self::PORT_DEFAULT)
    {
        parent::__construct($host, $database, $user, $password, $port);
        $this->setTable(static::TABLE_NAME);
        $this->setDefinition();
    }

    public function createTableQltodo(): self
    {
        // one single CREATE (instead of dbtable's createTable() + ALTERs): primary key, auto increment
        // and indexes are set at once, no table copy needed
        $definition = static::$definition;
        $definition[static::COLUMN_ID] = sprintf('`%s` int(20) NOT NULL AUTO_INCREMENT', static::COLUMN_ID);
        $definition[] = sprintf('PRIMARY KEY (`%s`)', static::COLUMN_ID);
        foreach (static::INDEXES as $index => $column) {
            $definition[] = sprintf('KEY `%s` (`%s`)', $index, $column);
        }
        $this->getDb()->exec(sprintf('CREATE TABLE `%s` (%s) DEFAULT CHARSET=utf8mb4', static::getTable(), implode(',', $definition)));
        return $this;
    }

    public function tableExistsQltodo(): bool
    {
        return $this->tableExists(static::getTable());
    }

    /**
     * Column types the module expects: column => [information_schema DATA_TYPE, CHARACTER_MAXIMUM_LENGTH or null].
     * Used to detect and migrate tables created by older versions (everything was varchar(255)).
     */
    private const COLUMN_TYPES = [
        self::COLUMN_DESCRIPTION => ['text', null],
        self::COLUMN_PAGE_URL => ['varchar', 2048],
        self::COLUMN_MENU_ITEM_ID => ['int', null],
        self::COLUMN_STATE => ['tinyint', null],
        self::COLUMN_WORKFLOW => ['tinyint', null],
        self::COLUMN_SEVERITY => ['tinyint', null],
    ];

    /** index name => column */
    private const INDEXES = [
        'idx_menu_item_id' => self::COLUMN_MENU_ITEM_ID,
        'idx_deleted_at' => self::COLUMN_DELETED_AT,
    ];

    private function setDefinition()
    {
        static::$definition = [
            static::COLUMN_ID => sprintf('`%s` int(20) NOT NULL', static::COLUMN_ID),
            static::COLUMN_TITLE => sprintf('`%s` varchar(255) DEFAULT NULL', static::COLUMN_TITLE),
            static::COLUMN_DESCRIPTION => sprintf('`%s` text DEFAULT NULL', static::COLUMN_DESCRIPTION),
            static::COLUMN_PAGE_URL => sprintf('`%s` varchar(2048) DEFAULT NULL', static::COLUMN_PAGE_URL),
            static::COLUMN_MENU_ITEM_TITLE => sprintf('`%s` varchar(255) DEFAULT NULL', static::COLUMN_MENU_ITEM_TITLE),
            static::COLUMN_MENU_ITEM_ID => sprintf('`%s` int(11) DEFAULT NULL', static::COLUMN_MENU_ITEM_ID),
            static::COLUMN_STATE => sprintf('`%s` tinyint(3) unsigned NOT NULL DEFAULT 1', static::COLUMN_STATE),
            static::COLUMN_WORKFLOW => sprintf('`%s` tinyint(3) unsigned NOT NULL DEFAULT 1', static::COLUMN_WORKFLOW),
            static::COLUMN_SEVERITY => sprintf('`%s` tinyint(3) unsigned NOT NULL DEFAULT 1', static::COLUMN_SEVERITY),
            static::COLUMN_CREATED_AT => sprintf('`%s` datetime DEFAULT NULL', static::COLUMN_CREATED_AT),
            static::COLUMN_CREATED_BY => sprintf('`%s` int(20) NULL', static::COLUMN_CREATED_BY),
            static::COLUMN_MODIFIED_AT => sprintf('`%s` datetime DEFAULT NULL', static::COLUMN_MODIFIED_AT),
            static::COLUMN_MODIFIED_BY => sprintf('`%s` int(20) DEFAULT NULL', static::COLUMN_MODIFIED_BY),
            static::COLUMN_DELETED_AT => sprintf('`%s` datetime DEFAULT NULL', static::COLUMN_DELETED_AT),
            static::COLUMN_DELETED_BY => sprintf('`%s` int(20) DEFAULT NULL', static::COLUMN_DELETED_BY),
        ];
    }

    /**
     * Brings an existing table to the current column types and indexes (idempotent, one cheap
     * information_schema lookup when nothing has to change).
     */
    public function migrateTableQltodo(): self
    {
        $db = $this->getDb();
        $table = static::getTable();

        $statement = $db->prepare('SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $statement->execute([$this->getDatabase(), $table]);
        $current = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $current[$row['COLUMN_NAME']] = [strtolower($row['DATA_TYPE']), $row['CHARACTER_MAXIMUM_LENGTH'] === null ? null : (int) $row['CHARACTER_MAXIMUM_LENGTH']];
        }

        foreach (static::COLUMN_TYPES as $column => $expected) {
            if (!isset($current[$column]) || $current[$column] === $expected) {
                continue;
            }
            try {
                // values that cannot be converted would make the MODIFY fail in strict SQL mode
                if ('tinyint' === $expected[0]) {
                    $db->exec(sprintf("UPDATE `%s` SET `%s` = '1' WHERE `%s` IS NULL OR `%s` NOT REGEXP '^[0-9]{1,3}$' OR CAST(`%s` AS UNSIGNED) > 255", $table, $column, $column, $column, $column));
                } elseif ('int' === $expected[0]) {
                    $db->exec(sprintf("UPDATE `%s` SET `%s` = NULL WHERE `%s` NOT REGEXP '^[0-9]{1,9}$'", $table, $column, $column));
                }
                $db->exec(sprintf('ALTER TABLE `%s` MODIFY %s', $table, static::$definition[$column]));
            } catch (PDOException $e) {
                // the module keeps working with the old column type; retried on the next request
            }
        }

        $statement = $db->prepare('SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $statement->execute([$this->getDatabase(), $table]);
        $indexes = $statement->fetchAll(PDO::FETCH_COLUMN);
        foreach (static::INDEXES as $index => $column) {
            if (!in_array($index, $indexes, true)) {
                try {
                    $db->exec(sprintf('ALTER TABLE `%s` ADD INDEX `%s` (`%s`)', $table, $index, $column));
                } catch (PDOException $e) {
                    // an index is an optimisation only
                }
            }
        }
        return $this;
    }

    public function getDefinition()
    {
        return static::$definition;
    }

    public function create(string $title = '', string $description = '', string $pageUrl = '', string $menuItemTitle = '', int $menuItemId = 0, int $severity = 1, int $state = 1, int $workflow = 1): int
    {
        $id = $this->addEntry([
            static::COLUMN_TITLE => $title,
            static::COLUMN_DESCRIPTION => $description,
            static::COLUMN_MENU_ITEM_TITLE => $menuItemTitle,
            static::COLUMN_MENU_ITEM_ID => $menuItemId,
            static::COLUMN_STATE => $state,
            static::COLUMN_WORKFLOW => $workflow,
            static::COLUMN_SEVERITY => $severity,
            static::COLUMN_PAGE_URL => $pageUrl,
            static::COLUMN_CREATED_AT => date(static::DB_DATE_FORMAT),
        ]);
        return $id;
    }

    public function delete(int $id): void
    {
        $this->removeEntryById($id);
    }

    public function update(TodoItem $entry): void
    {
        $where = sprintf('id = %s', $entry->id);
        $this->updateEntries([
            QltodoRepository::COLUMN_TITLE => $entry->title,
            QltodoRepository::COLUMN_DESCRIPTION => $entry->description,
            QltodoRepository::COLUMN_SEVERITY => $entry->severity->level,
        ], $where);
    }

    /**
     * @param array $selector
     * @param int $limit
     * @return TodoItem[]
     */
    public function getData(array $selector = [], int $limit = 1000): array
    {
        $selector = !empty($selector)
            ? $selector
            : [
                static::COLUMN_ID,
                static::COLUMN_TITLE,
                static::COLUMN_DESCRIPTION,
                static::COLUMN_MENU_ITEM_TITLE,
                static::COLUMN_MENU_ITEM_ID,
                static::COLUMN_STATE,
                static::COLUMN_WORKFLOW,
                static::COLUMN_SEVERITY,
                static::COLUMN_PAGE_URL,
                static::COLUMN_CREATED_AT,
            ];
        $data = parent::getData($selector, $limit);
        return array_map(fn($item) => $this->convertToTodoItem($item), $data);
    }

    /**
     * @param array $selector
     * @param int $limit
     * @param string $pageUrl
     * @param int $menuItemId
     * @return TodoItem[]
     */
    public function getCurrent(array $selector = [], int $limit = 1000, string $pageUrl = '', int $menuItemId = 0): array
    {
        $selector = !empty($selector)
            ? $selector
            : [
                static::COLUMN_ID,
                static::COLUMN_TITLE,
                static::COLUMN_DESCRIPTION,
                static::COLUMN_MENU_ITEM_TITLE,
                static::COLUMN_MENU_ITEM_ID,
                static::COLUMN_STATE,
                static::COLUMN_WORKFLOW,
                static::COLUMN_SEVERITY,
                static::COLUMN_PAGE_URL,
                static::COLUMN_CREATED_AT,
            ];
        $this->setWhere(
            sprintf('%s="%s" OR %s=%s', static::COLUMN_PAGE_URL, $pageUrl, static::COLUMN_MENU_ITEM_ID, $menuItemId),
        );
        $data = parent::getData($selector, $limit);
        return array_map(fn($item) => $this->convertToTodoItem($item), $data);
    }

    public function getEntryById(int $id): ?TodoItem
    {
        $this->setWhere(sprintf('id = %s', $id));
        $data = parent::getData([], 1);
        if (empty($data)) {
            return null;
        }
        return $this->convertToTodoItem($data[0]);
    }

    public function getTable(): string
    {
        return static::$table;
    }

    private function convertToTodoItem($item): TodoItem
    {
        $todoItem = new TodoItem();
        $todoItem->id = (int) ($item['id'] ?? 0);
        $todoItem->title = $item['title'];
        $todoItem->description = $item['description'];
        $todoItem->page_url = (string) ($item['page_url'] ?? '');
        $todoItem->state = (int) ($item['state'] ?? 1);
        $todoItem->created_at = !empty($item['created_at']) ? new DateTimeImmutable($item['created_at']) : null;
        $todoItem->severity = new SeverityItem((int) ($item['severity'] ?? 1));
        $todoItem->menu_item_title = (string)$item['menu_item_title'] ?? '';
        $todoItem->menu_item_id = (int)$item['menu_item_id'] ?? 0;
        return $todoItem;
    }
}