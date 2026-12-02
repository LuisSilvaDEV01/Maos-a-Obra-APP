<?php

declare(strict_types=1);

/**
 * Dados de demonstração para testar a Home (mapa, proximidade, histórico).
 *
 *   php database/seeds/demo.php            cria contas de exemplo na região da Av. Paulista (SP)
 *   php database/seeds/demo.php --limpar   apaga tudo que foi criado por este script
 *
 * Todas as contas usam o domínio @demo.maosaobra.test e a senha  Demo@1234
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

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$ids = array_keys($categorias);
$categoria = static fn (int $i): int => $ids[$i % count($ids)];

// [nome, e-mail, celular, tipo, categoria (índice) | null, bairro, rua, número, CEP, lat, lng, sobre]
$pessoas = [
    ['Maria Souza',      'cliente',   '11988880001', 'cliente',   null, 'Bela Vista',   'Avenida Paulista',   '1000', '01310100', -23.56140, -46.65590, null],
    ['João Carvalho',    'cliente2',  '11988880002', 'cliente',   null, 'Consolação',   'Rua Augusta',        '1500', '01304001', -23.55400, -46.65900, null],
    ['Ana Lima',         'cliente3',  '11988880003', 'cliente',   null, 'Pinheiros',    'Rua dos Pinheiros',  '800',  '05422001', -23.56650, -46.68300, null],
    ['Carlos Batista',   'pedreiro',  '11988880011', 'prestador', 0,    'Paraíso',      'Rua Vergueiro',      '1200', '01504001', -23.57400, -46.64200, 'Pedreiro há 15 anos. Reforma, laje e acabamento.'],
    ['Paulo Mendes',     'eletricista', '11988880012', 'prestador', 1,  'Bela Vista',   'Rua Treze de Maio',  '300',  '01327000', -23.56000, -46.65000, 'Eletricista residencial. Atendo no mesmo dia.'],
    ['Rita Gomes',       'encanadora', '11988880013', 'prestador', 2,   'Jardins',      'Alameda Santos',     '900',  '01418100', -23.56800, -46.65500, 'Encanamento e vazamentos. Orçamento sem compromisso.'],
    ['Eduardo Pires',    'pintor',    '11988880014', 'prestador', 3,    'Vila Mariana', 'Rua Domingos de Morais', '2000', '04036000', -23.59300, -46.63500, 'Pintura interna e externa.'],
    ['Sérgio Ramos',     'marceneiro', '11988880015', 'prestador', 4,   'Pinheiros',    'Rua Teodoro Sampaio', '700', '05406000', -23.56500, -46.68000, null],
    ['Luciana Prado',    'gesseiro',  '11988880016', 'prestador', 5,    'Santa Cecília', 'Rua das Palmeiras',  '150',  '01226010', -23.54000, -46.65000, 'Forro e parede de gesso.'],
];

$hash = password_hash(SENHA, PASSWORD_DEFAULT);
$ins = [
    'u' => $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, telefone, tipo) VALUES (?, ?, ?, ?, ?)'),
    'e' => $pdo->prepare('INSERT INTO enderecos (usuario_id, cep, logradouro, numero, bairro, cidade, uf, latitude, longitude, origem) VALUES (?, ?, ?, ?, ?, "São Paulo", "SP", ?, ?, "digitado")'),
    'p' => $pdo->prepare('INSERT INTO prestadores (usuario_id, categoria_id, sobre) VALUES (?, ?, ?)'),
];

$pdo->beginTransaction();

$contas = [];
foreach ($pessoas as [$nome, $login, $tel, $tipo, $cat, $bairro, $rua, $num, $cep, $lat, $lng, $sobre]) {
    $ins['u']->execute([$nome, $login . DOMINIO, $hash, $tel, $tipo]);
    $id = (int) $pdo->lastInsertId();
    $ins['e']->execute([$id, $cep, $rua, $num, $bairro, $lat, $lng]);

    if ($tipo === 'prestador') {
        $ins['p']->execute([$id, $categoria($cat), $sobre]);
    }

    $contas[$login] = ['id' => $id, 'cat' => $cat];
}

// Alguns serviços entre a Maria (contratante) e os prestadores.
$servicos = [
    ['pedreiro',    'Reforma do banheiro: troca de piso e azulejo.', 1850.00, 'concluido',    '-40 days'],
    ['eletricista', 'Troca de chuveiro e revisão do quadro de luz.',  240.00, 'concluido',    '-12 days'],
    ['encanadora',  'Vazamento embaixo da pia da cozinha.',            null,  'em_andamento', '-1 days'],
    ['pintor',      'Pintar sala e dois quartos.',                     null,  'solicitado',   '-2 hours'],
];

$sv = $pdo->prepare(
    'INSERT INTO servicos (cliente_id, prestador_id, categoria_id, descricao, valor, status, criado_em, concluido_em)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

foreach ($servicos as [$prestador, $descricao, $valor, $status, $quando]) {
    $criado = date('Y-m-d H:i:s', strtotime($quando));
    $fim = $status === 'concluido' ? date('Y-m-d H:i:s', strtotime($criado . ' +3 days')) : null;
    $sv->execute([
        $contas['cliente']['id'], $contas[$prestador]['id'], $categoria($contas[$prestador]['cat']),
        $descricao, $valor, $status, $criado, $fim,
    ]);
}

$pdo->commit();

echo "Contas criadas (senha: " . SENHA . "):\n";
foreach ($pessoas as [$nome, $login, , $tipo]) {
    printf("  %-11s %-40s %s\n", $tipo, $login . DOMINIO, $nome);
}
