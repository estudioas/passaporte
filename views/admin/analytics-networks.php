<?php
$totals = $networks['totals'];
$networkQuery = [
    'start' => $range['start'],
    'end' => $range['end'],
    'network_finalist' => $networks['finalistId'],
    'network_status' => $networks['status'],
    'network_group' => $networks['group'],
];
$configurationQuery = [
    'configuration_finalist' => $configurations['filters']['finalist'],
    'configuration_status' => $configurations['filters']['status'],
    'configuration_group' => $configurations['filters']['group'],
];
$networkPage = static fn (int $page): string => '/admin/analytics?'
    . http_build_query($networkQuery + $configurationQuery + ['network_page' => $page]) . '#votos-por-rede';
?>
<section class="admin-panel" id="votos-por-rede">
    <div class="panel-heading"><h2>Votos por rede</h2><a href="#simulacao-por-ip">Ver simulação de um voto por IP ↓</a></div>
    <p class="analytics-note">Os votos são agrupados pelo IP registrado. Um IP compartilhado pode corresponder a vários aparelhos ou pessoas.</p>
    <form class="filter-bar" method="get" action="/admin/analytics#votos-por-rede">
        <?php foreach ($configurationQuery as $key => $value): ?><input type="hidden" name="<?= $h($key) ?>" value="<?= $h((string) $value) ?>"><?php endforeach; ?>
        <label>De<input type="date" name="start" value="<?= $h($range['start']) ?>" required></label>
        <label>Até<input type="date" name="end" value="<?= $h($range['end']) ?>" required></label>
        <label>Finalista
            <select name="network_finalist">
                <option value="0">Todos os finalistas</option>
                <?php foreach ($networks['finalists'] as $finalist): ?>
                    <option value="<?= (int) $finalist['id'] ?>" <?= (int) $finalist['id'] === $networks['finalistId'] ? 'selected' : '' ?>><?= $h($finalist['project_title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Situação dos votos
            <select name="network_status">
                <?php foreach (['valid' => 'Válidos', 'all' => 'Todas', 'review' => 'Em revisão', 'invalid' => 'Invalidados'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $value === $networks['status'] ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Mostrar na lista
            <select name="network_group">
                <?php foreach (['all' => 'Todos os IPs', 'shared' => 'IPs com 2 ou mais votos', 'single' => 'IPs com apenas 1 voto'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $value === $networks['group'] ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button secondary small">Aplicar filtros</button>
    </form>
    <div class="metric-grid">
        <article><span>Votos no recorte</span><strong><?= $n($totals['votes']) ?></strong><small>período, finalista e situação selecionados</small></article>
        <article><span>IPs únicos</span><strong><?= $n($totals['unique_ips']) ?></strong><small>IPs distintos com pelo menos um voto</small></article>
        <article><span>IPs com 2 ou mais votos</span><strong><?= $n($totals['shared_ips']) ?></strong></article>
        <article><span>Votos nesses IPs</span><strong><?= $n($totals['shared_votes']) ?></strong><small>inclui o primeiro voto de cada IP</small></article>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Endereço IP</th><th scope="col">Votos</th><th scope="col">Primeiro voto no recorte</th><th scope="col">Último voto no recorte</th></tr></thead>
        <tbody>
        <?php foreach ($networks['rows'] as $row): ?>
            <tr>
                <th scope="row"><code><?= $h($row['label']) ?></code></th>
                <td><?= $n($row['vote_count']) ?></td>
                <td><?= date('d/m/Y H:i:s', strtotime($row['first_vote'])) ?></td>
                <td><?= date('d/m/Y H:i:s', strtotime($row['last_vote'])) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$networks['rows']): ?><tr><td colspan="4">Nenhum IP corresponde aos filtros.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <nav class="log-pagination" aria-label="Páginas de IPs">
        <span><?= $n($networks['matching']) ?> IPs na lista · página <?= $networks['currentPage'] ?> de <?= $networks['pages'] ?></span>
        <div>
            <?php if ($networks['currentPage'] > 1): ?><a href="<?= $h($networkPage($networks['currentPage'] - 1)) ?>">← Anterior</a><?php endif; ?>
            <?php if ($networks['currentPage'] < $networks['pages']): ?><a href="<?= $h($networkPage($networks['currentPage'] + 1)) ?>">Próxima →</a><?php endif; ?>
        </div>
    </nav>
</section>

<section class="admin-panel" id="simulacao-por-ip">
    <?php $simulation = $networks['simulation']; ?>
    <div class="panel-heading"><div><span>Cenário hipotético · campanha inteira</span><h2>Simulação de um voto por IP</h2></div></div>
    <p>Em cada IP, a simulação considera apenas o primeiro voto válido da campanha, mesmo quando os votos daquele IP foram para finalistas diferentes. Em caso de mesmo horário, vale a ordem de registro. A apuração oficial segue como referência.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Finalista</th><th scope="col">Votos oficiais</th><th scope="col">Votos na simulação</th><th scope="col">Votos a menos na simulação</th></tr></thead>
        <tbody>
        <?php foreach ($simulation['rows'] as $row): ?>
            <tr>
                <th scope="row"><?= $h($row['project_title']) ?></th>
                <td><?= $n($row['official']) ?> (<?= number_format($row['official_pct'], 2, ',', '.') ?>%)</td>
                <td><strong><?= $n($row['simulated']) ?></strong> (<?= number_format($row['simulated_pct'], 2, ',', '.') ?>%)</td>
                <td><?= $n($row['official'] - $row['simulated']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row">Total</th><td><?= $n($simulation['official']) ?></td><td><?= $n($simulation['simulated']) ?></td><td><?= $n($simulation['official'] - $simulation['simulated']) ?></td></tr></tfoot>
    </table></div>
</section>
