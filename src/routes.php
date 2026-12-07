<?php
declare(strict_types=1);

$router->get('/', [HomeController::class, 'index']);

$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/listings/new', [ListingController::class, 'createForm']);
$router->post('/listings', [ListingController::class, 'store']);
$router->get('/my-listings', [ListingController::class, 'mine']);
$router->get('/listings/{id}', [ListingController::class, 'show']);
$router->get('/listings/{id}/edit', [ListingController::class, 'editForm']);
$router->post('/listings/{id}/edit', [ListingController::class, 'update']);
$router->post('/listings/{id}/delete', [ListingController::class, 'destroy']);
$router->post('/listings/{id}/images/{imageId}/delete', [ListingController::class, 'deleteImage']);

$router->get('/messages', [MessageController::class, 'inbox']);
$router->get('/messages/{listingId}/{userId}', [MessageController::class, 'thread']);
$router->post('/messages/{listingId}/{userId}', [MessageController::class, 'send']);

$router->get('/admin', [AdminController::class, 'index']);
$router->post('/admin/users/{id}/block', [AdminController::class, 'toggleBlock']);
$router->post('/admin/listings/{id}/delete', [AdminController::class, 'deleteListing']);
$router->post('/admin/categories', [AdminController::class, 'addCategory']);
$router->post('/admin/categories/{id}/delete', [AdminController::class, 'deleteCategory']);
