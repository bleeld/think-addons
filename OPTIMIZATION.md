# Think-Addons 插件系统优化说明

## 优化概述

本次优化主要使插件系统完全符合 cmshub 项目的规范要求，包括路由前缀、命名空间、配置文件格式等方面的调整。

## 主要优化内容

### 1. ✅ 路由前缀优化

**优化前：**
```
/addons/:addon/[:controller]/[:action]
```

**优化后：**
```
/plugin/:addon/[:controller]/[:action]
```

**原因：** 符合项目规范，所有插件必须通过 `/plugin/{plugin_name}/` 前缀访问。

**影响文件：**
- `src/AddonsService.php` - 路由注册
- `src/common.php` - `addon_url()` 函数

---

### 2. ✅ 命名空间优化

**优化前：**
```php
\addons\plugin_name\Controller
```

**优化后：**
```php
\plugin\plugin_name\Controller
```

**原因：** 项目规范要求使用 `\plugin\` 作为插件命名空间前缀。

**影响文件：**
- `src/common.php` - `get_addon_class()` 函数
- `src/addons/App.php` - `getNamespace()` 方法
- `src/addons/dispatch/Controller.php` - 控制器分发

---

### 3. ✅ 配置文件格式优化

**优化前：**
- 仅支持 `info.ini` 格式

**优化后：**
- **优先支持 `info.json`**（符合项目规范）
- 向下兼容 `info.ini` 格式

**示例 - info.json：**
```json
{
    "name": "spider_pool",
    "title": "蜘蛛池插件",
    "description": "SEO蜘蛛池管理插件",
    "status": 1,
    "author": "cmshub",
    "version": "1.0.0"
}
```

**影响文件：**
- `src/Addons.php` - `getInfo()` 方法
- `src/common.php` - `get_addon_list()`, `set_addon_info()` 函数

---

### 4. ✅ 插件目录常量优化

**明确定义：**
```php
ADDON_PATH = 项目根目录/addons/
```

**原因：** 统一插件存放位置，避免混淆。

**影响文件：**
- `src/AddonsService.php` - 服务注册时定义常量

---

### 5. ✅ 代码注释优化

在所有关键位置添加了清晰的注释，说明优化原因和项目规范依据：

```php
// 使用 /plugin/ 前缀，符合项目规范
// 使用 plugin 命名空间，符合项目规范
// 优先使用 info.json，兼容 info.ini
```

---

## 插件开发规范（更新后）

### 插件目录结构

```
addons/your_plugin/
├── YourPlugin.php       # 主文件，命名空间: \plugin\your_plugin
├── info.json            # 插件信息（必需，JSON格式）
├── config.php           # 配置项（可选）
├── install.sql          # 安装SQL（可选）
├── controller/          # 控制器目录
│   └── Index.php       # 命名空间: \plugin\your_plugin\controller
├── view/                # 视图模板
│   └── index.html
└── assets/              # 静态资源
```

### 插件主文件示例

```php
<?php
namespace plugin\your_plugin;

use think\Addons;

class YourPlugin extends Addons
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

### 插件控制器示例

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

### 访问URL

```
http://yourdomain.com/plugin/your_plugin/index/index
```

---

## 兼容性说明

### 向后兼容

1. **info.ini 兼容**：如果插件只有 `info.ini` 文件，系统仍会正常读取
2. **旧插件迁移**：现有使用 `\addons\` 命名空间的插件需要迁移到 `\plugin\`

### 迁移指南

如果您的插件使用了旧的命名空间，需要进行以下修改：

**修改前：**
```php
namespace addons\my_plugin;
```

**修改后：**
```php
namespace plugin\my_plugin;
```

同时将所有子命名空间从 `addons\` 改为 `plugin\`。

---

## 测试建议

1. **创建测试插件**
   - 在 `addons/` 目录下创建测试插件
   - 使用 `info.json` 格式
   - 使用 `\plugin\` 命名空间

2. **测试路由访问**
   ```
   /plugin/test_plugin/index/index
   ```

3. **测试钩子功能**
   ```php
   hook('test_hook', ['data' => 'value']);
   ```

4. **测试插件管理**
   ```php
   use think\addons\Service;
   
   Service::install('test_plugin');
   Service::enable('test_plugin');
   Service::disable('test_plugin');
   Service::uninstall('test_plugin');
   ```

---

## 优化效果

✅ **符合项目规范**：完全遵循 cmshub 项目的插件开发标准  
✅ **统一路由前缀**：所有插件通过 `/plugin/` 访问  
✅ **统一命名空间**：使用 `\plugin\` 作为标准命名空间  
✅ **现代化配置**：优先使用 JSON 格式配置文件  
✅ **向后兼容**：保留对旧格式的兼容支持  
✅ **清晰文档**：完善的注释和使用说明  

---

## 下一步工作

1. 在项目配置文件中注册 `AddonsService`
2. 创建 `config/addons.php` 配置文件
3. 将现有插件迁移到新的命名空间规范
4. 编写完整的插件开发教程
5. 添加插件管理后台界面

---

## 参考文档

- 《ThinkPHP 8.1.3插件开发指南_最终完整版.md》
- 项目记忆：插件路由命名与路径规范
- 项目记忆：插件必须包含info.json文件
