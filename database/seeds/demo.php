<?php

declare(strict_types=1);

/**
 * Dados de demonstração para testar a Home (mapa, proximidade, histórico) em MONTES CLAROS (MG),
 * concentrados na região do bairro Carmelo (zona leste) e com alguns pontos no Centro e em outros bairros.
 *
 *   php database/seeds/demo.php            cria contas de exemplo espalhadas pela cidade
 *   php database/seeds/demo.php --limpar   apaga tudo que foi criado por este script
 *
 * Todas as contas usam o domínio @demo.maosaobra.test e a senha  Demo@1234
 * Ruas, bairros, CEPs e coordenadas são reais (conferidos no ViaCEP e no OpenStreetMap);
 * nomes, telefones e números das casas são fictícios.
 * Só roda pela linha de comando.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Database;

const DOMINIO = '@demo.maosaobra.test';
const SENHA = 'Demo@1234';
const CIDADE = 'Montes Claros';
const UF = 'MG';

$pdo = Database::pdo();

if (in_array('--limpar', $argv, true)) {
    $n = $pdo->exec("DELETE FROM usuarios WHERE email LIKE '%" . DOMINIO . "'");
    echo "Removidas {$n} contas de demonstração.\n";
    exit(0);
}

if ($pdo->query("SELECT 1 FROM usuarios WHERE email LIKE '%" . DOMINIO . "' LIMIT 1")->fetchColumn()) {
    echo "Já existem contas de demonstração. Rode com --limpar para recriar.\n";
    exit(1);
}

$categorias = $pdo->query('SELECT nome, id FROM categorias')->fetchAll(PDO::FETCH_KEY_PAIR);
$categoria = static function (string $nome) use ($categorias): int {
    if (!isset($categorias[$nome])) {
        fwrite(STDERR, "Categoria não encontrada: {$nome}\n");
        exit(1);
    }
    return (int) $categorias[$nome];
};

// [nome, login, celular (DDD 38), tipo, ofício | null, bairro, rua, número, CEP, lat, lng, sobre]
$pessoas = [
    // ---- Contratantes ----
    ['Ana Paula Ribeiro',        'cliente',     '38991110001', 'cliente', null, 'Vila Real',      'Rua Nicarágua',                    '40',   '39402746', -16.71351, -43.82076, null],
    ['Marcos Vinícius Teixeira', 'cliente2',    '38991110002', 'cliente', null, 'Carmelo',        'Avenida Antônio Lafetá Rebello',   '900',  '39402748', -16.72480, -43.83300, null],
    ['Juliana Alves',            'cliente3',    '38991110003', 'cliente', null, 'Santa Laura',    'Rua Joaquim Rodrigues',            '300',  '39402746', -16.71500, -43.83600, null],
    ['Roberto Figueiredo',       'cliente4',    '38991110004', 'cliente', null, 'Centro',         'Rua Doutor Santos',                '100',  '39400001', -16.72553, -43.86577, null],

    // ---- Prestadores perto do Carmelo ----
    ['Carlos Eduardo Pereira',   'pedreiro',    '38992220001', 'prestador', 'Pedreiro',    'Santa Laura',            'Rua Joaquim Rodrigues',            '85',   '39402746', -16.71451, -43.83476, 'Pedreiro há 15 anos. Reforma, laje e acabamento.'],
    ['Wanderson Lima',           'eletricista', '38992220002', 'prestador', 'Eletricista', 'Carmelo',                'Rua Lagoa Escura',                 '210',  '39406230', -16.72051, -43.82976, 'Eletricista residencial e predial. Atendo no mesmo dia.'],
    ['Rita de Cássia Barbosa',   'encanadora',  '38992220003', 'prestador', 'Encanador',   'Monte Carmelo',          'Rua Granada',                      '45',   '39402010', -16.72251, -43.83776, 'Encanamento e vazamentos. Orçamento sem compromisso.'],
    ['Edmilson Gomes',           'pintor',      '38992220004', 'prestador', 'Pintor',      'Guarujá',                'Rua Parnaíba',                     '130',  '39401443', -16.70751, -43.83376, 'Pintura interna e externa, textura e grafiato.'],
    ['Sebastião Rocha',          'marceneiro',  '38992220005', 'prestador', 'Marceneiro',  'Esplanada do Aeroporto', 'Avenida Deputado Plínio Ribeiro',  '1800', '39401446', -16.71551, -43.84376, 'Móveis planejados e reparos em madeira.'],
    ['Fabrício Mendes',          'gesseiro',    '38992220006', 'prestador', 'Gesseiro',    'Carmelo',                'Avenida Antônio Lafetá Rebello',   '300',  '39402748', -16.72451, -43.83376, 'Forro e parede de gesso.'],
    ['Adriano Cardoso',          'serralheiro', '38992220007', 'prestador', 'Serralheiro', 'Ipiranga',               'Avenida Joel Guimarães de Souza',  '500',  '39401496', -16.71951, -43.84776, 'Portões, grades e estruturas metálicas.'],
    ['Luciana Prado',            'diarista',    '38992220008', 'prestador', 'Diarista',    'Esplanada do Aeroporto', 'Rua Espírito Santo',               '60',   '39401443', -16.70951, -43.84076, 'Limpeza residencial e pós-obra.'],
    ['Josué Antunes',            'telhadista',  '38992220009', 'prestador', 'Telhadista',  'Guarujá',                'Avenida Comandante João Milton Prates', '700', '39401443', -16.70451, -43.82176, 'Telhado novo, reparo de goteiras e calhas.'],
    ['Paulo Henrique Souza',     'pedreiro2',   '38992220010', 'prestador', 'Pedreiro',    'Vila Real',              'Rua Nicarágua',                    '210',  '39402746', -16.71290, -43.82010, 'Muros, calçadas e pequenas obras.'],

    // ---- Prestadores um pouco mais longe (Monte Alegre e Centro) ----
    ['Cláudia Neves',            'azulejista',  '38992220011', 'prestador', 'Azulejista',  'Monte Alegre',           'Avenida Deputado Plínio Ribeiro',  '900',  '39401689', -16.72850, -43.84620, 'Assentamento de piso, azulejo e porcelanato.'],
    ['Anderson Souto',           'jardineiro',  '38992220012', 'prestador', 'Jardineiro',  'Centro',                 'Rua Doutor Santos',                '400',  '39400001', -16.72700, -43.86400, 'Poda, jardinagem e manutenção de áreas verdes.'],
    ['Gilmar Santos',            'eletricista2', '38992220013', 'prestador', 'Eletricista', 'Centro',                'Rua Coronel Spyer',                '200',  '39400111', -16.72447, -43.87174, 'Instalações elétricas, quadro de luz e iluminação.'],
];

$hash = password_hash(SENHA, PASSWORD_DEFAULT);
$ins = [
    'u' => $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, telefone, tipo) VALUES (?, ?, ?, ?, ?)'),
    'e' => $pdo->prepare('INSERT INTO enderecos (usuario_id, cep, logradouro, numero, bairro, cidade, uf, latitude, longitude, origem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "digitado")'),
    'p' => $pdo->prepare('INSERT INTO prestadores (usuario_id, categoria_id, sobre) VALUES (?, ?, ?)'),
];

$pdo->beginTransaction();

$contas = [];
foreach ($pessoas as [$nome, $login, $tel, $tipo, $oficio, $bairro, $rua, $num, $cep, $lat, $lng, $sobre]) {
    $ins['u']->execute([$nome, $login . DOMINIO, $hash, $tel, $tipo]);
    $id = (int) $pdo->lastInsertId();
    $ins['e']->execute([$id, $cep, $rua, $num, $bairro, CIDADE, UF, $lat, $lng]);

    $catId = null;
    if ($tipo === 'prestador') {
        $catId = $categoria($oficio);
        $ins['p']->execute([$id, $catId, $sobre]);
    }

    $contas[$login] = ['id' => $id, 'cat' => $catId];
}

// Serviços: alguns contratantes de exemplo com seus prestadores.
// [contratante, prestador, descrição, valor, status, quando]
$servicos = [
    ['cliente',  'pedreiro',    'Reforma do banheiro: troca de piso e azulejo.',      1850.00, 'concluido',    '-40 days'],
    ['cliente',  'eletricista', 'Troca de chuveiro e revisão do quadro de luz.',       240.00, 'concluido',    '-12 days'],
    ['cliente',  'encanadora',  'Vazamento embaixo da pia da cozinha.',                 null,  'em_andamento', '-1 days'],
    ['cliente',  'pintor',      'Pintar sala e dois quartos.',                          null,  'solicitado',   '-2 hours'],
    ['cliente2', 'pedreiro',    'Construção de muro de 12 metros no fundo do lote.',   3200.00, 'concluido',    '-25 days'],
    ['cliente2', 'serralheiro', 'Portão de correr para a garagem.',                    1400.00, 'aceito',       '-3 days'],
    ['cliente3', 'telhadista',  'Reparo de goteiras e troca de calhas.',                680.00, 'concluido',    '-18 days'],
    ['cliente4', 'gesseiro',    'Forro de gesso na sala e no corredor.',                null,  'solicitado',   '-5 hours'],
];

$sv = $pdo->prepare(
    'INSERT INTO servicos (cliente_id, prestador_id, categoria_id, descricao, valor, status, criado_em, concluido_em)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

foreach ($servicos as [$cliente, $prestador, $descricao, $valor, $status, $quando]) {
    $criado = date('Y-m-d H:i:s', strtotime($quando));
    $fim = $status === 'concluido' ? date('Y-m-d H:i:s', strtotime($criado . ' +3 days')) : null;
    $sv->execute([
        $contas[$cliente]['id'], $contas[$prestador]['id'], $contas[$prestador]['cat'],
        $descricao, $valor, $status, $criado, $fim,
    ]);
}

$pdo->commit();

echo 'Contas criadas em ' . CIDADE . '/' . UF . " (senha: " . SENHA . "):\n";
foreach ($pessoas as [$nome, $login, , $tipo, , $bairro]) {
    printf("  %-10s %-38s %-26s %s\n", $tipo, $login . DOMINIO, $nome, $bairro);
}
