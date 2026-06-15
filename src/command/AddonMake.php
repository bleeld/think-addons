<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use think\console\input\Option;

/**
 * 插件脚手架命令
 * 
 * 用法：
 *   php think addon:make <name>                    # 创建完整插件骨架
 *   php think addon:make <name> --type=controller  # 创建控制器
 *   php think addon:make <name> --type=model       # 创建模型
 */
class AddonMake extends Command
{
    protected function configure()
    {
        $this->setName('addon:make')
            ->addArgument('name', Argument::REQUIRED, 'Addon name')
            ->addOption('type', 't', Option::VALUE_OPTIONAL, 'Component type (addon/controller/model/middleware)', 'addon')
            ->setDescription('Create addon scaffolding');
    }

    protected function execute(Input $input, Output $output)
    {
        $name = $input->getArgument('name');
        $type = $input->getOption('type');
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $output->writeln('<error>Invalid addon name</error>');
            return;
        }

        $addonDir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR;

        switch ($type) {
            case 'addon':
                $this->createAddon($name, $addonDir, $output);
                break;
            case 'controller':
                $this->createController($name, $addonDir, $output);
                break;
            case 'model':
                $this->createModel($name, $addonDir, $output);
                break;
            case 'middleware':
                $this->createMiddleware($name, $addonDir, $output);
                break;
            default:
                $output->writeln("<error>Unknown type: {$type}</error>");
        }
    }

    /**
     * 创建完整插件骨架
     */
    protected function createAddon(string $name, string $dir, Output $output): void
    {
        if (is_dir($dir)) {
            $output->writeln("<error>Addon '{$name}' already exists</error>");
            return;
        }

        // 创建目录结构
        $dirs = [
            $dir,
            $dir . 'controller',
            $dir . 'model',
            $dir . 'view' . DIRECTORY_SEPARATOR . 'index',
            $dir . 'middleware',
        ];

        foreach ($dirs as $d) {
            if (!is_dir($d)) {
                mkdir($d, 0755, true);
            }
        }

        // 创建 info.json
        $info = [
            'name'        => $name,
            'title'       => ucfirst($name) . ' Plugin',
            'description' => 'A ThinkPHP addon plugin',
            'version'     => '1.0.0',
            'author'      => '',
            'status'      => 0,
        ];
        file_put_contents($dir . 'info.json', json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // 创建 Plugin.php
        $pluginContent = <<<PHP
<?php

declare(strict_types=1);

namespace addons\\{$name};

use think\\addons\\Plugin;

class {$this->getClassName($name)} extends Plugin
{
    protected array \$info = [
        'name'        => '{$name}',
        'title'       => '{$info['title']}',
        'description' => '{$info['description']}',
        'version'     => '{$info['version']}',
    ];

    public function boot(): void
    {
        // 插件启动时执行
    }

    public function install(): bool
    {
        // 安装时执行
        return true;
    }

    public function uninstall(): bool
    {
        // 卸载时执行
        return true;
    }
}
PHP;
        file_put_contents($dir . 'Plugin.php', $pluginContent);

        // 创建默认控制器
        $controllerContent = <<<PHP
<?php

declare(strict_types=1);

namespace addons\\{$name}\\controller;

use think\\addons\\Controller;

class Index extends Controller
{
    protected \$addon = '{$name}';

    public function index()
    {
        return \$this->fetch();
    }
}
PHP;
        file_put_contents($dir . 'controller' . DIRECTORY_SEPARATOR . 'Index.php', $controllerContent);

        // 创建默认视图
        $viewContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{$info['title']}</title>
</head>
<body>
    <h1>Welcome to {$info['title']}</h1>
    <p>Addon: {\$__ADDON__}</p>
</body>
</html>
HTML;
        file_put_contents($dir . 'view' . DIRECTORY_SEPARATOR . 'index' . DIRECTORY_SEPARATOR . 'index.html', $viewContent);

        $output->writeln("<info>Addon '{$name}' created successfully!</info>");
        $output->writeln("Directory: {$dir}");
    }

    /**
     * 创建控制器
     */
    protected function createController(string $name, string $dir, Output $output): void
    {
        if (!is_dir($dir)) {
            $output->writeln("<error>Addon '{$name}' not found</error>");
            return;
        }

        $className = ucfirst($name);
        $file = $dir . 'controller' . DIRECTORY_SEPARATOR . $className . '.php';

        if (is_file($file)) {
            $output->writeln("<error>Controller already exists</error>");
            return;
        }

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace addons\\{$name}\\controller;

use think\\addons\\Controller;

class {$className} extends Controller
{
    protected \$addon = '{$name}';

    public function index()
    {
        return \$this->fetch();
    }
}
PHP;

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }
        file_put_contents($file, $content);
        $output->writeln("<info>Controller created: {$file}</info>");
    }

    /**
     * 创建模型
     */
    protected function createModel(string $name, string $dir, Output $output): void
    {
        if (!is_dir($dir)) {
            $output->writeln("<error>Addon '{$name}' not found</error>");
            return;
        }

        $className = ucfirst($name);
        $file = $dir . 'model' . DIRECTORY_SEPARATOR . $className . '.php';

        if (is_file($file)) {
            $output->writeln("<error>Model already exists</error>");
            return;
        }

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace addons\\{$name}\\model;

use think\\Model;

class {$className} extends Model
{
    // 表名
    protected \$name = '{$name}';

    // 自动时间戳
    protected \$autoWriteTimestamp = true;
}
PHP;

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }
        file_put_contents($file, $content);
        $output->writeln("<info>Model created: {$file}</info>");
    }

    /**
     * 创建中间件
     */
    protected function createMiddleware(string $name, string $dir, Output $output): void
    {
        if (!is_dir($dir)) {
            $output->writeln("<error>Addon '{$name}' not found</error>");
            return;
        }

        $className = ucfirst($name) . 'Middleware';
        $file = $dir . 'middleware' . DIRECTORY_SEPARATOR . $className . '.php';

        if (is_file($file)) {
            $output->writeln("<error>Middleware already exists</error>");
            return;
        }

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace addons\\{$name}\\middleware;

use think\\Request;
use think\\Response;

class {$className}
{
    public function handle(Request \$request, \\Closure \$next): Response
    {
        // 中间件逻辑
        return \$next(\$request);
    }
}
PHP;

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }
        file_put_contents($file, $content);
        $output->writeln("<info>Middleware created: {$file}</info>");
    }

    /**
     * 获取类名
     */
    protected function getClassName(string $name): string
    {
        return ucfirst($name);
    }
}
