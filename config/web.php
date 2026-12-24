<?php
$params = require __DIR__ . '/params.php';
$dbFile = __DIR__ . '/db-local.php';
$db = file_exists($dbFile) ? require $dbFile : require __DIR__ . '/db-local.php.example';

return [
    'id' => 'documentation-api',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'kondusova-docs-9f3a2c7e1b4d6a8f0c2e5b7d9a1f3c5e',
            'parsers' => ['application/json' => yii\web\JsonParser::class],
            'enableCsrfValidation' => false,
        ],
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'on beforeSend' => function ($event) {
                $response = $event->sender;
                if ($response->data !== null && is_array($response->data)) {
                    // API controllers return their own documented envelopes.
                }
            },
        ],
        'user' => [
            'identityClass' => app\models\User::class,
            'enableAutoLogin' => false,
            'enableSession' => false,
            'loginUrl' => null,
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'GET api/health' => 'health/index',
                'POST api/register' => 'auth/register',
                'POST api/login' => 'auth/login',
                'POST api/logout' => 'auth/logout',
                'GET api/categories' => 'category/index',
                'GET api/categories/<id:\d+>' => 'category/view',
                'POST api/categories' => 'category/create',
                'PATCH api/categories/<id:\d+>' => 'category/update',
                'DELETE api/categories/<id:\d+>' => 'category/delete',
                'GET api/documents' => 'document/index',
                'GET api/documents/<id:\d+>' => 'document/view',
                'POST api/documents' => 'document/create',
                'PUT,PATCH api/documents/<id:\d+>' => 'document/update',
                'DELETE api/documents/<id:\d+>' => 'document/delete',
                'POST api/documents/<id:\d+>/upload' => 'document/upload',
                'GET api/documents/<id:\d+>/download' => 'document/download',
                'POST api/documents/<id:\d+>/submit' => 'document/submit',
                'GET api/admin/documents' => 'admin-document/index',
                'PATCH api/admin/documents/<id:\d+>/status' => 'admin-document/status',
                'GET api/admin/users' => 'admin-user/index',
                'GET api/admin/users/<id:\d+>' => 'admin-user/view',
                'PATCH api/admin/users/<id:\d+>' => 'admin-user/update',
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [[
                'class' => yii\log\FileTarget::class,
                'levels' => ['error', 'warning'],
            ]],
        ],
    ],
    'params' => $params,
];
