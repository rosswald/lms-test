<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use App\Router;
use App\Model\Course;
use App\Model\Enrolment;

final class ApiHydrationTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router  = new Router();
    }

    public function testHealthCheck(): void
    {
        $response = $this->router->handle(
            '/',
            'GET'
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(200, $responseBody->code);
        $this->assertSame('Health check: OK', $responseBody->message);
    }

    public function testNonexistentRoute(): void
    {
        $response = $this->router->handle(
            '/no-such-route',
            'GET'
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(404, $responseBody->code);
        $this->assertSame('Not found', $responseBody->error);
    }

    public function testAddStudentSuccess(): void
    {
        $payload = [
            'name' => 'Emma',
        ];

        $response = $this->router->handle(
            '/add/student',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(200, $responseBody->code);
    }

    public function testAddStudentMissingName(): void
    {
        $payload = [
            'foo' => 'bar',
            // 'name' is missing
        ];

        $response = $this->router->handle(
            '/add/student',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(422, $responseBody->code);
        $this->assertNotNull($responseBody->error);
    }

    public function testAddCourseSuccess(): void
    {
        $payload = [
            'name' => 'A-Level Biology',
            'startDate' => '2025-05-13',
            'endDate' => '2025-06-12',
            'lessons' => [
                [
                    'name' => 'Cell Structure',
                    'startDate' => '2025-05-15 10:00:00',
                ],
            ],
            'homeworks' => [
                [
                    'name' => 'Label a Plant Cell',
                ],
            ],
            'prepMaterials' => [
                [
                    'name' => 'Biology Reading Guide',
                ],
            ],
        ];

        $response = $this->router->handle(
            '/add/course',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(200, $responseBody->code);
        $this->assertSame('Course added successfully', $responseBody->message);
        $this->assertSame("A-Level Biology", Course::$courses[0]->name);
    }

    public function testAddCourseMissingName(): void
    {
        $payload = [
//            'name' => 'A-Level Biology',
            'startDate' => '2025-05-13',
            'endDate' => '2025-06-12',
            'lessons' => [
                [
                    'name' => 'Cell Structure',
                    'startDate' => '2025-05-15 10:00:00',
                ],
            ],
            'homeworks' => [
                [
                    'name' => 'Label a Plant Cell',
                ],
            ],
            'prepMaterials' => [
                [
                    'name' => 'Biology Reading Guide',
                ],
            ],
        ];

        $response = $this->router->handle(
            '/add/course',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(422, $responseBody->code);
    }

    public function testAddCourseMissingAsset(): void
    {
        $payload = [
            'name' => 'A-Level Biology',
            'startDate' => '2025-05-13',
            'endDate' => '2025-06-12',
            'lessons' => [
                [
                    'name' => 'Cell Structure',
                    'startDate' => '2025-05-15 10:00:00',
                ],
            ],
            'homeworks' => [], // Missing homework
            'prepMaterials' => [
                [
                    'name' => 'Biology Reading Guide',
                ],
            ],
        ];

        $response = $this->router->handle(
            '/add/course',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(422, $responseBody->code);
    }

    public function testAddCourseMissingOptionalPrepMaterials(): void
    {
        $payload = [
            'name' => 'A-Level Biology',
            'startDate' => '2025-05-13',
            'endDate' => '2025-06-12',
            'lessons' => [
                [
                    'name' => 'Cell Structure',
                    'startDate' => '2025-05-15 10:00:00',
                ],
            ],
            'homeworks' => [
                [
                    'name' => 'Label a Plant Cell',
                ],
            ],
        ];

        $response = $this->router->handle(
            '/add/course',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(200, $responseBody->code);
    }


    public function testAddEnrolmentSuccess(): void
    {
        $student = [
            'name' => 'Emma',
        ];

        $response = $this->router->handle(
            '/add/student',
            'POST',
            json_encode($student)
        );

        $course = [
            'name' => 'A-Level Biology',
            'startDate' => '2025-05-13',
            'endDate' => '2025-06-12',
        ];

        $response = $this->router->handle(
            '/add/course',
            'POST',
            json_encode($course)
        );

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'startDate' => '2025-05-01',
            'endDate' => '2025-05-30',
        ];

        $response = $this->router->handle(
            '/add/enrolment',
            'POST',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(200, $responseBody->code);
        $this->assertSame('Enrolment added successfully', $responseBody->message);
        $this->assertSame("A-Level Biology", Enrolment::$enrolments[0]->course->name);
        $this->assertSame("Emma", Enrolment::$enrolments[0]->student->name);
        $this->assertSame("2025-05-01", Enrolment::$enrolments[0]->startDate->format('Y-m-d'));
    }
}
