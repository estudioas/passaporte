<?php use App\Core\Auth; use App\Core\Csrf; use App\Core\DeviceProfile; use App\Core\Security; $h=[Security::class,'h']; require __DIR__ . '/risk-summary.php'; ?>
<div class="campaign-links"><a href="/admin/auditoria/pontuacao">Como funciona a pontuação de risco</a><a href="/admin/auditoria?alertas=campanha#eventos">Histórico de alertas da votação</a><a href="/admin/auditoria/revisao#resumo">Resumo da apuração e conferência manual</a></div>
<?php if ($chain !== null): ?>
<section class="chain-status <?= $chain['valid']?'valid':'invalid' ?>"><strong><?= $chain['valid']?'Cadeia de auditoria íntegra':'Inconsistência detectada no evento #'.(int)($chain['event_id']??0) ?></strong></section>
<?php else: ?><section class="admin-panel"><p>Logs encadeados preservados. A verificação completa é executada sob demanda para manter a navegação rápida.</p><div class="campaign-links"><a href="/admin/auditoria?verify=1">Verificar integridade de toda a cadeia</a><a href="/admin/analytics#mapa-votos">Abrir mapa e liderança por região</a></div></section><?php endif; ?>
<section class="admin-panel" id="votos">
    <div class="panel-heading">
        <div><span>Votos confirmados</span><h2>Análise antifraude</h2></div>
        <?php if (Auth::can('export_audit', $user)): ?>
            <a class="button secondary small" href="/admin/auditoria/exportar">Exportar todos os logs CSV</a>
        <?php endif; ?>
    </div>
    <p>Os sinais ajudam a orientar a revisão. Uma rede compartilhada, por si só, não comprova fraude. A revisão automática começa em 60 pontos. O perfil técnico ajuda a comparar aparelhos, mas pode coincidir entre pessoas diferentes.</p>
    <form class="filter-bar" method="get">
        <label>Status
            <select name="status">
                <option value="">Todos</option>
                <?php foreach (['valid' => 'Válido', 'review' => 'Em revisão', 'invalid' => 'Inválido'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Risco mínimo<input type="number" min="0" max="100" name="risk" value="<?= (int) $filters['risk'] ?>"></label>
        <button class="button secondary small">Filtrar</button>
    </form>
    <div class="table-wrap">
        <table class="audit-votes-table">
            <colgroup>
                <col class="audit-col-receipt"><col class="audit-col-project"><col class="audit-col-signals"><col class="audit-col-terms">
                <col class="audit-col-network"><col class="audit-col-profile"><col class="audit-col-date"><col class="audit-col-review">
            </colgroup>
            <thead><tr>
                <th scope="col">Comprovante</th><th scope="col">Projeto</th><th scope="col">Sinais</th><th scope="col">Aceite</th>
                <th scope="col">IP e identificadores</th><th scope="col">Perfil técnico informado</th><th scope="col">Data</th><th scope="col">Revisão</th>
            </tr></thead>
            <tbody>
            <?php $canReview = Auth::can('review_votes', $user); foreach ($votes as $vote): ?>
                <?php
                    $score = (int) $vote['risk_score'];
                    $summary = $riskSummary($score, 'vote.confirmed', ['signals' => json_decode((string) $vote['risk_signals_json'], true)]);
                    $confirmedAt = strtotime((string) $vote['confirmed_at']);
                ?>
                <tr>
                    <td>
                        <code><?= $h($vote['receipt_code']) ?></code><br>
                        <span class="status-pill <?= $h($vote['status']) ?>"><?= $h(['valid' => 'Válido', 'review' => 'Em revisão', 'invalid' => 'Invalidado'][$vote['status']] ?? $vote['status']) ?></span>
                    </td>
                    <td><?= $h($vote['project_title']) ?><br><small><?= $h($vote['participant_name']) ?></small></td>
                    <td>
                        <span class="risk risk-<?= $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low') ?>"><?= $score ?></span>
                        <?php if ($summary !== ''): ?>
                            <ul class="audit-vote-signals">
                                <?php foreach (explode(' · ', $summary) as $signal): ?><li><?= $h($signal) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </td>
                    <td><?= $vote['terms_accepted'] ? 'Confirmado' : 'Registro anterior' ?><br>
                        <small><?php if ($vote['terms_version'] !== ''): ?>versão <span class="audit-nowrap"><?= $h($vote['terms_version']) ?></span><?php else: ?>sem versão<?php endif; ?></small>
                    </td>
                    <td>
                        <code><?= $h($vote['ip_address']) ?></code><br>
                        <small><?= $h($vote['city']) ?> <?= $h($vote['region']) ?><br>
                            Cookie <?= $h(substr((string) $vote['device_hash'], 0, 10)) ?>…<br>
                            Rede <?= $h(substr((string) $vote['ip_hash'], 0, 10)) ?>… · <?= $h($vote['country_code']) ?>
                        </small>
                    </td>
                    <td><small><?= $h($vote['device_description']) ?></small></td>
                    <td><time datetime="<?= date(DATE_ATOM, $confirmedAt) ?>"><span class="audit-nowrap"><?= date('d/m/Y', $confirmedAt) ?></span><br><small><?= date('H:i', $confirmedAt) ?></small></time></td>
                    <td>
                        <?php if ($canReview): ?>
                            <form action="/admin/auditoria/voto" method="post" class="review-form">
                                <input type="hidden" name="_csrf" value="<?= $h(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $vote['id'] ?>">
                                <select name="status" aria-label="Situação do voto">
                                    <option value="valid">Validar</option>
                                    <option value="review" <?= $vote['status'] === 'review' ? 'selected' : '' ?>>Manter em revisão</option>
                                    <option value="invalid" <?= $vote['status'] === 'invalid' ? 'selected' : '' ?>>Invalidar</option>
                                </select>
                                <input name="notes" placeholder="Nota da revisão" aria-label="Nota da revisão">
                                <button>Salvar</button>
                            </form>
                        <?php else: ?>Somente leitura<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php $pager = $votePager; $anchor = 'votos'; $paginationLabel = 'Páginas de votos'; require __DIR__ . '/pagination.php'; ?>
<section class="admin-panel" id="eventos"><div class="panel-heading"><div><span>Rastreabilidade</span><h2><?= match ($alertMode) { '24h' => 'Alertas de alto risco · últimas 24 horas', 'campanha' => 'Alertas de alto risco · período de votação', default => 'Log completo de eventos' } ?></h2></div><small>50 eventos por página</small></div>
<p><a class="button secondary small" href="/admin/auditoria/revisao">Revisão de sequências e simulação</a></p>
<?php if ($alertMode !== null): ?>
    <p><?= number_format($eventPager['total'], 0, ',', '.') ?> eventos com 60 pontos ou mais <?= $alertMode === '24h' ? 'nas últimas 24 horas' : 'em todo o período oficial de votação' ?>. <a href="/admin/auditoria?event_risk=high#eventos">Escolher outro período</a></p>
<?php endif; ?>
<form class="filter-bar" method="get" action="/admin/auditoria#eventos">
    <?php if ($alertMode !== null): ?>
        <input type="hidden" name="alertas" value="<?= $h($alertMode) ?>">
    <?php else: ?>
        <label>De<input type="date" name="start" value="<?= $h($range['start']) ?>"></label>
        <label>Até<input type="date" name="end" value="<?= $h($range['end']) ?>"></label>
        <label>Risco
            <select name="event_risk">
                <option value="">Todos</option>
                <option value="high" <?= $eventHighRisk ? 'selected' : '' ?>>Alto risco (60 ou mais)</option>
            </select>
        </label>
    <?php endif; ?>
    <label>Evento<input name="event" value="<?= $h($eventType) ?>" placeholder="Ex.: http.request"></label>
    <label>IP completo<input name="ip" value="<?= $h($ip) ?>" placeholder="IPv4 ou IPv6"></label>
    <button class="button secondary small">Filtrar logs</button>
    <a href="/admin/auditoria#eventos">Limpar</a>
</form>
<div class="table-wrap">
    <h3>Tentativas bloqueadas e pausas por finalista</h3>
    <p>Os totais refletem o filtro atual. Uma pausa temporária é registrada uma vez por acionamento e permite uma nova confirmação ao terminar.</p>
    <p><a href="/admin/auditoria?event=vote.cooldown#eventos">Ver pausas temporárias no log</a></p>
    <table>
        <thead><tr><th scope="col">Finalista</th><th scope="col">Tentativas bloqueadas</th><th scope="col">Pausas temporárias</th></tr></thead>
        <tbody>
        <?php foreach ($finalists as $finalist): ?>
            <?php $blocked = $blockedByFinalist[$finalist['id']] ?? 0; ?>
            <?php $cooldowns = $cooldownsByFinalist[$finalist['id']] ?? 0; ?>
            <?php if (!(int) $finalist['active'] && $blocked === 0 && $cooldowns === 0) continue; ?>
            <tr><th scope="row"><?= $h($finalist['project_title']) ?></th><td><?= number_format($blocked, 0, ',', '.') ?></td><td><?= number_format($cooldowns, 0, ',', '.') ?></td></tr>
        <?php endforeach; ?>
            <tr><th scope="row">Sem finalista identificado</th><td><?= number_format($blockedUnassigned, 0, ',', '.') ?></td><td>—</td></tr>
        </tbody>
    </table>
</div>
<p>IPs completos disponíveis para eventos novos. No histórico anterior havia somente hashes. Cidade e região dependem dos dados de geolocalização disponíveis.</p><div class="table-wrap"><table><thead><tr><th>ID</th><th>Evento</th><th>Ator</th><th>IP completo</th><th>Cidade / região / país</th><th>Risco</th><th>Rota</th><th>Finalista informado</th><th>Perfil técnico informado</th><th>Metadados</th><th>Hash</th><th>Data</th></tr></thead><tbody><?php foreach($events as $index => $event): ?><tr><td><?= (int)$event['id'] ?></td><td><code><?= $h($event['event_type']) ?></code></td><td><?= $h($event['actor_type']) ?><?= $event['actor_id']?' #'.(int)$event['actor_id']:'' ?></td><td><code><?= $h($event['ip_address']) ?></code></td><td><?= $h($event['city'] ?: 'Não informada') ?><br><?= $h($event['region']) ?> · <?= $h($event['country_code']) ?></td><td><strong><?= (int)$event['risk_score'] ?></strong> <small><?= $h($riskSummary((int) $event['risk_score'], $event['event_type'], json_decode($event['metadata_json'], true) ?: [])) ?></small></td><td><?= $h($event['request_path']) ?></td><td>
    <?php if (isset($attemptedIds[$index])): $attemptedId = $attemptedIds[$index]; ?>
        <?= isset($finalistTitles[$attemptedId]) ? $h($finalistTitles[$attemptedId]) : 'ID informado #' . $attemptedId ?>
    <?php else: ?>—<?php endif; ?>
</td><td><small><?= $h(DeviceProfile::describeEvent((string) $event['metadata_json'])) ?></small></td><td><details><summary>ver</summary><code class="json-code"><?= $h($event['metadata_json']) ?></code></details></td><td><code><?= $h(substr((string)$event['entry_hash'],0,12)) ?>…</code></td><td><?= $h(date('d/m H:i:s',strtotime((string)$event['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div></section>

<?php $pager = $eventPager; $anchor = 'eventos'; $paginationLabel = 'Páginas de eventos'; require __DIR__ . '/pagination.php'; ?>
