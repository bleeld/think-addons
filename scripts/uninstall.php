<?php
/**
 * think-addons 卸载脚本
 * 1. 从 app/service.php 中移除 Service 注册
 * 2. 删除 addon_domains 表
 * 3. 删除 addon_config 表
 */

// ========== 1. 移除 Service 注册 ==========
$serviceFile = __DIR__ . '/../../../../app/service.php';

if (is_file($serviceFile)) {
    $content = file_get_contents($serviceFile);
    
    // 移除 think\addons\Service 行
    // 匹配包含 think\addons\Service 的行（包括前后的空白和逗号）
    $pattern = '/^\s*\\\\?think\\\\addons\\\\Service::class,?\s*\n/m';
    $newContent = preg_replace($pattern, '', $content);
    
    // 清理可能的多余空行（保留最多一个空行）
    $newContent = preg_replace('/\n{3,}/', "\n\n", $newContent);
    
    if ($newContent !== $content) {
        if (file_put_contents($serviceFile, $newContent) !== false) {
            echo "[think-addons] 已从 app/service.php 移除 Service 注册\n";
        } else {
            echo "[think-addons] 写入 app/service.php 失败\n";
        }
    } else {
        echo "[think-addons] app/service.php 中未找到 Service 注册\n";
    }
}

// ========== 2. 删除 addons_domains 表 ==========
// 尝试连接数据库并删除表
try {
    // 加载 ThinkPHP 环境
    $autoloadFile = __DIR__ . '/../../../../vendor/autoload.php';
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;
        
        $app = new \think\App();
        $app->initialize();
        
        $prefix = $app->config->get('database.connections.mysql.prefix', '');
        
        // 删除 addon_domains 表
        $tableName = $prefix . 'addons_domains';
        $result = \think\facade\Db::query("SHOW TABLES LIKE '{$tableName}'");
        
        if (!empty($result)) {
            \think\facade\Db::execute("DROP TABLE IF EXISTS `{$tableName}`");
            echo "[think-addons] 已删除数据表: {$tableName}\n";
        } else {
            echo "[think-addons] 数据表不存在: {$tableName}\n";
        }
        
        // 删除 addon_config 表
        $tableName = $prefix . 'addons_config';
        $result = \think\facade\Db::query("SHOW TABLES LIKE '{$tableName}'");
        
        if (!empty($result)) {
            \think\facade\Db::execute("DROP TABLE IF EXISTS `{$tableName}`");
            echo "[think-addons] 已删除数据表: {$tableName}\n";
        } else {
            echo "[think-addons] 数据表不存在: {$tableName}\n";
        }
    }
} catch (\Exception $e) {
    echo "[think-addons] 删除数据表失败: " . $e->getMessage() . "\n";
    echo "[think-addons] 请手动删除数据表\n";
}
