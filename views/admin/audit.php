<?php use App\Core\Auth; use App\Core\Csrf; use App\Core\Security; $h=[Security::class,'h'];
$riskSummary = static function (int $score, string $eventType, array $metadata): string {
    $labels = [
        'csrf' => 'Sessão expirada ou inválida',
        'honeypot' => 'Campo de proteção contra automação preenchido',
        'terms_not_accepted' => 'Condições da votação não aceitas',
        'turnstile' => 'Falha na verificação automática',
        'turnstile_failed' => 'Falha na verificação automática',
        'captcha' => 'Falha na verificação por CAPTCHA',
        'captcha_failed' => 'Falha na verificação por CAPTCHA',
        'country' => 'Origem não identificada como Brasil',
        'period' => 'Votação fechada no momento da tentativa',
        'ip_limit' => 'Limite de votos da rede atingido',
        'suspicious_user_agent' => 'Navegador identificado como suspeito',
        'missing_accept_language' => 'Idioma do navegador não informado',
        'high_request_velocity' => '+25 pontos: mais de 20 eventos registrados para o mesmo IP em 10 minutos',
        'shared_network_many_votes' => '+30 pontos: já havia pelo menos 3 votos registrados pelo mesmo IP',
        'shared_network_repeat' => 'A mesma rede já registrou voto',
        'missing_page_view' => 'Acesso prévio à página de votação não identificado',
        'too_fast' => 'Confirmação em menos de 8 segundos',
        'upload_validation' => 'Arquivos não passaram na validação',
    ];
    $eventLabels = [
        'vote.duplicate' => 'Tentativa repetida bloqueada',
        'admin.login_failed' => 'Falha na autenticação do painel',
        'admin.login_blocked' => 'Acesso bloqueado por excesso de tentativas',
    ];
    $reasons = isset($eventLabels[$eventType]) ? [$eventLabels[$eventType]] : [];
    if (is_string($metadata['reason'] ?? null) && isset($labels[$metadata['reason']])) {
        $reasons[] = $labels[$metadata['reason']];
    }
    foreach ((array) ($metadata['signals'] ?? []) as $signal) {
        if (is_string($signal) && isset($labels[$signal])) {
            $reasons[] = $labels[$signal];
        }
    }
    if ($score === 35 && in_array($eventType, ['http.request', 'page.view'], true)) {
        $reasons[] = $labels['suspicious_user_agent'];
    }
    return $reasons ? implode(' · ', array_unique($reasons)) : ($score > 0 ? 'Motivo não registrado' : '');
};
?>
<?php if ($chain !== null): ?>
<section class="chain-status <?= $chain['valid']?'valid':'invalid' ?>"><strong><?= $chain['valid']?'Cadeia de auditoria íntegra':'Inconsistência detectada no evento #'.(int)($chain['event_id']??0) ?></strong></section>
<?php else: ?><section class="admin-panel"><p>Logs encadeados preservados. A verificação completa é executada sob demanda para manter a navegação rápida.</p><div class="campaign-links"><a href="/admin/auditoria?verify=1">Verificar integridade de toda a cadeia</a><a href="/admin/analytics#mapa-votos">Abrir mapa e liderança por região</a></div></section><?php endif; ?>
<section class="admin-panel" id="votos"><div class="panel-heading"><div><span>Votos confirmados</span><h2>Análise antifraude</h2></div><?php if (Auth::can('export_audit', $user)): ?><a class="button secondary small" href="/admin/auditoria/exportar">Exportar todos os logs CSV</a><?php endif; ?></div><p>Os sinais ajudam a orientar a revisão. Uma rede compartilhada, por si só, não comprova fraude. A revisão automática começa em 60 pontos.</p><form class="filter-bar" method="get"><label>Status<select name="status"><option value="">Todos</option><?php foreach(['valid'=>'Válido','review'=>'Em revisão','invalid'=>'Inválido'] as $v=>$label): ?><option value="<?= $v ?>" <?= $filters['status']===$v?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label><label>Risco mínimo<input type="number" min="0" max="100" name="risk" value="<?= (int)$filters['risk'] ?>"></label><button class="button secondary small">Filtrar</button></form><div class="table-wrap"><table><thead><tr><th>Comprovante</th><th>Projeto</th><th>Sinais</th><th>Aceite</th><th>IP completo e dispositivo</th><th>Data</th><th>Revisão</th></tr></thead><tbody><?php foreach($votes as $vote): ?><tr><td><code><?= $h($vote['receipt_code']) ?></code><br><span class="status-pill <?= $h($vote['status']) ?>"><?= $h(['valid' => 'Válido', 'review' => 'Em revisão', 'invalid' => 'Invalidado'][$vote['status']] ?? $vote['status']) ?></span></td><td><?= $h($vote['project_title']) ?><br><small><?= $h($vote['participant_name']) ?></small></td><td><span class="risk risk-<?= (int)$vote['risk_score']>=60?'high':((int)$vote['risk_score']>=30?'medium':'low') ?>"><?= (int)$vote['risk_score'] ?></span> <small><?= $h($riskSummary((int) $vote['risk_score'], 'vote.confirmed', ['signals' => json_decode((string) $vote['risk_signals_json'], true)])) ?></small></td><td><?= $vote['terms_accepted'] ? 'Confirmado' : 'Registro anterior' ?><br><small><?= $vote['terms_version'] !== '' ? 'versão '.$h($vote['terms_version']) : 'sem versão' ?></small></td><td><code><?= $h($vote['ip_address']) ?></code><br><small><?= $h($vote['city']) ?> <?= $h($vote['region']) ?><br>dispositivo <?= $h(substr((string)$vote['device_hash'],0,10)) ?>…<br>rede <?= $h(substr((string)$vote['ip_hash'],0,10)) ?>… · <?= $h($vote['country_code']) ?></small></td><td><?= $h(date('d/m/Y H:i',strtotime((string)$vote['confirmed_at']))) ?></td><td><?php if (Auth::can('review_votes', $user)): ?><form action="/admin/auditoria/voto" method="post" class="review-form"><input type="hidden" name="_csrf" value="<?= $h(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$vote['id'] ?>"><select name="status"><option value="valid">Validar</option><option value="review" <?= $vote['status']==='review'?'selected':'' ?>>Manter em revisão</option><option value="invalid" <?= $vote['status']==='invalid'?'selected':'' ?>>Invalidar</option></select><input name="notes" placeholder="Nota da revisão"><button>Salvar</button></form><?php else: ?>Somente leitura<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php $pager = $votePager; $anchor = 'votos'; $paginationLabel = 'Páginas de votos'; require __DIR__ . '/pagination.php'; ?>
<section class="admin-panel" id="eventos"><div class="panel-heading"><div><span>Rastreabilidade</span><h2><?= $highRiskRecent ? 'Alertas de alto risco' : 'Log completo de eventos' ?></h2></div><small>50 eventos por página</small></div>
<p><a class="button secondary small" href="/admin/auditoria/revisao">Revisão de sequências e simulação</a></p>
<?php if ($highRiskRecent): ?>
    <p>Eventos com risco de 60 pontos ou mais nas últimas 24 horas. <a href="/admin/auditoria?event_risk=high#eventos">Escolher outro período</a></p>
