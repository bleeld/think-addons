<?php

declare(strict_types=1);

namespace think\addons;

use think\facade\Db;

/**
 * 插件权限控制类
 * 
 * 功能：
 * - 插件权限节点管理
 * - 权限检查
 * - 与主应用 auth 系统集成
 */
class AddonAuth
{
    /**
     * 获取插件权限节点
     */
    public static function getAuthNodes(string $addon): array
    {
        $dir = root_path() . 'addons' . DIRECTORY_SEPARATOR . $addon . DIRECTORY_SEPARATOR;
        $authFile = $dir . 'auth_rules.php';
        
        if (is_file($authFile)) {
            $rules = include $authFile;
            if (is_array($rules)) {
                return $rules;
            }
        }
        
        return [];
    }

    /**
     * 注册插件权限到数据库
     */
    public static function registerAuthRules(string $addon): bool
    {
        $rules = self::getAuthNodes($addon);
        if (empty($rules)) {
            return true;
        }

        try {
            // 检查 auth_rule 表是否存在
            if (!self::checkAuthTableExists()) {
                return false;
            }

            // 先删除旧的规则
            Db::name('auth_rule')
                ->where('addon', $addon)
                ->delete();

            // 插入新规则
            foreach ($rules as $rule) {
                $data = [
                    'addon'    => $addon,
                    'name'     => $rule['name'] ?? '',
                    'title'    => $rule['title'] ?? '',
                    'type'     => $rule['type'] ?? 'addon',
                    'status'   => $rule['status'] ?? 1,
                    'condition' => $rule['condition'] ?? '',
                    'pid'      => $rule['pid'] ?? 0,
                    'sort'     => $rule['sort'] ?? 0,
                ];
                Db::name('auth_rule')->insert($data);
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 卸载插件权限
     */
    public static function removeAuthRules(string $addon): bool
    {
        try {
            if (!self::checkAuthTableExists()) {
                return false;
            }

            Db::name('auth_rule')
                ->where('addon', $addon)
                ->delete();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 检查用户是否有插件权限
     */
    public static function check(int $userId, string $addon, string $action): bool
    {
        try {
            if (!self::checkAuthTableExists()) {
                return true; // 没有权限表时默认允许
            }

            // 检查用户是否为超级管理员
            $user = Db::name('admin')->where('id', $userId)->find();
            if ($user && ($user['is_admin'] ?? 0) == 1) {
                return true;
            }

            // 获取用户权限组
            $groups = Db::name('auth_group_access')
                ->where('uid', $userId)
                ->column('group_id');

            if (empty($groups)) {
                return false;
            }

            // 获取权限组的规则
            $rules = Db::name('auth_group')
                ->whereIn('id', $groups)
                ->where('status', 1)
                ->column('rules');

            $ruleIds = [];
            foreach ($rules as $rule) {
                if (!empty($rule)) {
                    $ruleIds = array_merge($ruleIds, explode(',', $rule));
                }
            }

            if (empty($ruleIds)) {
                return false;
            }

            // 检查是否有该权限
            $ruleName = "addons/{$addon}/{$action}";
            $exists = Db::name('auth_rule')
                ->whereIn('id', array_unique($ruleIds))
                ->where('name', $ruleName)
                ->where('status', 1)
                ->count();

            return $exists > 0;
        } catch (\Throwable $e) {
            return true; // 出错时默认允许
        }
    }

    /**
     * 检查 auth_rule 表是否存在
     */
    protected static function checkAuthTableExists(): bool
    {
        try {
            $result = Db::query('SHOW TABLES LIKE "auth_rule"');
            return !empty($result);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 创建权限表（如果不存在）
     */
    public static function createAuthTable(): bool
    {
        try {
            $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `auth_rule` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `addon` varchar(50) DEFAULT '' COMMENT '插件标识',
  `name` varchar(100) NOT NULL COMMENT '规则名称',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '规则标题',
  `type` varchar(20) NOT NULL DEFAULT 'addon' COMMENT '类型',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态',
  `condition` varchar(255) DEFAULT '' COMMENT '条件',
  `pid` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '父级ID',
  `sort` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  PRIMARY KEY (`id`),
  KEY `idx_addon` (`addon`),
  KEY `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='权限规则表'
SQL;
            Db::execute($sql);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
