<?php
declare(strict_types=1);

namespace App;

use App\Model\Student;
use App\Model\Course;
use App\Model\Enrolment;

class Router
{
    public function handle(
        string $path,
        string $method,
        ?string $rawBody = null
    ): string
    {
        if (($path !== '/') && (str_ends_with($path, '/'))) {
            $path = rtrim($path, '/');
        }

        if (($path === '/') && ($method === 'GET')) {
            return json_encode(['message' => 'Health check: OK', 'code' => 200]);
        }

        if (($path === '/access') && ($method === 'GET')) {
            return $this->accessHandler($rawBody);
        }

        if (($path === '/add/student') && ($method === 'POST')) {
            return $this->addHandler(Student::class, $rawBody);
        }

        if (($path === '/add/course') && ($method === 'POST')) {
            return $this->addHandler(Course::class, $rawBody);
        }

        if (($path === '/add/enrolment') && ($method === 'POST')) {
            return $this->addHandler(Enrolment::class, $rawBody);
        }

        return json_encode(['error' => 'Not found', 'code' => 404]);
    }

    private function accessHandler(string $rawBody): string
    {
        $body = $this->getJsonInput($rawBody);

        $assetKey = current(array_intersect(['homework', 'prepMaterial', 'lesson'], array_flip($body)));

        $validationError = $this->accessHandlerInputValidation($body, $assetKey);
        if ($validationError !== null) {
            return json_encode(['error' => $validationError, 'code' => 422]);
        }

        $assetName = $body[$assetKey];

        try {
            $date = new \DateTimeImmutable($body['date']);
            $student = Student::getByName($body['student']);
            $course = Course::getByName($body['course']);
            Enrolment::checkEnrolment($student, $course, $date);

            $asset = $course->accessAssetByName($assetName, $date);

            return json_encode(
                [
                    $assetKey => $asset,
                    'code' => 200
                ]
            );
        } catch (\Exception $e) {
            return json_encode(['error' => $e->getMessage(), 'code' => $e->getCode()]);
        }
    }

    private function accessHandlerInputValidation(array $body, ?string $assetKey): ?string
    {
        $errors = [];
        foreach (['date', 'student', 'course'] as $key) {
            if (!isset($body[$key])) {
                $errors[] = $key;
            }
        }

        if (!$assetKey) {
            $errors[] = "course asset ('homework'|'prepMaterial'|'lesson')";
        }

        if (count($errors) > 0) {
            return "Missing required fields: [" . implode(", ", $errors) . "]";
        }

        return null;
    }

    private function addHandler(string $class, string $rawBody): string
    {
        $body = $this->getJsonInput($rawBody);
        try {
            $class::hydrate($body);
            return json_encode(['message' => ucfirst((new \ReflectionClass($class))->getShortName()) . ' added successfully', 'code' => 200]);
        } catch (\Exception $e) {
            return json_encode(['error' => $e->getMessage(), 'code' => $e->getCode()]);
        }
    }

    private function getJsonInput(?string $rawBody): array
    {
        $raw  = $rawBody ?? '';
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }
        return $data;
    }
}
