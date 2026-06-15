<?php
declare(strict_types=1);
namespace think\addons;

/**
 * 插件基类
 * 
 * 所有插件的入口类应继承此类。
 * 提供标准生命周期钩子和通信能力。
 * 
 * 使用示例：
 * ```php
 * // addons/demo/Demo.php
 * namespace addons\demo;
 * 
 * use think\addons\Plugin;
 * 
 * class Demo extends Plugin
 * {
 *     // 插件信息
 *     protected $info = [
 *         'name' => 'demo',
 *         'title' => 'Demo Plugin',
 *         'version' => '1.0.0',
 *     ];
 *     
 *     // 安装时执行
 *     public function install(): bool { return true; }
 *     
 *     // 卸载时执行
 *     public function uninstall(): bool { return true; }
 *     
 *     // 启用时执行
 *     public function enable(): bool { return true; }
 *     
 *     // 禁用时执行
 *     public function disable(): bool { return true; }
 *     
 *     // 启动时执行（每次请求）
 *     public function boot(): void
 *     {
 *         // 注册服务
 *         $this->registerAddonService('demo.search', new SearchService());
 *         
 *         // 监听事件
 *         $this->onAddonEvent('user.login', function($data) {
 *             // 处理用户登录
 *         });
 *     }
 * }
 * ```
 */
abstract class Plugin
{
    use AddonBridge;

    /**
     * 插件名称（子类可覆盖）
     */
    protected string $addon = '';

    /**
     * 插件信息（子类可覆盖）
     */
    protected array $info = [];

    /**
     * 构造函数
     */
    public function __construct()
    {
        // 从 info 中获取插件名
        if (empty($this->addon) && !empty($this->info['name'])) {
            $this->addon = $this->info['name'];
        }
        
        // 从类名提取插件名
        if (empty($this->addon)) {
            $class = get_class($this);
            if (preg_match('/addons\\\\([^\\\\]+)/i', $class, $matches)) {
                $this->addon = strtolower($matches[1]);
            }
        }
    }

    /**
     * 插件安装
     * @return bool
     */
    public function install(): bool
    {
        return true;
    }

    /**
     * 插件卸载
     * @return bool
     */
    public function uninstall(): bool
    {
        return true;
    }

    /**
     * 插件启用
     * @return bool
     */
    public function enable(): bool
    {
        return true;
    }

    /**
     * 插件禁用
     * @return bool
     */
    public function disable(): bool
    {
        return true;
    }

    /**
     * 插件启动（每次请求执行）
     * 子类覆盖此方法注册服务和监听事件
     */
    public function boot(): void
    {
        // 子类实现
    }

    /**
     * 获取插件信息
     */
    public function getInfo(): array
    {
        if (!empty($this->info)) {
            return $this->info;
        }
        return Addons::getInfo($this->addon);
    }

    /**
     * 获取插件名称
     */
    public function getAddonName(): string
    {
        return $this->addon;
    }

    /**
     * 获取插件目录
     */
    protected function getAddonPath(): string
    {
        return root_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR;
    }

    /**
     * 获取插件配置
     */
    protected function getConfig(): array
    {
        return Addons::getConfig($this->addon);
    }

    /**
     * 获取单个配置项
     */
    protected function getConfigValue(string $key, mixed $default = null): mixed
    {
        $config = $this->getConfig();
        return $config[$key] ?? $default;
    }
}
