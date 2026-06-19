-- =====================================================================
-- Advanced Custom Fields for Core PHP — Database Schema
-- =====================================================================
-- Run this once to set up the plugin's tables.
-- Uses InnoDB + utf8mb4 for full Unicode and foreign key support.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- acf_field_groups
-- A "field group" is a named bundle of fields attached to one entity
-- type (e.g. "post", "product", "user", "service", or any custom
-- string your app uses to identify a content type).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `acf_field_groups` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`         VARCHAR(191)  NOT NULL,
    `slug`          VARCHAR(191)  NOT NULL,
    `entity_type`   VARCHAR(100)  NOT NULL COMMENT 'e.g. post, product, user, page, service',
    `description`   TEXT          NULL,
    `menu_order`    INT           NOT NULL DEFAULT 0,
    `active`        TINYINT(1)    NOT NULL DEFAULT 1,
    `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_group_slug` (`slug`),
    KEY `idx_entity_type` (`entity_type`),
    KEY `idx_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- acf_fields
-- Individual field definitions belonging to a field group.
-- `options` and `validation_rules` are stored as JSON so each field
-- type can carry its own configuration (choices, min/max, etc.)
-- without needing a new column for every field type.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `acf_fields` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `field_group_id`    INT UNSIGNED NOT NULL,
    `label`             VARCHAR(191)  NOT NULL,
    `name`              VARCHAR(191)  NOT NULL COMMENT 'machine-readable key used to read/write values',
    `type`              VARCHAR(50)   NOT NULL COMMENT 'text, textarea, number, email, url, select, checkbox, radio, file, image, date, richtext',
    `instructions`      VARCHAR(500)  NULL,
    `placeholder`       VARCHAR(255)  NULL,
    `default_value`     TEXT          NULL,
    `options`           JSON          NULL COMMENT 'choices for select/radio/checkbox, accept attr for file/image, etc.',
    `validation_rules`  JSON          NULL COMMENT 'e.g. {"required":true,"min":1,"max":100,"pattern":"..."}',
    `required`          TINYINT(1)    NOT NULL DEFAULT 0,
    `menu_order`        INT           NOT NULL DEFAULT 0,
    `active`            TINYINT(1)    NOT NULL DEFAULT 1,
    `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_field_name_per_group` (`field_group_id`, `name`),
    KEY `idx_field_group` (`field_group_id`),
    KEY `idx_type` (`type`),
    CONSTRAINT `fk_field_group`
        FOREIGN KEY (`field_group_id`) REFERENCES `acf_field_groups` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- acf_field_values
-- Stores the actual saved value of a field for a specific entity
-- (e.g. field_id=5 for entity_type='product', entity_id=42).
-- File/image fields store the relative file path here as plain text.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `acf_field_values` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `field_id`      INT UNSIGNED    NOT NULL,
    `entity_type`   VARCHAR(100)    NOT NULL,
    `entity_id`     BIGINT UNSIGNED NOT NULL,
    `value`         LONGTEXT        NULL,
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_value_per_entity` (`field_id`, `entity_type`, `entity_id`),
    KEY `idx_entity_lookup` (`entity_type`, `entity_id`),
    CONSTRAINT `fk_value_field`
        FOREIGN KEY (`field_id`) REFERENCES `acf_fields` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
