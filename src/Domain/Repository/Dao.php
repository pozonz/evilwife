<?php

namespace Pozo\EvilWife\Domain\Repository;

use Cocur\Slugify\Slugify;
use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Ramsey\Uuid\Uuid;

abstract class Dao implements \JsonSerializable
{
    /**
     * @var Connection
     */
    public $_connection;

    /**
     * #pz int(11) NOT NULL AUTO_INCREMENT
     */
    public $id;

    /**
     * #pz varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL
     */
    public $_uniqid;

    /**
     * #pz varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL
     */
    public $_slug;

    /**
     * #pz tinyint(1) NULL DEFAULT 0
     */
    public $_status;

    /**
     * #pz int(11) NOT NULL DEFAULT 0
     */
    public $_rank;

    /**
     * #pz datetime NULL
     */
    public $_added;

    /**
     * #pz datetime NULL
     */
    public $_modified;

    /**
     * #pz datetime NULL
     */
    public $_publishFrom;

    /**
     * #pz datetime NULL
     */
    public $_publishTo;

    /**
     * #pz int(11) NULL DEFAULT 0
     */
    public $_userId;

    /**
     * BaseTrait constructor.
     * @param Connection $connection
     */
    public function __construct(Connection $connection)
    {
        $this->_connection = $connection;

        $this->_uniqid = $this->_uniqid ?: Uuid::uuid4()->toString();
        $this->_status = 1;
        $this->_rank = 0;
        $this->_added = date('Y-m-d H:i:s');
        $this->_modified = date('Y-m-d H:i:s');
    }

    /**
     * @param Connection $connection
     * @param int $id
     * @return array|null
     * @throws \Doctrine\DBAL\Driver\Exception
     */
    static public function getById(Connection $connection, $id)
    {
        return static::data($connection, [
            'whereSql' => 'm.id = ?',
            'params' => [$id],
            'oneOrNull' => 1,
        ]);
    }

    /**
     * @return \stdClass
     */
    public function jsonSerialize(): \stdClass
    {
        $json = new \stdClass();

        $className = (new \ReflectionClass(static::class))->getShortName();
        $model = UtilsService::getModelByClass($className);
        if (!$model instanceof Model) {
            return $json;
        }

        $widgets = [];
        foreach ($model->fields as $modelField) {
            if ($modelField instanceof ModelField) {
                $widgets[$modelField->field] = $modelField->widget;
            }
        }

        foreach (array_keys(UtilsService::columnsFromModel($model)) as $field) {
            $value = $this->{$field};
            if (($widgets[$field] ?? null) === 'Content blocks') {
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                $json->{$field} = is_array($decoded) ? $decoded : [];
                continue;
            }
            $json->{$field} = $value;
        }

        foreach ((new \ReflectionClass($this))->getMethods() as $method) {
            $methodName = $method->getName();
            if (!str_starts_with($methodName, '_json')) {
                continue;
            }
            $json->{$methodName} = $this->$methodName();
            if ($json->{$methodName} instanceof \JsonSerializable) {
                $json->{$methodName} = $json->{$methodName}->jsonSerialize();
            }
        }

        return $json;
    }

