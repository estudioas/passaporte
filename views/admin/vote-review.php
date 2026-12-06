<?php
use App\Core\Security;
use App\Core\VoteReview;

$h = [Security::class, 'h'];
$number = static fn (int $value): string => number_format($value, 0, ',', '.');
$share = static fn (float $value): string => number_format($value, 2, ',', '.') . '%';
$dateTime = static fn (string $value): string => date('d/m/Y H:i:s', strtotime($value));
?>
<section class="admin-panel">
    <div class="panel-heading">
        <div><span>Auditoria · somente consulta</span><h2>Critérios da fila de revisão</h2></div>
        <div class="campaign-links">
            <a href="/admin/auditoria/pontuacao">Como funciona a pontuação de risco</a>
            <a href="/admin/auditoria#eventos">Voltar à auditoria</a>
        </div>
    </div>
    <p>Uma sequência entra na fila quando reúne pelo menos <strong><?= $minVotes ?> votos registrados</strong>
        para o mesmo finalista, com o mesmo IP e a mesma assinatura de navegador, sem intervalo maior
        que <strong><?= $maxGap ?> minutos</strong> entre dois votos consecutivos. O mesmo critério vale para todos os finalistas ativos.</p>
    <p>A fila começa pelos casos de <strong>revisão prioritária</strong>. São sequências de pelo menos
        <?= VoteReview::PRIORITY_MIN_VOTES ?> votos para o mesmo finalista, com o mesmo IP e a mesma assinatura de navegador,
        e até <?= VoteReview::PRIORITY_MAX_GAP_SECONDS ?> segundos entre cada par de votos consecutivos.
        A fila mostra quantos votos compõem a maior sequência rápida e quanto tempo ela durou.</p>
    <p>A coluna de confirmações rápidas mostra quantos votos foram
        confirmados entre 8 e 20 segundos após a abertura da página, quando esse tempo consta no log.</p>
    <h3>Como conferir um caso</h3>
    <ol>
        <li>Abra o caso e confira os comprovantes e os intervalos em segundos. Horários exibidos só até o minuto podem esconder intervalos curtos.</li>
        <li>No <a href="/admin/auditoria#eventos">log de eventos</a>, escolha o período e filtre pelo IP, se tiver acesso a ele. Confira os registros de voto repetido e de rejeição para identificar as tentativas efetivamente bloqueadas.</li>
        <li>Considere se houve divulgação concentrada ou uso de rede compartilhada. Documente os registros conferidos, a evidência encontrada e a conclusão, mesmo que seja inconclusiva.</li>
    </ol>
    <p>Mais de 20 eventos no mesmo IP em 10 minutos podem incluir acessos e outras requisições. O motivo de um alerta deve ser conferido nos tipos de evento do log.</p>
    <h3>Quando um voto fica fora da apuração?</h3>
    <dl>
        <dt><strong>Sinalizado na fila</strong></dt>
        <dd>O voto pertence a uma sequência que merece análise. Se estiver válido, continua na apuração.</dd>
        <dt><strong>Em revisão · retenção temporária</strong></dt>
        <dd>O voto fica fora da apuração enquanto aguarda decisão. Na entrada, a regra automática encaminha para revisão votos com 60 pontos ou mais.</dd>
        <dt><strong>Invalidado · excluído da apuração</strong></dt>
        <dd>O voto fica fora da apuração por decisão registrada. Abra o caso para ver a justificativa, quando disponível.</dd>
    </dl>
    <h3>Critério recomendado para descarte</h3>
    <p>Vincule a cada voto afetado uma evidência verificável de violação do regulamento, como repetição atribuída à mesma pessoa por evidência independente ou automação comprovada. Registre a regra violada, a evidência e a justificativa. Faça a mesma análise para os três finalistas.</p>
    <p>IP compartilhado, assinatura de navegador, horários próximos ou concentração em um projeto justificam investigação. Se a análise não confirmar uma violação, mantenha o voto na apuração. A simulação é apenas uma estimativa do impacto.</p>
