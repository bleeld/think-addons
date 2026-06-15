<?php
declare(strict_types=1);
namespace think\addons\dispatch;

use think\addons\Controller as AddonsController;

class Controller extends AddonsController
{
    protected $addon = '';
    protected $controller = 'Index';
    protected $action = 'index';

    public function __construct(\think\App $app)
    {
        parent::__construct($app);
        $this->addon = $this->request->route('addon', '');
    }

    protected function initialize()
    {
        parent::initialize();
        
        if (!$this->addon) {
            $this->error('插件不存在');
        }
        
        $addonDir = ADDON_PATH . $this->addon . DIRECTORY_SEPARATOR;
        if (!is_dir($addonDir)) {
            $this->error('插件目录不存在');
        }
        
        $info = get_addon_info($this->addon);
        if (empty($info) || !isset($info['status']) || $info['status'] != 1) {
            $this->error('插件未启用');
        }
    }

    public function index()
    {
        // 获取路由参数（使用短名称避免与 ThinkPHP 内置参数冲突）
        $module = $this->request->route('m', 'index');
        $controller = $this->request->route('c', 'Index');
        $action = $this->request->route('a', 'index');
        
        // 调试日志：记录所有路由参数
        $allParams = $this->request->route();
        trace([
            'debug_info' => [
                'addon' => $this->addon,
                'module (from route m)' => $module,
                'controller (from route c)' => $controller,
                'action (from route a)' => $action,
                'all_route_params' => $allParams,
                'request_url' => $this->request->url(),
                'request_pathinfo' => $this->request->pathinfo(),
            ],
        ], 'info');
        
        $this->controller = $controller;
        $this->action = $action;
        
        // 尝试多结构模式：检查 {addon}/{module}/controller/ 是否存在
        $addonPath = ADDON_PATH ?? $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR;
        $multiModuleControllerDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'controller' . DIRECTORY_SEPARATOR;
        
        if (is_dir($multiModuleControllerDir)) {
            // 使用多结构模式：addons/{addon}/{module}/controller/
            return $this->loadFromMultiModule($module, $controller, $action);
        } else {
            // 回退到单结构模式
            if ($module === 'admin') {
                // 后台管理：转发到 AdminController
                return $this->forwardToAdmin($controller, $action);
            } else {
                // 前台或其他模块：使用默认逻辑
                return $this->__call($action, []);
            }
        }
    }
    
    /**
     * 从多结构模式加载控制器
     */
    protected function loadFromMultiModule($module, $controller, $action)
    {
        $controllerClass = "\\addons\\{$this->addon}\\{$module}\\controller\\" . parse_name($controller, 1);
        
        trace("尝试加载多结构控制器: {$controllerClass}", 'info');
        
        if (class_exists($controllerClass)) {
            $controllerObj = new $controllerClass($this->app);
            
            trace("控制器加载成功，调用方法: {$action}", 'info');
            
            if (method_exists($controllerObj, $action)) {
                return call_user_func_array([$controllerObj, $action], []);
            }
        }
        
        trace("控制器或方法不存在: {$controllerClass}::{$action}", 'error');
        $this->error('控制器或方法不存在: ' . $module . '/' . $controller . '/' . $action);
    }
    
    /**
     * 转发到后台控制器
     */
    protected function forwardToAdmin($controller, $action)
    {
        $controllerClass = "\\addons\\{$this->addon}\\admin\\controller\\" . parse_name($controller, 1);
        
        trace("尝试加载后台控制器: {$controllerClass}", 'info');
        
        if (class_exists($controllerClass)) {
            $controllerObj = new $controllerClass($this->app);
            
            trace("控制器加载成功，调用方法: {$action}", 'info');
            
            if (method_exists($controllerObj, $action)) {
                return call_user_func_array([$controllerObj, $action], []);
            }
        }
        
        trace("控制器或方法不存在: {$controllerClass}::{$action}", 'error');
        $this->error('控制器或方法不存在: ' . $controller . '/' . $action);
    }
    
    public function __call($method, $args)
    {
        $controller = $this->controller;
        $action = $this->action;
        
        $controllerClass = "\\addons\\{$this->addon}\\controller\\" . parse_name($controller, 1);
        
        if (class_exists($controllerClass)) {
            $controllerObj = new $controllerClass($this->app);
            
            if (method_exists($controllerObj, $action)) {
                return call_user_func_array([$controllerObj, $action], $args);
            }
        }
        
        $this->error('方法不存在: ' . $action);
    }
}
