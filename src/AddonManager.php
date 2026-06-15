<?php
declare(strict_types=1);
namespace think\addons;

use think\facade\Log;

/**
 * 插件管理器 - 插件间通信核心
 * 
 * 提供三大能力：
 * 1. 事件总线：插件间通过事件通信，解耦依赖
 * 2. 服务共享：插件注册服务供其他插件使用
 * 3. 依赖检查：验证插件依赖是否满足
 */
class AddonManager
{
    /**
     * 单例实例
     */
    private static ?AddonManager $instance = null;

    /**
     * 事件监听器注册表
     * 格式: ['event_name' => [['addon' => 'demo', 'callback' => callable, 'priority' => 0], ...]]
     */
    private array $listeners = [];

    /**
     * 已注册的服务
     * 格式: ['service_name' => ['addon' => 'demo', 'instance' => object]]
     */
    private array $services = [];

    /**
     * 已初始化的插件列表
     */
    private array $initializedAddons = [];

    /**
     * 私有构造函数（单例模式）
     */
    private function __construct() {}

    /**
     * 获取单例实例
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // ==========================================
    // 事件总线
    // ==========================================

    /**
     * 监听事件
     * @param string $event 事件名称（建议格式：addon.插件名.事件名）
     * @param callable $callback 回调函数
     * @param int $priority 优先级（数字越大越先执行）
     * @param string $addon 注册该监听的插件名
     */
    public function listen(string $event, callable $callback, int $priority = 0, string $addon = ''): void
    {
        if (!isset($this->listeners[$event])) {
            $this->listeners[$event] = [];
        }

        $this->listeners[$event][] = [
            'addon'    => $addon,
            'callback' => $callback,
            'priority' => $priority,
        ];

        // 按优先级排序（高优先级在前）
        usort($this->listeners[$event], function ($a, $b) {
            return $b['priority'] <=> $a['priority'];
        });
    }

    /**
     * 触发事件
     * @param string $event 事件名称
     * @param mixed $data 事件数据
     * @param bool $propagate 是否继续传播（false 则某个监听器返回 false 时停止）
     * @return array 所有监听器的返回值
     */
    public function emit(string $event, mixed $data = null, bool $propagate = true): array
    {
        $results = [];

        if (!isset($this->listeners[$event])) {
            return $results;
        }

        foreach ($this->listeners[$event] as $listener) {
            try {
                $result = call_user_func($listener['callback'], $data, $event);
                $results[] = [
                    'addon'  => $listener['addon'],
                    'result' => $result,
                ];

                // 如果返回 false 且不需要传播，停止
                if ($result === false && !$propagate) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::error("Addon event error [{$event}]: " . $e->getMessage());
                $results[] = [
                    'addon' => $listener['addon'],
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * 触发事件并获取第一个非空返回值
     * @param string $event 事件名称
     * @param mixed $data 事件数据
     * @return mixed 第一个非 null 的返回值
     */
    public function until(string $event, mixed $data = null): mixed
    {
        if (!isset($this->listeners[$event])) {
            return null;
        }

        foreach ($this->listeners[$event] as $listener) {
            try {
                $result = call_user_func($listener['callback'], $data, $event);
                if ($result !== null) {
                    return $result;
                }
            } catch (\Throwable $e) {
                Log::error("Addon event error [{$event}]: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * 移除事件监听
     * @param string $event 事件名称
     * @param string $addon 插件名（为空则移除该事件所有监听）
     */
    public function removeListener(string $event, string $addon = ''): void
    {
        if (!isset($this->listeners[$event])) {
            return;
        }

        if (empty($addon)) {
            unset($this->listeners[$event]);
            return;
        }

        $this->listeners[$event] = array_filter(
            $this->listeners[$event],
            fn($l) => $l['addon'] !== $addon
        );
    }

    /**
     * 获取某事件的所有监听器
     */
    public function getListeners(string $event = ''): array
    {
        if (empty($event)) {
            return $this->listeners;
        }
        return $this->listeners[$event] ?? [];
    }

    // ==========================================
    // 服务共享容器
    // ==========================================

    /**
     * 注册服务
     * @param string $name 服务名称（建议格式：addon.插件名.服务名）
     * @param object $service 服务实例
     * @param string $addon 提供该服务的插件名
     */
    public function registerService(string $name, object $service, string $addon = ''): void
    {
        $this->services[$name] = [
            'addon'    => $addon,
            'instance' => $service,
        ];
    }

    /**
     * 获取服务
     * @param string $name 服务名称
     * @return object|null 服务实例，不存在返回 null
     */
    public function getService(string $name): ?object
    {
        return $this->services[$name]['instance'] ?? null;
    }

    /**
     * 检查服务是否已注册
     */
    public function hasService(string $name): bool
    {
        return isset($this->services[$name]);
    }

    /**
     * 移除服务
     */
    public function removeService(string $name): void
    {
        unset($this->services[$name]);
    }

    /**
     * 获取所有已注册服务
     */
    public function getServices(): array
    {
        $result = [];
        foreach ($this->services as $name => $info) {
            $result[$name] = [
                'addon' => $info['addon'],
                'class' => get_class($info['instance']),
            ];
        }
        return $result;
    }

    // ==========================================
    // 插件初始化生命周期
    // ==========================================

    /**
     * 标记插件已初始化
     */
    public function markInitialized(string $addon): void
    {
        $this->initializedAddons[$addon] = true;
    }

    /**
     * 检查插件是否已初始化
     */
    public function isInitialized(string $addon): bool
    {
        return isset($this->initializedAddons[$addon]);
    }

    /**
     * 检查插件依赖是否满足
     * @param array $dependencies 依赖列表 [['name' => 'xxx', 'version' => '>=1.0'], ...]
     * @return array ['ok' => bool, 'missing' => [...], 'version_mismatch' => [...]]
     */
    public function checkDependencies(array $dependencies): array
    {
        $result = ['ok' => true, 'missing' => [], 'version_mismatch' => []];

        foreach ($dependencies as $dep) {
            $depName = $dep['name'] ?? '';
            if (empty($depName)) {
                continue;
            }

            // 检查是否安装并启用
            if (!Addons::isInstalled($depName) || !Addons::isEnabled($depName)) {
                $result['ok'] = false;
                $result['missing'][] = $depName;
                continue;
            }

            // 检查版本要求
            if (!empty($dep['version'])) {
                $info = Addons::getInfo($depName);
                $currentVersion = $info['version'] ?? '0.0.0';
                if (!$this->compareVersion($currentVersion, $dep['version'])) {
                    $result['ok'] = false;
                    $result['version_mismatch'][] = [
                        'name'    => $depName,
                        'current' => $currentVersion,
                        'required' => $dep['version'],
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * 版本比较
     * @param string $current 当前版本
     * @param string $required 要求版本（支持 >=1.0, >1.0, =1.0, <1.0, <=1.0, ^1.0 等）
     */
    private function compareVersion(string $current, string $required): bool
    {
        // 提取操作符和版本号
        if (preg_match('/^([><=!^]+)?(.+)$/', $required, $matches)) {
            $operator = $matches[1] ?: '>=';
            $version = $matches[2];
            return version_compare($current, $version, $operator);
        }
        return version_compare($current, $required, '>=');
    }

    /**
     * 重置管理器（用于测试）
     */
    public function reset(): void
    {
        $this->listeners = [];
        $this->services = [];
        $this->initializedAddons = [];
    }
}
