# Think-Addons 插件系统使用指南

## 简介

`think-addons` 是一个基于 ThinkPHP 8 的插件系统扩展包，为 cmshub 提供灵活的插件化开发能力。

## 目录结构

```
vendor/bleeld/think-addons/
├── composer.json          # Composer 配置文件
├── README.md              # 说明文档
├── .gitignore             # Git 忽略文件
└── src/                   # 源代码目录
    ├── Addons.php         # 插件基类
    ├── AddonsService.php  # 插件服务注册类
    ├── common.php         # 公共函数库
    └── addons/            # 插件核心功能
        ├── AddonException.php  # 插件异常类
        ├── App.php             # 插件应用类
        ├── Controller.php      # 插件控制器基类
        ├── Service.php         # 插件服务类
        └── dispatch/
            └── Controller.php  # 插件分发控制器
```

## 安装

该插件系统已经集成在 `vendor/bleeld/think-addons` 目录下，无需额外安装。

## 配置

### 1. 注册服务

在 `config/app.php` 或应用初始化文件中注册插件服务：

```php
use think\AddonsService;

// 注册插件服务
return [
    // ... 其他配置
    'services' => [
        AddonsService::class,
    ],
];
```

### 2. 定义插件目录

插件系统默认使用项目根目录下的 `addons` 目录作为插件存放位置。
常量 `ADDON_PATH` 会在服务注册时自动定义为：`项目根目录/addons/`

### 3. 路由前缀

所有插件统一使用 `/plugin/` 前缀访问，例如：
```
http://yourdomain.com/plugin/your_plugin/index/index
```

## 创建插件

### 1. 插件目录结构

```
addons/your_plugin/
├── YourPlugin.php       # 插件主文件（必须）- 命名空间: \plugin\your_plugin
├── info.json            # 插件信息配置（必须，JSON格式）
├── config.php           # 插件配置项（可选）
├── install.sql          # 安装SQL脚本（可选）
├── controller/          # 控制器目录（可选）- 命名空间: \plugin\your_plugin\controller
│   └── Index.php
├── view/                # 视图模板目录（可选）
│   └── index.html
└── assets/              # 静态资源目录（可选）
    ├── css/
    ├── js/
    └── images/
```

**重要：**
- 插件主文件必须使用 `info.json` 格式（兼容 `info.ini`）
- 所有插件类必须使用 `\plugin\` 命名空间前缀
- 插件通过 `/plugin/` 路由前缀访问

### 2. 插件信息配置 (info.json)

**推荐使用 JSON 格式：**

```json
{
    "name": "your_plugin",
    "title": "你的插件名称",
    "description": "插件描述",
    "status": 1,
    "author": "作者名",
    "version": "1.0.0"
}
```

**兼容 INI 格式 (info.ini)：**

```ini
name = your_plugin
title = 你的插件名称
description = 插件描述
status = 1
author = 作者名
version = 1.0.0
```

必需字段：
- `name`: 插件标识（小写字母、数字、下划线）
- `title`: 插件显示名称
- `description`: 插件描述
- `status`: 状态（0:禁用, 1:启用）
- `author`: 作者
- `version`: 版本号

### 3. 插件主文件

**注意命名空间使用 `\plugin\` 前缀：**

```php
<?php
namespace plugin\your_plugin;

use think\Addons;

class YourPlugin extends Addons
{
    /**
     * 插件安装方法
     */
    public function install()
    {
        // 执行安装逻辑，如创建数据表、初始化配置等
        return true;
    }

    /**
     * 插件卸载方法
     */
    public function uninstall()
    {
        // 执行卸载逻辑，如删除数据表、清理配置等
        return true;
    }

    /**
     * 插件启用方法（可选）
     */
    public function enable()
    {
        // 启用时的逻辑
        return true;
    }

