<?php

require __DIR__ . '/vendor/autoload.php';

use App\Http\Csrf;
use App\Http\Router;
use App\Http\Session;
use App\Core\Connection;

use App\Controllers\UserController;
use App\Controllers\GroupController;
use App\Controllers\InviteController;
use App\Controllers\CategoryController;
use App\Controllers\ExpenseController;
use App\Models\Group\GroupDAO;
use App\Models\User\UserDAO;
use App\Models\Expenses\ExpenseDAO;
use App\Models\Invite\InviteDAO;
use App\Models\Category\CategoryDAO;
use App\Services\GroupService;
use App\Services\UserService;
use App\Services\InviteService;
use App\Services\CategoryService;
use App\Services\ExpenseService;

date_default_timezone_set('America/Sao_Paulo');

$isDev = ($_SERVER['SERVER_NAME'] ?? '') === 'localhost';
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$config = require __DIR__ . '/config/database.php';
$routes = require __DIR__ . '/config/routes.php';

$session = new Session();
$session->start();

try {
    $pdo = Connection::create($config);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Service unavailable');
}

$userService = new UserService(
    new UserDAO($pdo)
);

$groupService = new GroupService(
    new GroupDAO($pdo),
    new UserDAO($pdo)
);

$categoryService = new CategoryService(
    new CategoryDAO($pdo),
    new GroupDAO($pdo)
);

$inviteService = new InviteService(
    new InviteDAO($pdo),
    new GroupDAO($pdo),
    new UserDAO($pdo),
    $pdo
);

$expenseService = new ExpenseService(
    new ExpenseDAO($pdo),
    new GroupDAO($pdo),
    new CategoryDAO($pdo)
);

$factories = [
    UserController::class => fn() => new UserController($userService, $session),
    GroupController::class => fn() => new GroupController($groupService, $expenseService, $session),
    InviteController::class => fn() => new InviteController($inviteService, $session),
    CategoryController::class => fn() => new CategoryController($categoryService, $session),
    ExpenseController::class => fn() => new ExpenseController($expenseService, $groupService, $categoryService, $session),
];

$router = new Router(
    $routes,
    $factories,
    new Csrf(),
    app_base_path()
);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
