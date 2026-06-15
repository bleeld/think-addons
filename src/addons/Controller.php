<?php
declare (strict_types = 1);
namespace think\addons;

use think\App;
use think\exception\ValidateException;
use think\template\exception\TemplateNotFoundException;
use think\facade\Request;
use think\facade\View;
use think\Response;

abstract class Controller
{
    protected $app;
    protected $request;
    protected $view;
    protected $config = [];
    protected $addon;

    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;
        $this->view    = View::instance();
        $this->addon   = $this->request->route('addon');
        
        $this->initialize();
    }

    protected function initialize()
    {
    }

    /**
     * 模板变量缓存（简单优化）
     */
    private static $templateContentCache = [];

    protected function fetch($template = '', $vars = [], $replace = [], $config = [])
    {
        if (empty($template)) {
            // 优先使用路由参数中的 controller/action
            $routeController = $this->request->route('controller');
            $routeAction = $this->request->route('action');
            
            if ($routeController) {
                // 使用路由参数
                $controller = parse_name($routeController);
                $action = $routeAction ?: 'index';
            } else {
                // 回退到 request 的 controller/action
                $controller = parse_name($this->request->controller());
                $action = $this->request->action(true);
            }
            
            // 获取 module 参数（用于多结构模式）
            $module = $this->request->route('module', 'index');
            
            // 判断是否是后台控制器
            $controllerClass = get_class($this);
            $isAdmin = strpos($controllerClass, '\\admin\\') !== false || strpos($controllerClass, '/admin/') !== false;
            
            // 检查是否使用多结构模式
            $addonPath = ADDON_PATH ?? $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR;
            $multiModuleViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            $isMultiModule = is_dir($multiModuleViewDir);
            
            // 对于多结构模式或后台控制器，如果 controller 是 'index'，通常不需要在路径中包含它
            if (($isMultiModule || $isAdmin) && $controller === 'index') {
                // 直接使用 action 作为模板名
                $template = $action;
            } elseif ($controller === $action) {
                // controller 和 action 相同，只使用 action（简化路径）
                $template = $action;
            } else {
                $template = str_replace('.', '/', $controller) . '/' . $action;
            }
        }

        // 获取插件视图目录的绝对路径
        $templatePath = $this->getTemplatePath($template);
        
        // 检查文件是否存在
        if (!file_exists($templatePath)) {
            throw new TemplateNotFoundException('template not exists:' . $templatePath, $templatePath);
        }
        
        // 计算相对于插件view目录的路径（用于模板引擎查找）
        $addonPath = ADDON_PATH ?? $this->app->getRootPath() . 'addons' . DIRECTORY_SEPARATOR;
        
        // 获取 module 参数（用于多结构模式）
        $module = $this->request->route('m', 'index');
        
        // 尝试多结构模式：先检查 module/view/ 是否存在
        $multiModuleViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
        
        if (is_dir($multiModuleViewDir)) {
            // 使用多结构模式：addons/{addon}/{module}/view/
            $pluginViewDir = $multiModuleViewDir;
        } else {
            // 回退到单结构模式：根据是否后台选择不同的视图目录
            $controllerClass = get_class($this);
            $isAdmin = strpos($controllerClass, '\\admin\\') !== false || strpos($controllerClass, '/admin/') !== false;
            
            if ($isAdmin) {
                $pluginViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            } else {
                $pluginViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            }
        }
        
        // 计算相对路径（不含后缀）
        $relativePath = substr($templatePath, strlen($pluginViewDir));
        $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
        if (substr($relativePath, -5) === '.html') {
            $relativePath = substr($relativePath, 0, -5);
        }
        
        // 方案A：使用 display + file_get_contents（稳定可靠）
        // 读取模板内容（带简单缓存）
        if (!isset(self::$templateContentCache[$templatePath])) {
            $content = @file_get_contents($templatePath);
            if ($content === false) {
                throw new \RuntimeException('Failed to read template file: ' . $templatePath);
            }
            self::$templateContentCache[$templatePath] = $content;
        } else {
            $content = self::$templateContentCache[$templatePath];
        }
        
        // 如果有变量，先 assign
        if (!empty($vars)) {
            $this->view->assign($vars);
        }
        
        try {
            return $this->view->display($content, [], $replace, $config);
        } catch (\Exception $e) {
            trace('Template render error: ' . $e->getMessage(), 'error');
            throw $e;
        }
        
        /* 
        // 方案B：使用标准 fetch() 方法（测试失败，不推荐使用）
        // 问题：Think-View 的 fetch() 会根据当前 controller/action 自动拼接路径
        // 导致路径变成：think/addons/dispatch/_controller/index.html
        // 临时设置视图路径为插件view目录
        $engine = $this->view->engine();
        $originalViewPath = $engine->getConfig('view_path');
        $engine->config(['view_path' => $pluginViewDir]);
        
        try {
            if (!empty($vars)) {
                $this->view->assign($vars);
            }
            
            return $this->view->fetch($relativePath, $replace, $config);
        } finally {
            $engine->config(['view_path' => $originalViewPath]);
        }
        */
    }

    protected function getTemplatePath($template)
    {
        // 如果已经包含完整路径或协议标识符，直接返回
        if (strpos($template, ':') !== false || file_exists($template)) {
            return $template;
        }
        
        // 获取应用根路径
        $rootPath = $this->app->getRootPath();
        
        // 判断是否是后台控制器
        // 方法1：检查当前类是否在 admin 命名空间下
        $controllerClass = get_class($this);
        $isAdminByClass = strpos($controllerClass, '\\admin\\') !== false || strpos($controllerClass, '/admin/') !== false;
        
        // 方法2：检查 URL 路径是否包含 /admin/
        $requestUri = $this->request->url(true); // 获取完整URL
        $isAdminByUri = stripos($requestUri, '/admin/') !== false;
        
        // 方法3：检查路由信息
        $routeInfo = $this->request->rule();
        $isAdminByRoute = false;
        if ($routeInfo) {
            $rule = $routeInfo->getRule();
            $isAdminByRoute = stripos($rule, '/admin/') !== false;
        }
        
        // 只要满足其中一个条件就认为是后台
        $isAdmin = $isAdminByClass || $isAdminByUri || $isAdminByRoute;
        
        // 调试日志
        trace("getTemplatePath - isAdmin: " . ($isAdmin ? 'true' : 'false'), 'info');
        trace("  - isAdminByClass: " . ($isAdminByClass ? 'true' : 'false'), 'info');
        trace("  - isAdminByUri: " . ($isAdminByUri ? 'true' : 'false') . " (URL: {$requestUri})", 'info');
        trace("  - isAdminByRoute: " . ($isAdminByRoute ? 'true' : 'false'), 'info');
        
        // 方案1：优先查找插件自己的 view 目录
        $addonPath = ADDON_PATH ?? $rootPath . 'addons' . DIRECTORY_SEPARATOR;
        
        // 获取 module 参数（用于多结构模式）
        $module = $this->request->route('module', 'index');
        
        // 尝试多结构模式：先检查 {addon}/{module}/view/ 是否存在
        $multiModuleViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
        
        if (is_dir($multiModuleViewDir)) {
            // 使用多结构模式：addons/{addon}/{module}/view/
            $pluginViewDir = $multiModuleViewDir;
        } else {
            // 回退到单结构模式：根据是否后台选择不同的视图目录
            if ($isAdmin) {
                // 后台视图目录：addons/{plugin}/admin/view/
                $pluginViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            } else {
                // 前台视图目录：addons/{plugin}/view/
                $pluginViewDir = $addonPath . $this->addon . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            }
        }
        
        // 构建插件模板路径
        if (strpos($template, '/') === false) {
            // 简单模板名：index -> index.html
            $pluginTemplateFile = $pluginViewDir . $template;
        } else {
            // 带子目录的模板：user/index -> user/index.html
            $pluginTemplateFile = $pluginViewDir . str_replace('/', DIRECTORY_SEPARATOR, $template);
        }
        
        // 添加后缀 - 使用 basename 检查文件名部分
        $basename = basename($pluginTemplateFile);
        if (strpos($basename, '.') === false) {
            $pluginTemplateFile .= '.html';
        }
        
        // 如果插件模板存在，返回插件模板路径
        if (file_exists($pluginTemplateFile)) {
            return $pluginTemplateFile;
        }
        
        // 方案2：查找系统根目录下的 view 目录
        $systemViewDir = $rootPath . 'view' . DIRECTORY_SEPARATOR;
        
        // 构建系统模板路径
        if (strpos($template, '/') === false) {
            $systemTemplateFile = $systemViewDir . $template;
        } else {
            $systemTemplateFile = $systemViewDir . str_replace('/', DIRECTORY_SEPARATOR, $template);
        }
        
        // 添加后缀
        $basename = basename($systemTemplateFile);
        if (strpos($basename, '.') === false) {
            $systemTemplateFile .= '.html';
        }
        
        // 如果系统模板存在，返回系统模板路径
        if (file_exists($systemTemplateFile)) {
            return $systemTemplateFile;
        }
        
        // 都不存在，返回插件模板路径（用于抛出异常时显示正确的路径）
        return $pluginTemplateFile;
    }

    protected function success($msg = '', $url = null, $data = '', $wait = 3, array $header = [])
    {
        if ($url === null) {
            $url = $this->request->isAjax() ? '' : 'javascript:history.back(-1);';
        } elseif ($url !== '') {
            $url = (strpos($url, '://') || 0 === strpos($url, '/')) ? $url : $this->app->route->buildUrl($url);
        }

        $result = [
            'code' => 1,
            'msg'  => $msg,
            'time' => time(),
            'url'  => $url,
            'data' => $data,
            'wait' => $wait,  // 添加 wait 变量
        ];

        if ($this->request->isAjax()) {
            return json($result);
        }

        // 直接读取模板文件并使用 display 渲染
        $templatePath = app()->getRootPath() . 'vendor' . DIRECTORY_SEPARATOR . 'bleeld' . DIRECTORY_SEPARATOR . 'think-addons' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'tpl' . DIRECTORY_SEPARATOR . 'dispatch_jump.tpl';
        $content = file_get_contents($templatePath);
        return $this->view->display($content, $result);
    }

    protected function error($msg = '', $url = null, $data = '', $wait = 3, array $header = [])
    {
        if ($url === null) {
            $url = $this->request->isAjax() ? '' : 'javascript:history.back(-1);';
        } elseif ($url !== '') {
            $url = (strpos($url, '://') || 0 === strpos($url, '/')) ? $url : $this->app->route->buildUrl($url);
        }

        $result = [
            'code' => 0,
            'msg'  => $msg,
            'time' => time(),
            'url'  => $url,
            'data' => $data,
            'wait' => $wait,  // 添加 wait 变量
        ];

        if ($this->request->isAjax()) {
            return json($result);
        }

        // 直接读取模板文件并使用 display 渲染
        $templatePath = app()->getRootPath() . 'vendor' . DIRECTORY_SEPARATOR . 'bleeld' . DIRECTORY_SEPARATOR . 'think-addons' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'tpl' . DIRECTORY_SEPARATOR . 'dispatch_jump.tpl';
        $content = file_get_contents($templatePath);
        return $this->view->display($content, $result);
    }
}
