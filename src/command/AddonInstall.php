<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use think\addons\Addons;

/**
 * 插件安装命令
 * 
 * 用法：php think addon:install <name>
 */
class AddonInstall extends Command
{
    protected function configure()
    {
        $this->setName('addon:install')
            ->addArgument('name', Argument::REQUIRED, 'Addon name to install')
            ->setDescription('Install an addon');
    }

    protected function execute(Input $input, Output $output)
    {
        $name = $input->getArgument('name');
        
        // 验证插件名
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $output->writeln('<error>Invalid addon name</error>');
            return;
        }

        $addonDir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR;
        
        if (!is_dir($addonDir)) {
            $output->writeln("<error>Addon directory not found: {$name}</error>");
            return;
        }

        $info = Addons::getInfoFromFile($addonDir);
        if (!$info) {
            $output->writeln('<error>Invalid addon: info.json not found or invalid</error>');
            return;
        }

        $output->writeln("Installing addon: {$name}...");

        try {
            $result = Addons::install($name);
            if ($result) {
                $output->writeln("<info>Addon '{$name}' installed successfully!</info>");
            } else {
                $output->writeln("<error>Installation failed</error>");
            }
        } catch (\Throwable $e) {
            $output->writeln("<error>Error: " . $e->getMessage() . "</error>");
        }
    }
}
