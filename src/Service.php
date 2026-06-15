<?php

declare(strict_types=1);

namespace think\addons;

use think\Service as BaseService;
use think\facade\Route;
use think\facade\Event;
use think\facade\Db;
use think\facade\Log;

/**
 * 插件服务提供者
 */
class Service extends BaseService
{
    /**
     * 注册服务
     */
    public function register()
    {
        $this->app->bind('addons', Addons::class);
        $this->app->bind('addon_manager', AddonManager::class);
        
        // 注册 CLI 命令
        $this->commands([
            'addon:list'    => \think\addons\command\AddonList::class,
            'addon:install' => \think\addons\command\AddonInstall::class,
            'addon:enable'  => \think\addons\command\AddonEnable::class,
            'addon:disable' => \think\addons\command\AddonDisable::class,
            'addon:make'    => \think\addons\command\AddonMake::class,
        ]);
    }

    /**
     * 启动服务
     */
    public function boot()
    {
        $this->scanAndRegisterAddons();
        $this->bootAddonPlugins();
    }

    /**
     * 扫描插件目录并注册路由和钩子（合并为一次扫描）
     */
    protected function scanAndRegisterAddons()
    {
        $addonPath = root_path() . 'addons' . DIRECTORY_SEPARATOR;
        if (!is_dir($addonPath)) {
            return;
        }

        $dirs = glob($addonPath . '*', GLOB_ONLYDIR);
        if (!$dirs) {
            return;
        }

        foreach ($dirs as $dir) {
            $name = basename($dir);
            $info = Addons::getInfoFromFile($dir);

            if (!$info || empty($info['status'])) {
                continue;
            }

            // 获取插件结构类型
            $appStructure = $info['app_structure'] ?? 'auto';
            $structure = Addons::detectStructure($dir, $appStructure);

            // 注册路由
            $this->registerAddonRoutes($name, $structure);

            // 注册钩子
            $this->registerAddonHooks($dir);
        }
    }

    /**
     * 注册插件路由
     * @param string $name 插件名称
     * @param string $structure 插件结构类型
     */
    protected function registerAddonRoutes(string $name, string $structure)
    {
        $dir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR;
        $info = Addons::getInfoFromFile($dir);

        // 加载插件自定义路由文件 route.php
        $this->loadAddonRouteFile($dir, $name);

        // 获取插件中间件
        $middlewares = $this->getAddonMiddlewares($dir, $name);

        try {
            $domainConfig = Db::name('addons_domains')
                ->where('addon_name', $name)
                ->where('status', 1)
                ->find();
        } catch (\Exception $e) {
            $domainConfig = null;
        }

        if ($domainConfig && !empty($domainConfig['domain'])) {
            $this->registerDomainRoutes($domainConfig['domain'], $name, $structure, $middlewares);
        } else {
            $this->registerStandardRoutes($name, $structure, $middlewares, $info);
        }
    }

    /**
     * 加载插件自定义路由文件
     */
    protected function loadAddonRouteFile(string $dir, string $name): void
    {
        $routeFile = $dir . 'route.php';
        if (is_file($routeFile)) {
            $routeConfig = include $routeFile;
            if (is_array($routeConfig)) {
                foreach ($routeConfig as $path => $definition) {
                    if (is_string($definition)) {
                        Route::rule("addons/{$name}/{$path}", $definition);
                    } elseif (is_array($definition)) {
                        $method = $definition['method'] ?? 'rule';
                        $route = $definition['route'] ?? '';
                        $middleware = $definition['middleware'] ?? [];
                        $rule = Route::$method("addons/{$name}/{$path}", $route);
                        if (!empty($middleware)) {
                            $rule->middleware($middleware);
                        }
                    }
                }
            }
        }
    }

    /**
     * 获取插件中间件配置
     */
    protected function getAddonMiddlewares(string $dir, string $name): array
    {
        $middlewares = [];

        // 从 middleware.php 文件加载
        $middlewareFile = $dir . 'middleware.php';
        if (is_file($middlewareFile)) {
            $config = include $middlewareFile;
            if (is_array($config)) {
                $middlewares = $config;
            }
        }

        // 从 middleware 目录加载
        $middlewareDir = $dir . 'middleware' . DIRECTORY_SEPARATOR;
        if (is_dir($middlewareDir)) {
            $files = glob($middlewareDir . '*.php');
            foreach ($files as $file) {
                $class = 'addons\\' . $name . '\\middleware\\' . pathinfo($file, PATHINFO_FILENAME);
                if (class_exists($class)) {
                    $middlewares[] = $class;
                }
            }
        }

        return $middlewares;
    }

    /**
     * 注册域名路由
     */
    protected function registerDomainRoutes(string $domain, string $name, string $structure, array $middlewares = [])
    {
        Route::domain($domain, function () use ($name, $structure, $middlewares) {
            $this->buildRoutes($name, $structure, $middlewares);
        });
    }

    /**
     * 注册标准路由（非域名绑定）
     */
    protected function registerStandardRoutes(string $name, string $structure, array $middlewares = [], array $info = [])
    {
        // API 模式：自动注册 api/ 前缀路由，返回 JSON
        if (!empty($info['api_mode'])) {
            $this->registerApiRoutes($name, $structure, $middlewares);
        }

        $this->buildRoutes($name, $structure, $middlewares);
    }

