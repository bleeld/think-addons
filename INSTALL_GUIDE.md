# Think-Addons 安装与配置指南

## 快速开始

### 1. 安装依赖包

在项目根目录执行以下命令安装必需的依赖：

```bash
composer require guzzlehttp/guzzle:^7.0 nelexa/zip:^4.0
```

或者更新所有依赖：

```bash
composer update
```

### 2. 验证工具类

本项目已提供 `util\File` 和 `util\Sql` 工具类，位于 `extend/util/` 目录：
- `extend/util/File.php` - 文件操作工具类
- `extend/util/Sql.php` - SQL 操作工具类

这些工具类会自动被 Composer 的 PSR-0 自动加载机制加载（参见 composer.json 中的 `"": "extend/"` 配置）。

### 3. 测试安装

创建测试脚本 `test_addons_deps.php`：

```php
<?php
require __DIR__ . '/vendor/autoload.php';

echo "=== Think-Addons 依赖检查 ===\n\n";

// 检查 GuzzleHttp
try {
    $client = new \GuzzleHttp\Client();
    echo "✓ GuzzleHttp 可用\n";
} catch (\Exception $e) {
    echo "✗ GuzzleHttp 不可用: " . $e->getMessage() . "\n";
}

// 检查 PhpZip
try {
    $zip = new \PhpZip\ZipFile();
    echo "✓ PhpZip (nelexa/zip) 可用\n";
} catch (\Exception $e) {
    echo "✗ PhpZip 不可用: " . $e->getMessage() . "\n";
}

// 检查 util\File
try {
    if (class_exists('util\File')) {
        echo "✓ util\\File 可用\n";
    } else {
        echo "✗ util\\File 不可用\n";
    }
} catch (\Exception $e) {
    echo "✗ util\\File 检查失败: " . $e->getMessage() . "\n";
}

// 检查 util\Sql
try {
    if (class_exists('util\Sql')) {
        echo "✓ util\\Sql 可用\n";
    } else {
        echo "✗ util\\Sql 不可用\n";
    }
} catch (\Exception $e) {
    echo "✗ util\\Sql 检查失败: " . $e->getMessage() . "\n";
}

echo "\n=== 检查完成 ===\n";
```

运行测试：

```bash
php test_addons_deps.php
```

预期输出：
```
=== Think-Addons 依赖检查 ===

✓ GuzzleHttp 可用
✓ PhpZip (nelexa/zip) 可用
✓ util\File 可用
✓ util\Sql 可用

=== 检查完成 ===
```

## 配置说明

### Composer 自动加载

确保 `composer.json` 中包含以下配置：

```json
{
    "autoload": {
        "psr-0": {
            "": "extend/"
        }
    },
    "repositories": [
        {
            "type": "path",
            "url": "./vendor/bleeld/think-addons",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

### 服务注册

在 `app/service.php` 中注册 AddonsService：

```php
<?php
use app\AppService;
use think\AddonsService;

return [
    AppService::class,
    AddonsService::class, // 注册插件系统服务
];
```

### 配置文件

确保存在 `config/addons.php` 配置文件。如果不存在，系统会自动创建。

基本配置示例：

```php
<?php
return [
    // 是否自动加载插件
    'autoload' => true,
    
    // 插件命名空间
    'addon_namespace' => 'addons\\',
    
    // 缓存时间（秒）
    'cache_time' => 86400,
    
    // 备份目录
    'backup_directory' => 'backup/addons/',
    
    // 允许覆盖核心文件（仅调试模式）
    'allow_override_core_files' => false,
];
```

## 常见问题

### Q1: Class 'GuzzleHttp\Client' not found

**原因：** 依赖包未安装

**解决：**
```bash
composer install
# 或
composer update
```

### Q2: Class 'PhpZip\ZipFile' not found

**原因：** nelexa/zip 包未安装

**解决：**
```bash
composer require nelexa/zip:^4.0
```

### Q3: Class 'util\File' not found

**原因：** 工具类未正确加载

**解决：**
1. 确认文件存在于 `extend/util/File.php`
2. 执行 `composer dump-autoload`
3. 检查 composer.json 中是否有 `"": "extend/"` 配置

### Q4: 插件安装失败

**可能原因：**
1. 目录权限不足
2. 依赖包缺失
3. 工具类未加载

**排查步骤：**
```bash
# 1. 检查依赖
composer show guzzlehttp/guzzle
composer show nelexa/zip

# 2. 检查目录权限
chmod -R 755 addons/
chmod -R 755 runtime/

# 3. 清除缓存
php think clear
```

### Q5: SQL 导入失败

**原因：** util\Sql 工具类问题或数据库权限

**解决：**
1. 确认 `extend/util/Sql.php` 存在
2. 检查数据库用户是否有 CREATE、ALTER 权限
3. 查看错误日志：`runtime/log/`

## 插件开发

### 创建第一个插件

1. 在 `addons/` 目录创建插件文件夹，例如 `addons/demo/`

2. 创建 `info.json`：
```json
{
    "name": "demo",
    "title": "演示插件",
    "description": "这是一个演示插件",
    "version": "1.0.0",
    "author": "Your Name",
    "status": 1
}
```

3. 创建 `Plugin.php`：
```php
<?php
namespace addons\demo;

use think\Addons;

class Plugin extends Addons
{
    public function install()
    {
        // 安装逻辑
        return true;
    }
    
    public function uninstall()
    {
        // 卸载逻辑
        return true;
    }
}
```

4. 在后台管理页面安装插件

## 依赖版本说明

| 包名 | 版本 | 用途 | 必需性 |
|------|------|------|--------|
| guzzlehttp/guzzle | ^7.0 | HTTP 客户端，用于下载插件 | **必需** |
| nelexa/zip | ^4.0 | ZIP 文件处理 | **必需** |
| util\File | - | 文件操作工具类 | **必需**（已提供） |
| util\Sql | - | SQL 操作工具类 | **必需**（已提供） |

## 升级指南

### 从旧版本升级

1. 备份现有插件数据
2. 更新依赖：
   ```bash
   composer update bleeld/think-addons
   ```
3. 清除缓存：
   ```bash
   php think clear
   ```
4. 重新安装插件（如需要）

### 兼容性检查

确保以下环境要求：
- PHP >= 8.0.0
- ThinkPHP 8.0+
- 启用 ZIP 扩展
- 启用 cURL 扩展

检查扩展：
```bash
php -m | grep -i zip
php -m | grep -i curl
```

## 安全建议

1. **不要在生产环境启用 `allow_override_core_files`**
2. **定期备份插件数据和配置文件**
3. **只从可信来源安装插件**
4. **保持依赖包更新到最新稳定版本**
5. **限制插件目录的写入权限**

## 技术支持

- 问题反馈：https://github.com/bleeld/think-addons/issues
- 文档：参见 DEPENDENCIES.md
- 社区：加入项目讨论组

## 许可证

Think-Addons 采用 Apache-2.0 许可证。详见 LICENSE.txt
