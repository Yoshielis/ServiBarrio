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
        // En producción debe ser false: los códigos se envían por correo/SMS.
        'mostrar_codigos' => false,
        'zona_horaria' => 'America/Panama',
    ],
    'mail' => [
        'host' => getenv('SERVIBARRIO_MAIL_HOST') ?: 'smtp.example.com',
        'port' => (int) (getenv('SERVIBARRIO_MAIL_PORT') ?: 587),
        'user' => getenv('SERVIBARRIO_MAIL_USER') ?: 'no-reply@example.com',
        'pass' => getenv('SERVIBARRIO_MAIL_PASS') ?: 'CAMBIAR',
    ],
];
