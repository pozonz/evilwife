<?php

namespace Pozo\EvilWife\Domain\Repository;

use Cocur\Slugify\Slugify;
use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Service\ModelService;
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

    static public function getById(Connection $connection, $id)
    {
        return static::data($connection, [
            'whereSql' => 'id = ?',
            'params' => [$id],
            'oneOrNull' => true,
        ]);
    }

    /**
     * @return \stdClass
     */
    public function jsonSerialize()
    {
        $json = new \stdClass();

        $data = $this->_getReflectionData();

        $fields = array_keys($data->fields);
        foreach ($fields as $field) {
            $json->{$field} = $this->{$field};
        }

        foreach ($data->methods as $method) {
            $methodName = $method->getName();
            if (strpos($methodName, '_json') === 0) {
                $json->{$methodName} = $this->$methodName();
                if ($json->{$methodName} instanceof \JsonSerializable) {
                    $json->{$methodName} = $json->{$methodName}->jsonSerialize();
                }
            }
        }

        return $json;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function unserialize(array $data): void
    {
        foreach (array_keys($this->_getReflectionData()->fields) as $field) {
            if ($field === 'id' || !array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            $this->{$field} = is_array($value) ? json_encode(array_values($value)) : $value;
        }
    }

    /**
     * @return object
     */
    public function _getReflectionData()
    {
        $properties = [];
        $methods = [];

        $rc = $this->_getReflectionClass();
        do {
            $properties = array_merge($rc->getProperties(), $properties);
            $methods = array_merge($rc->getMethods(), $methods);

            $rc = $rc->getParentClass();
        } while ($rc);

        $fields = [];
        foreach ($properties as $property) {
            $comment = $property->getDocComment();
            preg_match('/#pz(\ )+(.*)/', $comment, $matches);
            if (count($matches) == 3) {
                $fields[$property->getName()] = $matches[2];
            }
        }

        return (object)[
            'properties' => $properties,
            'methods' => $methods,
            'fields' => $fields,
        ];
    }

    /**
     * @return \ReflectionClass
     * @throws \ReflectionException
     */
    public function _getReflectionClass()
    {
        return new \ReflectionClass(get_called_class());
    }

    /**
     * @param $connection
     * @return mixed
     */
    public static function getModel($connection)
    {
        $className = UtilsService::basename(get_called_class());

        return ModelService::service()->modelFromClass($className);
    }

    private static function tableName(Model $model): string
    {
        return (new Slugify(['trim' => false]))->slugify($model->className, '_');
    }

    /**
     * @return array<string, string>
     */
    private static function tableColumns(Model $model): array
    {
        $columns = [];
        $reflection = new \ReflectionClass(get_called_class());
        do {
            foreach ($reflection->getProperties() as $property) {
                $name = $property->getName();
                if ($name !== 'id' && !str_starts_with($name, '_')) {
                    continue;
                }
                $comment = $property->getDocComment();
                if (!is_string($comment) || !preg_match('/#pz(\ )+(.*)/', $comment, $matches)) {
                    continue;
                }
                $columns[$name] = $matches[2];
            }
            $reflection = $reflection->getParentClass();
        } while ($reflection);

        foreach ($model->fields as $field) {
            if (!$field instanceof ModelField || $field->field === '') {
                continue;
            }
            $columns[$field->field] = 'text COLLATE utf8mb4_unicode_ci NULL';
        }

        return $columns;
    }

    /**
     * @param Connection $connection
     * @param array $options
     * @return array|null
     */
    static public function data(Connection $connection, $options = [])
    {
        /** @var Model $model */
        $model = static::getModel($connection);
        $tableName = static::tableName($model);
        $fields = array_keys(static::tableColumns($model));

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
     * @return string|null
     * @throws \Doctrine\DBAL\Driver\Exception
     */
    public function save($options = [])
    {
        /** @var Model $model */
        $model = static::getModel($this->_connection);
        $tableName = static::tableName($model);
        $fields = array_keys(static::tableColumns($model));

        $sql = '';
        $params = [];
        if (!$this->id || (isset($options['forceInsert']) && $options['forceInsert'] == 1)) {

            $sql = "INSERT INTO `{$tableName}` ";
            $part1 = '(';
            $part2 = ' VALUES (';
            foreach ($fields as $field) {
                if ($field == 'id') {
//                    continue;
                }

                $part1 .= "`$field`, ";
                $part2 .= "?, ";
                $params[] = $this->{$field};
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
                $params[] = $this->{$field};
            }
            $sql = rtrim($sql, ', ') . ' WHERE id = ?';
            $params[] = $this->id;

        }

        try {

            $this->_connection->executeStatement($sql, $params);
            if (!$this->id) {
                $this->id = $this->_connection->lastInsertId();
            }

            if (method_exists($this, 'updateManageSearchList')) {
                $this->updateManageSearchList();
            }

            if (method_exists($this, 'updateSiteSearchList')) {
                $this->updateSiteSearchList();
            }

            return $this->id;
        } catch (\Exception $ex) {
            die($ex->getMessage());
        }

        return null;
    }

    /**
     * @return mixed
     */
    public function delete($options = [])
    {
        if (method_exists($this, 'deleteManageSearchList')) {
            $this->deleteManageSearchList($this->id);
        }

        if (method_exists($this, 'deleteSiteSearchList')) {
            $this->deleteSiteSearchList($this->id);
        }

        /** @var Model $model */
        $model = static::getModel($this->_connection);
        $tableName = static::tableName($model);

        $sql = "DELETE FROM `{$tableName}` WHERE id = ?";
        return $this->_connection->executeStatement($sql, [$this->id]);
    }
}