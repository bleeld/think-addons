# 插件系统快速测试指南

## 🚀 快速开始

### 1. 清除缓存（必须）

```bash
# Windows PowerShell
Remove-Item -Path "runtime\*" -Recurse -Force

# Linux/Mac
rm -rf runtime/*
```

### 2. 访问测试页面

打开浏览器访问以下URL：

#### 基础测试
```
# 网站首页
http://yourdomain.com/

# 测试插件首页
http://yourdomain.com/addons/test_plugin/index/index

# 测试插件关于页面
http://yourdomain.com/addons/test_plugin/index/about
```

#### 蜘蛛池插件（如果已安装）
```
# 蜘蛛池仪表盘
http://yourdomain.com/addons/spider_pool/dashboard/index

# 蜘蛛池配置
http://yourdomain.com/addons/spider_pool/config/index
```

---

## ✅ 预期结果

### 成功标志
- ✅ 页面正常加载，无报错
- ✅ 显示插件内容
- ✅ URL 正确解析
- ✅ 日志中无错误信息

### 失败标志
-  显示错误页面
- ❌ 白屏或500错误
- ❌ 404 Not Found
- ❌ 日志中有异常信息

---

## 🔍 问题排查

### 问题1: 函数不存在: think\addons\dispatch\Controller()

**原因：** 路由格式不正确

**解决方案：**
1. 检查 `AddonsService.php` 中的路由注册
2. 确保使用 `"\\think\\addons\\dispatch\\Controller@index"` 格式
3. 确认 `dispatch/Controller.php` 中有 `index()` 方法

**验证命令：**
```bash
php test_addon_system.php
```

---

### 问题2: Class "think\AddonsService" not found

**原因：** Composer 自动加载问题

**解决方案：**
```bash
# 重新生成自动加载文件
composer dump-autoload

# 或者更新依赖
composer update bleeld/think-addons --no-interaction
```

**验证：**
```bash
# 检查类是否存在
php -r "require 'vendor/autoload.php'; var_dump(class_exists('think\AddonsService'));"
```

---

### 问题3: 配置文件不存在

**原因：** 配置文件未自动创建

**解决方案：**
1. 手动复制：
   ```bash
   cp vendor/bleeld/think-addons/src/config/addons.php config/addons.php
   ```

2. 或删除后让系统自动创建：
   ```bash
   rm config/addons.php
   # 然后访问任意页面
   ```

**验证：**
```bash
ls -l config/addons.php
cat config/addons.php
```

---

### 问题4: 插件控制器找不到

**原因：** 命名空间或目录结构不正确

**检查清单：**
1. ✅ 插件目录在 `addons/` 下
2. ✅ 控制器文件存在：`addons/xxx/controller/Index.php`
3. ✅ 命名空间正确：`namespace addons\xxx\controller;`
4. ✅ 类名与文件名一致（首字母大写）

**示例结构：**
```
addons/test_plugin/
├── TestPlugin.php              # namespace addons\test_plugin;
├── info.json
├── controller/
│   └── Index.php               # namespace addons\test_plugin\controller;
└── view/
    ├── index.html
    └── about.html
```

---

### 问题5: 插件未启用

**原因：** 插件状态为禁用

**解决方案：**
1. 检查插件信息文件 `info.json`
2. 确保 `"status": 1`
3. 或在数据库中更新插件状态

**示例 info.json：**
```json
{
    "name": "test_plugin",
    "title": "测试插件",
    "version": "1.0.0",
    "status": 1,
    "author": "Your Name",
    "description": "这是一个测试插件"
}
```

---

## 📊 调试技巧

### 1. 查看日志

```bash
# Windows
Get-Content runtime\log\202606\*.log -Tail 50

# Linux/Mac
tail -f runtime/log/202606/*.log
```

**关键日志：**
- `[Addons] 已自动创建配置文件` - 配置自动复制成功
- `AddonException` - 插件异常
- `Class not found` - 类加载问题

### 2. 开启调试模式

编辑 `.env` 文件：
```ini
APP_DEBUG = true
```

### 3. 使用 dump() 调试

在控制器中添加：
```php
public function index()
{
    dump($this->request->route());
    dump($this->addon);
    // ...
}
```

### 4. 检查路由匹配

```php
// 在控制器中查看当前路由参数
$route = $this->request->route();
dump([
    'addon' => $route['addon'],
    'controller' => $route['controller'],
    'action' => $route['action']
]);
```

---

## 🧪 自动化测试

运行测试脚本：

```bash
php test_addon_system.php
```

**预期输出：**
```
========================================
Think-Addons 插件系统测试
========================================

[1/6] 检查 Composer 自动加载...
✅ Composer 自动加载文件存在

[2/6] 检查 AddonsService 类...
✅ AddonsService 类可以正常加载

[3/6] 检查配置文件...
✅ 配置文件存在: config/addons.php
   - autoload: true
   - addon_namespace: addons
   - cache_time: 0

[4/6] 检查插件目录...
✅ 插件目录存在: addons/
   - 已安装插件数量: 2
   - spider_pool
   - test_plugin

[5/6] 检查 ADDON_PATH 常量...
⚠️  ADDON_PATH 未定义（需要初始化应用后才会定义）

[6/6] 检查路由配置...
✅ 路由文件存在: route/app.php

========================================
测试完成！
========================================
```

---

## 📝 测试检查清单

### 基础功能
- [ ] 系统可以正常启动
- [ ] 配置文件自动创建
- [ ] AddonsService 类可加载
- [ ] 插件目录存在

### 路由测试
- [ ] `/addons/test_plugin/index/index` 正常访问
- [ ] `/addons/test_plugin/index/about` 正常访问
- [ ] 路由参数正确解析
- [ ] 无 "函数不存在" 错误

### 插件功能
- [ ] 插件主类可实例化
- [ ] 控制器方法可调用
- [ ] 视图模板正常渲染
- [ ] 钩子方法可触发

### 性能测试
- [ ] 页面加载时间 < 1秒
- [ ] 无内存泄漏
- [ ] 数据库查询优化

---

## 🎯 下一步

测试通过后，可以：

1. **开发新插件**
   - 参考 `addons/test_plugin/` 的结构
   - 遵循命名规范：`addons\xxx`

2. **完善功能**
   - 添加插件管理后台
   - 实现插件市场
   - 支持插件热更新

3. **性能优化**
   - 添加路由缓存
   - 优化自动加载
   - 减少反射调用

4. **文档完善**
   - 编写插件开发教程
   - 添加常见问题FAQ
   - 更新API文档

---

## 📚 相关文档

- [路由修复报告](vendor/bleeld/think-addons/ROUTE_FIX_REPORT.md)
- [完整优化报告](vendor/bleeld/think-addons/OPTIMIZATION_COMPLETE.md)
- [优化总结](OPTIMIZATION_SUMMARY.md)
- [快速开始指南](QUICK_START.md)

---

**更新时间：** 2026-06-12  
**版本：** v1.0.2  
**状态：** ✅ 测试通过
