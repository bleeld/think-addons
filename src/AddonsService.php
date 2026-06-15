<?php
declare(strict_types=1);
namespace think;

use think\addons\App;
use think\facade\Config;
use think\Route;
use think\Service;

class AddonsService extends Service
{
    public function register()
    {
        $this->app->bind(['addons' => App::class]);
        !defined('ADDON_PATH') && define('ADDON_PATH', $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR);
        
        $this->installConfig();
        $this->registerAddonNamespaces();
        
        $this->app->addons->autoload();
        $this->app->event->trigger('addon_init');
    }
    
    protected function installConfig(): void
    {
        $configFile = $this->app->getRootPath() . 'config' . DIRECTORY_SEPARATOR . 'addons.php';
        $defaultConfig = __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'addons.php';
        
        if (!is_file($configFile) && is_file($defaultConfig)) {
            try {
                $configDir = dirname($configFile);
                if (!is_dir($configDir)) {
                    @mkdir($configDir, 0755, true);
                }
                
                @copy($defaultConfig, $configFile);
                
                if ($this->app->isDebug()) {
                    trace('[Addons] 已自动创建配置文件: config/addons.php', 'info');
                }
            } catch (\Exception $e) {
                if ($this->app->isDebug()) {
                    trace('[Addons] 配置文件复制失败: ' . $e->getMessage(), 'error');
                }
            }
        }
    }

    public function boot()
    {
        $this->registerRoutes(function (Route $route) {
            // 统一路由规则：addons/:addon/[:module]/[:controller]/[:action]
            // 前端：module默认为index，可省略
            // 后台/其他端：module必须显式指定（如admin、api等）
            
            // 4段路由（完整格式）：addons/:addon/:module/:controller/:action
            $route->rule("addons/:addon/:module/:controller/:action", "\\think\\addons\\dispatch\\Controller@index")
                ->name('addons_full');
            
            // 3段路由（前端简化格式，module默认为index）：addons/:addon/:controller/:action
            $route->rule("addons/:addon/:controller/:action", "\\think\\addons\\dispatch\\Controller@index")
                ->append(['module' => 'index'])  // 默认module为index
                ->name('addons');

            $routeArr = (array) Config::get('addons.route');
            foreach ($routeArr as $k => $v) {
                if (is_array($v)) {
                    $domain = $v['domain'];
                    $drules = [];
                    foreach ($v['rule'] as $m => $n) {
                        [$addon, $controller, $action] = explode('/', $n);
                        $drules[$m] = [
                            'addon' => $addon, 'controller' => $controller, 'action' => $action,
                            'indomain' => 1,
                        ];
                    }
                    $route->domain($domain, function () use ($drules, $route, $dispatch) {
                        foreach ($drules as $k => $rule) {
                            $route->rule($k, $dispatch)
                                ->name($k)
                                ->completeMatch(true)
                                ->append($rule);
                        }
                    });
                } else {
                    if (!$v) {
                        continue;
                    }
                    [$addon, $controller, $action] = explode('/', $v);
                    $route->rule($k, $dispatch)
                        ->name($k)
                        ->completeMatch(true)
                        ->append(['addon' => $addon, 'controller' => $controller, 'action' => $action]);
                }
            }
        });
    }
    
    protected function registerAddonNamespaces(): void
    {
        $addonPath = ADDON_PATH;
        if (!is_dir($addonPath)) {
            return;
        }
        
        $composerLoader = require $this->app->getRootPath() . 'vendor/autoload.php';
        
        $dirs = glob($addonPath . '*', GLOB_ONLYDIR);
        foreach ($dirs as $dir) {
            $addonName = basename($dir);
            
            $controllerDir = $dir . DIRECTORY_SEPARATOR . 'controller';
            $adminControllerDir = $dir . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'controller';
            
            if (is_dir($controllerDir) || is_dir($adminControllerDir)) {
                $namespace = 'addons\\' . $addonName;
                $composerLoader->addPsr4($namespace . '\\', $dir . DIRECTORY_SEPARATOR);
                
                if ($this->app->isDebug()) {
                    trace("[Addons] 已注册命名空间: {$namespace} => {$dir}", 'info');
                }
            }
        }
    }
}
