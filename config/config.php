<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('SERVIBARRIO_DB_HOST') ?: '127.0.0.1',
        'name' => getenv('SERVIBARRIO_DB_NAME') ?: 'servibarrio',
        'user' => getenv('SERVIBARRIO_DB_USER') ?: 'root',
        'pass' => getenv('SERVIBARRIO_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'url' => getenv('SERVIBARRIO_APP_URL') ?: 'http://localhost/ServiBarrio',
        'nombre' => 'ServiBarrio',
        'comision' => 0.05,
        'debug' => false,
        // true muestra en pantalla los códigos de cambio de contacto (solo desarrollo).
        'mostrar_codigos' => true,
        'zona_horaria' => 'America/Panama',
    ],
    'mail' => [
        'host' => getenv('SERVIBARRIO_MAIL_HOST') ?: 'smtp.example.com',
        'port' => (int) (getenv('SERVIBARRIO_MAIL_PORT') ?: 587),
        'user' => getenv('SERVIBARRIO_MAIL_USER') ?: 'no-reply@example.com',
        'pass' => getenv('SERVIBARRIO_MAIL_PASS') ?: 'CAMBIAR',
    ],
];
