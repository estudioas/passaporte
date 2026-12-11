<?php
$filters = $configurations['filters'];
$pageQuery = [
    'start' => $range['start'], 'end' => $range['end'],
    'configuration_finalist' => $filters['finalist'],
    'configuration_status' => $filters['status'],
    'configuration_group' => $filters['group'],
];
$networkFilters = [
    'network_finalist' => $networks['finalistId'],
    'network_status' => $networks['status'],
    'network_group' => $networks['group'],
];
$pageLink = static fn (int $page): string => '/admin/analytics?'
    . http_build_query($pageQuery + $networkFilters + ['configuration_page' => $page]) . '#votos-por-configuracao';
$percentage = static fn (int $value, int $total): string => number_format($total ? 100 * $value / $total : 0, 2, ',', '.') . '%';
?>
<section class="admin-panel" id="votos-por-configuracao">
    <div class="panel-heading"><h2>Votos por configurações semelhantes</h2><a href="#simulacao-por-configuracao">Ver simulação ↓</a></div>
    <p class="analytics-note">O agrupamento exige tipo, sistema, navegador e dimensões aproximadas da tela. Compara também a assinatura registrada do navegador e, quando presentes, família e modelo. A versão do navegador não está disponível como campo separado. Mesmo quando todos os dados coincidem, isso não comprova que seja o mesmo aparelho, a mesma pessoa ou que tenha havido fraude.</p>
    <form class="filter-bar" method="get" action="/admin/analytics#votos-por-configuracao">
        <?php foreach ($networkFilters as $key => $value): ?><input type="hidden" name="<?= $h($key) ?>" value="<?= $h((string) $value) ?>"><?php endforeach; ?>
        <label>De<input type="date" name="start" value="<?= $h($range['start']) ?>" required></label>
        <label>Até<input type="date" name="end" value="<?= $h($range['end']) ?>" required></label>
        <label>Finalista<select name="configuration_finalist">
            <option value="0">Todos os finalistas</option>
            <?php foreach ($configurations['finalists'] as $finalist): ?>
                <option value="<?= (int) $finalist['id'] ?>" <?= (int) $finalist['id'] === $filters['finalist'] ? 'selected' : '' ?>><?= $h($finalist['project_title']) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Situação dos votos<select name="configuration_status">
            <?php foreach (['valid' => 'Válidos', 'all' => 'Todas', 'review' => 'Em revisão', 'invalid' => 'Invalidados'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $value === $filters['status'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Mostrar na lista<select name="configuration_group">
            <?php foreach (['shared' => 'Configurações com 2 ou mais votos', 'all' => 'Todas as configurações', 'single' => 'Configurações com apenas 1 voto'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $value === $filters['group'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select></label>
        <button class="button secondary small">Aplicar filtros</button>
    </form>
    <div class="metric-grid">
        <article><span>Votos no recorte</span><strong><?= $n($configurations['total']) ?></strong></article>
        <article><span>Votos com dados para agrupar</span><strong><?= $n($configurations['covered']) ?></strong><small><?= $n($configurations['total'] - $configurations['covered']) ?> sem dados suficientes</small></article>
        <article><span>Configurações distintas</span><strong><?= $n($configurations['unique']) ?></strong></article>
        <article><span>Configurações com 2 ou mais votos</span><strong><?= $n($configurations['repeated']) ?></strong></article>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Características informadas</th><th scope="col">Votos no recorte</th></tr></thead>
        <tbody>
        <?php foreach ($configurations['rows'] as $row): ?>
            <tr><th scope="row"><?= $h($row['label']) ?></th><td><?= $n($row['votes']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$configurations['rows']): ?><tr><td colspan="2">Nenhuma configuração corresponde aos filtros.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <p class="analytics-note">Linhas com os mesmos rótulos podem ter assinaturas de navegador diferentes.</p>
    <nav class="log-pagination" aria-label="Páginas de configurações">
        <span><?= $n($configurations['matching']) ?> configurações na lista · página <?= $configurations['page'] ?> de <?= $configurations['pages'] ?></span>
        <div>
            <?php if ($configurations['page'] > 1): ?><a href="<?= $h($pageLink($configurations['page'] - 1)) ?>">← Anterior</a><?php endif; ?>
            <?php if ($configurations['page'] < $configurations['pages']): ?><a href="<?= $h($pageLink($configurations['page'] + 1)) ?>">Próxima →</a><?php endif; ?>
        </div>
    </nav>
</section>

<section class="admin-panel" id="simulacao-por-configuracao">
    <div class="panel-heading"><div><span>Cenário hipotético · campanha inteira</span><h2>Simulação de um voto por configuração</h2></div></div>
    <p>A simulação considera o primeiro voto válido de cada configuração em toda a campanha, mesmo quando o grupo inclui finalistas diferentes. Se o horário for igual, vale a ordem de registro. Os votos sem dados suficientes seguem contados individualmente.</p>
    <p><strong><?= $n($configurations['simulationCovered']) ?> de <?= $n($configurations['officialTotal']) ?> votos válidos</strong> têm dados para agrupar. A apuração oficial permanece como referência nesta comparação.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Finalista</th><th scope="col">Votos oficiais</th><th scope="col">Votos na simulação</th><th scope="col">Votos a menos na simulação</th></tr></thead>
        <tbody>
        <?php foreach ($configurations['ranking'] as $row): ?>
            <tr>
                <th scope="row"><?= $h($row['title']) ?></th>
                <td><?= $n($row['official']) ?> (<?= $percentage($row['official'], $configurations['officialTotal']) ?>)</td>
                <td><strong><?= $n($row['simulated']) ?></strong> (<?= $percentage($row['simulated'], $configurations['simulatedTotal']) ?>)</td>
                <td><?= $n($row['official'] - $row['simulated']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row">Total</th><td><?= $n($configurations['officialTotal']) ?></td><td><?= $n($configurations['simulatedTotal']) ?></td><td><?= $n($configurations['officialTotal'] - $configurations['simulatedTotal']) ?></td></tr></tfoot>
    </table></div>
</section>
