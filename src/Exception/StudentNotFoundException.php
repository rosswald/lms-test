<?php

namespace App\Exception;

class StudentNotFoundException extends \Exception
{
    protected $code = 404;
}