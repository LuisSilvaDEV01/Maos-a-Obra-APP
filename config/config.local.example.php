<?php

// Copie este arquivo para config/config.local.php e preencha. O .local NÃO vai para o Git.
// Tudo que estiver aqui sobrescreve o config/config.php.
return [
    'google' => [
        // Google Cloud Console > APIs e serviços > ativar "Maps JavaScript API" > Credenciais > Criar chave de API.
        // Restrinja a chave por "Referenciadores HTTP" (ex.: http://localhost:8000/*).
        'maps_key' => 'COLE_SUA_CHAVE_AQUI',
    ],
];