    /**
     * 构建路由规则
     */
    protected function buildRoutes(string $name, string $structure, array $middlewares = []): void
    {
        $prefix = "addons/{$name}";

        if ($structure === 'multi') {
            $rule1 = Route::rule("{$prefix}/:module/:controller/:action", "\\addons\\{$name}\\:module\\controller\\:controller/:action")
                ->pattern(['module' => '[a-z]+', 'controller' => '[a-zA-Z]+', 'action' => '[a-zA-Z]+'])
                ->option(['default_controller' => 'Index', 'default_action' => 'index']);

            Route::rule("{$prefix}/:module/:controller", "\\addons\\{$name}\\:module\\controller\\:controller/index")
                ->pattern(['module' => '[a-z]+', 'controller' => '[a-zA-Z]+']);

            Route::rule("{$prefix}/:module", "\\addons\\{$name}\\:module\\controller\\Index/index")
                ->pattern(['module' => '[a-z]+']);

            Route::rule($prefix, "\\addons\\{$name}\\index\\controller\\Index/index");
        } else {
            $rule1 = Route::rule("{$prefix}/:controller/:action", "\\addons\\{$name}\\controller\\:controller/:action")
                ->pattern(['controller' => '[a-zA-Z]+', 'action' => '[a-zA-Z]+'])
                ->option(['default_controller' => 'Index', 'default_action' => 'index']);

            Route::rule("{$prefix}/:controller", "\\addons\\{$name}\\controller\\:controller/index")
                ->pattern(['controller' => '[a-zA-Z]+']);

            Route::rule($prefix, "\\addons\\{$name}\\controller\\Index/index");
        }

        // 应用中间件
        if (!empty($middlewares) && isset($rule1)) {
            $rule1->middleware($middlewares);
        }
    }

    /**
     * 注册 API 路由（自动 JSON 响应）
     */
    protected function registerApiRoutes(string $name, string $structure, array $middlewares = []): void
    {
        $prefix = "api/addons/{$name}";

        if ($structure === 'multi') {
            Route::rule("{$prefix}/:module/:controller/:action", "\\addons\\{$name}\\:module\\controller\\:controller/:action")
                ->pattern(['module' => '[a-z]+', 'controller' => '[a-zA-Z]+', 'action' => '[a-zA-Z]+'])
                ->allowCrossDomain()
                ->middleware($middlewares);
        } else {
            Route::rule("{$prefix}/:controller/:action", "\\addons\\{$name}\\controller\\:controller/:action")
                ->pattern(['controller' => '[a-zA-Z]+', 'action' => '[a-zA-Z]+'])
                ->allowCrossDomain()
                ->middleware($middlewares);
        }
    }

    /**
     * 注册插件钩子
     * @param string $dir 插件目录
     */
    protected function registerAddonHooks(string $dir)
    {
        $eventFile = $dir . DIRECTORY_SEPARATOR . 'event.php';
        if (is_file($eventFile)) {
            $events = include $eventFile;
            if (is_array($events)) {
                foreach ($events as $event => $listeners) {
                    if (is_array($listeners)) {
                        foreach ($listeners as $listener) {
                            Event::listen($event, $listener);
                        }
                    } else {
                        Event::listen($event, $listeners);
                    }
                }
            }
        }
    }

    /**
     * 启动插件 Plugin 类（调用 boot 方法）
     */
    protected function bootAddonPlugins()
    {
        $addonPath = root_path() . 'addons' . DIRECTORY_SEPARATOR;
        if (!is_dir($addonPath)) {
            return;
        }

        $dirs = glob($addonPath . '*', GLOB_ONLYDIR);
        if (!$dirs) {
            return;
        }

        $manager = AddonManager::getInstance();

        foreach ($dirs as $dir) {
            $name = basename($dir);
            $info = Addons::getInfoFromFile($dir);

            if (!$info || empty($info['status'])) {
                continue;
            }

            // 检查是否禁用
            if (is_file($dir . DIRECTORY_SEPARATOR . '.disabled')) {
                continue;
            }

            // 查找 Plugin 类
            $pluginClass = $this->findPluginClass($name, $dir);
            if ($pluginClass && class_exists($pluginClass)) {
                try {
                    $plugin = new $pluginClass();
                    if (method_exists($plugin, 'boot')) {
                        $plugin->boot();
                    }
                    $manager->markInitialized($name);
                } catch (\Throwable $e) {
                    Log::error("Addon plugin boot error [{$name}]: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * 查找插件的 Plugin 入口类
     */
    protected function findPluginClass(string $name, string $dir): ?string
    {
        // 查找方式1：info.json 中指定 plugin_class
        $info = Addons::getInfoFromFile($dir);
        if (!empty($info['plugin_class'])) {
            return $info['plugin_class'];
        }

        // 查找方式2：插件根目录下的 Plugin.php
        $pluginFile = $dir . DIRECTORY_SEPARATOR . 'Plugin.php';
        if (is_file($pluginFile)) {
            $class = "addons\\{$name}\\Plugin";
            if (class_exists($class)) {
                return $class;
            }
        }

        // 查找方式3：与插件名同名的类（如 demo -> Demo.php）
        $className = ucfirst($name);
        $classFile = $dir . DIRECTORY_SEPARATOR . $className . '.php';
        if (is_file($classFile)) {
            $class = "addons\\{$name}\\{$className}";
            if (class_exists($class)) {
                return $class;
            }
        }

        return null;
    }
}
