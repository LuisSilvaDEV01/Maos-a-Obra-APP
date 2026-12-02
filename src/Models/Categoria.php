<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Categoria
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /** @return array<int, array{id: int, nome: string}> */
    public function listar(): array
    {
        $linhas = $this->pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();

        return array_map(
            static fn (array $l): array => ['id' => (int) $l['id'], 'nome' => $l['nome']],
            $linhas
        );
    }

    public function existe(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categorias WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (bool) $stmt->fetchColumn();
    }
}