</section>

<section class="admin-panel" id="simulacao">
    <div class="panel-heading"><div><span>Cenário hipotético</span><h2>Simulação do ranking</h2></div></div>
    <p>Marque as sequências abaixo para simular a retirada dos votos válidos desses casos.
        Ao abrir a página, todas as sequências estão selecionadas.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Posição simulada</th><th scope="col">Finalista</th><th scope="col">Oficial</th><th scope="col">Retirados na simulação</th><th scope="col">Simulado</th></tr></thead>
        <tbody>
        <?php $position = 0; $previousTotal = null; foreach ($ranking as $index => $row): ?>
            <?php if ($row['simulated'] !== $previousTotal) { $position = $index + 1; $previousTotal = $row['simulated']; } ?>
            <tr>
                <td><?= $position ?>º</td><th scope="row"><?= $h($row['project']) ?></th>
                <td><?= $number($row['official']) ?> (<?= $share($row['officialPct']) ?>)</td>
                <td><?= $number($row['removed']) ?></td>
                <td><strong><?= $number($row['simulated']) ?> (<?= $share($row['simulatedPct']) ?>)</strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td></td><th scope="row">Total</th><td><?= $number($officialTotal) ?></td><td><?= $number($officialTotal - $simulatedTotal) ?></td><td><?= $number($simulatedTotal) ?></td></tr></tfoot>
    </table></div>
</section>

<section class="admin-panel" id="fila">
    <div class="panel-heading"><div><span><?= $number(count($cases)) ?> casos</span><h2>Fila de revisão</h2></div></div>
    <?php if (!$cases): ?>
        <p>Nenhuma sequência atende aos critérios neste momento.</p>
    <?php else: ?>
        <form method="get" action="/admin/auditoria/revisao#simulacao">
            <input type="hidden" name="simular" value="1">
            <div class="table-wrap"><table>
                <thead><tr><th scope="col">Simular retirada</th><th scope="col">Caso</th><th scope="col">Triagem</th><th scope="col">Finalista</th><th scope="col">Primeiro e último voto</th><th scope="col">Votos registrados</th><th scope="col">Intervalos até 60 s</th><th scope="col">Confirmações de 8 a 20 s</th></tr></thead>
                <tbody>
                <?php foreach ($cases as $case): $id = (int) $case['case_id']; ?>
                    <tr>
                        <td><input type="checkbox" name="casos[]" value="<?= $id ?>" aria-label="Simular retirada do caso <?= $id ?>" <?= $selected === null || isset($selected[$id]) ? 'checked' : '' ?>></td>
                        <th scope="row"><a href="/admin/auditoria/revisao/caso?id=<?= $id ?>" aria-label="Ver votos do caso <?= $id ?>">#<?= $id ?></a></th>
                        <td><?php if ($case['run_votes'] !== null): ?>
                            <strong>Revisão prioritária</strong><br><small><?= (int) $case['run_votes'] ?> votos em <?= (int) $case['run_seconds'] ?> s</small>
                        <?php else: ?>Conferência manual<?php endif; ?></td>
                        <td><?= $h($case['project_title']) ?></td>
                        <td><?= $dateTime($case['started_at']) ?><br><?= $dateTime($case['ended_at']) ?></td>
                        <td><?= $number((int) $case['case_votes']) ?><br><small><?= $number((int) $case['case_valid']) ?> válidos · <?= $number((int) $case['case_review']) ?> em revisão · <?= $number((int) $case['case_invalid']) ?> invalidados</small></td>
                        <td><?= $number((int) $case['quick_gaps']) ?></td>
                        <td><?= $number((int) $case['quick_confirmations']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p><button type="submit" class="button primary">Simular casos selecionados</button> <a href="/admin/auditoria/revisao#simulacao">Selecionar todos</a></p>
        </form>
    <?php endif; ?>
</section>
