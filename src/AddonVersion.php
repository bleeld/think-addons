<?php

declare(strict_types=1);

namespace think\addons;

/**
 * 插件版本管理类
 * 
 * 功能：
 * - 版本比较
 * - 升级检测
 * - 版本约束检查
 * - 升级钩子管理
 */
class AddonVersion
{
    /**
     * 比较两个版本号
     * 
     * @return int -1 如果 v1 < v2, 0 如果相等, 1 如果 v1 > v2
     */
    public static function compare(string $v1, string $v2): int
    {
        return version_compare($v1, $v2);
    }

    /**
     * 检查是否需要升级
     */
    public static function needsUpgrade(string $currentVersion, string $newVersion): bool
    {
        return version_compare($currentVersion, $newVersion, '<');
    }

    /**
     * 检查版本是否满足约束
     * 
     * 约束格式：
     * - ">=1.0.0"
     * - "^1.0.0" (兼容版本 1.x)
     * - "~1.0.0" (近似版本 1.0.x)
     * - "1.0.0 - 2.0.0" (范围)
     */
    public static function satisfies(string $version, string $constraint): bool
    {
        $constraint = trim($constraint);

        // 处理 ^ 约束（兼容主版本）
        if (strpos($constraint, '^') === 0) {
            $baseVersion = substr($constraint, 1);
            $parts = explode('.', $baseVersion);
            $major = (int) $parts[0];
            $nextMajor = $major + 1;
            
            return version_compare($version, $baseVersion, '>=') 
                && version_compare($version, "{$nextMajor}.0.0", '<');
        }

        // 处理 ~ 约束（近似版本）
        if (strpos($constraint, '~') === 0) {
            $baseVersion = substr($constraint, 1);
            $parts = explode('.', $baseVersion);
            $major = (int) $parts[0];
            $minor = isset($parts[1]) ? (int) $parts[1] : 0;
            $nextMinor = $minor + 1;
            
            return version_compare($version, $baseVersion, '>=') 
                && version_compare($version, "{$major}.{$nextMinor}.0", '<');
        }

        // 处理范围约束
        if (strpos($constraint, ' - ') !== false) {
            [$min, $max] = explode(' - ', $constraint);
            return version_compare($version, trim($min), '>=') 
                && version_compare($version, trim($max), '<=');
        }

        // 处理简单比较约束
        if (preg_match('/^([<>=!]+)(.+)$/', $constraint, $matches)) {
            return version_compare($version, trim($matches[2]), $matches[1]);
        }

        // 精确版本比较
        return version_compare($version, $constraint, '==');
    }

    /**
     * 获取版本信息
     */
    public static function getInfo(string $addon): array
    {
        $dir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR;
        $info = Addons::getInfoFromFile($dir);
        
        return [
            'name'           => $addon,
            'version'        => $info['version'] ?? '0.0.0',
            'min_php'        => $info['min_php'] ?? '8.0.0',
            'dependencies'   => $info['dependencies'] ?? [],
            'require_addons' => $info['require_addons'] ?? [],
        ];
    }

    /**
     * 检查 PHP 版本兼容性
     */
    public static function checkPhpVersion(string $minPhp): bool
    {
        return version_compare(PHP_VERSION, $minPhp, '>=');
    }

    /**
     * 检查依赖插件版本
     */
    public static function checkDependencies(array $dependencies): array
    {
        $results = [
            'satisfied' => [],
            'unsatisfied' => [],
        ];

        foreach ($dependencies as $addon => $constraint) {
            $info = self::getInfo($addon);
            $currentVersion = $info['version'];
            
            if (self::satisfies($currentVersion, $constraint)) {
                $results['satisfied'][] = [
                    'addon' => $addon,
                    'required' => $constraint,
                    'current' => $currentVersion,
                ];
            } else {
                $results['unsatisfied'][] = [
                    'addon' => $addon,
                    'required' => $constraint,
                    'current' => $currentVersion,
                ];
            }
        }

        return $results;
    }

    /**
     * 执行升级钩子
     */
    public static function runUpgradeHooks(string $addon, string $fromVersion, string $toVersion): bool
    {
        $dir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR;
        $upgradeFile = $dir . 'upgrade.php';
        
        if (!is_file($upgradeFile)) {
            return true;
        }

        $upgrades = include $upgradeFile;
        if (!is_array($upgrades)) {
            return true;
        }

        foreach ($upgrades as $version => $callback) {
            // 只执行从 fromVersion 到 toVersion 之间的升级
            if (version_compare($version, $fromVersion, '>') && version_compare($version, $toVersion, '<=')) {
                if (is_callable($callback)) {
                    $result = $callback($fromVersion, $toVersion);
                    if ($result === false) {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
