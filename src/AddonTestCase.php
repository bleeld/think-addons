<?php

declare(strict_types=1);

namespace think\addons;

use think\App;

/**
 * 插件测试基类
 * 
 * 插件开发者可以继承此类编写单元测试
 * 
 * 使用示例：
 * class MyAddonTest extends AddonTestCase
 * {
 *     protected string $addon = 'my_addon';
 *     
 *     public function testInstall()
 *     {
 *         $this->assertTrue(Addons::install($this->addon));
 *     }
 * }
 */
abstract class AddonTestCase
{
    /**
     * 插件名称
     */
    protected string $addon = '';

    /**
     * 应用实例
     */
    protected App $app;

    /**
     * 测试断言结果
     */
    protected array $results = [];

    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->app = new App();
        $this->app->initialize();
    }

    /**
     * setUp - 每个测试前执行
     */
    protected function setUp(): void
    {
        // 子类可以覆盖
    }

    /**
     * tearDown - 每个测试后执行
     */
    protected function tearDown(): void
    {
        // 子类可以覆盖
    }

    /**
     * 运行所有测试方法
     */
    public function runAll(): array
    {
        $methods = get_class_methods($this);
        $results = [];

        foreach ($methods as $method) {
            if (strpos($method, 'test') === 0) {
                $this->setUp();
                try {
                    $this->$method();
                    $results[$method] = ['status' => 'PASS', 'message' => ''];
                } catch (\Throwable $e) {
                    $results[$method] = ['status' => 'FAIL', 'message' => $e->getMessage()];
                }
                $this->tearDown();
            }
        }

        return $results;
    }

    /**
     * 断言：等于
     */
    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $msg = $message ?: "Expected " . var_export($expected, true) . " but got " . var_export($actual, true);
            throw new \RuntimeException($msg);
        }
    }

    /**
     * 断言：为真
     */
    protected function assertTrue($value, string $message = ''): void
    {
        if ($value !== true) {
            throw new \RuntimeException($message ?: "Expected true but got " . var_export($value, true));
        }
    }

    /**
     * 断言：为假
     */
    protected function assertFalse($value, string $message = ''): void
    {
        if ($value !== false) {
            throw new \RuntimeException($message ?: "Expected false but got " . var_export($value, true));
        }
    }

    /**
     * 断言：为 null
     */
    protected function assertNull($value, string $message = ''): void
    {
        if ($value !== null) {
            throw new \RuntimeException($message ?: "Expected null but got " . var_export($value, true));
        }
    }

    /**
     * 断言：不为空
     */
    protected function assertNotEmpty($value, string $message = ''): void
    {
        if (empty($value)) {
            throw new \RuntimeException($message ?: "Expected not empty but got empty value");
        }
    }

    /**
     * 断言：数组包含键
     */
    protected function assertArrayHasKey($key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            throw new \RuntimeException($message ?: "Array does not have key: {$key}");
        }
    }

    /**
     * 断言：文件存在
     */
    protected function assertFileExists(string $path, string $message = ''): void
    {
        if (!file_exists($path)) {
            throw new \RuntimeException($message ?: "File does not exist: {$path}");
        }
    }

    /**
     * 断言：目录存在
     */
    protected function assertDirectoryExists(string $path, string $message = ''): void
    {
        if (!is_dir($path)) {
            throw new \RuntimeException($message ?: "Directory does not exist: {$path}");
        }
    }

    /**
     * 断言：计数
     */
    protected function assertCount(int $expected, $countable, string $message = ''): void
    {
        $actual = is_countable($countable) ? count($countable) : 0;
        if ($expected !== $actual) {
            throw new \RuntimeException($message ?: "Expected count {$expected} but got {$actual}");
        }
    }

    /**
     * 获取插件路径
     */
    protected function getAddonPath(): string
    {
        return root_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR;
    }

    /**
     * 获取插件配置
     */
    protected function getAddonConfig(): array
    {
        return get_addon_config($this->addon);
    }

    /**
     * 模拟 HTTP 请求
     */
    protected function request(string $url, string $method = 'GET', array $data = []): array
    {
        // 简单的请求模拟
        return [
            'url'    => $url,
            'method' => $method,
            'data'   => $data,
            'status' => 200,
        ];
    }
}
