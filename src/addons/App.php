<?php
declare(strict_types=1);
namespace think\addons;

use think\App as BaseApp;
use think\facade\Cache;
use think\facade\Config;
use think\helper\Str;

class App
{
    protected $app;
    public $addonPath;

    public function __construct(BaseApp $app)
    {
        $this->app       = $app;
        $this->addonPath = $this->getRootPath();
    }

    public function autoload()
    {
        $this->loadEvents();
    }

    public function loadEvents()
    {
        $hooks = $this->app->isDebug() ? [] : Cache::get('hooks', []);
        if (empty($hooks)) {
            $hooks = (array) Config::get('addons.hooks');
            foreach ($hooks as $key => $values) {
                if (is_string($values)) {
                    $values = explode(',', $values);
                } else {
                    $values = (array) $values;
                }
                $hooks[$key] = array_filter(array_map(function ($v) use ($key) {
                    return [get_addon_class($v), Str::camel($key)];
                }, $values));
            }
            Cache::set('hooks', $hooks);
        }
        $this->app->event->listenEvents($hooks);
        if (isset($hooks['app_init'])) {
            foreach ($hooks['app_init'] as $k => $v) {
                $this->app->invoke($v);
            }
        }
    }

    public function getAddonName(): string
    {
        return $this->app->request->route('addon') ?: '';
    }

    public function getAddonPath(): string
    {
        $rootPath  = $this->getRootPath();
        $addonName = $this->getAddonName();
        return $rootPath . $addonName . DIRECTORY_SEPARATOR;
    }

    public function getRootPath()
    {
        if (defined('ADDON_PATH')) {
            return ADDON_PATH;
        }
        
        $addonsPath = $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR;
        if (!is_dir($addonsPath)) {
            @mkdir($addonsPath, 0755, true);
        }
        return $addonsPath;
    }

    public function getNamespace(): string
    {
        return Config::get('addons.addon_namespace') ?: 'addons';
    }
}
