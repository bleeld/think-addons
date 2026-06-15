<?php
declare(strict_types=1);
namespace think\addons\dispatch;

use think\addons\Controller as AddonsController;

/**
 * 插件后台管理分发控制器
 */
class AdminController extends AddonsController
{
    protected $addon = '';
    protected $controller = 'Index';
    protected $action = 'index';

    public function __construct(\think\App $app)
    {
        parent::__construct($app);
        $this->addon = $this->request->route('addon', '');
        
        // 记录调试信息
        trace("AdminController constructed, addon: {$this->addon}", 'info');
        trace("Route params: " . json_encode($this->request->route()), 'info');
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

    /**
     * 后台管理入口
     * 路由参数: addon, controller, action
     */
    public function index()
    {
        // 输出调试信息
        echo "<!-- AdminController::index called -->\n";
        echo "<!-- addon: {$this->addon} -->\n";
        
        $controller = $this->request->route('controller', 'Index');
        $action = $this->request->route('action', 'index');
        
        echo "<!-- controller: {$controller}, action: {$action} -->\n";
        
        $this->controller = $controller;
        $this->action = $action;
        
        return $this->__call($action, []);
    }
    
    /**
     * 动态调用后台控制器方法
     */
    public function __call($method, $args)
    {
        $controller = $this->controller;
        $action = $this->action;
        
        // 构建后台控制器类名
        $controllerClass = "\\addons\\{$this->addon}\\admin\\controller\\" . parse_name($controller, 1);
        
        trace("尝试加载后台控制器: {$controllerClass}", 'info');
        
        if (class_exists($controllerClass)) {
            $controllerObj = new $controllerClass($this->app);
            
            trace("控制器加载成功，调用方法: {$action}", 'info');
            
            if (method_exists($controllerObj, $action)) {
                return call_user_func_array([$controllerObj, $action], $args);
            }
        }
        
        trace("控制器或方法不存在: {$controllerClass}::{$action}", 'error');
        $this->error('控制器或方法不存在: ' . $controller . '/' . $action);
    }
}
