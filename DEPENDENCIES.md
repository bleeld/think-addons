# Think-Addons 依赖说明

## 必需的 Composer 依赖包

think-addons 插件系统需要以下第三方依赖包才能正常工作：

### 1. guzzlehttp/guzzle (^7.0)
**用途：** HTTP 客户端库
- 用于从远程应用商店下载插件包
- 检测插件授权状态
- 获取在线插件列表

**使用场景：**
```php
use GuzzleHttp\Client;
use GuzzleHttp\Exception\TransferException;

// 在 Service::download() 方法中使用
$client = self::getClient();
$response = $client->get('/addon/download', ['query' => [...]]);
```

### 2. nelexa/zip (^4.0)
**用途：** ZIP 文件处理库（PhpZip）
- 解压下载的插件压缩包
- 创建插件备份文件
- 处理插件升级包的解压缩

**使用场景：**
```php
use PhpZip\ZipFile;
use PhpZip\Exception\ZipException;

// 在 Service::unzip() 方法中使用
$zip = new ZipFile();
$zip->open($zipFile);
$zip->extractTo($targetDir);
$zip->close();
```

## 安装依赖

在项目根目录执行：

```bash
composer require guzzlehttp/guzzle:^7.0 nelexa/zip:^4.0
```

或者更新 composer.json 后执行：

```bash
composer update
```

## 注意事项

### util\File 和 util\Sql 工具类

think-addons 的 `Service.php` 中还使用了两个自定义工具类：
- `util\File` - 文件操作工具类
- `util\Sql` - SQL 文件执行工具类

这两个类**不是 Composer 包**，而是 yzncms 框架内置的工具类。如果要在当前项目中使用 think-addons，需要：

#### 方案一：创建兼容的工具类（推荐）

在 `extend/util/` 目录下创建对应的工具类：

**extend/util/File.php**
```php
<?php
namespace util;

class File
{
    /**
     * 删除目录
     */
    public static function del_dir(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? self::del_dir($path) : unlink($path);
        }
        return rmdir($dir);
    }
    
    /**
     * 复制目录
     */
    public static function copy_dir(string $source, string $dest): bool
    {
        if (!is_dir($source)) {
            return false;
        }
        
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        
        $files = array_diff(scandir($source), ['.', '..']);
        foreach ($files as $file) {
            $src = $source . DIRECTORY_SEPARATOR . $file;
            $dst = $dest . DIRECTORY_SEPARATOR . $file;
            is_dir($src) ? self::copy_dir($src, $dst) : copy($src, $dst);
        }
        return true;
    }
    
    /**
     * 检查目录是否可写
     */
    public static function is_really_writable(string $file): bool
    {
        return is_writable($file);
    }
    
    /**
     * 移除空文件夹
     */
    public static function remove_empty_folder(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        if (empty($files)) {
            rmdir($dir);
        }
    }
}
```

**extend/util/Sql.php**
```php
<?php
namespace util;

class Sql
{
    /**
     * 从SQL文件获取SQL语句
     */
    public static function getSqlFromFile(string $sqlFile): array
    {
        if (!file_exists($sqlFile)) {
            return [];
        }
        
        $content = file_get_contents($sqlFile);
        if (empty($content)) {
            return [];
        }
        
        // 按分号分割SQL语句
        $statements = array_filter(
            array_map('trim', explode(';', $content)),
            function($stmt) {
                return !empty($stmt) && !preg_match('/^--/', $stmt);
            }
        );
        
        return array_values($statements);
    }
}
```

#### 方案二：修改 Service.php 使用 ThinkPHP 内置方法

将 `util\File` 替换为 ThinkPHP 的文件操作方法，将 `util\Sql` 替换为直接的数据库操作。

## 依赖版本兼容性

| 依赖包 | 版本要求 | PHP 版本要求 |
|--------|---------|-------------|
| guzzlehttp/guzzle | ^7.0 | >= 7.2.5 |
| nelexa/zip | ^4.0 | >= 7.3 |
| PHP | >= 8.0.0 | - |

当前项目使用 PHP 8.0+，完全兼容以上依赖。

## 验证安装

安装完成后，可以通过以下命令验证：

```bash
composer show guzzlehttp/guzzle
composer show nelexa/zip
```

或者在代码中测试：

```php
// 测试 GuzzleHttp
$client = new \GuzzleHttp\Client();
echo "GuzzleHttp 可用\n";

// 测试 PhpZip
$zip = new \PhpZip\ZipFile();
echo "PhpZip 可用\n";
```

## 故障排除

### 问题1：Class 'GuzzleHttp\Client' not found
**解决方案：** 执行 `composer install` 或 `composer update`

### 问题2：Class 'PhpZip\ZipFile' not found
**解决方案：** 执行 `composer install` 或 `composer update`

### 问题3：Class 'util\File' not found
**解决方案：** 按照上述"方案一"创建 util\File 工具类

### 问题4：Class 'util\Sql' not found
**解决方案：** 按照上述"方案一"创建 util\Sql 工具类

## 相关文档

- [GuzzleHttp 官方文档](https://docs.guzzlephp.org/)
- [PhpZip (nelexa/zip) 官方文档](https://github.com/Ne-Lexa/php-zip)
- [ThinkPHP 8 官方文档](https://doc.thinkphp.cn/)
