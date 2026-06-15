# 插件目录名称修复说明

## 📋 问题描述

在之前的开发中，错误地将插件目录设置为 `plugins/`，但根据项目规范（参考 `yzncms/think-addons`），正确的目录名称应该是 **`addons/`**。

## ✅ 已完成的修复

### 1. 核心代码修复

**文件：** `vendor/bleeld/think-addons/src/AddonsService.php`

```php
// 修复前
!defined('ADDON_PATH') && define('ADDON_PATH', $this->app->getRootPath() . 'plugins' . DIRECTORY_SEPARATOR);

// 修复后
!defined('ADDON_PATH') && define('ADDON_PATH', $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR);
```

### 2. 目录重命名

已将项目根目录下的 `plugins/` 目录重命名为 `addons/`：

```bash
plugins/ → addons/
```

包含的测试插件也随之移动：
- `plugins/test_plugin/` → `addons/test_plugin/`

### 3. 文档更新

更新了以下文档中的所有目录引用：

- ✅ `QUICK_START.md` - 快速开始指南
- ✅ `vendor/bleeld/think-addons/FINAL_OPTIMIZATION.md` - 终极优化报告
- ✅ `vendor/bleeld/think-addons/OPTIMIZATION_COMPLETE.md` - 优化完成报告
- ✅ `vendor/bleeld/think-addons/USAGE.md` - 使用指南
- ✅ `vendor/bleeld/think-addons/OPTIMIZATION.md` - 优化说明

所有文档中的 `plugins/` 已统一修改为 `addons/`。

## 🎯 最终规范

### 目录结构

```
项目根目录/
├── addons/                    # 插件存放目录（正确）
│   ├── test_plugin/          # 测试插件
│   │   ├── TestPlugin.php
│   │   ├── info.json
│   │   ├── controller/
│   │   └── view/
│   └── your_plugin/          # 您的插件
├── app/
├── config/
├── public/
└── vendor/
    └── bleeld/
        └── think-addons/     # 插件系统核心
```

### 常量定义

```php
ADDON_PATH = 项目根目录/addons/
```

### 路由规则

```
/plugin/{plugin_name}/{controller}/{action}

示例：
/plugin/test_plugin/index/index
/plugin/spider_pool/cron/run
```

### 命名空间

```php
namespace plugin\your_plugin;              // 主类
namespace plugin\your_plugin\controller;   // 控制器
namespace plugin\your_plugin\model;        // 模型
namespace plugin\your_plugin\service;      // 服务
```

## 📝 迁移指南

如果您之前已经在 `plugins/` 目录下创建了插件，需要手动迁移：

### 方法1：命令行迁移（推荐）

```bash
# Windows PowerShell
Move-Item -Path "plugins" -Destination "addons"

# Linux/Mac
mv plugins addons
```

### 方法2：手动迁移

1. 将 `plugins/` 目录重命名为 `addons/`
2. 确保所有插件子目录保持不变
3. 清除缓存：`php think cache:clear`

## ⚠️ 注意事项

1. **不要混用目录名称**：系统中只使用 `addons/` 作为插件目录
2. **保持命名空间一致**：始终使用 `\plugin\` 作为命名空间前缀
3. **路由前缀不变**：仍然使用 `/plugin/` 作为URL前缀
4. **配置文件位置不变**：`config/addons.php` 保持不变

## 🔍 验证修复

运行测试脚本验证修复是否成功：

```bash
php test_addon_system.php
```

应该看到：
```
【测试1】获取插件列表...
✅ 成功！找到 X 个插件
  - test_plugin: 测试插件 (v1.0.0)
```

访问测试页面：
```
http://yourdomain.com/plugin/test_plugin/index/index
```

应该看到测试插件的欢迎页面。

## 📚 相关文档

- [快速开始指南](../../QUICK_START.md)
- [终极优化报告](../vendor/bleeld/think-addons/FINAL_OPTIMIZATION.md)
- [使用指南](../vendor/bleeld/think-addons/USAGE.md)

---

**修复日期：** 2026-06-12  
**影响范围：** 插件目录路径、文档引用  
**向后兼容：** 需要手动迁移现有插件目录
