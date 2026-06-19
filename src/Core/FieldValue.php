<?php

namespace ACF\Core;

/**
 * FieldValue
 *
 * Handles reading and writing the actual saved values for fields
 * against a specific entity (entity_type + entity_id), e.g. the
 * "Price" field for product #42.
 */
class FieldValue
{
    /**
     * Save (insert or update) a single field's value for an entity.
     * Uses "upsert" semantics so callers don't need to check existence first.
     */
    public static function save(int $fieldId, string $entityType, int $entityId, $value): bool
    {
        $sql = "INSERT INTO acf_field_values (field_id, entity_type, entity_id, value)
                VALUES (:field_id, :entity_type, :entity_id, :value)
                ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = CURRENT_TIMESTAMP";

        $stmt = Database::getConnection()->prepare($sql);

        return $stmt->execute([
            ':field_id'    => $fieldId,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':value'       => $value,
        ]);
    }

    /**
     * Get the raw stored value for a single field on an entity.
     * Returns null if no value has been saved.
     */
    public static function get(int $fieldId, string $entityType, int $entityId)
    {
        $sql = "SELECT value FROM acf_field_values
                WHERE field_id = :field_id AND entity_type = :entity_type AND entity_id = :entity_id";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([
            ':field_id'    => $fieldId,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
        ]);

        $row = $stmt->fetch();
        return $row ? $row['value'] : null;
    }

    /**
     * Get all stored raw values for an entity, keyed by field_id.
     *
     * @return array<int,string> field_id => raw value
     */
    public static function getAllForEntity(string $entityType, int $entityId): array
    {
        $sql = "SELECT field_id, value FROM acf_field_values
                WHERE entity_type = :entity_type AND entity_id = :entity_id";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([':entity_type' => $entityType, ':entity_id' => $entityId]);

        $values = [];
        foreach ($stmt->fetchAll() as $row) {
            $values[(int) $row['field_id']] = $row['value'];
        }

        return $values;
    }

    public static function delete(int $fieldId, string $entityType, int $entityId): bool
    {
        $sql = "DELETE FROM acf_field_values
                WHERE field_id = :field_id AND entity_type = :entity_type AND entity_id = :entity_id";

        $stmt = Database::getConnection()->prepare($sql);

        return $stmt->execute([
            ':field_id'    => $fieldId,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
        ]);
    }

    /**
     * Delete every stored value for an entity (e.g. when the entity itself is deleted).
     */
    public static function deleteAllForEntity(string $entityType, int $entityId): bool
    {
        $sql = "DELETE FROM acf_field_values WHERE entity_type = :entity_type AND entity_id = :entity_id";
        $stmt = Database::getConnection()->prepare($sql);

        return $stmt->execute([':entity_type' => $entityType, ':entity_id' => $entityId]);
    }
}
