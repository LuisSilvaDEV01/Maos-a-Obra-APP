<?php

// Configuração do app. Variáveis de ambiente (MAO_*) sobrescrevem o padrão do Laragon.
// Segredos (ex.: chave do Google Maps) ficam em config/config.local.php, que NÃO vai para o Git.
return [
    'db' => [
        'host'    => getenv('MAO_DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('MAO_DB_PORT') ?: '3306',
        'name'    => getenv('MAO_DB_NAME') ?: 'maos_a_obra',
        'user'    => getenv('MAO_DB_USER') ?: 'root',
        'pass'    => getenv('MAO_DB_PASS') !== false ? getenv('MAO_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    // APIs externas (ViaCEP e OpenStreetMap/Nominatim) exigem um User-Agent que identifique o app.
    'http' => [
        'user_agent' => getenv('MAO_USER_AGENT') ?: 'MaosAObra/1.0 (trabalho academico Programacao II)',
        'timeout'    => 8,
    ],

    'documentos' => [
        'pasta'     => __DIR__ . '/../storage/documentos',
        'max_bytes' => 5 * 1024 * 1024,   // 5 MB
    ],

    // Google Maps JavaScript API. Sem chave, a Home mostra a lista de proximidade e um aviso no lugar do mapa.
    'google' => [
        'maps_key' => getenv('MAO_GOOGLE_MAPS_KEY') ?: '',
        'map_id'   => getenv('MAO_GOOGLE_MAP_ID') ?: 'DEMO_MAP_ID',
    ],

    // Busca por proximidade (km)
    'mapa' => [
        'raio_padrao' => 30,
        'raio_max'    => 100,
        'limite'      => 40,
    ],
];