<?php endif; ?>
<form class="filter-bar" method="get" action="/admin/auditoria#eventos">
    <?php if ($highRiskRecent): ?>
        <input type="hidden" name="alertas" value="24h">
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
    <h3>Tentativas bloqueadas por finalista</h3>
    <p>Rejeições e tentativas de voto repetido no filtro atual do log. Esses eventos ficam fora da apuração.</p>
    <table>
        <thead><tr><th scope="col">Finalista</th><th scope="col">Tentativas bloqueadas</th></tr></thead>
        <tbody>
        <?php foreach ($finalists as $finalist): ?>
            <?php $blocked = $blockedByFinalist[$finalist['id']] ?? 0; ?>
            <?php if (!(int) $finalist['active'] && $blocked === 0) continue; ?>
            <tr><th scope="row"><?= $h($finalist['project_title']) ?></th><td><?= number_format($blocked, 0, ',', '.') ?></td></tr>
        <?php endforeach; ?>
            <tr><th scope="row">Sem finalista identificado</th><td><?= number_format($blockedUnassigned, 0, ',', '.') ?></td></tr>
        </tbody>
    </table>
</div>
<p>IPs completos disponíveis para eventos novos. No histórico anterior havia somente hashes. Cidade e região dependem dos dados de geolocalização disponíveis.</p><div class="table-wrap"><table><thead><tr><th>ID</th><th>Evento</th><th>Ator</th><th>IP completo</th><th>Cidade / região / país</th><th>Risco</th><th>Rota</th><th>Finalista informado</th><th>Metadados</th><th>Hash</th><th>Data</th></tr></thead><tbody><?php foreach($events as $index => $event): ?><tr><td><?= (int)$event['id'] ?></td><td><code><?= $h($event['event_type']) ?></code></td><td><?= $h($event['actor_type']) ?><?= $event['actor_id']?' #'.(int)$event['actor_id']:'' ?></td><td><code><?= $h($event['ip_address']) ?></code></td><td><?= $h($event['city'] ?: 'Não informada') ?><br><?= $h($event['region']) ?> · <?= $h($event['country_code']) ?></td><td><strong><?= (int)$event['risk_score'] ?></strong> <small><?= $h($riskSummary((int) $event['risk_score'], $event['event_type'], json_decode($event['metadata_json'], true) ?: [])) ?></small></td><td><?= $h($event['request_path']) ?></td><td>
    <?php if (isset($attemptedIds[$index])): $attemptedId = $attemptedIds[$index]; ?>
        <?= isset($finalistTitles[$attemptedId]) ? $h($finalistTitles[$attemptedId]) : 'ID informado #' . $attemptedId ?>
    <?php else: ?>—<?php endif; ?>
</td><td><details><summary>ver</summary><code class="json-code"><?= $h($event['metadata_json']) ?></code></details></td><td><code><?= $h(substr((string)$event['entry_hash'],0,12)) ?>…</code></td><td><?= $h(date('d/m H:i:s',strtotime((string)$event['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div></section>

<?php $pager = $eventPager; $anchor = 'eventos'; $paginationLabel = 'Páginas de eventos'; require __DIR__ . '/pagination.php'; ?>
