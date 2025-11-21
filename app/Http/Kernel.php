protected $routeMiddleware = [
    // ... existing middlewares
    'role' => \App\Http\Middleware\RoleMiddleware::class,
];