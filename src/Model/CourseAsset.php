<?php

namespace App\Model;

abstract class CourseAsset
{
    public function __construct(
        public string $name
    ) {
    }
}
