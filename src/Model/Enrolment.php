<?php

namespace App\Model;

use App\Exception\NotEnrolledException;
use DateTimeImmutable;

class Enrolment
{
    public static array $enrolments = [];

    public function __construct(
        public Student $student,
        public Course $course,
        public \DateTimeImmutable $startDate,
        public \DateTimeImmutable $endDate,
    ) {
    }

    public static function checkEnrolment(Student $student, Course $course, DateTimeImmutable $date): void
    {
        foreach (self::$enrolments as $enrolment) {
            if ($enrolment->student === $student
                && $enrolment->course === $course
                && $enrolment->startDate <= $date
                && $enrolment->endDate >= $date) {
                return;
            }
        }

        throw new NotEnrolledException("Student '{$student->name}' is not enrolled in course '{$course->name}' on date {$date->format('Y-m-d')}");
    }

    public static function hydrate(array $params): void
    {
        $errors = [];
        foreach (['student', 'course', 'startDate', 'endDate'] as $key) {
            if (!isset($params[$key])) {
                $errors[] = $key;
            }
        }

        if (count($errors) > 0) {
            throw new \InvalidArgumentException("Missing required fields: [" . implode(", ", $errors) . "]", 422);
        }

        self::$enrolments[] = new Enrolment(
            Student::getByName($params['student']),
            Course::getByName($params['course']),
            new \DateTimeImmutable($params['startDate']),
            new \DateTimeImmutable($params['endDate']),
        );
    }
}
