<?php
declare(strict_types=1);
namespace think\addons;

/**
 * 插件通信桥接 Trait
 * 
 * 在插件的 Plugin.php 或 Controller 中使用此 trait，
 * 即可便捷地进行插件间通信。
 * 
 * 使用示例：
 * ```php
 * class Demo extends \think\addons\Plugin
 * {
 *     use AddonBridge;
 *     
 *     public function boot()
 *     {
 *         // 注册服务
 *         $this->registerAddonService('demo.search', new SearchService());
 *         
 *         // 监听事件
 *         $this->onAddonEvent('user.login', function($data) {
 *             // 处理用户登录事件
 *         });
 *         
 *         // 触发事件
 *         $this->emitAddonEvent('demo.data_updated', ['id' => 1]);
 *     }
 * }
 * ```
 */
trait AddonBridge
{
    /**
     * 获取 AddonManager 实例
     */
    protected function getAddonManager(): AddonManager
    {
        return AddonManager::getInstance();
    }

    /**
     * 获取当前插件名
     * 如果类中有 $addon 属性则使用，否则从类名提取
     */
    protected function getAddonName(): string
    {
        if (isset($this->addon) && !empty($this->addon)) {
            return $this->addon;
        }
        
        // 从类名提取：addons\demo\Plugin -> demo
        $class = get_class($this);
        if (preg_match('/addons\\\\([^\\\\]+)/i', $class, $matches)) {
            return strtolower($matches[1]);
        }
        
        return 'unknown';
    }

    // ==========================================
    // 事件相关便捷方法
    // ==========================================

    /**
     * 监听插件事件
     * @param string $event 事件名称
     * @param callable $callback 回调函数
     * @param int $priority 优先级
     */
    protected function onAddonEvent(string $event, callable $callback, int $priority = 0): void
    {
        $this->getAddonManager()->listen($event, $callback, $priority, $this->getAddonName());
    }

    /**
     * 触发插件事件
     * @param string $event 事件名称
     * @param mixed $data 事件数据
     * @return array 监听器返回值
     */
    protected function emitAddonEvent(string $event, mixed $data = null): array
    {
        return $this->getAddonManager()->emit($event, $data);
    }

    /**
     * 触发事件直到获得非 null 返回值
     * @param string $event 事件名称
     * @param mixed $data 事件数据
     * @return mixed
     */
    protected function untilAddonEvent(string $event, mixed $data = null): mixed
    {
        return $this->getAddonManager()->until($event, $data);
    }

    /**
     * 移除当前插件对某事件的监听
     * @param string $event 事件名称
     */
    protected function removeAddonEventListener(string $event): void
    {
        $this->getAddonManager()->removeListener($event, $this->getAddonName());
    }

    // ==========================================
    // 服务相关便捷方法
    // ==========================================

    /**
     * 注册插件服务
     * @param string $name 服务名称
     * @param object $service 服务实例
     */
    protected function registerAddonService(string $name, object $service): void
    {
        $this->getAddonManager()->registerService($name, $service, $this->getAddonName());
    }

    /**
     * 获取其他插件注册的服务
     * @param string $name 服务名称
     * @return object|null
     */
    protected function getAddonService(string $name): ?object
    {
        return $this->getAddonManager()->getService($name);
    }

    /**
     * 检查服务是否存在
     */
    protected function hasAddonService(string $name): bool
    {
        return $this->getAddonManager()->hasService($name);
    }

    // ==========================================
    // 插件间调用
    // ==========================================

    /**
     * 调用其他插件的方法
     * @param string $addon 目标插件名
     * @param string $class 类名（不含命名空间前缀）
     * @param string $method 方法名
     * @param array $args 参数
     * @return mixed
     */
    protected function callAddon(string $addon, string $class, string $method, array $args = []): mixed
    {
        $addon = Addons::sanitizeName($addon);
        
        // 构建完整类名
        $fullClass = "addons\\{$addon}\\{$class}";
        
        if (!class_exists($fullClass)) {
            throw new \RuntimeException("Addon class not found: {$fullClass}");
        }
        
        $instance = new $fullClass();
        
        if (!method_exists($instance, $method)) {
            throw new \RuntimeException("Method not found: {$fullClass}::{$method}");
        }
        
        return call_user_func_array([$instance, $method], $args);
    }

    /**
     * 获取其他插件的配置
     */
    protected function getOtherAddonConfig(string $addon): array
    {
        return Addons::getConfig($addon);
    }

    /**
     * 检查其他插件是否可用
     */
    protected function isAddonAvailable(string $addon): bool
    {
        return Addons::isInstalled($addon) && Addons::isEnabled($addon);
    }
}
