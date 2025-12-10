<?php

namespace App\Exception;

class NotEnrolledException extends \Exception
{
    protected $code = 403;
}