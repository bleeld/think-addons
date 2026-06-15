<?php
declare(strict_types=1);
namespace think\addons;

use think\helper\Str;
use app\BaseController;
use think\facade\View;
use think\facade\Lang;
use think\facade\Config;

/**
 * 插件控制器基类
 */
class Controller extends BaseController
{
    /**
     * 当前插件标识
     * @var string
     */
    protected $addon = '';

    /**
     * 当前控制器名
     * @var string
     */
    protected $controller = '';

    /**
     * 当前方法名
     * @var string
     */
    protected $action = '';

    /**
     * 视图实例
     * @var \think\View
     */
    protected $view = null;

    /**
     * view_path 是否已设置
     * @var bool
     */
    protected $viewPathSet = false;

    /**
     * 构造函数
     */
    public function __construct(\think\App $app = null)
    {
        if ($app === null) {
            $app = \think\Container::get('app');
        }
        
        // 先设置 app 和 request，确保后续代码能使用
        $this->app = $app;
        $this->request = $app->request;
        
        // 提前设置 addon/controller/action，确保 initialize() 中能正确获取
        $this->addon = $this->sanitizeAddonName($this->request->param('addon', ''));
        $this->controller = $this->sanitizeIdentifier($this->request->param('controller', '') ?: $this->request->controller());
        $this->action = $this->sanitizeIdentifier($this->request->param('action', '') ?: $this->request->action());
        
        if (empty($this->addon)) {
            $class = get_class($this);
            if (preg_match('/addons\\\\([^\\\\]+)/i', $class, $matches)) {
                $this->addon = $matches[1];
            }
        }
        
        if (empty($this->controller)) {
            $class = get_class($this);
            if (preg_match('/\\\\controller\\\\(\w+)$/i', $class, $matches)) {
                $this->controller = strtolower($matches[1]);
            } else {
                $this->controller = 'index';
            }
        }
        
        if (empty($this->action)) {
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);
            foreach ($trace as $item) {
                if (isset($item['function']) && !in_array($item['function'], ['__construct', 'initialize'])) {
                    $this->action = strtolower($item['function']);
                    break;
                }
            }
            if (empty($this->action)) {
                $this->action = 'index';
            }
        }
        
