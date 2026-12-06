<?php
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
        'high_request_velocity' => '+25 pontos: mais de 20 eventos do mesmo IP em 10 minutos, incluindo acessos e outras ações',
        'shared_network_many_votes' => '+30 pontos: já havia pelo menos 3 votos registrados pelo mesmo IP',
        'shared_network_repeat' => 'A mesma rede já registrou voto',
        'missing_page_view' => 'Acesso prévio à página de votação não identificado',
        'too_fast' => 'Confirmação em menos de 8 segundos',
        'upload_validation' => 'Arquivos não passaram na validação',
    ];
    $eventLabels = [
        'vote.cooldown' => 'Pausa temporária por confirmações em sequência no mesmo IP e assinatura de navegador',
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
