<?php

use CodeIgniter\Boot;
use Config\Paths;

$root = dirname(__DIR__, 2);
define('FCPATH', $root . '/public/');

if (PHP_SAPI === 'cli-server') {
    $path = realpath(FCPATH . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($path !== false && str_starts_with($path, FCPATH) && is_file($path)
        && pathinfo($path, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}

$directory = getenv('CHATIGNITER_TEST_DIRECTORY');
if ($directory === false || !is_dir($directory)
    || !str_starts_with(basename($directory), 'chatigniter-browser-')) {
    throw new RuntimeException('An isolated browser-test directory is required.');
}

require $root . '/app/Config/Paths.php';
$paths = new Paths();
$paths->envDirectory = $directory;
require $paths->systemDirectory . '/Boot.php';

exit(PHP_SAPI === 'cli' ? Boot::bootSpark($paths) : Boot::bootWeb($paths));
