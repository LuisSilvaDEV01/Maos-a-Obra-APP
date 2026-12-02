<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Recebe o PDF de documentação. Confere só tipo e tamanho (o conteúdo ainda não é analisado).
 * O arquivo é guardado fora da pasta pública, com nome aleatório.
 */
final class ArmazenamentoDocumento
{
    private string $pasta;
    private int $maxBytes;

    public function __construct()
    {
        $this->pasta = (string) Config::get('documentos.pasta');
        $this->maxBytes = (int) Config::get('documentos.max_bytes');
    }

    /** @param array<string, mixed>|null $arquivo item de $_FILES */
    public function validar(?array $arquivo): ?string
    {
        $limite = 'O arquivo passa de ' . (int) ($this->maxBytes / 1048576) . ' MB.';
        $soPdf = 'Só aceitamos arquivo PDF.';

        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($arquivo === null || $erro === UPLOAD_ERR_NO_FILE) {
            return 'Envie o documento em PDF.';
        }
        if (is_array($arquivo['name'])) {
            return 'Envie só um arquivo.';
        }
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            return $limite;
        }
        if ($erro !== UPLOAD_ERR_OK) {
            return 'Não deu para enviar o arquivo. Tente de novo.';
        }
        if ($arquivo['size'] <= 0) {
            return 'O arquivo está vazio.';
        }
        if ($arquivo['size'] > $this->maxBytes) {
            return $limite;
        }
        if (!is_uploaded_file($arquivo['tmp_name'])) {
            return 'Arquivo inválido. Tente enviar de novo.';
        }
        if (strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            return $soPdf;
        }

        // Confere o conteúdo de verdade, não só o nome: tipo MIME e assinatura "%PDF-".
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        $inicio = (string) file_get_contents($arquivo['tmp_name'], false, null, 0, 5);
        if ($mime !== 'application/pdf' || $inicio !== '%PDF-') {
            return $soPdf;
        }

        return null;
    }

    /**
     * Move o PDF (já validado) para a pasta privada.
     *
     * @param array<string, mixed> $arquivo item de $_FILES
     * @return array{arquivo: string, nome_original: string, tamanho: int}
     */
    public function salvar(array $arquivo): array
    {
        if (!is_dir($this->pasta) && !mkdir($this->pasta, 0775, true) && !is_dir($this->pasta)) {
            throw new \RuntimeException('Não foi possível criar a pasta de documentos.');
        }

        $nome = bin2hex(random_bytes(16)) . '.pdf';

        if (!move_uploaded_file($arquivo['tmp_name'], $this->pasta . '/' . $nome)) {
            throw new \RuntimeException('Não foi possível salvar o documento.');
        }

        return [
            'arquivo'       => $nome,
            'nome_original' => mb_substr(basename((string) $arquivo['name']), 0, 255),
            'tamanho'       => (int) $arquivo['size'],
        ];
    }

    public function remover(string $arquivo): void
    {
        $caminho = $this->pasta . '/' . basename($arquivo);
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}
