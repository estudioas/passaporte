<?php
use App\Core\Security;

$h = [Security::class, 'h'];
require __DIR__ . '/risk-summary.php';
$statuses = ['valid' => 'Válido', 'review' => 'Em revisão', 'invalid' => 'Invalidado'];
?>
<section class="admin-panel">
    <div class="panel-heading">
        <div><span>Somente consulta</span>
            <h2><?= $case === null ? 'Caso não encontrado' : 'Caso #' . (int) $case['case_id'] ?></h2>
        </div>
        <a href="/admin/auditoria/revisao#fila">Voltar à fila de revisão</a>
    </div>
    <?php if ($case === null): ?>
        <p>O caso informado não está na fila atual. Consulte a lista de sequências.</p>
    <?php else: ?>
        <p><strong><?= $h($case['project_title']) ?></strong> · <?= count($votes) ?> votos registrados · horário de Brasília</p>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Data e hora</th><th scope="col">Comprovante</th><th scope="col">Situação</th><th scope="col">Risco</th><th scope="col">Sinais de risco</th></tr></thead>
            <tbody>
            <?php foreach ($votes as $vote): ?>
                <?php
                    $score = (int) $vote['risk_score'];
                    $signals = json_decode((string) $vote['risk_signals_json'], true);
                    $summary = $riskSummary($score, 'vote.confirmed', ['signals' => $signals]);
                ?>
                <tr>
                    <td><?= date('d/m/Y H:i:s', strtotime($vote['confirmed_at'])) ?></td>
                    <td><code><?= $h($vote['receipt_code']) ?></code></td>
                    <td><?= $h($statuses[$vote['status']] ?? $vote['status']) ?></td>
                    <td><span class="risk risk-<?= $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low') ?>"><?= $score ?></span></td>
                    <td><?= $h($summary !== '' ? $summary : 'Sem sinais registrados') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
