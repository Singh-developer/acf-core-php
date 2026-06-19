<?php

namespace ACF\Core;

/**
 * UploadConfig
 *
 * Tells File/Image field types where on disk to store uploads and
 * what public URL prefix to use when displaying them. Configure once
 * at boot time alongside Database::configure().
 */
class UploadConfig
{
    private static $basePath = null;
    private static $baseUrl = '/uploads/acf';

    /**
     * @param array $config ['base_path' => absolute filesystem dir, 'base_url' => public URL prefix]
     */
    public static function configure(array $config): void
    {
        if (isset($config['base_path'])) {
            self::$basePath = rtrim($config['base_path'], '/');
        }
        if (isset($config['base_url'])) {
            self::$baseUrl = rtrim($config['base_url'], '/');
        }
    }

    public static function getBasePath(): string
    {
        if (self::$basePath === null) {
            self::$basePath = rtrim(getcwd(), '/') . '/uploads/acf';
        }
        return self::$basePath;
    }

    public static function getBaseUrl(): string
    {
        return self::$baseUrl;
    }
}
