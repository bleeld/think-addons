<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use think\addons\Addons;

/**
 * 插件列表命令
 * 
 * 用法：php think addon:list
 */
class AddonList extends Command
{
    protected function configure()
    {
        $this->setName('addon:list')
            ->setDescription('List all installed addons');
    }

    protected function execute(Input $input, Output $output)
    {
        $addonPath = root_path() . 'addons' . DIRECTORY_SEPARATOR;
        if (!is_dir($addonPath)) {
            $output->writeln('<error>No addons directory found</error>');
            return;
        }

        $dirs = glob($addonPath . '*', GLOB_ONLYDIR);
        if (!$dirs) {
            $output->writeln('<info>No addons installed</info>');
            return;
        }

        $output->writeln('<info>Installed Addons:</info>');
        $output->writeln(str_repeat('-', 60));
        $output->writeln(sprintf('%-20s %-15s %-10s %s', 'Name', 'Title', 'Version', 'Status'));
        $output->writeln(str_repeat('-', 60));

        foreach ($dirs as $dir) {
            $info = Addons::getInfoFromFile($dir);
            if ($info) {
                $name = $info['name'] ?? basename($dir);
                $title = $info['title'] ?? '-';
                $version = $info['version'] ?? '-';
                $status = !empty($info['status']) ? '<info>Enabled</info>' : '<comment>Disabled</comment>';
                
                if (is_file($dir . DIRECTORY_SEPARATOR . '.disabled')) {
                    $status = '<error>Disabled</error>';
                }
                
                $output->writeln(sprintf('%-20s %-15s %-10s %s', $name, $title, $version, $status));
            }
        }

        $output->writeln(str_repeat('-', 60));
        $output->writeln(sprintf('Total: %d addons', count($dirs)));
    }
}
