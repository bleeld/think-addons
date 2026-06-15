<?php

declare(strict_types=1);

namespace think\addons;

use think\facade\Filesystem;

/**
 * 插件静态资源管理类
 * 
 * 功能：
 * - 插件静态资源发布到 public 目录
 * - 资源版本管理（添加版本号防缓存）
 * - 资源 URL 生成
 */
class AddonAsset
{
    /**
     * 发布插件静态资源到 public 目录
     */
    public static function publish(string $addon): bool
    {
        $sourceDir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR;
        $targetDir = root_path() . 'public' . DIRECTORY_SEPARATOR . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR;

        if (!is_dir($sourceDir)) {
            return false;
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        return self::copyDirectory($sourceDir, $targetDir);
    }

    /**
     * 删除已发布的资源
     */
    public static function unpublish(string $addon): bool
    {
        $targetDir = root_path() . 'public' . DIRECTORY_SEPARATOR . 'addons' . DIRECTORY_SEPARATOR . $addon;
        
        if (!is_dir($targetDir)) {
            return true;
        }

        return self::deleteDirectory($targetDir);
    }

    /**
     * 获取资源 URL
     */
    public static function url(string $addon, string $path, bool $withVersion = true): string
    {
        $path = ltrim($path, '/');
        $url = '/addons/' . $addon . '/' . $path;

        if ($withVersion) {
            $info = Addons::getInfoFromFile(root_path() . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR);
            $version = $info['version'] ?? '1.0.0';
            $url .= '?v=' . $version;
        }

        return $url;
    }

    /**
     * 获取 CSS 标签
     */
    public static function css(string $addon, string $path): string
    {
        $url = self::url($addon, $path);
        return '<link rel="stylesheet" href="' . $url . '">';
    }

    /**
     * 获取 JS 标签
     */
    public static function js(string $addon, string $path): string
    {
        $url = self::url($addon, $path);
        return '<script src="' . $url . '"></script>';
    }

    /**
     * 获取图片 URL
     */
    public static function img(string $addon, string $path): string
    {
        return self::url($addon, $path, false);
    }

    /**
     * 检查资源是否已发布
     */
    public static function isPublished(string $addon): bool
    {
        $targetDir = root_path() . 'public' . DIRECTORY_SEPARATOR . 'addons' . DIRECTORY_SEPARATOR . $addon;
        return is_dir($targetDir);
    }

    /**
     * 递归复制目录
     */
    protected static function copyDirectory(string $source, string $target): bool
    {
        if (!is_dir($source)) {
            return false;
        }

        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }

        $files = new \DirectoryIterator($source);
        foreach ($files as $file) {
            if ($file->isDot()) continue;

            $sourcePath = $source . DIRECTORY_SEPARATOR . $file->getFilename();
            $targetPath = $target . DIRECTORY_SEPARATOR . $file->getFilename();

            if ($file->isDir()) {
                self::copyDirectory($sourcePath, $targetPath);
            } else {
                copy($sourcePath, $targetPath);
            }
        }

        return true;
    }

    /**
     * 递归删除目录
     */
    protected static function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            return true;
        }

        $files = new \DirectoryIterator($dir);
        foreach ($files as $file) {
            if ($file->isDot()) continue;

            $path = $dir . DIRECTORY_SEPARATOR . $file->getFilename();

            if ($file->isDir()) {
                self::deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        return rmdir($dir);
    }
}