        // 调用父类构造函数（会触发 initialize()）
        parent::__construct($app);
    }

    /**
     * 初始化操作
     * @return void
     */
    protected function initialize()
    {
        parent::initialize();
        
        if ($this->addon) {
            $langFile = root_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . Lang::getLangSet() . '.php';
            if (is_file($langFile)) {
                Lang::load($langFile);
            }
        }
        
        $this->getView()->assign('__ADDON__', $this->addon);
        
        if ($this->addon) {
            $config = get_addon_config($this->addon);
            $this->getView()->assign('addonConfig', $config);
        }
    }

    /**
     * 获取视图实例（延迟加载）
     * @return \think\View
     */
    protected function getView()
    {
        if (is_null($this->view)) {
            $this->view = clone \think\facade\View::instance();
        }
        
        // 如果 addon 不为空且 view_path 还未设置，则设置 view_path
        if ($this->addon && !$this->viewPathSet) {
            // 设置 view_path 为插件的 view 目录
            $addonDir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR;
            $info = Addons::getInfoFromFile($addonDir);
            $appStructure = $info['app_structure'] ?? 'auto';
            
            $structure = Addons::detectStructure($addonDir, $appStructure);
            
            if ($structure === 'single') {
                $viewPath = $addonDir . 'view' . DIRECTORY_SEPARATOR;
            } else {
                // 多结构：从类名提取模块名
                $module = $this->sanitizeIdentifier($this->request->param('module', ''));
                if (empty($module)) {
                    $class = get_class($this);
                    if (preg_match('/addons\\\\[^\\\\]+\\\\([^\\\\]+)\\\\controller/i', $class, $matches)) {
                        $module = strtolower($matches[1]);
                    } else {
                        $module = 'index';
                    }
                }
                $viewPath = $addonDir . $module . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
            }
            
            $this->view->config(['view_path' => $viewPath]);
            
            // 同步设置全局 View 的 view_path，使 View::assign()、View::fetch()、view() 也能正常工作
            // 每个请求独立，不会影响主应用或其他插件
            \think\facade\View::config(['view_path' => $viewPath]);
            
            $this->viewPathSet = true;
        }
        
        return $this->view;
    }

    /**
     * 渲染模板
     * @param string $template 模板文件名
     * @param array $vars 模板变量
     * @return string
     */
    protected function fetch($template = '', $vars = [])
    {
        // 安全检查：禁止路径穿越
        if (strpos($template, '..') !== false) {
            throw new \InvalidArgumentException('Invalid template path');
        }
        
        $suffix = Config::get('view.view_suffix', 'html');
        // 从类名提取控制器名，转为 snake_case（如 UserCenter → user_center）
        $className = get_class($this);
        if (preg_match('/\\\\controller\\\\(\w+)$/i', $className, $m)) {
            $controllerName = Str::snake($m[1]);
        } else {
            $controllerName = Str::snake($this->controller);
        }
        
        // 构建相对路径（view_path 已在 getView() 中配置，由 ThinkPHP 自动拼接）
        if (empty($template)) {
            // 模板为空：控制器名/方法名.后缀
            $template = $controllerName . '/' . Str::snake($this->action) . '.' . $suffix;
        } elseif (pathinfo($template, PATHINFO_EXTENSION) === '') {
            // 无后缀名
            if (strpos($template, '/') === false && strpos($template, '\\') === false) {
                // 无路径分隔符：控制器名/模板名.后缀
                $template = $controllerName . '/' . Str::snake($template) . '.' . $suffix;
            } else {
                // 有路径分隔符：各段snake_case.后缀
                $parts = preg_split('/[\/\\\\]/', $template);
                $parts = array_map(function($p) { return Str::snake($p); }, $parts);
                $template = implode('/', $parts) . '.' . $suffix;
            }
        } elseif (strpos($template, '/') === false && strpos($template, '\\') === false) {
            // 有后缀但无路径：snake_case文件名
            $pathinfo = pathinfo($template);
            $template = Str::snake($pathinfo['filename']) . '.' . ($pathinfo['extension'] ?? $suffix);
        }
        
        if (!empty($vars)) {
            $this->getView()->assign($vars);
        }
        
        return $this->getView()->fetch($template);
    }

    /**
     * 渲染内容
     * @param string $content 内容
     * @param array $vars 模板变量
     * @return string
     */
    protected function display($content = '', $vars = [])
    {
        if (!empty($vars)) {
            $this->getView()->assign($vars);
        }
        return $this->getView()->display($content);
    }

    /**
     * 模板变量赋值
     * @param string|array $name 变量名
     * @param mixed $value 变量值
     * @return $this
     */
    protected function assign(string|array $name, $value = null): static
    {
        $this->getView()->assign($name, $value);
        return $this;
    }

    /**
     * 成功跳转
     * @param string $msg 提示信息
     * @param string|null $url 跳转地址
     * @param mixed $data 额外数据
     * @param int $wait 等待时间
     * @param array $header 响应头
     * @return void
     */
    protected function success($msg = '', ?string $url = null, $data = '', int $wait = 3, array $header = [])
    {
        if ($url === null) {
            $referer = $this->request->server('HTTP_REFERER', '');
            // 验证 Referer 属于本站，防止开放重定向
            $host = $this->request->host();
            if ($referer && parse_url($referer, PHP_URL_HOST) === $host) {
                $url = $referer;
            } else {
                $url = '/';
            }
        }
        
        $result = [
            'code' => 1,
            'msg' => $msg,
            'data' => $data,
            'url' => $url,
            'wait' => $wait,
        ];
        
        if ($this->request->isAjax()) {
            json($result)->send();
        } else {
            $this->getView()->assign($result);
            echo $this->fetch('success');
        }
        exit;
    }

    /**
     * 错误跳转
     * @param string $msg 提示信息
     * @param string|null $url 跳转地址
     * @param mixed $data 额外数据
     * @param int $wait 等待时间
     * @param array $header 响应头
     * @return void
     */
    protected function error($msg = '', ?string $url = null, $data = '', int $wait = 3, array $header = [])
    {
        if ($url === null) {
            $url = 'javascript:history.back(-1);';
        }
        
        $result = [
            'code' => 0,
            'msg' => $msg,
            'data' => $data,
            'url' => $url,
            'wait' => $wait,
        ];
        
        if ($this->request->isAjax()) {
            json($result)->send();
        } else {
            $this->getView()->assign($result);
            echo $this->fetch('error');
        }
        exit;
    }

    /**
     * 过滤插件名称（仅允许字母、数字、下划线）
     * @param string $name
     * @return string
     */
    protected function sanitizeAddonName(string $name): string
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }

    /**
     * 过滤标识符（仅允许字母、数字、下划线）
     * @param string $name
     * @return string
     */
    protected function sanitizeIdentifier(string $name): string
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }
}
