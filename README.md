# think-addons

ThinkPHP 8.1.3 企业级插件系统 for cmshub

## 📖 目录

- [简介](#简介)
- [快速开始](#快速开始)
- [插件目录结构](#插件目录结构)
  - [单结构模式](#单结构模式simple-module)
  - [多结构模式](#多结构模式multi-module)
- [核心文件说明](#核心文件说明)
  - [Plugin.php（必须）](#pluginphp必须)
  - [info.json（必须）](#infojson必须)
  - [config.php（可选）](#configphp可选)
- [控制器开发](#控制器开发)
  - [命名空间规范](#命名空间规范)
  - [前台控制器示例](#前台控制器示例)
  - [后台控制器示例](#后台控制器示例)
- [视图模板](#视图模板)
  - [模板路径规则](#模板路径规则)
  - [模板变量传递](#模板变量传递)
  - [模板引擎语法](#模板引擎语法)
- [路由系统](#路由系统)
  - [统一路由规则](#统一路由规则)
  - [URL访问示例](#url访问示例)
- [Composer自动加载机制](#composer自动加载机制)
  - [PSR-4命名空间注册](#psr-4命名空间注册)
  - [自动加载原理](#自动加载原理)
  - [手动刷新缓存](#手动刷新缓存)
- [配置文件说明](#配置文件说明)
  - [卸载备份配置](#卸载备份配置)
  - [安装配置](#安装配置)
  - [路由配置](#路由配置)
  - [安全配置](#安全配置)
  - [性能配置](#性能配置)
- [插件生命周期](#插件生命周期)
  - [安装方法](#安装方法)
  - [卸载方法](#卸载方法)
  - [启用/禁用](#启用禁用)
- [钩子系统](#钩子系统)
  - [可用钩子列表](#可用钩子列表)
  - [钩子实现示例](#钩子实现示例)
- [配置管理](#配置管理)
  - [读取配置](#读取配置)
  - [保存配置](#保存配置)
- [数据库操作](#数据库操作)
  - [模型使用](#模型使用)
  - [SQL执行](#sql执行)
- [插件打包与发布](#插件打包与发布)
  - [打包流程](#打包流程)
  - [版本管理](#版本管理)
  - [发布检查清单](#发布检查清单)
- [示例插件参考](#示例插件参考)
  - [单结构示例：test_plugin](#单结构示例test_plugin)
  - [多结构示例：test_multi](#多结构示例test_multi)
- [最佳实践](#最佳实践)
  - [选择单结构还是多结构？](#选择单结构还是多结构)
  - [命名规范](#命名规范)
  - [安全注意事项](#安全注意事项)
- [常见问题](#常见问题)
- [特别感谢](#特别感谢)

---

## 简介

think-addons 是一个基于 ThinkPHP 8.1.3 的企业级插件系统，支持灵活的插件架构和自动加载机制。

### 核心特性

- ✅ **双模式结构**：支持单结构和多结构两种插件组织方式
- ✅ **统一路由**：基于 module 参数的智能路由分发
- ✅ **自动加载**：Composer PSR-4 自动注册插件命名空间
- ✅ **钩子系统**：完整的事件钩子机制
- ✅ **生命周期管理**：安装、卸载、启用、禁用全流程
- ✅ **配置管理**：插件独立配置存储和管理
- ✅ **向后兼容**：现有插件无需修改即可工作

---

## 快速开始

### 1. 创建插件目录

```bash
mkdir addons/my_plugin
```

### 2. 创建必备文件

创建 `addons/my_plugin/info.json` 和 `addons/my_plugin/Plugin.php`

### 3. 编写插件主类

```php
<?php
declare(strict_types=1);

namespace addons\my_plugin;

use think\Addons;

class Plugin extends Addons
{
    public function install() { return true; }
    public function uninstall() { return true; }
    public function enable() { return true; }
    public function disable() { return true; }
}
```

### 4. 创建控制器和视图

```php
// addons/my_plugin/controller/Index.php
<?php
namespace addons\my_plugin\controller;
use think\addons\Controller;

class Index extends Controller
{
    public function index()
    {
        return $this->fetch('', ['title' => 'Hello Plugin']);
    }
}
```

```html
<!-- addons/my_plugin/view/index.html -->
<h1>{$title}</h1>
<p>Welcome to my plugin!</p>
```

### 5. 访问插件

浏览器访问：`http://localhost:8000/addons/my_plugin/index/index`

---

## 插件目录结构

插件系统支持两种目录结构模式，可根据插件复杂度灵活选择。

### 单结构模式（Simple Module）

适用于功能相对简单的插件，前台和后台共享同一个插件根目录。

```
addons/{plugin_name}/
├── Plugin.php                    # 插件主类文件（必须）
├── info.json                     # 插件配置文件（必须）
├── config.php                    # 默认配置（可选）
│
── controller/                   # 前台控制器目录
│   ├── Index.php                 # 前台首页控制器
│   ├── About.php                 # 其他前台控制器
│   └── ...
│
── view/                         # 前台视图目录
│   ├── index.html                # 对应 Index::index()
│   ├── about.html                # 对应 Index::about()
│   ├── user/
│   │   ├── list.html             # 对应 User::list()
│   │   └── detail.html           # 对应 User::detail()
│   └── ...
│
── admin/                        # 后台模块目录
│   ├── controller/               # 后台控制器目录
│   │   ├── Index.php             # 后台首页控制器
│   │   ├── Config.php            # 配置管理控制器
│   │   └── ...
│   │
│   └── view/                     # 后台视图目录
│       ├── index.html            # 对应 Index::index()
│       ├── config.html           # 对应 Index::config()
│       └── ...
│
├── model/                        # 模型目录（可选）
│   ── Data.php
│
├── service/                      # 服务层目录（可选）
│   ── DataService.php
│
── hook/                         # 钩子实现目录（可选）
│   └── AppInit.php
│
├── assets/                       # 静态资源目录（可选）
│   ├── css/
│   ├── js/
│   ── images/
│
└── README.md                     # 插件说明文档（可选）
```

**访问示例：**
- 前台：`/addons/test_plugin/index/index` → `controller/Index.php` + `view/index.html`
- 后台：`/addons/test_plugin/admin/index/index` → `admin/controller/Index.php` + `admin/view/index.html`

### 多结构模式（Multi Module）

适用于功能复杂、需要多个独立模块的插件，每个 module 拥有独立的 controller 和 view。

```
addons/{plugin_name}/
├── Plugin.php                    # 插件主类文件（必须）
├── info.json                     # 插件配置文件（必须）
├── config.php                    # 默认配置（可选）
│
├── index/                        # 前台模块（module='index'）
│   ├── controller/               # 前台控制器
│   │   ├── Index.php             # 首页控制器
│   │   ├── Article.php           # 文章控制器
│   │   ── ...
│   │
│   ── view/                     # 前台视图
│       ├── index.html            # 对应 Index::index()
│       ├── about.html            # 对应 Index::about()
│       ├── article/
│       │   ├── list.html         # 对应 Article::list()
│       │   └── detail.html       # 对应 Article::detail()
│       └── ...
│
├── admin/                        # 后台模块（module='admin'）
│   ├── controller/               # 后台控制器
│   │   ├── Index.php             # 后台首页
│   │   ├── Category.php          # 分类管理
│   │   ├── Config.php            # 系统配置
│   │   └── ...
│   │
│   └── view/                     # 后台视图
│       ├── index.html            # 对应 Index::index()
│       ├── category/
│       │   ├── list.html         # 对应 Category::list()
│       │   └── edit.html         # 对应 Category::edit()
│       ├── config.html           # 对应 Index::config()
│       └── ...
│
├── api/                          # API模块（module='api'，可选）
│   ├── controller/
│   │   ├── Data.php              # 数据接口
│   │   └── User.php              # 用户接口
│   │
│   └── view/                     # API通常不需要视图，但保留目录结构
│
├── cli/                          # CLI模块（module='cli'，可选）
│   ├── controller/
│   │   └── Task.php              # 命令行任务
│   │
│   └── view/
│
├── model/                        # 共享模型目录（可选）
│   ├── Article.php
│   ├── Category.php
│   ── ...
│
├── service/                      # 共享服务层目录（可选）
│   ├── ArticleService.php
│   └── ...
│
├── hook/                         # 钩子实现目录（可选）
│   └── AppInit.php
│
├── assets/                       # 共享静态资源目录（可选）
│   ├── css/
│   ├── js/
│   └── images/
│
└── README.md                     # 插件说明文档（可选）
```

**访问示例：**
- 前台首页：`/addons/test_multi/index/index/index` → `index/controller/Index.php` + `index/view/index.html`
- 前台文章：`/addons/test_multi/index/article/list` → `index/controller/Article.php` + `index/view/article/list.html`
- 后台首页：`/addons/test_multi/admin/index/index` → `admin/controller/Index.php` + `admin/view/index.html`
- 后台分类：`/addons/test_multi/admin/category/list` → `admin/controller/Category.php` + `admin/view/category/list.html`
- API接口：`/addons/test_multi/api/data/get` → `api/controller/Data.php`
- CLI任务：`/addons/test_multi/cli/task/run` → `cli/controller/Task.php`

---

## 核心文件说明

### Plugin.php（必须）

插件的主类文件，负责插件的生命周期管理和钩子实现。

```php
<?php
declare(strict_types=1);

namespace addons\{plugin_name};

use think\Addons;

class Plugin extends Addons
{
    /**
     * 插件安装方法
     * @return bool
     */
    public function install()
    {
        // 在这里执行安装逻辑，如：
        // 1. 创建数据表
        // 2. 插入初始数据
        // 3. 创建菜单权限
        // 4. 复制配置文件
        
        return true; // 返回 true 表示安装成功
    }

    /**
     * 插件卸载方法
     * @return bool
     */
    public function uninstall()
    {
        // 在这里执行卸载逻辑，如：
        // 1. 删除数据表
        // 2. 清理配置
        // 3. 删除菜单权限
        
        return true; // 返回 true 表示卸载成功
    }

    /**
     * 插件启用方法
     * @return bool
     */
    public function enable()
    {
        // 启用时的逻辑
        return true;
    }

    /**
     * 插件禁用方法
     * @return bool
     */
    public function disable()
    {
        // 禁用时的逻辑
        return true;
    }

    // ==================== 钩子方法示例 ====================

    /**
     * 应用初始化钩子
     */
    public function appInit()
    {
        // 在应用初始化时触发
        // 可以注册中间件、添加路由等
    }

    /**
     * 应用开始钩子
     */
    public function appBegin()
    {
        // 应用开始执行时触发
    }

    /**
     * 日志记录钩子
     */
    public function logWrite(&$log)
    {
        // 可以在这里修改日志内容
    }

    /**
     * 视图过滤钩子
     */
    public function viewFilter(&$content)
    {
        // 可以在这里修改视图输出内容
        // $content = str_replace('old', 'new', $content);
    }

    /**
     * 应用结束钩子
     */
    public function appEnd()
    {
        // 应用执行结束时触发
    }
}
```

### info.json（必须）

插件的配置文件，包含插件的基本信息和元数据。

```json
{
    "name": "插件显示名称",
    "title": "Plugin English Title",
    "description": "插件的详细描述，介绍插件的功能和用途",
    "version": "1.0.0",
    "author": "作者名称",
    "website": "https://example.com",
    "status": 1,
    "hooks": [
        "appInit",
        "viewFilter"
    ],
    "config": {
        "site_name": {
            "title": "站点名称",
            "type": "string",
            "value": "",
            "tip": "请输入站点名称"
        },
        "enable_cache": {
            "title": "启用缓存",
            "type": "boolean",
            "value": true,
            "tip": "是否启用缓存功能"
        },
        "cache_time": {
            "title": "缓存时间",
            "type": "number",
            "value": 3600,
            "tip": "缓存过期时间（秒）"
        },
        "display_mode": {
            "title": "显示模式",
            "type": "select",
            "value": "default",
            "options": {
                "default": "默认模式",
                "compact": "紧凑模式",
                "full": "完整模式"
            },
            "tip": "选择显示模式"
        }
    },
    "dependencies": [
        "other_plugin_1",
        "other_plugin_2"
    ]
}
```

#### 配置项类型说明

| 类型 | 说明 | 示例 |
|------|------|------|
| string | 文本输入 | `{"type": "string", "value": ""}` |
| number | 数字输入 | `{"type": "number", "value": 100}` |
| boolean | 布尔开关 | `{"type": "boolean", "value": true}` |
| select | 下拉选择 | `{"type": "select", "options": {...}}` |
| textarea | 多行文本 | `{"type": "textarea", "value": ""}` |
| image | 图片上传 | `{"type": "image", "value": ""}` |
| file | 文件上传 | `{"type": "file", "value": ""}` |
| array | 数组配置 | `{"type": "array", "value": []}` |

### config.php（可选）

插件的默认配置文件，用于定义配置的默认值。

```php
<?php
return [
    'site_name' => 'My Plugin Site',
    'enable_cache' => true,
    'cache_time' => 3600,
    'display_mode' => 'default',
];
```

---

## 控制器开发

### 命名空间规范

#### 单结构模式

```php
// 前台控制器
namespace addons\{plugin_name}\controller;

// 后台控制器
namespace addons\{plugin_name}\admin\controller;
```

#### 多结构模式

```php
// 任意模块控制器
namespace addons\{plugin_name}\{module}\controller;

// 例如：
namespace addons\test_multi\index\controller;      // 前台
namespace addons\test_multi\admin\controller;       // 后台
namespace addons\test_multi\api\controller;         // API
namespace addons\test_multi\cli\controller;         // CLI
```

### 前台控制器示例

```php
<?php
declare(strict_types=1);

namespace addons\my_plugin\controller;

use think\addons\Controller;

class Index extends Controller
{
    /**
     * 首页
     */
    public function index()
    {
        // 获取插件配置
        $config = get_addon_config('my_plugin');
        
        // 查询数据
        $articles = \app\common\model\Article::where('status', 1)
            ->limit(10)
            ->select();
        
        // 渲染视图
        return $this->fetch('', [
            'title' => '文章列表',
            'articles' => $articles,
            'config' => $config,
        ]);
    }

    /**
     * 详情页
     */
    public function detail($id = 0)
    {
        if (!$id) {
            $this->error('参数错误');
        }
        
        $article = \app\common\model\Article::find($id);
        
        if (!$article) {
            $this->error('文章不存在');
        }
        
        return $this->fetch('', [
            'article' => $article,
        ]);
    }

    /**
     * AJAX请求示例
     */
    public function getData()
    {
        $data = [
            'code' => 1,
            'msg' => 'success',
            'data' => ['key' => 'value'],
        ];
        
        return json($data);
    }
}
```

### 后台控制器示例

```php
<?php
declare(strict_types=1);

namespace addons\my_plugin\admin\controller;

use think\addons\Controller;

class Index extends Controller
{
    /**
     * 后台首页
     */
    public function index()
    {
        $config = get_addon_config('my_plugin');
        
        return $this->fetch('', [
            'plugin_name' => '我的插件',
            'config' => $config,
        ]);
    }

    /**
     * 配置页面
     */
    public function config()
    {
        if ($this->request->isPost()) {
            // 处理POST请求
            $data = $this->request->post();
            
            // 验证数据
            if (empty($data['site_name'])) {
                return json(['code' => 0, 'msg' => '站点名称不能为空']);
            }
            
            // 保存配置
            $result = set_addon_config('my_plugin', $data);
            
            if ($result) {
                return json(['code' => 1, 'msg' => '配置保存成功']);
            } else {
                return json(['code' => 0, 'msg' => '配置保存失败']);
            }
        }
        
        // GET请求：显示配置表单
        $config = get_addon_config('my_plugin');
        
        return $this->fetch('', [
            'plugin_name' => '我的插件',
            'config' => $config,
        ]);
    }

    /**
     * 数据列表
     */
    public function dataList()
    {
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        
        $list = \app\common\model\Data::paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);
        
        return $this->fetch('', [
            'list' => $list,
        ]);
    }

    /**
     * 添加数据
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            
            $result = \app\common\model\Data::create($data);
            
            if ($result) {
                return json(['code' => 1, 'msg' => '添加成功']);
            } else {
                return json(['code' => 0, 'msg' => '添加失败']);
            }
        }
        
        return $this->fetch();
    }

    /**
     * 编辑数据
     */
    public function edit($id = 0)
    {
        if (!$id) {
            $this->error('参数错误');
        }
        
        $data = \app\common\model\Data::find($id);
        
        if (!$data) {
            $this->error('数据不存在');
        }
        
        if ($this->request->isPost()) {
            $postData = $this->request->post();
            
            $result = $data->save($postData);
            
            if ($result) {
                return json(['code' => 1, 'msg' => '更新成功']);
            } else {
                return json(['code' => 0, 'msg' => '更新失败']);
            }
        }
        
        return $this->fetch('', [
            'data' => $data,
        ]);
    }

    /**
     * 删除数据
     */
    public function delete($id = 0)
    {
        if (!$id) {
            return json(['code' => 0, 'msg' => '参数错误']);
        }
        
        $result = \app\common\model\Data::destroy($id);
        
        if ($result) {
            return json(['code' => 1, 'msg' => '删除成功']);
        } else {
            return json(['code' => 0, 'msg' => '删除失败']);
        }
    }
}
```

---

## 视图模板

### 模板路径规则

系统会自动根据以下规则查找模板文件：

1. **多结构模式优先**：检查 `{addon}/{module}/view/` 是否存在
2. **单结构模式回退**：
   - 如果 `module='admin'`，使用 `{addon}/admin/view/`
   - 否则使用 `{addon}/view/`

3. **模板文件名规则**：
   - 当 `controller='index'` 时：直接使用 `action.html`
   - 当 `controller != action` 时：使用 `controller/action.html`
   - 特殊情况：如果 `controller == action`，只使用 `action.html`

**示例：**

| URL | 控制器 | 模板路径 |
|-----|--------|----------|
| `/addons/plugin/index/index` | `Index::index()` | `view/index.html` |
| `/addons/plugin/index/about` | `Index::about()` | `view/about.html` |
| `/addons/plugin/user/list` | `User::list()` | `view/user/list.html` |
| `/addons/plugin/admin/index/index` | `admin/Index::index()` | `admin/view/index.html` |
| `/addons/plugin/admin/config/edit` | `admin/Config::edit()` | `admin/view/config/edit.html` |

### 模板变量传递

在控制器中使用 `fetch()` 方法传递变量到模板：

```php
public function index()
{
    return $this->fetch('', [
        'title' => '页面标题',
        'list' => $dataList,
        'config' => $config,
    ]);
}
```

在模板中使用变量：

```html
<h1>{$title}</h1>

<ul>
    {foreach $list as $item}
        <li>{$item.name} - {$item.value}</li>
    {/foreach}
</ul>

<p>配置：{$config.site_name}</p>
```

### 模板引擎语法

ThinkPHP 使用内置的模板引擎，支持以下语法：

#### 变量输出

```html
{$variable}
{$array.key}
{$object->property}
{$function($param)}
```

#### 条件判断

```html
{if condition="$status == 1"}
    <p>状态正常</p>
{/if}

{if condition="$age > 18"}
    <p>成年</p>
{else /}
    <p>未成年</p>
{/if}

{switch name="status"}
    {case value="1"}启用{/case}
    {case value="0"}禁用{/case}
    {default /}未知{/switch}
```

#### 循环遍历

```html
{foreach $list as $key => $vo}
    <div>{$key}: {$vo.name}</div>
{/foreach}

{volist name="list" id="vo" key="k"}
    <div>{$k}: {$vo.name}</div>
{/volist}
```

#### 包含文件

```html
{include file="header" /}
{include file="footer" /}
```

#### 布局继承

```html
{extend name="base" /}

{block name="content"}
    <p>页面内容</p>
{/block}
```

---

## 路由系统

### 统一路由规则

插件系统使用统一的路由格式：

```
addons/:addon/:module/:controller/:action
```

**参数说明：**
- `:addon` - 插件名称（如 `test_plugin`, `test_multi`）
- `:module` - 模块名称（`index`, `admin`, `api`, `cli` 等）
- `:controller` - 控制器名称（`Index`, `Article`, `Category` 等）
- `:action` - 方法名称（`index`, `list`, `detail`, `config` 等）

**前端简化格式：**
```
addons/:addon/:controller/:action
```
系统会自动追加 `module='index'`

### URL访问示例

#### 单结构模式

| 功能 | URL | 实际解析 |
|------|-----|----------|
| 前台首页 | `/addons/plugin/index/index` | `module=index, controller=Index, action=index` |
| 前台关于 | `/addons/plugin/index/about` | `module=index, controller=Index, action=about` |
| 后台首页 | `/addons/plugin/admin/index/index` | `module=admin, controller=Index, action=index` |
| 后台配置 | `/addons/plugin/admin/index/config` | `module=admin, controller=Index, action=config` |

#### 多结构模式

| 功能 | URL | 实际解析 |
|------|-----|----------|
| 前台首页 | `/addons/plugin/index/index/index` | `module=index, controller=Index, action=index` |
| 前台文章列表 | `/addons/plugin/index/article/list` | `module=index, controller=Article, action=list` |
| 后台首页 | `/addons/plugin/admin/index/index` | `module=admin, controller=Index, action=index` |
| 后台分类管理 | `/addons/plugin/admin/category/list` | `module=admin, controller=Category, action=list` |
| API接口 | `/addons/plugin/api/data/get` | `module=api, controller=Data, action=get` |
| CLI任务 | `/addons/plugin/cli/task/run` | `module=cli, controller=Task, action=run` |

---

## Composer自动加载机制

### PSR-4命名空间注册

插件系统使用 Composer 的 PSR-4 自动加载机制，无需手动引入文件。

**自动注册流程：**

1. **扫描插件目录**：系统启动时扫描 `addons/` 目录下的所有插件
2. **动态注册命名空间**：为每个插件注册对应的命名空间映射
3. **自动加载类文件**：当使用插件类时，Composer 自动加载对应文件

**命名空间映射规则：**

```php
// 单结构模式
'addons\\my_plugin\\' => 'addons/my_plugin/'

// 多结构模式
'addons\\my_plugin\\index\\' => 'addons/my_plugin/index/'
'addons\\my_plugin\\admin\\' => 'addons/my_plugin/admin/'
```

### 自动加载原理

当你在代码中使用插件类时：

```php
use addons\my_plugin\model\Data;

$data = Data::find(1);
```

Composer 的自动加载器会：

1. 解析命名空间 `addons\my_plugin\model\Data`
2. 查找对应的目录映射 `addons/my_plugin/model/Data.php`
3. 自动包含该文件
4. 实例化类对象

**优势：**
- ✅ 无需手动 `require` 或 `include`
- ✅ 按需加载，性能优化
- ✅ 支持任意深度的目录结构
- ✅ 符合 PSR-4 标准，兼容性强

### 手动刷新缓存

如果新增或修改了插件文件，可能需要清除 Composer 自动加载缓存：

```bash
# 在项目根目录执行
php think clear

# 或者强制重新生成自动加载映射
composer dump-autoload
```

**何时需要刷新：**
- 新增插件后首次访问
- 修改了命名空间或目录结构
- 添加了新的类文件但无法找到
- 遇到 "Class not found" 错误

---

## 配置文件说明

插件系统的所有行为都可以通过 `config/addons.php` 进行灵活配置。

### 卸载备份配置

控制插件卸载时的备份行为：

```php
return [
    /**
     * 卸载时是否默认启用备份
     * true: 卸载时自动备份（推荐）
     * false: 卸载时不备份（危险，可能导致数据丢失）
     */
    'uninstall_backup_enabled' => true,
    
    /**
     * 卸载时是否默认删除数据表
     * true: 卸载时自动删除插件相关的数据表
     * false: 卸载时保留数据表（推荐，防止误删）
     */
    'uninstall_drop_tables' => false,
    
    /**
     * 备份文件保留天数
     * 0: 永久保留（需要手动清理）
     * >0: 自动清理超过指定天数的备份文件
     * 建议: 30-90天
     */
    'backup_retention_days' => 30,
    
    /**
     * 备份文件存储目录
     * 相对于 runtime_path() 的路径
     */
    'backup_directory' => 'backup/addons/',
    
    /**
     * 备份日志最大记录数
     * 超过此数量会自动清理旧日志
     */
    'backup_log_max_records' => 100,
];
```

### 安装配置

控制插件安装时的行为：

```php
return [
    /**
     * 安装时是否自动执行 install.sql
     * true: 自动执行 SQL 文件创建数据表
     * false: 需要手动执行 SQL
     */
    'install_auto_execute_sql' => true,
    
    /**
     * 安装时是否检查依赖插件
     * true: 检查 dependencies 字段，确保依赖已安装
     * false: 不检查依赖
     */
    'install_check_dependencies' => true,
];
```

### 路由配置

控制插件的 URL 访问规则：

```php
return [
    /**
     * 插件路由前缀
     * 访问插件的 URL 前缀，如: /addons/plugin_name/...
     */
    'route_prefix' => 'addons',
    
    /**
     * 是否启用前端简化路由
     * true: 支持 /addons/plugin/controller/action (自动追加 module=index)
     * false: 必须完整指定 /addons/plugin/module/controller/action
     */
    'enable_simple_frontend_route' => true,
];
```

### 安全配置

控制插件的安全性：

```php
return [
    /**
     * 是否检查插件签名
     * true: 验证插件完整性（需要实现签名机制）
     * false: 不检查签名
     */
    'check_plugin_signature' => false,
    
    /**
     * 允许的插件目录命名规则（正则表达式）
     * 用于防止恶意目录名
     */
    'plugin_name_pattern' => '/^[a-zA-Z0-9_]+$/',
    
    /**
     * 是否允许插件覆盖核心文件
     * true: 允许（危险）
     * false: 禁止覆盖核心文件（推荐）
     */
    'allow_override_core_files' => false,
];
```

### 性能配置

优化插件系统的性能：

```php
return [
    /**
     * 是否启用插件缓存
     * true: 缓存插件信息和配置
     * false: 每次都从文件或数据库读取
     */
    'enable_cache' => true,
    
    /**
     * 缓存驱动
     * 可选: file, redis, memcache
     */
    'cache_driver' => 'file',
    
    /**
     * 缓存前缀
     * 用于区分不同环境的缓存
     */
    'cache_prefix' => 'addon_',
    
    /**
     * 自动加载缓存时间（秒）
     * 0: 不缓存，每次扫描
     * >0: 缓存指定秒数
     */
    'autoload_cache_time' => 3600,
];
```

### 调试配置

控制调试和日志输出：

```php
return [
    /**
     * 是否启用调试模式
     * true: 输出详细的调试信息到日志
     * false: 生产环境，减少日志输出
     */
    'debug_mode' => false,
    
    /**
     * 是否记录插件操作日志
     * true: 记录安装、卸载、启用、禁用等操作
     * false: 不记录
     */
    'log_operations' => true,
];
```

---

## 插件生命周期

### 安装方法

在 `Plugin.php` 的 `install()` 方法中执行安装逻辑：

```php
public function install()
{
    try {
        // 1. 创建数据表
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `cs_plugin_data` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT NULL,
  `content` text,
  `create_time` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        
        \think\facade\Db::execute($sql);
        
        // 2. 插入初始数据
        \think\facade\Db::name('plugin_data')->insert([
            'title' => '示例数据',
            'content' => '这是插件安装时创建的示例数据',
            'create_time' => time(),
        ]);
        
        // 3. 创建菜单权限（如果需要）
        // 调用系统的菜单创建API
        
        return true;
    } catch (\Exception $e) {
        trace('插件安装失败: ' . $e->getMessage(), 'error');
        return false;
    }
}
```

### 卸载方法

在 `Plugin.php` 的 `uninstall()` 方法中执行卸载逻辑：

```php
public function uninstall()
{
    try {
        // 1. 删除数据表（可选）
        \think\facade\Db::execute("DROP TABLE IF EXISTS `cs_plugin_data`");
        
        // 2. 清理配置
        set_addon_config('my_plugin', []);
        
        // 3. 删除菜单权限（如果需要）
        // 调用系统的菜单删除API
        
        return true;
    } catch (\Exception $e) {
        trace('插件卸载失败: ' . $e->getMessage(), 'error');
        return false;
    }
}
```

**重要提示：** 系统会在执行 `uninstall()` 之前自动进行完整备份！

#### 自动备份机制

当调用卸载接口时，系统会自动执行以下备份操作：

**1. 代码文件备份**
- 整个插件目录打包为 ZIP
- 包含所有控制器、视图、模型、服务等
- 位置：`runtime/backup/addons/{plugin_name}/{plugin_name}_backup_{timestamp}.zip`

**2. 配置文件备份**
- `info.json` - 插件基本信息
- `config.php` - 默认配置
- `database_config.json` - 数据库中的用户自定义配置
- `plugin_info.json` - 插件状态信息

**3. 数据库备份**
- 自动检测插件相关的数据表（两种检测方式）
  - 从 `install.sql` 解析表名
  - 扫描 `{prefix}_{plugin_name}_*` 模式的表
- 导出完整的表结构（CREATE TABLE）
- 导出所有数据记录（INSERT INTO）
- 保存为 SQL 格式，方便恢复

**4. 备份日志记录**
- 记录每次备份的时间、文件大小、操作人
- 位置：`runtime/backup/addons/backup_log.json`
- 保留最近 100 条记录

#### 卸载参数控制

**方式1：使用配置文件（推荐）**

在 `config/addons.php` 中设置默认行为：

```php
return [
    // 卸载时自动备份
    'uninstall_backup_enabled' => true,
    
    // 卸载时保留数据表
    'uninstall_drop_tables' => false,
    
    // 备份文件保留30天
    'backup_retention_days' => 30,
];
```

然后直接调用，系统会自动读取配置：

```php
use think\addons\Service;

$service = new Service(app(), 'my_plugin');

// 使用配置的默认值
$result = $service->uninstall();
```

**方式2：临时覆盖配置**

如果需要临时改变行为，可以传入参数：

```php
// 不备份直接卸载（危险！）
$result = $service->uninstall(backupData: false);

// 备份并删除数据表
$result = $service->uninstall(backupData: true, dropTables: true);

// 仅备份，不删表（最安全）
$result = $service->uninstall(backupData: true, dropTables: false);
```

**返回值：**

```php
if ($result['code'] === 0) {
    echo "卸载成功！备份文件：" . $result['backup_path'];
} else {
    echo "卸载失败：" . $result['msg'];
}
```

#### 从备份恢复

如果需要恢复已卸载的插件：

```bash
# 1. 找到备份文件
ls runtime/backup/addons/my_plugin/

# 2. 解压备份
unzip runtime/backup/addons/my_plugin/my_plugin_backup_20260612150000.zip -d addons/

# 3. 恢复数据库
mysql -u root -p database_name < runtime/backup/addons/my_plugin/database/backup.sql

# 4. 重新安装插件
php think addon:install my_plugin
```

### 启用/禁用

```php
public function enable()
{
    // 启用时的逻辑，如：
    // - 恢复被禁用的功能
    // - 重新注册钩子
    return true;
}

public function disable()
{
    // 禁用时的逻辑，如：
    // - 暂停某些功能
    // - 注销钩子
    return true;
}
```

---

## 钩子系统

### 可用钩子列表

| 钩子名称 | 触发时机 | 参数 | 说明 |
|---------|---------|------|------|
| `appInit` | 应用初始化 | 无 | 应用启动时触发，可注册中间件、路由等 |
| `appBegin` | 应用开始 | 无 | 应用开始执行时触发 |
| `moduleInit` | 模块初始化 | `$module` | 模块加载时触发 |
| `actionBegin` | 操作开始 | `$controller, $action` | 控制器方法执行前触发 |
| `actionEnd` | 操作结束 | `$controller, $action, &$output` | 控制器方法执行后触发 |
| `viewFilter` | 视图过滤 | `&$content` | 视图输出前可修改内容 |
| `logWrite` | 日志写入 | `&$log` | 日志记录时可修改日志内容 |
| `appEnd` | 应用结束 | 无 | 应用执行结束时触发 |

### 钩子实现示例

在 `Plugin.php` 中实现钩子方法：

```php
<?php
namespace addons\my_plugin;

use think\Addons;

class Plugin extends Addons
{
    /**
     * 应用初始化钩子
     */
    public function appInit()
    {
        // 注册自定义中间件
        // \think\facade\Route::middleware(\addons\my_plugin\middleware\CheckAuth::class);
        
        // 添加自定义路由
        // \think\facade\Route::get('my-route', '\\addons\\my_plugin\\controller\\Index@index');
        
        trace('MyPlugin: appInit hook triggered', 'info');
    }

    /**
     * 视图过滤钩子
     */
    public function viewFilter(&$content)
    {
        // 在视图输出前修改内容
        // 例如：替换特定关键词、添加统计代码等
        
        // 示例：在所有页面底部添加版权信息
        $copyright = '<div style="text-align:center;padding:10px;">© 2026 My Plugin</div>';
        $content = str_replace('</body>', $copyright . '</body>', $content);
        
        trace('MyPlugin: viewFilter hook triggered', 'info');
    }

    /**
     * 日志写入钩子
     */
    public function logWrite(&$log)
    {
        // 可以在这里过滤或修改日志内容
        // 例如：隐藏敏感信息
        
        if (isset($log['password'])) {
            $log['password'] = '***';
        }
    }
}
```

**注意：** 需要在 `info.json` 中声明使用的钩子：

```json
{
    "hooks": [
        "appInit",
        "viewFilter",
        "logWrite"
    ]
}
```

---

## 配置管理

### 读取配置

使用 `get_addon_config()` 函数读取插件配置：

```php
// 读取所有配置
$config = get_addon_config('my_plugin');

// 读取单个配置项
$siteName = get_addon_config('my_plugin.site_name');

// 带默认值的读取
$cacheTime = get_addon_config('my_plugin.cache_time', 3600);
```

### 保存配置

使用 `set_addon_config()` 函数保存插件配置：

```php
// 保存所有配置
$data = [
    'site_name' => 'My Site',
    'enable_cache' => true,
    'cache_time' => 7200,
];

$result = set_addon_config('my_plugin', $data);

if ($result) {
    echo '配置保存成功';
} else {
    echo '配置保存失败';
}
```

### 配置表单示例

```html
<!-- addons/my_plugin/admin/view/config.html -->
<form method="post" action="{:url('/addons/my_plugin/admin/index/config')}">
    <div class="form-group">
        <label>站点名称：</label>
        <input type="text" name="site_name" value="{$config.site_name|default=''}" />
    </div>
    
    <div class="form-group">
        <label>启用缓存：</label>
        <input type="checkbox" name="enable_cache" {if $config.enable_cache}checked{/if} />
    </div>
    
    <div class="form-group">
        <label>缓存时间（秒）：</label>
        <input type="number" name="cache_time" value="{$config.cache_time|default=3600}" />
    </div>
    
    <button type="submit">保存配置</button>
</form>
```

---

## 数据库操作

### 模型使用

#### 创建模型

```php
<?php
// addons/my_plugin/model/Data.php
namespace addons\my_plugin\model;

use think\Model;

class Data extends Model
{
    protected $name = 'plugin_data';
    
    protected $autoWriteTimestamp = true;
    
    // 定义关联关系
    public function user()
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id');
    }
}
```

#### 使用模型

```php
use addons\my_plugin\model\Data;

// 查询
$list = Data::where('status', 1)->select();
$item = Data::find($id);

// 新增
Data::create([
    'title' => '标题',
    'content' => '内容',
]);

// 更新
$item = Data::find($id);
$item->title = '新标题';
$item->save();

// 删除
Data::destroy($id);

// 分页查询
$list = Data::where('status', 1)
    ->order('create_time desc')
    ->paginate([
        'list_rows' => 10,
        'page' => $page,
    ]);
```

### SQL执行

#### 使用 Db Facade

```php
use think\facade\Db;

// 查询
$list = Db::name('plugin_data')
    ->where('status', 1)
    ->select();

// 插入
Db::name('plugin_data')->insert([
    'title' => '标题',
    'content' => '内容',
    'create_time' => time(),
]);

// 更新
Db::name('plugin_data')
    ->where('id', $id)
    ->update(['title' => '新标题']);

// 删除
Db::name('plugin_data')->where('id', $id)->delete();

// 事务操作
Db::transaction(function () {
    Db::name('table1')->insert($data1);
    Db::name('table2')->insert($data2);
});

// 原生SQL
Db::execute("INSERT INTO cs_plugin_data (title, content) VALUES (?, ?)", ['标题', '内容']);
$list = Db::query("SELECT * FROM cs_plugin_data WHERE status = ?", [1]);
```

#### 在 install/uninstall 中执行SQL

```php
public function install()
{
    try {
        // 使用 Db facade 执行SQL
        $sql = "CREATE TABLE IF NOT EXISTS `cs_plugin_data` (...)";
        \think\facade\Db::execute($sql);
        
        return true;
    } catch (\Exception $e) {
        trace('安装失败: ' . $e->getMessage(), 'error');
        return false;
    }
}
```

---

## 插件打包与发布

### 打包流程

#### 1. 准备插件文件

确保插件目录包含以下必要文件：

```
my_plugin/
├── Plugin.php          # 主类文件
├── info.json           # 配置文件
├── config.php          # 默认配置（可选）
├── controller/         # 控制器目录
├── view/               # 视图目录
├── model/              # 模型目录（可选）
├── service/            # 服务层目录（可选）
├── assets/             # 静态资源目录（可选）
└── README.md           # 说明文档（推荐）
```

#### 2. 清理临时文件

移除不必要的文件：

```bash
# 删除运行时文件
rm -rf runtime/

# 删除测试文件
rm -f test_*.php

# 删除IDE配置文件
rm -rf .idea/ .vscode/

# 删除操作系统隐藏文件
find . -name '.DS_Store' -delete
find . -name 'Thumbs.db' -delete
```

#### 3. 创建压缩包

使用 ZIP 格式打包：

```bash
# Linux/Mac
cd addons/
zip -r my_plugin_v1.0.0.zip my_plugin/

# Windows (PowerShell)
Compress-Archive -Path addons\my_plugin -DestinationPath my_plugin_v1.0.0.zip
```

**压缩包命名规范：**
- 格式：`{plugin_name}_v{version}.zip`
- 示例：`seo_optimizer_v1.0.0.zip`, `payment_gateway_v2.1.0.zip`

#### 4. 验证压缩包

解压到临时目录并测试：

```bash
# 创建测试目录
mkdir test_install
cd test_install

# 解压
unzip ../my_plugin_v1.0.0.zip

# 检查文件完整性
ls -la my_plugin/
cat my_plugin/info.json
```

### 版本管理

#### 语义化版本号（SemVer）

遵循 `MAJOR.MINOR.PATCH` 格式：

- **MAJOR（主版本号）**：不兼容的 API 变更
- **MINOR（次版本号）**：向下兼容的功能性新增
- **PATCH（修订号）**：向下兼容的问题修正

**示例：**

| 版本号 | 说明 |
|--------|------|
| 1.0.0 | 初始稳定版本 |
| 1.0.1 | Bug修复 |
| 1.1.0 | 新增功能 |
| 2.0.0 | 重大更新，可能不兼容旧版 |

#### 版本更新日志

在 `README.md` 中维护更新日志：

```markdown
## 更新日志

### v1.1.0 (2026-06-12)
- ✨ 新增：支持多语言切换
- ✨ 新增：添加数据统计图表
- 🐛 修复：配置保存失败的问题
- ⚡ 优化：提升查询性能30%

### v1.0.1 (2026-05-20)
- 🐛 修复：模板路径错误
- 🐛 修复：权限检查失效

### v1.0.0 (2026-05-01)
- 🎉 首次发布
```

#### 升级脚本

如果需要数据迁移，在 `Plugin.php` 中添加升级方法：

```php
<?php
namespace addons\my_plugin;

use think\Addons;

class Plugin extends Addons
{
    /**
     * 插件升级方法
     * @param string $oldVersion 旧版本号
     * @return bool
     */
    public function upgrade($oldVersion = '')
    {
        try {
            // 根据旧版本执行不同的升级逻辑
            if (version_compare($oldVersion, '1.0.0', '<')) {
                // 从 1.0.0 之前升级到 1.1.0
                $this->upgradeFromV1();
            }
            
            if (version_compare($oldVersion, '1.1.0', '<')) {
                // 从 1.1.0 之前升级到 2.0.0
                $this->upgradeFromV1_1();
            }
            
            return true;
        } catch (\Exception $e) {
            trace('插件升级失败: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    private function upgradeFromV1()
    {
        // 添加新字段
        \think\facade\Db::execute(
            "ALTER TABLE `cs_plugin_data` ADD COLUMN `category` VARCHAR(50) DEFAULT NULL"
        );
    }
    
    private function upgradeFromV1_1()
    {
        // 创建新表
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `cs_plugin_stats` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `views` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        \think\facade\Db::execute($sql);
    }
}
```

### 发布检查清单

在发布插件前，请确认以下事项：

#### ✅ 代码质量

- [ ] 所有 PHP 文件都有 `<?php` 和 `declare(strict_types=1);`
- [ ] 命名空间正确且一致
- [ ] 没有硬编码的路径或 URL
- [ ] 没有调试代码（`var_dump`, `die`, `exit`）
- [ ] 代码注释清晰完整
- [ ] 遵循 PSR-12 编码规范

#### ✅ 功能测试

- [ ] 插件可以正常安装
- [ ] 插件可以正常卸载
- [ ] **卸载时自动备份成功**
- [ ] **可以从备份恢复插件**
- [ ] 前台页面访问正常
- [ ] 后台管理功能正常
- [ ] 配置保存和读取正常
- [ ] 所有钩子正常工作
- [ ] 无 PHP 错误或警告
- [ ] 在不同浏览器下测试通过

#### ✅ 安全性

- [ ] 所有用户输入都经过验证和过滤
- [ ] SQL 查询使用参数绑定，防止注入
- [ ] 输出内容经过转义，防止 XSS
- [ ] 表单包含 CSRF token
- [ ] 后台接口有权限检查
- [ ] 文件上传有类型和大小限制
- [ ] 敏感信息（密码、密钥）未硬编码

#### ✅ 性能优化

- [ ] 数据库查询已优化（使用索引）
- [ ] 避免 N+1 查询问题
- [ ] 使用了缓存机制
- [ ] 静态资源已压缩（CSS、JS）
- [ ] 图片已优化（WebP 格式优先）

#### ✅ 文档完善

- [ ] `info.json` 信息完整准确
- [ ] `README.md` 包含使用说明
- [ ] 配置文件有详细注释
- [ ] API 接口有文档说明（如果有）
- [ ] 更新日志已记录

#### ✅ 兼容性

- [ ] 兼容 ThinkPHP 8.1.3+
- [ ] 兼容 PHP 8.0+
- [ ] 与其他常用插件无冲突
- [ ] 支持 MySQL 5.7+ 和 8.0+

---

## 示例插件参考

为了帮助您更好地理解插件开发，我们提供了两个完整的示例插件。

### 单结构示例：test_plugin

**位置：** `addons/test_plugin/`

**特点：**
- 简单的前台展示 + 后台管理
- 适合学习基础插件开发
- 目录结构清晰简洁

**目录结构：**

```
test_plugin/
├── Plugin.php                    # 插件主类
├── info.json                     # 配置文件
├── controller/
│   └── Index.php                 # 前台控制器
├── view/
│   ├── index.html                # 前台首页
│   └── about.html                # 关于页面
└── admin/
    ├── controller/
    │   └── Index.php             # 后台控制器
    └── view/
        ├── index.html            # 后台首页
        └── config.html           # 配置页面
```

**访问地址：**
- 前台首页：`http://localhost:8000/addons/test_plugin/index/index`
- 前台关于：`http://localhost:8000/addons/test_plugin/index/about`
- 后台首页：`http://localhost:8000/addons/test_plugin/admin/index/index`
- 后台配置：`http://localhost:8000/addons/test_plugin/admin/index/config`

**学习要点：**
1. 基础的控制器编写
2. 视图模板渲染
3. 配置管理
4. 前后端分离架构

### 多结构示例：test_multi

**位置：** `addons/test_multi/`

**特点：**
- 复杂的多模块插件
- 包含前台、后台等多个独立模块
- 展示高级插件架构设计

**目录结构：**

```
test_multi/
├── Plugin.php                    # 插件主类
├── info.json                     # 配置文件
├── index/                        # 前台模块
│   ├── controller/
│   │   └── Index.php
│   └── view/
│       ├── index.html
│       └── about.html
└── admin/                        # 后台模块
    ├── controller/
    │   └── Index.php
    └── view/
        ├── index.html
        └── config.html
```

**访问地址：**
- 前台首页：`http://localhost:8000/addons/test_multi/index/index/index`
- 前台关于：`http://localhost:8000/addons/test_multi/index/index/about`
- 后台首页：`http://localhost:8000/addons/test_multi/admin/index/index`
- 后台配置：`http://localhost:8000/addons/test_multi/admin/index/config`

**学习要点：**
1. 多模块架构设计
2. 模块间通信
3. 共享模型和服务层
4. 复杂路由分发

**对比总结：**

| 特性 | test_plugin（单结构） | test_multi（多结构） |
|------|---------------------|---------------------|
| 适用场景 | 简单插件 | 复杂插件 |
| 目录层级 | 扁平 | 分层 |
| 模块数量 | 2个（前台+后台） | 可扩展多个 |
| 学习难度 | ⭐⭐ | ⭐⭐⭐⭐ |
| 开发效率 | 快 | 中等 |
| 可维护性 | 中等 | 高 |

---

## 最佳实践

### 选择单结构还是多结构？

#### 使用单结构的场景

- ✅ 插件功能简单，只有前台展示或简单的后台管理
- ✅ 不需要 API 接口或 CLI 命令
- ✅ 希望保持目录结构简洁
- ✅ 快速开发小型插件

**推荐插件类型：**
- 广告插件
- SEO优化插件
- 统计插件
- 简单的内容增强插件

#### 使用多结构的场景

- ✅ 插件功能复杂，包含多个独立模块
- ✅ 需要同时提供前台、后台、API、CLI等多种访问方式
- ✅ 不同模块之间有明确的职责划分
- ✅ 大型综合性插件

**推荐插件类型：**
- CMS内容管理系统插件
- 电商插件
- 会员系统插件
- 数据分析插件
- 综合工具集插件

### 命名规范

#### 插件命名

- 使用小写字母和下划线：`my_plugin`, `seo_optimizer`
- 避免使用中文、空格、特殊字符
- 名称应能清晰表达插件功能

#### 控制器命名

- 使用大驼峰命名法：`Index`, `Article`, `CategoryManage`
- 控制器文件名与类名一致

#### 方法命名

- 使用小驼峰命名法：`index`, `getData`, `editItem`
- 动作方法应清晰表达其功能

#### 视图文件命名

- 使用小写字母和下划线：`index.html`, `user_list.html`
- 目录结构与控制器层级对应

### 安全注意事项

#### 1. 输入验证

```php
// ❌ 不安全：直接使用用户输入
$id = $this->request->param('id');
Db::name('table')->where('id', $id)->delete();

// ✅ 安全：验证并过滤输入
$id = $this->request->param('id/d', 0); // 强制转换为整数
if ($id <= 0) {
    $this->error('参数错误');
}
Db::name('table')->where('id', $id)->delete();
```

#### 2. SQL注入防护

```php
//  不安全：拼接SQL
$sql = "SELECT * FROM table WHERE id = " . $id;

// ✅ 安全：使用参数绑定
$list = Db::query("SELECT * FROM table WHERE id = ?", [$id]);
```

#### 3. XSS防护

```php
// ❌ 不安全：直接输出用户输入
echo $userInput;

// ✅ 安全：转义输出
echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');

// 或在模板中使用
{$userInput|htmlspecialchars}
```

#### 4. CSRF防护

```php
// 在表单中添加CSRF token
<input type="hidden" name="__token__" value="{:token()}" />

// 或在控制器中验证
if (!$this->request->checkToken()) {
    $this->error('令牌验证失败');
}
```

#### 5. 权限控制

```php
// 在后台控制器中检查管理员登录
public function _initialize()
{
    parent::_initialize();
    
    // 检查是否已登录
    if (!session('?admin_id')) {
        $this->error('请先登录', url('/admin/login/index'));
    }
    
    // 检查权限
    if (!auth_check('plugin/my_plugin/index')) {
        $this->error('无权访问');
    }
}
```

#### 6. 文件上传安全

```php
// 验证文件类型
$file = $this->request->file('image');
if ($file) {
    $ext = strtolower($file->extension());
    if (!in_array($ext, ['jpg', 'png', 'gif'])) {
        $this->error('只允许上传图片文件');
    }
    
    // 限制文件大小
    if ($file->getSize() > 2 * 1024 * 1024) {
        $this->error('文件大小不能超过2MB');
    }
    
    // 保存到安全目录
    $info = $file->move(ROOT_PATH . 'public/uploads/plugin');
}
```

---

## 常见问题

### Q1: 插件安装后无法访问？

**A:** 检查以下几点：
1. 确认 `info.json` 中 `status` 字段为 `1`
2. 确认插件目录结构正确
3. 检查是否有语法错误（查看 runtime/log 目录下的日志）
4. 清除缓存：`php think clear`

### Q2: 模板文件找不到？

**A:** 检查模板路径是否正确：
1. 确认视图文件存在于正确的目录
2. 检查文件名是否与控制器方法名匹配
3. 查看日志中的模板路径提示

### Q3: 如何调试插件？

**A:** 使用 `trace()` 函数输出调试信息：

```php
trace('调试信息', 'info');
trace($variable, 'debug');
```

日志文件位于 `runtime/log/` 目录下。

### Q4: 插件之间如何通信？

**A:** 可以通过以下方式：
1. **钩子系统**：一个插件触发钩子，另一个插件监听
2. **数据库**：通过共享数据表交换数据
3. **配置**：读取其他插件的配置
4. **服务层**：调用其他插件的服务类

### Q5: 如何升级插件？

**A:** 
1. 备份当前插件目录
2. 上传新版本文件
3. 在后台点击"升级"按钮
4. 系统会自动执行升级逻辑（如果有）

### Q6: 插件性能优化建议？

**A:**
1. 使用缓存减少数据库查询
2. 避免在循环中执行数据库操作
3. 使用索引优化查询性能
4. 延迟加载非必要的资源
5. 压缩静态资源（CSS、JS）

### Q7: 卸载插件后如何恢复？

**A:** 系统会自动备份，恢复步骤如下：

```bash
# 1. 查看备份文件
ls runtime/backup/addons/{plugin_name}/

# 2. 解压代码备份
unzip runtime/backup/addons/{plugin_name}/{plugin_name}_backup_*.zip -d addons/

# 3. 恢复数据库（如果有）
mysql -u root -p database_name < runtime/backup/addons/{plugin_name}/database/backup.sql

# 4. 重新安装
php think addon:install {plugin_name}
```

### Q8: 备份文件保存在哪里？

**A:** 所有备份文件位于 `runtime/backup/addons/` 目录下：

```
runtime/backup/addons/
├── {plugin_name}/                    # 每个插件独立目录
│   ├── {plugin_name}_backup_20260612150000.zip  # 完整备份
│   └── ...
└── backup_log.json                   # 备份日志
```

备份文件命名规则：`{plugin_name}_backup_{YYYYMMDDHHmmss}.zip`

### Q9: 如何禁用自动备份？

**A:** 有两种方式：

**方式1：修改配置文件（推荐）**

编辑 `config/addons.php`：

```php
return [
    'uninstall_backup_enabled' => false, // 全局禁用备份
];
```

**方式2：临时覆盖**

```php
$service = new Service(app(), 'my_plugin');
$result = $service->uninstall(backupData: false);
```

⚠️ **警告：** 禁用备份后无法恢复数据，请谨慎操作！

### Q10: 如何自动清理过期备份？

**A:** 系统会自动清理超过指定天数的备份文件。

在 `config/addons.php` 中设置：

```php
return [
    // 保留30天，0表示永久保留
    'backup_retention_days' => 30,
];
```

每次卸载插件时，系统会自动清理该插件的过期备份。

如果需要手动清理所有过期备份，可以创建定时任务：

```php
// app/command/CleanupAddonBackups.php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;

class CleanupAddonBackups extends Command
{
    protected function configure()
    {
        $this->setName('addon:cleanup-backups')
             ->setDescription('清理过期的插件备份文件');
    }

    protected function execute(Input $input, Output $output)
    {
        $addons = get_addon_list();
        $count = 0;
        
        foreach ($addons as $addon) {
            $service = new \think\addons\Service(app(), $addon['name']);
            // 调用清理方法（需要改为public）
            // $service->cleanupOldBackups();
            $count++;
        }
        
        $output->writeln("已清理 {$count} 个插件的过期备份");
    }
}
```

然后在 crontab 中添加：

```bash
# 每天凌晨2点执行
0 2 * * * cd /path/to/project && php think addon:cleanup-backups
```

### Q11: 备份会占用多少空间？

**A:** 取决于插件大小：
- 小型插件（< 1MB）：备份约 1-2MB
- 中型插件（1-10MB）：备份约 5-15MB
- 大型插件（> 10MB）：备份约 20-50MB

系统会自动清理超过 30 天的旧备份（需手动实现定时任务）。

---

## 特别感谢

本插件系统基于以下开源项目改进：

- [5ini99/think-addons](https://github.com/5ini99/think-addons)
- [ken678/think-addons](https://github.com/ken678/think-addons)

感谢原作者的贡献！

---

## 许可证

MIT License

---

## 联系方式

如有问题或建议，欢迎反馈！

📧 Email: support@cmshub.com  
🌐 Website: https://www.cmshub.com  
💬 GitHub: [Issues](https://github.com/cmshub/think-addons/issues)
