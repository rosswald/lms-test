<?php

namespace App\Model;

class PrepMaterial extends CourseAsset
{
    public static function hydrate(array $params): self
    {
        if (!isset($params['name'])) {
            throw new \InvalidArgumentException("Missing required field: name", 422);
        }

        return new PrepMaterial($params['name']);
    }
}
