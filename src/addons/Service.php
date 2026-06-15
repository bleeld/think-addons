<?php
declare (strict_types = 1);
namespace think\addons;

use think\App;
use think\Db;
use think\facade\Config;
use ZipArchive;

class Service
{
    protected $app;
    protected $name;
    protected $info;
    protected $config;

    public function __construct(App $app, $name = '')
    {
        $this->app  = $app;
        $this->name = $name;
    }

    public function setName($name)
    {
        $this->name = $name;
        return $this;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getInfo()
    {
        if (!$this->info) {
            $this->info = get_addon_info($this->name);
        }
        return $this->info;
    }

    public function getConfig()
    {
        if (!$this->config) {
            $this->config = get_addon_config($this->name);
        }
        return $this->config;
    }

    public function install()
    {
        $info = $this->getInfo();
        if (empty($info)) {
            throw new \Exception("插件不存在");
        }

        $sqlFile = ADDON_PATH . $this->name . DIRECTORY_SEPARATOR . 'install.sql';
        if (is_file($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $sql = str_replace("__PREFIX__", config('database.connections.mysql.prefix'), $sql);
            Db::execute($sql);
        }

        $this->enable();
        return true;
    }

    /**
     * 卸载插件（带完整备份）
     * @param bool|null $backupData 是否备份数据（null时使用配置默认值）
     * @param bool|null $dropTables 是否删除数据表（null时使用配置默认值）
     * @return array ['code' => 0|1, 'msg' => '', 'backup_path' => '']
     */
    public function uninstall(?bool $backupData = null, ?bool $dropTables = null)
    {
        try {
            // 从配置文件读取默认值
            if ($backupData === null) {
                $backupData = config('addons.uninstall_backup_enabled', true);
            }
            if ($dropTables === null) {
                $dropTables = config('addons.uninstall_drop_tables', false);
            }
            
            // 1. 执行插件自身的卸载逻辑
            $this->disable();
            
            $class = get_addon_class($this->name);
            if (class_exists($class)) {
                $addon = new $class();
                if (method_exists($addon, 'uninstall')) {
                    $result = $addon->uninstall();
                    if ($result === false) {
                        throw new \Exception('插件卸载脚本执行失败');
                    }
                }
            }
            
            // 2. 备份数据（如果启用）
            $backupPath = '';
            if ($backupData) {
                $backupPath = $this->createFullBackup();
            }
            
            // 3. 删除数据表（如果启用）
            if ($dropTables) {
                $this->dropPluginTables();
            }
            
            // 4. 清理配置
            $this->clearPluginConfig();
            
            // 5. 清理过期备份
            $this->cleanupOldBackups();
            
            return [
                'code' => 0,
                'msg' => '插件卸载成功',
                'backup_path' => $backupPath,
            ];
        } catch (\Exception $e) {
            return [
                'code' => 1,
                'msg' => '卸载失败: ' . $e->getMessage(),
                'backup_path' => '',
            ];
        }
    }

    public function enable()
    {
        $info = $this->getInfo();
        $info['status'] = 1;
        set_addon_info($this->name, $info);
        return true;
    }

    public function disable()
    {
        $info = $this->getInfo();
        $info['status'] = 0;
        set_addon_info($this->name, $info);
        return true;
    }
    
    /**
     * 创建完整备份（代码+配置+数据库）
     * @return string 备份文件路径
     */
    protected function createFullBackup(): string
    {
        $timestamp = date('YmdHis');
        $backupDir = runtime_path() . 'backup/addons/' . $this->name . '/';
        
        // 确保备份目录存在
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        $backupFile = $backupDir . $this->name . '_backup_' . $timestamp . '.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \Exception('无法创建备份文件');
        }
        
        try {
            // 1. 备份代码文件
            $this->backupCodeFiles($zip);
            
            // 2. 备份配置文件
            $this->backupConfigFiles($zip);
            
            // 3. 备份数据库
            $this->backupDatabase($zip);
            
            $zip->close();
            
            // 记录备份日志
            $this->logBackup($backupFile);
            
            return $backupFile;
        } catch (\Exception $e) {
            $zip->close();
            // 删除失败的备份文件
            if (file_exists($backupFile)) {
                @unlink($backupFile);
            }
            throw new \Exception('备份失败: ' . $e->getMessage());
        }
    }
    
    /**
     * 备份代码文件
     */
    protected function backupCodeFiles(ZipArchive $zip): void
    {
        $addonDir = ADDON_PATH . $this->name . DIRECTORY_SEPARATOR;
        
        if (!is_dir($addonDir)) {
            throw new \Exception('插件目录不存在: ' . $addonDir);
        }
        
        // 递归添加所有文件
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($addonDir)
        );
        
        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($addonDir));
                $zip->addFile($filePath, 'code/' . $relativePath);
            }
        }
    }
    
    /**
     * 备份配置文件
     */
    protected function backupConfigFiles(ZipArchive $zip): void
    {
        // 1. 备份 info.json
        $infoFile = ADDON_PATH . $this->name . DIRECTORY_SEPARATOR . 'info.json';
        if (file_exists($infoFile)) {
            $zip->addFile($infoFile, 'config/info.json');
        }
        
        // 2. 备份 config.php
        $configFile = ADDON_PATH . $this->name . DIRECTORY_SEPARATOR . 'config.php';
        if (file_exists($configFile)) {
            $zip->addFile($configFile, 'config/config.php');
        }
        
        // 3. 备份数据库中的配置
        $config = get_addon_config($this->name);
        if (!empty($config)) {
            $configJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $zip->addFromString('config/database_config.json', $configJson);
        }
        
        // 4. 备份插件状态信息
        $info = $this->getInfo();
        $infoJson = json_encode($info, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $zip->addFromString('config/plugin_info.json', $infoJson);
    }
    
    /**
     * 备份数据库
     */
    protected function backupDatabase(ZipArchive $zip): void
    {
        // 获取插件相关的数据表
        $tables = $this->getPluginTables();
        
        if (empty($tables)) {
            // 没有数据表，创建一个标记文件
            $zip->addFromString('database/tables.txt', "No database tables found for plugin: {$this->name}");
            return;
        }
        
        $prefix = config('database.connections.mysql.prefix');
        $sqlContent = "-- Plugin Database Backup\n";
        $sqlContent .= "-- Plugin: {$this->name}\n";
        $sqlContent .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
        $sqlContent .= "-- ============================================\n\n";
        
        foreach ($tables as $table) {
            // 去除前缀获取纯表名
            $pureTableName = str_replace($prefix, '', $table);
            
            // 导出表结构
            $sqlContent .= "-- Table: {$pureTableName}\n";
            $createSql = Db::query("SHOW CREATE TABLE `{$table}`");
            if (!empty($createSql)) {
                $sqlContent .= $createSql[0]['Create Table'] . ";\n\n";
            }
            
            // 导出数据
            $rows = Db::table($table)->select()->toArray();
            if (!empty($rows)) {
                $sqlContent .= "-- Data for table: {$pureTableName}\n";
                foreach ($rows as $row) {
                    $keys = array_keys($row);
                    $values = array_map(function($v) {
                        if (is_null($v)) return 'NULL';
                        if (is_int($v) || is_float($v)) return $v;
                        return "'" . addslashes((string)$v) . "'";
                    }, array_values($row));
                    
                    $sqlContent .= "INSERT INTO `{$table}` (`" . implode('`, `', $keys) . "`) VALUES (" . implode(', ', $values) . ");\n";
                }
                $sqlContent .= "\n";
            }
        }
        
        $zip->addFromString('database/backup.sql', $sqlContent);
    }
    
    /**
     * 获取插件相关的数据表
     * @return array
     */
    protected function getPluginTables(): array
    {
        $tables = [];
        $prefix = config('database.connections.mysql.prefix');
        
        // 方法1: 从 install.sql 中解析表名
        $installSqlFile = ADDON_PATH . $this->name . DIRECTORY_SEPARATOR . 'install.sql';
        if (file_exists($installSqlFile)) {
            $sqlContent = file_get_contents($installSqlFile);
            preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`\"]?([\w]+)[`\"]?/i', $sqlContent, $matches);
            if (!empty($matches[1])) {
                foreach ($matches[1] as $tableName) {
                    $fullTableName = $prefix . $tableName;
                    // 检查表是否存在
                    $exists = Db::query("SHOW TABLES LIKE '{$fullTableName}'");
                    if (!empty($exists)) {
                        $tables[] = $fullTableName;
                    }
                }
            }
        }
        
        // 方法2: 扫描所有以插件名为前缀的表
        $allTables = Db::query("SHOW TABLES");
        foreach ($allTables as $row) {
            $tableName = reset($row);
            // 匹配模式: prefix_pluginname_* 或 prefix_pluginname
            if (preg_match('/^' . preg_quote($prefix, '/') . preg_quote($this->name, '/') . '(_|$)/', $tableName)) {
                if (!in_array($tableName, $tables)) {
                    $tables[] = $tableName;
                }
            }
        }
        
        return $tables;
    }
    
    /**
     * 删除插件数据表
     */
    protected function dropPluginTables(): void
    {
        $tables = $this->getPluginTables();
        
        foreach ($tables as $table) {
            try {
                Db::execute("DROP TABLE IF EXISTS `{$table}`");
            } catch (\Exception $e) {
                trace("删除表 {$table} 失败: " . $e->getMessage(), 'warning');
            }
        }
    }
    
    /**
     * 清理插件配置
     */
    protected function clearPluginConfig(): void
    {
        // 清除缓存中的配置
        cache('addon_config_' . $this->name, null);
        
        // 如果有配置表，删除相关记录
        try {
            Db::name('addon_config')->where('addon', $this->name)->delete();
        } catch (\Exception $e) {
            // 配置表可能不存在，忽略错误
        }
    }
    
    /**
     * 记录备份日志
     */
    protected function logBackup(string $backupFile): void
    {
        $logData = [
            'plugin' => $this->name,
            'backup_file' => $backupFile,
            'backup_time' => date('Y-m-d H:i:s'),
            'file_size' => filesize($backupFile),
            'operator' => session('admin_id') ?? 'unknown',
        ];
        
        $maxRecords = config('addons.backup_log_max_records', 100);
        $logFile = runtime_path() . config('addons.backup_directory', 'backup/addons/') . 'backup_log.json';
        $logs = [];
        
        if (file_exists($logFile)) {
            $content = file_get_contents($logFile);
            $logs = json_decode($content, true) ?: [];
        }
        
        $logs[] = $logData;
        
        // 只保留最近N条记录
        if (count($logs) > $maxRecords) {
            $logs = array_slice($logs, -$maxRecords);
        }
        
        file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    
    /**
     * 清理过期备份
     */
    protected function cleanupOldBackups(): void
    {
        $retentionDays = config('addons.backup_retention_days', 30);
        
        // 0表示永久保留，不清理
        if ($retentionDays <= 0) {
            return;
        }
        
        $backupDir = runtime_path() . config('addons.backup_directory', 'backup/addons/') . $this->name . '/';
        
        if (!is_dir($backupDir)) {
            return;
        }
        
        $cutoffTime = time() - ($retentionDays * 86400); // 转换为时间戳
        $files = glob($backupDir . '*.zip');
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                @unlink($file);
                trace("清理过期备份: {$file}", 'info');
            }
        }
    }
}
