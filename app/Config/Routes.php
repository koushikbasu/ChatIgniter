<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'ChatController::index');
$routes->post('chat/send', 'ChatController::send');
$routes->post('chat/save-turn', 'ChatController::saveTurn');
$routes->post('chat/search', 'ChatController::search');
$routes->post('chat/stream', 'ChatController::stream');
$routes->get('chat/export', 'ChatController::export');
$routes->get('chat/history', 'ChatController::history');
$routes->get('chat/thread/(:any)', 'ChatController::thread/$1');

$routes->get('admin', 'AdminController::index');
$routes->post('admin/create-admin', 'AdminController::createAdmin');
$routes->post('admin/settings', 'AdminController::updateSettings');

$routes->post('auth/login', 'AuthController::login');
$routes->post('auth/register', 'AuthController::register');
$routes->post('auth/change-password', 'AuthController::changePassword');
$routes->post('auth/logout', 'AuthController::logout');
