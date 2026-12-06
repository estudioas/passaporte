<?php
use App\Core\DeviceProfile;
use App\Core\Security;
use App\Core\VoteReview;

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
        <?php if ($case['run_votes'] !== null): ?>
            <p><strong>Revisão prioritária.</strong> A maior sequência rápida teve <?= (int) $case['run_votes'] ?> votos em
                <?= (int) $case['run_seconds'] ?> segundos, com até <?= VoteReview::PRIORITY_MAX_GAP_SECONDS ?> segundos entre votos consecutivos.</p>
        <?php endif; ?>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Data e hora</th><th scope="col">Desde o voto anterior</th><th scope="col">Comprovante</th><th scope="col">Perfil técnico informado</th><th scope="col">Situação na apuração</th><th scope="col">Risco</th><th scope="col">Sinais de risco</th><th scope="col">Motivo registrado</th></tr></thead>
            <tbody>
            <?php $previousTime = null; foreach ($votes as $vote): ?>
                <?php
                    $currentTime = strtotime($vote['confirmed_at']);
                    $gap = $previousTime === null ? null : $currentTime - $previousTime;
                    $previousTime = $currentTime;
                    $score = (int) $vote['risk_score'];
                    $signals = json_decode((string) $vote['risk_signals_json'], true);
                    $summary = $riskSummary($score, 'vote.confirmed', ['signals' => $signals]);
                    $notes = trim((string) $vote['review_notes']);
                    $reason = match ($vote['status']) {
                        'valid' => 'Conta na apuração.',
                        'invalid' => 'Fora da apuração por invalidação.',
                        'review' => 'Temporariamente fora da apuração.',
                        default => 'Situação não reconhecida.',
                    };
                ?>
                <tr>
                    <td><?= date('d/m/Y H:i:s', $currentTime) ?></td>
                    <td><?= $gap === null ? '—' : $gap . ' s' ?></td>
                    <td><code><?= $h($vote['receipt_code']) ?></code></td>
                    <td><?= $h(DeviceProfile::describeEvent((string) $vote['metadata_json'])) ?></td>
                    <td><?= $h($statuses[$vote['status']] ?? $vote['status']) ?></td>
                    <td><span class="risk risk-<?= $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low') ?>"><?= $score ?></span></td>
                    <td><?= $h($summary !== '' ? $summary : 'Sem sinais registrados') ?></td>
                    <td>
                        <?= $h($reason) ?>
                        <?php if ($notes !== ''): ?>
                            <br><strong>Nota da revisão:</strong> <?= nl2br($h($notes)) ?>
                        <?php elseif ($vote['reviewed_at'] || $vote['status'] === 'invalid'): ?>
                            <br>Sem justificativa de revisão registrada.
                        <?php elseif ($vote['status'] === 'review'): ?>
                            <br><?= $vote['initial_status'] === 'review' && $score >= 60
                                ? 'Revisão automática ao registrar o voto: 60 pontos ou mais.'
                                : 'Motivo da revisão não registrado.' ?>
                        <?php endif; ?>
                        <?php if ($vote['reviewed_at']): ?>
                            <br><small>Revisado em <?= date('d/m/Y H:i:s', strtotime($vote['reviewed_at'])) ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
