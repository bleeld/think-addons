<?php
declare (strict_types = 1);
// +----------------------------------------------------------------------
// | ThinkPHP 8 Plugin System for cmshub
// +----------------------------------------------------------------------
// | Copyright (c) 2024 cmshub.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------

namespace think\addons;

use Exception;

class AddonException extends Exception
{
    protected $data = [];

    public function __construct($message, $code = 0, $data = [])
    {
        $this->data = $data;
        parent::__construct($message, $code);
    }

    public function getData()
    {
        return $this->data;
    }
}
