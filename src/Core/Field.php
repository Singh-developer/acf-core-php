<?php

namespace ACF\Core;

use ACF\Exceptions\ACFException;
use ACF\FieldTypes\FieldTypeFactory;

/**
 * Field
 *
 * An individual field definition (e.g. "Price", type "number")
 * belonging to a field group. `options` and `validation_rules` are
 * persisted as JSON and transparently decoded back into arrays.
 */
class Field
{
    public static function create(int $fieldGroupId, array $data): int
    {
        self::assertRequired($data, ['label', 'name', 'type']);

        if (!FieldTypeFactory::isRegistered($data['type'])) {
            throw new ACFException("Unknown field type '{$data['type']}'.");
        }

        $sql = "INSERT INTO acf_fields
                    (field_group_id, label, name, type, instructions, placeholder,
                     default_value, options, validation_rules, required, menu_order, active)
                VALUES
                    (:field_group_id, :label, :name, :type, :instructions, :placeholder,
                     :default_value, :options, :validation_rules, :required, :menu_order, :active)";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([
            ':field_group_id'   => $fieldGroupId,
            ':label'            => $data['label'],
            ':name'             => $data['name'],
            ':type'             => $data['type'],
            ':instructions'     => $data['instructions'] ?? null,
            ':placeholder'      => $data['placeholder'] ?? null,
            ':default_value'    => $data['default_value'] ?? null,
            ':options'          => isset($data['options']) ? json_encode($data['options']) : null,
            ':validation_rules' => isset($data['validation_rules']) ? json_encode($data['validation_rules']) : null,
            ':required'         => isset($data['required']) ? (int) $data['required'] : 0,
            ':menu_order'       => $data['menu_order'] ?? 0,
            ':active'           => isset($data['active']) ? (int) $data['active'] : 1,
        ]);

        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        $simple = ['label', 'name', 'type', 'instructions', 'placeholder', 'default_value', 'required', 'menu_order', 'active'];
        foreach ($simple as $key) {
            if (array_key_exists($key, $data)) {
                $fields[] = "{$key} = :{$key}";
                $params[":{$key}"] = $data[$key];
            }
        }

        foreach (['options', 'validation_rules'] as $jsonKey) {
            if (array_key_exists($jsonKey, $data)) {
                $fields[] = "{$jsonKey} = :{$jsonKey}";
                $params[":{$jsonKey}"] = $data[$jsonKey] === null ? null : json_encode($data[$jsonKey]);
            }
        }

        if (empty($fields)) {
            return true;
        }

        $sql = "UPDATE acf_fields SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = Database::getConnection()->prepare($sql);

        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        // Cascades to acf_field_values via FK constraint.
        $stmt = Database::getConnection()->prepare("DELETE FROM acf_fields WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare("SELECT * FROM acf_fields WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? self::decode($row) : null;
    }

    public static function findByName(int $fieldGroupId, string $name): ?array
    {
        $sql = "SELECT * FROM acf_fields WHERE field_group_id = :group_id AND name = :name";
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([':group_id' => $fieldGroupId, ':name' => $name]);
        $row = $stmt->fetch();

        return $row ? self::decode($row) : null;
    }

    /**
     * All active fields for a given field group, in display order.
     */
    public static function forGroup(int $fieldGroupId): array
    {
        $sql = "SELECT * FROM acf_fields
                WHERE field_group_id = :group_id AND active = 1
                ORDER BY menu_order ASC, id ASC";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([':group_id' => $fieldGroupId]);

        return array_map([self::class, 'decode'], $stmt->fetchAll());
    }

    /**
     * Convenience: all active fields across all active field groups
     * attached to a given entity type (e.g. all "product" fields,
     * regardless of which group they belong to).
     */
    public static function forEntityType(string $entityType): array
    {
        $sql = "SELECT f.* FROM acf_fields f
                INNER JOIN acf_field_groups g ON g.id = f.field_group_id
                WHERE g.entity_type = :entity_type AND g.active = 1 AND f.active = 1
                ORDER BY g.menu_order ASC, f.menu_order ASC, f.id ASC";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([':entity_type' => $entityType]);

        return array_map([self::class, 'decode'], $stmt->fetchAll());
    }

    /**
     * Decode JSON columns back into PHP arrays for easy use.
     */
    private static function decode(array $row): array
    {
        $row['options'] = $row['options'] ? json_decode($row['options'], true) : [];
        $row['validation_rules'] = $row['validation_rules'] ? json_decode($row['validation_rules'], true) : [];
        $row['required'] = (bool) $row['required'];
        $row['active'] = (bool) $row['active'];

        return $row;
    }

    private static function assertRequired(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (empty($data[$key])) {
                throw new ACFException("Field requires a '{$key}' value.");
            }
        }
    }
}
