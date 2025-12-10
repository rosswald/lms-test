<?php

namespace App\Model;

class Homework extends CourseAsset
{
    public static function hydrate(array $params): self
    {
        if (!isset($params['name'])) {
            throw new \InvalidArgumentException("Missing required field: name", 422);
        }

        return new Homework($params['name']);
    }
}
