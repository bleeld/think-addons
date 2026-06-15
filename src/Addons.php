<?php
declare(strict_types=1);
namespace think\addons;

use think\facade\Db;
use think\facade\Cache;

/**
 * 插件管理类
 */
class Addons
{
    /**
     * 过滤插件名称（防止路径穿越攻击）
     * @param string $name 插件名称
     * @return string 过滤后的名称
     * @throws \InvalidArgumentException
     */
    public static function sanitizeName(string $name): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        if (empty($name)) {
            throw new \InvalidArgumentException('Invalid addon name');
        }
        return $name;
    }

    /**
     * 验证插件目录是否存在
     * @param string $name 插件名称
     * @return string 插件目录路径
     * @throws \InvalidArgumentException
     */
    private static function validateAddonPath(string $name): string
    {
        $name = self::sanitizeName($name);
        $addonPath = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name;
        
        if (!is_dir($addonPath)) {
            throw new \InvalidArgumentException("Addon directory not found: {$name}");
        }
        
        return $addonPath;
    }

    /**
     * 验证 SQL 安全性（禁止危险操作）
     * @param string $sql SQL 内容
     * @return bool
     */
    private static function validateSql(string $sql): bool
    {
        $sql = strtoupper(trim($sql));
        
        // 禁止的危险操作
        $forbidden = [
            'DROP DATABASE',
            'DROP SCHEMA',
            'TRUNCATE',
            'GRANT',
            'REVOKE',
            'CREATE USER',
            'ALTER USER',
            'LOAD_FILE',
            'INTO OUTFILE',
            'INTO DUMPFILE',
        ];
        
        foreach ($forbidden as $pattern) {
            if (strpos($sql, $pattern) !== false) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * 检测插件结构类型
     * @param string $dir 插件目录
     * @param string $appStructure info 配置中的结构类型
     * @return string 'single' 或 'multi'
     */
    public static function detectStructure(string $dir, string $appStructure = 'auto'): string
    {
        if ($appStructure === 'single') {
            return 'single';
        }

        if ($appStructure === 'multi') {
            return 'multi';
        }

        // auto: 检查插件根目录下是否直接存在 controller 目录
        if (is_dir($dir . DIRECTORY_SEPARATOR . 'controller')) {
            return 'single';
        }

        return 'multi';
    }

    /**
     * 获取插件配置
     * @param string $name 插件名称
     * @return array
     */
    public static function getConfig(string $name): array
    {
        $name = self::sanitizeName($name);
        $cacheKey = 'addon_config_' . $name;
        $config = Cache::get($cacheKey);
        
        if ($config === false) {
            $configFile = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR . 'config.php';
            if (is_file($configFile)) {
                $config = include $configFile;
            } else {
                $config = [];
            }
            
            // 从数据库获取覆盖配置
            try {
                $dbConfig = Db::name('addons_config')
                    ->where('addon_name', $name)
                    ->column('config_value', 'config_key');
                
                if (!empty($dbConfig)) {
                    $config = array_merge($config, $dbConfig);
                }
            } catch (\Exception $e) {
                // 忽略数据库错误
            }
            
            Cache::set($cacheKey, $config, 3600);
        }
        
        return $config ?: [];
    }

    /**
     * 设置插件配置
     * @param string $name 插件名称
     * @param array $config 配置数据
     * @return bool
     */
    public static function setConfig(string $name, array $config): bool
    {
        try {
            $name = self::sanitizeName($name);
            
            // 保存到数据库
            foreach ($config as $key => $value) {
                $exists = Db::name('addons_config')
                    ->where('addon_name', $name)
                    ->where('config_key', $key)
                    ->find();
                
                if ($exists) {
                    Db::name('addons_config')
                        ->where('id', $exists['id'])
                        ->update([
                            'config_value' => is_array($value) ? json_encode($value) : $value,
                            'update_time' => time(),
                        ]);
                } else {
                    Db::name('addons_config')->insert([
                        'addon_name' => $name,
                        'config_key' => $key,
                        'config_value' => is_array($value) ? json_encode($value) : $value,
                        'create_time' => time(),
                        'update_time' => time(),
                    ]);
                }
            }
            
            // 清除缓存
            Cache::delete('addon_config_' . $name);
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 从文件路径读取插件信息
     * @param string $dir 插件目录路径
     * @return array|null 成功返回配置数组，失败返回 null
     */
    public static function getInfoFromFile(string $dir): ?array
    {
        $jsonFile = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'info.json';
        $iniFile = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'info.ini';
        
        if (is_file($jsonFile)) {
            $info = json_decode(file_get_contents($jsonFile), true);
            return $info ?: null;
        }
        
        if (is_file($iniFile)) {
            $info = parse_ini_file($iniFile, true);
            return $info ?: null;
        }
        
        return null;
    }

    /**
     * 获取插件信息
     * @param string $name 插件名称
     * @return array
     */
    public static function getInfo(string $name): array
    {
        $name = self::sanitizeName($name);
        $dir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name;
        return self::getInfoFromFile($dir) ?: [];
    }

    /**
     * 检查插件是否安装
     * @param string $name 插件名称
     * @return bool
     */
    public static function isInstalled(string $name): bool
    {
        try {
            $name = self::sanitizeName($name);
            return !empty(self::getInfo($name));
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }

    /**
     * 检查插件是否启用
     * @param string $name 插件名称
     * @return bool
     */
    public static function isEnabled(string $name): bool
    {
        try {
            $name = self::sanitizeName($name);
            $disabledFile = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR . '.disabled';
            return !is_file($disabledFile);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }

    /**
     * 获取所有已安装的插件
     * @return array
     */
    public static function getInstalledAddons(): array
    {
        $addonsPath = root_path() . 'addons' . DIRECTORY_SEPARATOR;
        if (!is_dir($addonsPath)) {
            return [];
        }
        
        $addons = [];
        $dirs = glob($addonsPath . '*', GLOB_ONLYDIR);
        
        foreach ($dirs as $dir) {
            $name = basename($dir);
            $info = self::getInfoFromFile($dir);
            
            if ($info) {
                $info['installed'] = true;
                $info['enabled'] = !is_file($dir . DIRECTORY_SEPARATOR . '.disabled');
                $addons[$name] = $info;
            }
        }
        
        return $addons;
    }

    /**
     * 执行 SQL 文件（支持多语句，按分号拆分逐条执行）
     * @param string $sqlFile SQL 文件路径
     * @return bool
     */
    private static function executeSqlFile(string $sqlFile): bool
    {
        $sql = file_get_contents($sqlFile);
        if (empty($sql)) {
            return true;
        }
        
        // SQL 安全检查
        if (!self::validateSql($sql)) {
            return false;
        }
        
        // 按分号拆分，过滤空语句
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($s) { return !empty($s); }
        );
        
        foreach ($statements as $statement) {
            // 跳过纯注释
            $stripped = preg_replace('/(--[^\n]*|\/\*.*?\*\/)/s', '', $statement);
            if (empty(trim($stripped))) {
                continue;
            }
            Db::execute($statement);
        }
        
        return true;
    }

    /**
     * 安装插件
     * @param string $name 插件名称
     * @return bool
     */
    public static function install(string $name): bool
    {
        try {
            $addonPath = self::validateAddonPath($name);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
        
        // 执行安装脚本
        $installFile = $addonPath . DIRECTORY_SEPARATOR . 'install.sql';
        if (is_file($installFile)) {
            try {
                if (!self::executeSqlFile($installFile)) {
                    return false;
                }
            } catch (\Exception $e) {
                return false;
            }
        }
        
        // 清除缓存
        Cache::delete('addon_config_' . $name);
        
        return true;
    }

    /**
     * 卸载插件
     * @param string $name 插件名称
     * @return bool
     */
    public static function uninstall(string $name): bool
    {
        try {
            $addonPath = self::validateAddonPath($name);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
        
        // 执行卸载脚本
        $uninstallFile = $addonPath . DIRECTORY_SEPARATOR . 'uninstall.sql';
        if (is_file($uninstallFile)) {
            try {
                self::executeSqlFile($uninstallFile);
            } catch (\Exception $e) {
                // 忽略错误
            }
        }
        
        // 清除缓存
        Cache::delete('addon_config_' . $name);
        
        return true;
    }

    /**
     * 启用插件
     * @param string $name 插件名称
     * @return bool
     */
    public static function enable(string $name): bool
    {
        try {
            $addonPath = self::validateAddonPath($name);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
        
        $disabledFile = $addonPath . DIRECTORY_SEPARATOR . '.disabled';
        if (is_file($disabledFile)) {
            unlink($disabledFile);
        }
        
        // 仅清除该插件相关缓存
        Cache::delete('addon_config_' . $name);
        
        return true;
    }

    /**
     * 禁用插件
     * @param string $name 插件名称
     * @return bool
     */
    public static function disable(string $name): bool
    {
        try {
            $addonPath = self::validateAddonPath($name);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
        
        $disabledFile = $addonPath . DIRECTORY_SEPARATOR . '.disabled';
        file_put_contents($disabledFile, '');
        
        // 仅清除该插件相关缓存
        Cache::delete('addon_config_' . $name);
        
        return true;
    }
}
