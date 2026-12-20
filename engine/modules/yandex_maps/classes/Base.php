<?php
namespace YandexMaps;

if (!defined('DATALIFEENGINE')) {
    die('Hacking attempt!');
}

/**
 * Общий слой работы с MySQL через штатный объект $db DataLife Engine.
 * Не создаёт нового подключения и не зависит от PDO.
 */
abstract class MapBase
{
    protected $db;
    protected $table;
    protected $allowedFields = [];

    public function __construct($database = null)
    {
        if ($database === null) {
            global $db;
            $database = $db;
        }

        if (!is_object($database)) {
            throw new \RuntimeException('Не найден объект БД DLE ($db)');
        }
        if (!defined('PREFIX')) {
            throw new \RuntimeException('Не определена константа PREFIX');
        }

        $this->db = $database;
        $this->table = '`' . PREFIX . '_' . $this->tableSuffix() . '`';
    }

    abstract protected function tableSuffix(): string;

    /** Экранирует значение для SQL (имена полей проверяются отдельно). */
    protected function value($value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value)) {
            return (string)$value;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new \InvalidArgumentException('Некорректное числовое значение');
            }
            return (string)$value;
        }
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Значение SQL должно быть скаляром или null');
        }
        return "'" . $this->db->safesql($value) . "'";
    }

    /** Не даёт передать в INSERT/UPDATE произвольное имя колонки. */
    protected function fields(array $data): array
    {
        if (!$data) {
            throw new \InvalidArgumentException('Пустые данные для записи');
        }
        foreach ($data as $field => $value) {
            if (!in_array($field, $this->allowedFields, true)) {
                throw new \InvalidArgumentException('Недопустимое поле: ' . $field);
            }
        }
        return $data;
    }

    protected function query(string $sql): void
    {
        if ($this->db->query($sql) === false) {
            throw new \RuntimeException('Ошибка выполнения SQL запроса');
        }
    }

    protected function one(string $sql): ?array
    {
        $result = $this->db->super_query($sql);
        return is_array($result) && $result ? $result : null;
    }

    protected function many(string $sql): array
    {
        $result = $this->db->query($sql);
        if ($result === false) {
            throw new \RuntimeException('Не удалось получить список записей');
        }
        $rows = [];
        while ($row = $this->db->get_row($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->one("SELECT * FROM {$this->table} WHERE `id` = {$id} LIMIT 1");
    }

    public function exists(int $id): bool
    {
        return $this->getById($id) !== null;
    }

    public function getAll(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min($limit, 1000));
        $offset = max(0, $offset);
        return $this->many("SELECT * FROM {$this->table} ORDER BY `id` ASC LIMIT {$offset}, {$limit}");
    }

    public function add(array $data): int
    {
        $data = $this->fields($data);
        $columns = [];
        $values = [];
        foreach ($data as $field => $value) {
            $columns[] = '`' . $field . '`';
            $values[] = $this->value($value);
        }
        $this->query("INSERT INTO {$this->table} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ")");
        return (int)$this->db->insert_id();
    }

    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $data = $this->fields($data);
        $assignments = [];
        foreach ($data as $field => $value) {
            $assignments[] = '`' . $field . '` = ' . $this->value($value);
        }
        $this->query("UPDATE {$this->table} SET " . implode(', ', $assignments) . " WHERE `id` = {$id}");
        return true;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->query("DELETE FROM {$this->table} WHERE `id` = {$id}");
        return true;
    }
    public function all(): array { return $this->many("SELECT * FROM {$this->table} ORDER BY id DESC"); }
    public function getDefault(): ?array { return $this->one("SELECT * FROM {$this->table} WHERE is_default=1"); }
    public function findCode(string $code): ?array { return $this->one("SELECT * FROM {$this->table} WHERE code=".$this->value($code)); }
    public function transaction(callable $fn) {
        $this->query('START TRANSACTION');
        try { $this->many("SELECT id FROM {$this->table} ORDER BY id FOR UPDATE"); $out=$fn(); $this->query('COMMIT'); return $out; }
        catch (\Throwable $e) { $this->query('ROLLBACK'); throw $e; }
    }
    public function clearDefault(): void { $this->query("UPDATE {$this->table} SET is_default=0 WHERE is_default=1"); }
}