    /**
     * @param array $data
     * @return void
     */
    public function unserialize(array $data): void
    {
        $className = (new \ReflectionClass(static::class))->getShortName();
        $model = UtilsService::getModelByClass($className);
        if (!$model instanceof Model) {
            return;
        }

        foreach (array_keys(UtilsService::columnsFromModel($model)) as $field) {
            if ($field === 'id' || !array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            $this->{$field} = is_array($value) ? json_encode(array_values($value)) : $value;
        }
    }

    /**
     * @param Connection $connection
     * @param array $options
     * @return array|null
     * @throws \Doctrine\DBAL\Driver\Exception
     */
    static public function data(Connection $connection, $options = [])
    {
        $className = (new \ReflectionClass(static::class))->getShortName();
        $model = UtilsService::getModelByClass($className);
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $fields = array_keys(UtilsService::columnsFromModel($model));

        $myClass = get_called_class();
        $implementedInterfaces = class_implements($myClass);

        $options['ignorePreview'] = isset($options['ignorePreview']) ? $options['ignorePreview'] : 0;
        if (in_array('ExWife\\Engine\\Cms\\_Core\\Version\\VersionInterface', $implementedInterfaces) && $options['ignorePreview'] != 1) {
            $path = explode('\\', $myClass);
            $className = array_pop($path);
            $request = $options['request'] ?? Request::createFromGlobals();
            $previewOrmToken = $request->get('__preview_' . strtolower($className));
            if ($previewOrmToken) {
                $options['whereSql'] = 'm._versionUuid = ?';
                $options['params'] = [$previewOrmToken];
                $options['includePreviousVersion'] = 1;
            }
        }

        $options['select'] = isset($options['select']) && !empty($options['select']) ? $options['select'] : 'm.*';
        $options['joins'] = isset($options['joins']) && !empty($options['joins']) ? $options['joins'] : null;
        $options['whereSql'] = isset($options['whereSql']) && !empty($options['whereSql']) ? "({$options['whereSql']})" : null;
        $options['params'] = isset($options['params']) && gettype($options['params']) == 'array' && count($options['params']) ? $options['params'] : [];
        $options['sort'] = isset($options['sort']) && !empty($options['sort']) ? $options['sort'] : 'm._rank';
        $options['order'] = isset($options['order']) && !empty($options['order']) ? $options['order'] : 'ASC';
        $options['groupby'] = isset($options['groupby']) && !empty($options['groupby']) ? $options['groupby'] : null;
        $options['page'] = isset($options['page']) ? $options['page'] : 1;
        $options['limit'] = isset($options['limit']) ? $options['limit'] : 0;
        $options['orm'] = isset($options['orm']) ? $options['orm'] : 1;
        $options['debug'] = isset($options['debug']) ? $options['debug'] : 0;
        $options['idArray'] = isset($options['idArray']) ? $options['idArray'] : 0;
        $options['includePreviousVersion'] = isset($options['includePreviousVersion']) ? $options['includePreviousVersion'] : 0;

        $options['oneOrNull'] = isset($options['oneOrNull']) ? $options['oneOrNull'] == true : false;
        if ($options['oneOrNull']) {
            $options['limit'] = 1;
            $options['page'] = 1;
        }

        $options['count'] = isset($options['count']) ? $options['count'] == true : false;
        if ($options['count']) {
            $options['orm'] = false;
            $options['oneOrNull'] = true;
            $options['select'] = 'COUNT(*) AS count';
            $options['page'] = null;
            $options['limit'] = null;
        }

        $sql = "SELECT {$options['select']} FROM `{$tableName}` AS m";
        $sql .= $options['joins'] ? ' ' . $options['joins'] : '';
        if ($options['includePreviousVersion']) {
            $sql .= $options['whereSql'] ? ' WHERE (' . $options['whereSql'] . ')' : '';
        } else {
            $sql .= ' WHERE (m._publishFrom IS NULL AND m._publishTo IS NULL) ' . ($options['whereSql'] ? ' AND (' . $options['whereSql'] . ')' : '');
        }
        $sql .= $options['groupby'] ? ' GROUP BY ' . $options['groupby'] : '';
        if ($options['sort']) {
            $sql .= " ORDER BY {$options['sort']} {$options['order']}";
        }
        if ($options['limit'] && $options['page']) {
            $sql .= " LIMIT " . (($options['page'] - 1) * $options['limit']) . ", " . $options['limit'];
        }

        if ($options['debug']) {
            while (@ob_end_clean()) ;
            var_dump($sql, $options['params']);
            exit;
        }

        $result = $connection->executeQuery($sql, $options['params'])->fetchAllAssociative();

        if ($options['orm']) {
            $orms = [];
            foreach ($result as $itm) {
                $orm = new $myClass($connection);
                foreach ($fields as $field) {
                    if (array_key_exists($field, $itm)) {
                        $orm->{$field} = $itm[$field];
                    }
                }
                if ($options['idArray']) {
                    $orms[$orm->id] = $orm;
                } else {
                    $orms[] = $orm;
                }
            }
            $result = $orms;
        }

        if ($options['oneOrNull']) {
            $result = reset($result) ?: null;
        }

        return $result;
    }

    /**
     * @param array $options
     * @return int|null
     * @throws \Doctrine\DBAL\Driver\Exception
     */
    public function save($options = [])
    {
        $this->_slug = (new Slugify(['trim' => false]))->slugify($this->title, '_');

        $className = (new \ReflectionClass(static::class))->getShortName();
        $model = UtilsService::getModelByClass($className);
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $fields = array_keys(UtilsService::columnsFromModel($model));

        $sql = '';
        $params = [];
        if (!$this->id || (isset($options['forceInsert']) && $options['forceInsert'] == 1)) {

            $sql = "INSERT INTO `{$tableName}` ";
            $part1 = '(';
            $part2 = ' VALUES (';
            foreach ($fields as $field) {
                if ($field == 'id') {
                   continue;
                }

                $part1 .= "`$field`, ";
                $part2 .= "?, ";
                $params[] = $this->storedValue($field);
            }
            $part1 = rtrim($part1, ', ') . ')';
            $part2 = rtrim($part2, ', ') . ')';
            $sql = $sql . $part1 . $part2;

        } else {

            $sql = "UPDATE `{$tableName}` SET ";
            foreach ($fields as $field) {
                if ($field == 'id') {
                    continue;
                }
                $sql .= "`$field` = ?, ";
                $params[] = $this->storedValue($field);
            }
            $sql = rtrim($sql, ', ') . ' WHERE id = ?';
            $params[] = $this->id;

        }

        try {

            $this->_connection->executeStatement($sql, $params);
            if (!$this->id) {
                $this->id = $this->_connection->lastInsertId();
            }

            return $this->id;
        } catch (\Exception $ex) {
            die($ex->getMessage());
        }

        return null;
    }

    /**
     * @param string $field
     * @return mixed
     */
    private function storedValue(string $field): mixed
    {
        $value = $this->{$field};
        if (!is_array($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array $options
     * @return int|null
     * @throws \Doctrine\DBAL\Driver\Exception
     */
    public function delete($options = [])
    {
        $className = (new \ReflectionClass(static::class))->getShortName();
        $model = UtilsService::getModelByClass($className);
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');

        $sql = "DELETE FROM `{$tableName}` WHERE id = ?";
        return $this->_connection->executeStatement($sql, [$this->id]);
    }
}