    /**
     * 插件禁用方法（可选）
     */
    public function disable()
    {
        // 禁用时的逻辑
        return true;
    }
}
```

### 4. 插件配置 (config.php)

```php
<?php
return [
    [
        'name' => 'setting1',
        'title' => '配置项1',
        'type' => 'text',
        'value' => 'default_value',
    ],
    [
        'name' => 'setting2',
        'title' => '配置项2',
        'type' => 'select',
        'value' => 'option1',
        'options' => [
            'option1' => '选项1',
            'option2' => '选项2',
        ],
    ],
];
```

### 5. 插件控制器

**注意命名空间使用 `\plugin\` 前缀：**

```php
<?php
namespace plugin\your_plugin\controller;

use think\addons\Controller;

class Index extends Controller
{
    public function index()
    {
        $config = get_addon_config('your_plugin');
        $this->assign('config', $config);
        return $this->fetch();
    }
}
```

## 使用钩子（Hooks）

### 1. 触发钩子

在需要扩展的地方触发钩子：

```php
// 简单触发
hook('plugin_hook_name', ['param1' => 'value1']);

// 获取返回值
$result = hook('plugin_hook_name', ['data' => $data], true);

// 只获取第一个返回值
$result = hook('plugin_hook_name', ['data' => $data], true, true);
```

### 2. 实现钩子方法

在插件主文件中定义钩子方法：

```php
class YourPlugin extends Addons
{
    // 钩子方法命名规则：驼峰式
    public function pluginHookName($params)
    {
        // 处理逻辑
        return 'result';
    }
}
```

## 常用函数

### 获取插件列表
```php
$addons = get_addon_list();
```

### 获取插件信息
```php
$info = get_addon_info('plugin_name');
```

### 获取插件配置
```php
$config = get_addon_config('plugin_name');
```

### 获取完整配置
```php
$fullConfig = get_addon_fullconfig('plugin_name');
```

### 设置插件配置
```php
set_addon_config('plugin_name', ['key' => 'value']);
```

### 生成插件URL
```php
$url = addon_url('plugin_name/controller/action', ['id' => 1]);
```

### 获取插件实例
```php
$addon = get_addon_instance('plugin_name');
```

## 插件管理

### 安装插件
```php
use think\addons\Service;

try {
    $info = Service::install('plugin_name');
} catch (\Exception $e) {
    echo $e->getMessage();
}
```

### 卸载插件
```php
use think\addons\Service;

try {
    Service::uninstall('plugin_name');
} catch (\Exception $e) {
    echo $e->getMessage();
}
```

### 启用插件
```php
use think\addons\Service;

try {
    Service::enable('plugin_name');
} catch (\Exception $e) {
    echo $e->getMessage();
}
```

### 禁用插件
```php
use think\addons\Service;

try {
    Service::disable('plugin_name');
} catch (\Exception $e) {
    echo $e->getMessage();
}
```

### 刷新缓存
```php
use think\addons\Service;

Service::refresh();
```

## 访问插件

**插件路由格式（使用 /plugin/ 前缀）：**
```
/plugin/plugin_name/controller/action
```

例如：
```
http://yourdomain.com/plugin/your_plugin/index/index
```

## 注意事项

1. **插件命名**：插件目录名和主类名必须遵循 PascalCase 规范
2. **命名空间**：插件必须使用 `plugin\plugin_name` 命名空间（重要！）
3. **配置文件**：优先使用 `info.json` 格式，兼容 `info.ini`
4. **路由前缀**：所有插件通过 `/plugin/` 访问
5. **权限控制**：确保插件目录有正确的读写权限
6. **数据库操作**：在 `install()` 和 `uninstall()` 方法中处理数据库变更
7. **缓存刷新**：修改插件后需要调用 `Service::refresh()` 刷新缓存
8. **冲突检测**：避免多个插件修改相同的全局文件

## 示例插件

参考项目中已有的插件实现，如 `spider_pool` 插件。

## 技术支持

如有问题，请参考：
- ThinkPHP 8 官方文档
- 项目中的插件开发指南文档
- GitHub Issues

## 许可证

Apache-2.0 License
