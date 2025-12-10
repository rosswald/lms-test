<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Router;

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

$rawBody = file_get_contents('php://input');

$router = new Router();

$response = $router->handle($path, $method, $rawBody);

echo $response;
