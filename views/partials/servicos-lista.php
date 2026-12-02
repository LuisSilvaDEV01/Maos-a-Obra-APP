<?php
/**
 * Lista de serviços (histórico). Compartilhada; textos vêm de quem inclui.
 *
 * @var array  $servicos
 * @var string $rotuloOutro  "Profissional" (contratante vê quem fez) ou "Cliente" (prestador vê quem contratou)
 * @var string $vazioTitulo
 * @var string $vazioTexto
 * @var string|null $vazioLink  [href, rótulo]
 */
$STATUS = [
    'solicitado'   => 'Solicitado',
    'aceito'       => 'Aceito',
    'em_andamento' => 'Em andamento',
    'concluido'    => 'Concluído',
    'cancelado'    => 'Cancelado',
];
$meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$dataCurta = static function (string $sql) use ($meses): string {
    $t = strtotime($sql);
    return date('d', $t) . ' ' . $meses[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
};
?>
<?php if (!$servicos): ?>
    <div class="vazio">
        <strong><?= htmlspecialchars($vazioTitulo) ?></strong>
        <p><?= htmlspecialchars($vazioTexto) ?></p>
        <?php if (!empty($vazioLink)): ?>
            <a href="<?= htmlspecialchars($vazioLink[0]) ?>" class="btn btn-primary"><?= htmlspecialchars($vazioLink[1]) ?></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <ul class="servicos">
        <?php foreach ($servicos as $s): ?>
            <li class="servico">
                <div class="servico__topo">
                    <span class="servico__categoria"><?= htmlspecialchars($s['categoria']) ?></span>
                    <span class="status-badge status-badge--<?= htmlspecialchars($s['status']) ?>"><?= $STATUS[$s['status']] ?? htmlspecialchars($s['status']) ?></span>
                </div>
                <p class="servico__descricao"><?= htmlspecialchars($s['descricao']) ?></p>
                <p class="servico__meta">
                    <span><?= htmlspecialchars($rotuloOutro) ?>: <strong><?= htmlspecialchars($s['outro_nome']) ?></strong></span>
                    <span class="tnum"><?= $dataCurta($s['criado_em']) ?></span>
                    <?php if ($s['valor'] !== null): ?>
                        <span class="tnum">R$ <?= number_format($s['valor'], 2, ',', '.') ?></span>
                    <?php endif; ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
