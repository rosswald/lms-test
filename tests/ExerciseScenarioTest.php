<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use App\Router;
use App\Model\Student;
use App\Model\Course;
use App\Model\Enrolment;

final class ExerciseScenarioTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router  = new Router();
    }

    // Scenario #1: denied
    public function testAccessPrepMaterialDenied(): void
    {
        $this->populateInitialData();

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-05-01',
            'prepMaterial' => 'Biology Reading Guide',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);
        $this->assertSame(403, $responseBody->code);
        $this->assertSame('Course A-Level Biology is not yet started. It starts on 2025-05-13.', $responseBody->error);
    }

    // Scenario #2: allowed
    public function testAccessPrepMaterialAllowed(): void
    {
        $this->populateInitialData();

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-05-13',
            'prepMaterial' => 'Biology Reading Guide',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);

        $this->assertSame(200, $responseBody->code);
        $this->assertSame('Biology Reading Guide', $responseBody->prepMaterial->name);
    }

    // Scenario #3: allowed
    public function testAccessLessonAllowed(): void
    {
        $this->populateInitialData();

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-05-15 10:01:00',
            'lesson' => 'Cell Structure',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);

        $this->assertSame(200, $responseBody->code);
        $this->assertSame('Cell Structure', $responseBody->lesson->name);
    }

    // Scenario #5: denied
    public function testAccessHomeworkDenied(): void
    {
        $this->populateInitialData();

        // external system deciding to make Emma's life difficult (scenario #4)
        Enrolment::$enrolments[0]->endDate = new DateTimeImmutable('2025-05-20');

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-05-21',
            'homework' => 'Label a Plant Cell',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);

        $this->assertSame(403, $responseBody->code);
        $this->assertSame("Student 'Emma' is not enrolled in course 'A-Level Biology' on date 2025-05-21", $responseBody->error);
    }

    // Scenario #6: denied
    public function testAccessHomeworkDenied2(): void
    {
        $this->populateInitialData();

        // external system deciding to make Emma's life difficult
        Enrolment::$enrolments[0]->endDate = new DateTimeImmutable('2025-05-20');

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-05-30',
            'homework' => 'Label a Plant Cell',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);

        $this->assertSame(403, $responseBody->code);
        $this->assertSame("Student 'Emma' is not enrolled in course 'A-Level Biology' on date 2025-05-30", $responseBody->error);
    }

    // Scenario #7: denied
    public function testAccessHomeworkDenied3(): void
    {
        $this->populateInitialData();

        // assuming here that the enrolment is reset to the original value,
        // otherwise this test would be the same as previous
        // Either way the result is the same

        $payload = [
            'student' => 'Emma',
            'course' => 'A-Level Biology',
            'date' => '2025-06-10',
            'homework' => 'Label a Plant Cell',
        ];

        $response = $this->router->handle(
            '/access',
            'GET',
            json_encode($payload)
        );

        $responseBody = json_decode($response, false);

        $this->assertSame(403, $responseBody->code);
        $this->assertSame("Student 'Emma' is not enrolled in course 'A-Level Biology' on date 2025-06-10", $responseBody->error);
    }

    private function populateInitialData(): void
    {
        Student::$students = [];
        Course::$courses = [];
        Enrolment::$enrolments = [];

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
    }
}