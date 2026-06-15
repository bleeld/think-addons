<?php
// +----------------------------------------------------------------------
// | ThinkPHP Addons Helper Functions
// +----------------------------------------------------------------------

use think\addons\Addons;
use think\addons\AddonManager;

/**
 * 获取插件配置
 * @param string $name 插件名称
 * @return array
 */
function get_addon_config(string $name): array
{
    return Addons::getConfig($name);
}

/**
 * 设置插件配置
 * @param string $name 插件名称
 * @param array $config 配置数据
 * @return bool
 */
function set_addon_config(string $name, array $config): bool
{
    return Addons::setConfig($name, $config);
}

/**
 * 获取插件信息
 * @param string $name 插件名称
 * @return array
 */
function get_addon_info(string $name): array
{
    return Addons::getInfo($name);
}

/**
 * 检查插件是否安装
 * @param string $name 插件名称
 * @return bool
 */
function addon_is_installed(string $name): bool
{
    return Addons::isInstalled($name);
}

/**
 * 检查插件是否启用
 * @param string $name 插件名称
 * @return bool
 */
function addon_is_enabled(string $name): bool
{
    return Addons::isEnabled($name);
}

// ==========================================
// 插件通信相关助手函数
// ==========================================

/**
 * 获取插件管理器实例
 * @return AddonManager
 */
function addon_manager(): AddonManager
{
    return AddonManager::getInstance();
}

/**
 * 触发插件事件
 * @param string $event 事件名称
 * @param mixed $data 事件数据
 * @return array
 */
function addon_emit(string $event, mixed $data = null): array
{
    return AddonManager::getInstance()->emit($event, $data);
}

/**
 * 触发事件直到获得非 null 返回值
 * @param string $event 事件名称
 * @param mixed $data 事件数据
 * @return mixed
 */
function addon_until(string $event, mixed $data = null): mixed
{
    return AddonManager::getInstance()->until($event, $data);
}

/**
 * 监听插件事件
 * @param string $event 事件名称
 * @param callable $callback 回调函数
 * @param int $priority 优先级
 * @param string $addon 插件名
 */
function addon_listen(string $event, callable $callback, int $priority = 0, string $addon = ''): void
{
    AddonManager::getInstance()->listen($event, $callback, $priority, $addon);
}

/**
 * 获取插件服务
 * @param string $name 服务名称
 * @return object|null
 */
function addon_service(string $name): ?object
{
    return AddonManager::getInstance()->getService($name);
}

/**
 * 注册插件服务
 * @param string $name 服务名称
 * @param object $service 服务实例
 * @param string $addon 插件名
 */
function addon_register_service(string $name, object $service, string $addon = ''): void
{
    AddonManager::getInstance()->registerService($name, $service, $addon);
}

// ==========================================
// 插件日志相关助手函数
// ==========================================

/**
 * 获取插件日志实例
 * @param string $addon 插件名称
 * @return \think\addons\AddonLog
 */
function addon_log(string $addon): \think\addons\AddonLog
{
    static $logs = [];
    if (!isset($logs[$addon])) {
        $logs[$addon] = new \think\addons\AddonLog($addon);
    }
    return $logs[$addon];
}

// ==========================================
// 插件版本管理助手函数
// ==========================================

/**
 * 检查插件版本约束
 * @param string $version 版本号
 * @param string $constraint 约束条件
 * @return bool
 */
function addon_version_satisfies(string $version, string $constraint): bool
{
    return \think\addons\AddonVersion::satisfies($version, $constraint);
}

/**
 * 检查插件是否需要升级
 * @param string $addon 插件名称
 * @param string $newVersion 新版本号
 * @return bool
 */
function addon_needs_upgrade(string $addon, string $newVersion): bool
{
    $info = get_addon_info($addon);
    $currentVersion = $info['version'] ?? '0.0.0';
    return \think\addons\AddonVersion::needsUpgrade($currentVersion, $newVersion);
}

// ==========================================
// 插件权限控制助手函数
// ==========================================

/**
 * 检查用户插件权限
 * @param int $userId 用户 ID
 * @param string $addon 插件名称
 * @param string $action 操作
 * @return bool
 */
function addon_check_auth(int $userId, string $addon, string $action): bool
{
    return \think\addons\AddonAuth::check($userId, $addon, $action);
}

// ==========================================
// 插件静态资源助手函数
// ==========================================

/**
 * 获取插件资源 URL
 * @param string $addon 插件名称
 * @param string $path 资源路径
 * @return string
 */
function addon_asset_url(string $addon, string $path): string
{
    return \think\addons\AddonAsset::url($addon, $path);
}

/**
 * 发布插件静态资源
 * @param string $addon 插件名称
 * @return bool
 */
function addon_publish_assets(string $addon): bool
{
    return \think\addons\AddonAsset::publish($addon);
}
