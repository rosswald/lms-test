<?php

namespace App\Model;

use App\Exception\StudentNotFoundException;

class Student
{
    public static array $students = [];

    public function __construct(
        public string $name,
    ) {
    }

    public static function getByName(string $name): Student
    {
        foreach (self::$students as $student) {
            if ($student->name === $name) {
                return $student;
            }
        }

        throw new StudentNotFoundException("Student with name {$name} not found.");
    }

    public static function hydrate(array $params): void
    {
        if (!isset($params['name'])) {
            throw new \InvalidArgumentException("Missing required field: name", 422);
        }

        self::$students[] = new Student($params['name']);
    }
}
