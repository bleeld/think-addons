<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use think\addons\Addons;

/**
 * 插件启用命令
 * 
 * 用法：php think addon:enable <name>
 */
class AddonEnable extends Command
{
    protected function configure()
    {
        $this->setName('addon:enable')
            ->addArgument('name', Argument::REQUIRED, 'Addon name to enable')
            ->setDescription('Enable an addon');
    }

    protected function execute(Input $input, Output $output)
    {
        $name = $input->getArgument('name');
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $output->writeln('<error>Invalid addon name</error>');
            return;
        }

        try {
            $result = Addons::enable($name);
            if ($result) {
                $output->writeln("<info>Addon '{$name}' enabled successfully!</info>");
            } else {
                $output->writeln("<error>Enable failed</error>");
            }
        } catch (\Throwable $e) {
            $output->writeln("<error>Error: " . $e->getMessage() . "</error>");
        }
    }
}
