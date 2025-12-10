<?php

namespace App\Model;

class Lesson extends CourseAsset
{
    public \DateTimeImmutable $startDate;

    public function __construct(
        string $name,
        \DateTimeImmutable $startDate
    ) {
        parent::__construct($name);
        $this->startDate = $startDate;
    }

    public static function hydrate(array $params): self
    {
        foreach (['name', 'startDate'] as $key) {
            if (!isset($params[$key])) {
                $error = "Missing required field: $key";
                throw new \InvalidArgumentException($error, 422);
            }
        }

        return new Lesson(
            $params['name'],
            new \DateTimeImmutable($params['startDate'])
        );
    }
}
