<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Texto;
use PDO;

final class Servico
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Últimos serviços do usuário. Para o contratante lista os serviços que ele contratou
     * (a outra ponta é o prestador); para o prestador, os que ele prestou (a outra ponta é o contratante).
     *
     * @return array<int, array<string, mixed>>
     */
    public function ultimos(int $usuarioId, string $papel, int $limite = 10): array
    {
        $ehCliente = $papel === 'cliente';

        $sql = 'SELECT s.id, s.descricao, s.valor, s.status, s.criado_em, s.concluido_em,
                       c.nome AS categoria, o.nome AS outro_nome
                  FROM servicos s
                  JOIN categorias c ON c.id = s.categoria_id
                  JOIN usuarios o   ON o.id = ' . ($ehCliente ? 's.prestador_id' : 's.cliente_id') . '
                 WHERE ' . ($ehCliente ? 's.cliente_id' : 's.prestador_id') . ' = :id
                 ORDER BY s.criado_em DESC, s.id DESC
                 LIMIT :limite';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static function (array $l): array {
            $l['outro_nome'] = Texto::nomePublico($l['outro_nome']);
            $l['valor'] = $l['valor'] === null ? null : (float) $l['valor'];

            return $l;
        }, $stmt->fetchAll());
    }

    public function contar(int $usuarioId, string $papel): int
    {
        $coluna = $papel === 'cliente' ? 'cliente_id' : 'prestador_id';
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM servicos WHERE {$coluna} = :id");
        $stmt->execute(['id' => $usuarioId]);

        return (int) $stmt->fetchColumn();
    }
}
