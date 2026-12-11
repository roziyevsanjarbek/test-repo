<?php

namespace App\Exceptions;

use Exception;

class ApiException extends \Exception
{
    public function __construct(
        public string $key,
        public array  $params = [],
        public int    $status = 400
    )
    {
        parent::__construct($key);
    }
}
