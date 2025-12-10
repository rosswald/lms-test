<?php

namespace App\Exception;

class CourseNotFoundException extends \Exception
{
    protected $code = 404;
}
