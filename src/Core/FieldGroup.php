<?php

namespace ACF\Core;

use PDO;
use ACF\Exceptions\ACFException;

/**
 * FieldGroup
 *
 * A field group bundles related fields together and attaches them to
 * an entity type (e.g. "product", "post", "user"). Most apps create
 * field groups once during setup/migration, then just read fields
 * and values at runtime.
 */
class FieldGroup
{
    public static function create(array $data): int
    {
        self::assertRequired($data, ['title', 'entity_type']);

        $slug = $data['slug'] ?? self::slugify($data['title']);

        $sql = "INSERT INTO acf_field_groups
                    (title, slug, entity_type, description, menu_order, active)
                VALUES
                    (:title, :slug, :entity_type, :description, :menu_order, :active)";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([
            ':title'       => $data['title'],
            ':slug'        => $slug,
            ':entity_type' => $data['entity_type'],
            ':description' => $data['description'] ?? null,
            ':menu_order'  => $data['menu_order'] ?? 0,
            ':active'      => isset($data['active']) ? (int) $data['active'] : 1,
        ]);

        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $existing = self::find($id);
        if (!$existing) {
            throw new ACFException("Field group #{$id} not found.");
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['title', 'slug', 'entity_type', 'description', 'menu_order', 'active'] as $key) {
            if (array_key_exists($key, $data)) {
                $fields[] = "{$key} = :{$key}";
                $params[":{$key}"] = $data[$key];
            }
        }

        if (empty($fields)) {
            return true;
        }

        $sql = "UPDATE acf_field_groups SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = Database::getConnection()->prepare($sql);

        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        // Cascades to acf_fields and acf_field_values via FK constraints.
        $stmt = Database::getConnection()->prepare("DELETE FROM acf_field_groups WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare("SELECT * FROM acf_field_groups WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::getConnection()->prepare("SELECT * FROM acf_field_groups WHERE slug = :slug");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Get all active field groups attached to a given entity type,
     * ordered for display.
     */
    public static function forEntityType(string $entityType): array
    {
        $sql = "SELECT * FROM acf_field_groups
                WHERE entity_type = :entity_type AND active = 1
                ORDER BY menu_order ASC, id ASC";

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([':entity_type' => $entityType]);

        return $stmt->fetchAll();
    }

    public static function all(): array
    {
        $stmt = Database::getConnection()->query("SELECT * FROM acf_field_groups ORDER BY menu_order ASC, id ASC");
        return $stmt->fetchAll();
    }

    private static function assertRequired(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (empty($data[$key])) {
                throw new ACFException("Field group requires a '{$key}' value.");
            }
        }
    }

    private static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}
