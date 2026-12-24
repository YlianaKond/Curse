<?php
$dbFile = __DIR__ . '/db-local.php';
$db = file_exists($dbFile) ? require $dbFile : require __DIR__ . '/db-local.php.example';
return [
    'id' => 'documentation-api-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'components' => [
        'db' => $db,
        'log' => ['targets' => [[
            'class' => yii\log\FileTarget::class,
            'levels' => ['error', 'warning'],
        ]]],
    ],
];
