<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Argument;
use think\addons\Addons;

/**
 * 插件禁用命令
 * 
 * 用法：php think addon:disable <name>
 */
class AddonDisable extends Command
{
    protected function configure()
    {
        $this->setName('addon:disable')
            ->addArgument('name', Argument::REQUIRED, 'Addon name to disable')
            ->setDescription('Disable an addon');
    }

    protected function execute(Input $input, Output $output)
    {
        $name = $input->getArgument('name');
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $output->writeln('<error>Invalid addon name</error>');
            return;
        }

        try {
            $result = Addons::disable($name);
            if ($result) {
                $output->writeln("<info>Addon '{$name}' disabled successfully!</info>");
            } else {
                $output->writeln("<error>Disable failed</error>");
            }
        } catch (\Throwable $e) {
            $output->writeln("<error>Error: " . $e->getMessage() . "</error>");
        }
    }
}
