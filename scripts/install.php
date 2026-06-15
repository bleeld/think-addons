<?php
/**
 * think-addons 安装脚本
 * 1. 自动将 Service 注册到 app/service.php
 * 2. 自动创建 addons_domains 数据表（插件域名绑定）
 * 3. 自动创建 addons_config 数据表（插件配置）
 */

// ========== 1. 注册 Service ==========
$serviceFile = __DIR__ . '/../../../../app/service.php';
$addonServiceClass = '\\think\\addons\\Service';

if (!is_file($serviceFile)) {
    echo "[think-addons] app/service.php 不存在，跳过自动注册\n";
    return;
}

$content = file_get_contents($serviceFile);

// 检查是否已注册
if (strpos($content, 'think\\addons\\Service') !== false) {
    echo "[think-addons] Service 已注册，无需修改\n";
} else {
    // 在 return 数组的最后一个元素后添加新的服务
    if (preg_match('/return\s*\[(.*?)\];/s', $content, $matches)) {
        $arrayContent = $matches[1];
        $newArrayContent = rtrim($arrayContent);
        if (!empty($newArrayContent) && substr($newArrayContent, -1) !== ',') {
            $newArrayContent .= ',';
        }
        $newArrayContent .= "\n    " . $addonServiceClass . "::class,\n";
        $newContent = str_replace($matches[0], "return [" . $newArrayContent . "];", $content);

        if (file_put_contents($serviceFile, $newContent) !== false) {
            echo "[think-addons] 已自动注册 Service 到 app/service.php\n";
        } else {
            echo "[think-addons] 写入 app/service.php 失败\n";
        }
    } else {
        echo "[think-addons] 无法解析 app/service.php 格式\n";
    }
}

// ========== 2. 创建 addons_domains 数据表 ==========
try {
    $autoloadFile = __DIR__ . '/../../../../vendor/autoload.php';
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;

        $app = new \think\App();
        $app->initialize();

        $prefix = $app->config->get('database.connections.mysql.prefix', '');
        
        $tableName = $prefix . 'addons_domains';
        // 检查表是否存在
        $result = \think\facade\Db::query("SHOW TABLES LIKE '{$tableName}'");
        if (empty($result)) {
            $createSql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
                `addon_name` varchar(100) NOT NULL COMMENT '插件标识名称',
                `domain` varchar(255) NOT NULL COMMENT '绑定的域名',
                `status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态: 1=启用, 0=禁用',
                `create_time` int(10) unsigned DEFAULT NULL COMMENT '创建时间',
                `update_time` int(10) unsigned DEFAULT NULL COMMENT '更新时间',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_addon_name` (`addon_name`),
                UNIQUE KEY `uk_domain` (`domain`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='插件域名绑定表';";

            \think\facade\Db::execute($createSql);
            echo "[think-addons] 已创建数据表: {$tableName}\n";
        } else {
            echo "[think-addons] 数据表已存在: {$tableName}\n";
        }

        // 检查表是否存在
        $tableName = $prefix . 'addons_config';
        $result = \think\facade\Db::query("SHOW TABLES LIKE '{$tableName}'");
        if (empty($result)) {
            $createSql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
                `addon_name` varchar(50) NOT NULL COMMENT '插件名称',
                `config_key` varchar(100) NOT NULL COMMENT '配置键名',
                `config_value` text COMMENT '配置值',
                `create_time` int(10) unsigned DEFAULT NULL COMMENT '创建时间',
                `update_time` int(10) unsigned DEFAULT NULL COMMENT '更新时间',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_addon_key` (`addon_name`,`config_key`),
                KEY `idx_addon_name` (`addon_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='插件配置表';";

            \think\facade\Db::execute($createSql);
            echo "[think-addons] 已创建数据表: {$tableName}\n";
        } else {
            echo "[think-addons] 数据表已存在: {$tableName}\n";
        }
    }
} catch (\Exception $e) {
    echo "[think-addons] 创建数据表失败: " . $e->getMessage() . "\n";
}
