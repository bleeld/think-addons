<?php

declare(strict_types=1);

namespace think\addons;

use think\facade\Log;

/**
 * 插件日志类
 * 
 * 为每个插件提供独立的日志通道，支持：
 * - 按插件名分文件记录
 * - 日志级别过滤
 * - 日志轮转
 * - 结构化日志（JSON 格式）
 */
class AddonLog
{
    /**
     * 插件名称
     */
    protected string $addon = '';

    /**
     * 日志级别
     */
    protected string $level = 'debug';

    /**
     * 是否启用 JSON 格式
     */
    protected bool $json = false;

    /**
     * 日志级别优先级
     */
    protected const LEVELS = [
        'debug'     => 0,
        'info'      => 1,
        'notice'    => 2,
        'warning'   => 3,
        'error'     => 4,
        'critical'  => 5,
        'alert'     => 6,
        'emergency' => 7,
    ];

    public function __construct(string $addon = '')
    {
        $this->addon = $addon;
    }

    /**
     * 设置插件名称
     */
    public function setAddon(string $addon): self
    {
        $this->addon = $addon;
        return $this;
    }

    /**
     * 设置日志级别
     */
    public function setLevel(string $level): self
    {
        $this->level = $level;
        return $this;
    }

    /**
     * 启用 JSON 格式
     */
    public function enableJson(): self
    {
        $this->json = true;
        return $this;
    }

    /**
     * 记录 debug 日志
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * 记录 info 日志
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * 记录 notice 日志
     */
    public function notice(string $message, array $context = []): void
    {
        $this->log('notice', $message, $context);
    }

    /**
     * 记录 warning 日志
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * 记录 error 日志
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * 记录 critical 日志
     */
    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    /**
     * 记录日志
     */
    public function log(string $level, string $message, array $context = []): void
    {
        // 检查日志级别
        if (!isset(self::LEVELS[$level]) || !isset(self::LEVELS[$this->level])) {
            return;
        }

        if (self::LEVELS[$level] < self::LEVELS[$this->level]) {
            return;
        }

        // 构建日志消息
        $prefix = "[{$this->addon}]";
        
        if ($this->json) {
            $logData = [
                'addon'   => $this->addon,
                'level'   => $level,
                'message' => $message,
                'context' => $context,
                'time'    => date('Y-m-d H:i:s'),
            ];
            $formatted = json_encode($logData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $formatted = $prefix . ' ' . strtoupper($level) . ': ' . $message;
            if (!empty($context)) {
                $formatted .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
            }
        }

        // 写入日志文件
        $this->writeToFile($level, $formatted);

        // 同时写入 ThinkPHP 日志系统
        Log::write($formatted, $level);
    }

    /**
     * 写入独立日志文件
     */
    protected function writeToFile(string $level, string $message): void
    {
        $logDir = runtime_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR;
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $line = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
        
        file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * 获取插件日志文件路径
     */
    public function getLogFile(string $date = ''): string
    {
        if (empty($date)) {
            $date = date('Y-m-d');
        }
        return runtime_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR . $date . '.log';
    }

    /**
     * 读取日志内容
     */
    public function readLog(string $date = '', int $lines = 100): array
    {
        $logFile = $this->getLogFile($date);
        
        if (!is_file($logFile)) {
            return [];
        }

        $content = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($content === false) {
            return [];
        }

        // 返回最后 N 行
        return array_slice($content, -$lines);
    }

    /**
     * 清理旧日志
     */
    public function cleanOldLogs(int $days = 30): int
    {
        $logDir = runtime_path() . 'addons' . DIRECTORY_SEPARATOR . $this->addon . DIRECTORY_SEPARATOR;
        
        if (!is_dir($logDir)) {
            return 0;
        }

        $deleted = 0;
        $cutoff = strtotime("-{$days} days");
        $files = glob($logDir . '*.log');

        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
