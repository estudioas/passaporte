<section class="admin-panel">
    <div class="panel-heading">
        <div><span>Auditoria · guia de leitura</span><h2>Qual é o limite para um voto contar?</h2></div>
        <a href="/admin/auditoria#votos">Voltar à análise antifraude</a>
    </div>
    <p>A pontuação vai de 0 a 100 e indica sinais de risco. Ela não representa quantidade de votos, tentativas ou probabilidade de fraude.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Pontuação</th><th scope="col">Classificação</th><th scope="col">Destino inicial de um voto registrado</th></tr></thead>
        <tbody>
            <tr><th scope="row">0 a 29</th><td>Baixo</td><td>Entra como válido na apuração.</td></tr>
            <tr><th scope="row">30 a 59</th><td>Médio</td><td>Entra como válido. Pode merecer conferência se fizer parte de uma sequência suspeita.</td></tr>
            <tr><th scope="row">60 a 100</th><td>Alto</td><td>Entra em revisão automática e fica fora da apuração até ser validado.</td></tr>
        </tbody>
    </table></div>
    <p><strong>59 pontos é o máximo para um voto registrado entrar automaticamente na apuração.</strong> É um limite operacional. A situação atual deve ser conferida na coluna <strong>Situação</strong>, pois pode mudar após revisão.</p>
</section>

<section class="admin-panel">
    <h2>Como a nota é calculada</h2>
    <p>Os sinais de um voto registrado são somados, com teto de 100 pontos.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Sinal</th><th scope="col">Pontos</th></tr></thead>
        <tbody>
            <tr><th scope="row">Identificação do navegador considerada suspeita</th><td>+35</td></tr>
            <tr><th scope="row">Idioma do navegador não informado</th><td>+10</td></tr>
            <tr><th scope="row">Mais de 20 eventos registrados para o mesmo IP em 10 minutos</th><td>+25</td></tr>
            <tr><th scope="row">Já havia 1 ou 2 votos registrados pelo mesmo IP</th><td>+10</td></tr>
            <tr><th scope="row">Já havia 3 ou mais votos registrados pelo mesmo IP</th><td>+30</td></tr>
            <tr><th scope="row">A sessão não tinha registro de abertura da página de votação</th><td>+25</td></tr>
            <tr><th scope="row">Confirmação em menos de 8 segundos após a abertura da página</th><td>+30</td></tr>
        </tbody>
    </table></div>
    <p>As duas faixas de votos pelo mesmo IP são alternativas. Os sinais de página não identificada e confirmação rápida também são alternativos. Eventos por IP incluem atividade registrada no log, além de votos.</p>
    <p><strong>Exemplo de 55 pontos.</strong> Mais de 20 eventos no mesmo IP em 10 minutos (+25) e pelo menos 3 votos anteriores nesse IP (+30). Se o envio passou pelas verificações, 55 entra como válido.</p>
</section>

<section class="admin-panel">
    <h2>Tentativas bloqueadas no log</h2>
    <p>Uma tentativa bloqueada gera um evento de auditoria com motivo e, conforme o caso, uma nota própria. Ela não gera um novo voto. O mesmo número pode ter significados diferentes em tipos de evento diferentes.</p>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Evento de votação</th><th scope="col">Nota do evento</th></tr></thead>
        <tbody>
            <tr><th scope="row">Tentativa repetida por um identificador que já votou</th><td>45</td></tr>
            <tr><th scope="row">Sessão expirada ou inválida</th><td>70</td></tr>
            <tr><th scope="row">Condições da votação não aceitas</th><td>40</td></tr>
            <tr><th scope="row">Falha na verificação automática ou no CAPTCHA</th><td>75</td></tr>
            <tr><th scope="row">Campo de proteção contra automação preenchido</th><td>100</td></tr>
            <tr><th scope="row">Origem não identificada como Brasil</th><td>100</td></tr>
            <tr><th scope="row">Votação fechada no momento da tentativa</th><td>0</td></tr>
            <tr><th scope="row">Limite de votos da rede atingido, se a regra opcional estiver ativa</th><td>90</td></tr>
        </tbody>
    </table></div>
    <p>O contador <strong>Alertas de alto risco</strong> soma eventos de 60 pontos ou mais, inclusive rejeições. A <strong>Fila de revisão</strong> da Visão geral conta votos que estão com status <em>Em revisão</em>.</p>
</section>

<section class="admin-panel">
    <h2>Quando merece verificação manual?</h2>
    <ul>
        <li><strong>Prioridade imediata:</strong> votos com status <em>Em revisão</em>, já fora da apuração enquanto aguardam validação.</li>
        <li><strong>Mesmo abaixo de 60:</strong> confira sequências com vários votos para o mesmo projeto, mesmo IP e mesma assinatura de navegador em pouco tempo. Priorize as sequências maiores e mais concentradas.</li>
        <li><strong>Na decisão:</strong> examine os votos envolvidos, os horários, os sinais, as tentativas bloqueadas e evidências independentes. Rede compartilhada e padrão de ritmo, por si só, não identificam a pessoa nem confirmam uso de aba anônima.</li>
        <li><strong>Para invalidar:</strong> documente a evidência, a regra violada e os votos afetados. Aplique o mesmo critério aos três finalistas.</li>
    </ul>
    <div class="campaign-links">
        <a href="/admin/auditoria/revisao">Abrir fila de sequências e simulação</a>
        <a href="/admin/auditoria?event_risk=high#eventos">Filtrar eventos de alto risco</a>
    </div>
</section>
