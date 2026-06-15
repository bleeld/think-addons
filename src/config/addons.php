<?php
// +----------------------------------------------------------------------
// | Think-Addons 插件系统配置
// +----------------------------------------------------------------------

return [
    // 是否自动加载插件
    'autoload' => true,
    
    // 插件命名空间（使用 addons 与物理目录保持一致）
    'addon_namespace' => 'addons',
    
    // 缓存时间（秒），0表示禁用缓存
    // 开发环境建议设为0，生产环境建议300-600
    'cache_time' => 0,
    
    // 是否验证插件签名（生产环境建议启用）
    'verify_signature' => false,
    
    // 是否记录性能日志（仅调试模式有效）
    'log_performance' => true,
    
    // 性能日志阈值（毫秒），超过此值才记录
    'perf_threshold' => 100,
    
    // 钩子优先级（数值越小优先级越高）
    // 示例：['spider_pool' => 1, 'sitemap' => 2]
    'priority' => [],
    
    // 自定义路由配置
    // 示例：
    // 'route' => [
    //     'custom/route' => 'plugin_name/controller/action',
    // ],
    'route' => [],
    
    // 手动配置的钩子
    // 示例：
    // 'hooks' => [
    //     'app_init' => ['plugin1', 'plugin2'],
    //     'view_filter' => ['plugin3'],
    // ],
    'hooks' => [],
];
