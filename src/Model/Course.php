<?php

namespace App\Model;

use App\Exception\CourseNotFoundException;
use App\Exception\CourseAssetNotFoundException;
use App\Exception\LessonNotAvailableException;

class Course
{
    public static array $courses = [];
    public array $assets = [];

    public function __construct(
        public string $name,
        public \DateTimeImmutable $startDate,
        public ?\DateTimeImmutable $endDate,
    ) {
    }

    public static function getByName(string $name): Course
    {
        foreach (self::$courses as $course) {
            if ($course->name === $name) {
                return $course;
            }
        }

        throw new CourseNotFoundException("Course with name {$name} not found.");
    }

    public static function hydrate(array $params): void
    {
        $errors = [];
        foreach (['name', 'startDate', 'lessons', 'homeworks'] as $key) {
            if (!isset($params[$key])) {
                $errors[] = $key;
            }
        }

        if (count($errors) > 0) {
            throw new \InvalidArgumentException("Missing required fields: [" . implode(", ", $errors) . "]", 422);
        }

        self::$courses[] = new Course(
            $params['name'],
            new \DateTimeImmutable($params['startDate']),
            new \DateTimeImmutable($params['endDate'] ?? null),
        );

        $assetCount = [
            'homeworks' => 0,
            'prepMaterials' => 0,
            'lessons' => 0,
        ];

        foreach (['homeworks', 'prepMaterials', 'lessons'] as $key) {
            if (isset($params[$key])) {
                foreach ($params[$key] as $assetParams) {
                    switch ($key) {
                        case 'homeworks':
                            $asset = Homework::hydrate($assetParams);
                            $assetCount['homeworks']++;
                            break;
                        case 'prepMaterials':
                            $asset = PrepMaterial::hydrate($assetParams);
                            $assetCount['prepMaterials']++;
                            break;
                        case 'lessons':
                            $asset = Lesson::hydrate($assetParams);
                            $assetCount['lessons']++;
                            break;
                    }
                    self::$courses[array_key_last(self::$courses)]->assets[] = $asset;
                }
            }
        }

        if (($assetCount['lessons'] < 1) || ($assetCount['homeworks'] < 1)) {
            array_pop(self::$courses); // remove the last added course
            throw new \InvalidArgumentException("A course must have at least one lesson and one homework.", 422);
        }
    }

    private function getAssetByName(string $name): CourseAsset
    {
        foreach ($this->assets as $asset) {
            if ($asset->name === $name) {
                return $asset;
            }
        }

        throw new CourseAssetNotFoundException("Course asset with name {$name} not found.");
    }

    public function accessAssetByName(string $name, \DateTimeImmutable $date): CourseAsset
    {
        if ($date < $this->startDate) {
            throw new \InvalidArgumentException("Course {$this->name} is not yet started. It starts on {$this->startDate->format('Y-m-d')}.", 403);
        } elseif ($date > $this->endDate) {
            throw new \InvalidArgumentException("Course {$this->name} has already ended. It ended on {$this->endDate->format('Y-m-d')}.", 403);
        }

        $asset = $this->getAssetByName($name);

        if (($asset instanceof Lesson) && ($date < $asset->startDate)) {
            throw new LessonNotAvailableException("Lesson {$asset->name} is not yet available. It starts on {$asset->startDate->format('Y-m-d')}.", 403);
        }

        return $asset;
    }
}