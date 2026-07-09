<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// _seed_email_templates.php
// Insere/atualiza todos os templates de email profissionais do sistema
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) { die('DB Error: ' . $e->getMessage()); }

$appUrl      = 'https://painel.3pixeldesign.com.br';
$companyName = '3 Pixel Design';

// Helper to build a CTA button
function btnPrimary(string $url, string $label): string {
    return '<div style="text-align:center;margin:28px 0;">
        <a href="' . $url . '" class="btn btn-primary" style="display:inline-block;padding:14px 36px;background:#6366f1;color:#ffffff;font-weight:700;font-size:15px;border-radius:8px;text-decoration:none;">' . $label . '</a>
    </div>';
}

// Helper for info box
function infoBox(string $content, string $type = ''): string {
    $cls = 'info-box' . ($type ? " info-box-$type" : '');
    return '<div class="' . $cls . '">' . $content . '</div>';
}

// Helper for data table
function dataTable(array $rows): string {
    $trs = '';
    foreach ($rows as $label => $val) {
        $trs .= "<tr><td>{$label}</td><td>{$val}</td></tr>";
    }
    return '<div class="data-table"><table width="100%">' . $trs . '</table></div>';
}

$templates = [

    // ============================================================
    // AUTENTICAÇÃO
    // ============================================================

    [
        'key'      => 'auth_welcome',
        'name'     => 'Boas-vindas ao Cliente',
        'category' => 'auth',
        'subject'  => 'Bem-vindo(a) à {{company_name}}! ✨',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Olá, {{cliente.nome}}! 👋</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Fico feliz em ter você conosco</p>
<hr class="divider">
<p>Sua conta foi criada com sucesso na plataforma da <strong>{{company_name}}</strong>. A partir de agora, você tem acesso completo ao seu painel do cliente.</p>
' . infoBox('<strong>📌 Seus dados de acesso</strong><br><br>
<strong>E-mail:</strong> {{cliente.email}}<br>
<small style="color:#6b7280;">Use sua senha cadastrada para entrar.</small>') . '
<p>No painel você pode acompanhar seus projetos, faturas, tickets de suporte e muito mais.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Acessar Meu Painel') . '
<hr class="divider">
<p style="font-size:13px;color:#6b7280;">Ficou com alguma dúvida? Responda este e-mail ou abra um ticket no painel. Estamos aqui para ajudar!</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nBem-vindo(a) à {{company_name}}!\n\nSua conta foi criada com sucesso.\nAcesse: {$appUrl}/area_cliente.php\n\nQualquer dúvida, fale conosco: {{company_email}}",
        'event' => 'CLIENT_REGISTERED',
    ],

    [
        'key'      => 'auth_password_reset',
        'name'     => 'Redefinição de Senha',
        'category' => 'auth',
        'subject'  => 'Redefinição de senha - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Redefinição de senha 🔐</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Solicitação recebida</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Recebemos uma solicitação para redefinir a senha da sua conta.</p>
' . infoBox('Se você não fez essa solicitação, ignore este e-mail. Sua senha permanece a mesma.', 'orange') . '
<p>Para criar uma nova senha, clique no botão abaixo:</p>
' . btnPrimary('{{reset_link}}', 'Redefinir Minha Senha') . '
<p style="font-size:13px;color:#9ca3af;text-align:center;">O link expira em <strong>2 horas</strong>.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nClique no link para redefinir sua senha:\n{{reset_link}}\n\nO link expira em 2 horas.\n\nSe não foi você, ignore este e-mail.",
        'event' => 'CLIENT_PASSWORD_RESET',
    ],

    // ============================================================
    // FINANCEIRO
    // ============================================================

    [
        'key'      => 'finance_invoice_created',
        'name'     => 'Fatura Gerada',
        'category' => 'financeiro',
        'subject'  => 'Nova fatura disponível - {{fatura.valor}} | {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Nova fatura gerada 🧾</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Uma nova cobrança está disponível</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Uma nova fatura foi gerada para você.</p>
' . dataTable([
    'Descrição'   => '{{fatura.descricao}}',
    'Valor'       => '<strong style="color:#059669;font-size:16px;">{{fatura.valor}}</strong>',
    'Vencimento'  => '{{fatura.vencimento}}',
]) . '
' . btnPrimary('{{fatura.link}}', '💳 Pagar Agora') . '
<p style="font-size:13px;color:#9ca3af;text-align:center;">Aceitamos PIX, boleto e cartão de crédito.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nNova fatura gerada:\nDescrição: {{fatura.descricao}}\nValor: {{fatura.valor}}\nVencimento: {{fatura.vencimento}}\n\nPague em: {{fatura.link}}",
        'event' => 'INVOICE_CREATED',
    ],

    [
        'key'      => 'finance_invoice_due_soon',
        'name'     => 'Fatura Próxima do Vencimento',
        'category' => 'financeiro',
        'subject'  => '⚠️ Fatura vence em breve - {{fatura.valor}} | {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Fatura vencendo em breve ⏰</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Lembrete de pagamento</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Sua fatura vence em <strong>3 dias</strong>. Não deixe para depois!</p>
' . infoBox('<strong>Vencimento:</strong> {{fatura.vencimento}}<br><strong>Valor:</strong> {{fatura.valor}}', 'orange') . '
<p>Realize o pagamento antes do vencimento para evitar interrupções no serviço.</p>
' . btnPrimary('{{fatura.link}}', 'Pagar Agora') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nSua fatura de {{fatura.valor}} vence em {{fatura.vencimento}}.\n\nPague em: {{fatura.link}}",
        'event' => 'INVOICE_DUE_SOON',
    ],

    [
        'key'      => 'finance_invoice_overdue',
        'name'     => 'Fatura Vencida (Inadimplência)',
        'category' => 'financeiro',
        'subject'  => '🔴 Fatura vencida - Pagamento pendente | {{company_name}}',
        'html'     => '
<h2 style="color:#dc2626;margin:0 0 4px;">Fatura em atraso 🔴</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Ação necessária</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>, identificamos que sua fatura está <strong style="color:#dc2626;">em atraso</strong>.</p>
' . infoBox('<strong>Valor:</strong> {{fatura.valor}}<br><strong>Vencimento:</strong> {{fatura.vencimento}}', 'red') . '
<p>Regularize seu pagamento para manter o acesso aos serviços sem interrupções.</p>
' . btnPrimary('{{fatura.link}}', '💳 Regularizar Agora') . '
<p style="font-size:13px;color:#9ca3af;text-align:center;">Dúvidas? Fale conosco respondendo este e-mail.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nSua fatura de {{fatura.valor}} está vencida desde {{fatura.vencimento}}.\n\nRegularize em: {{fatura.link}}",
        'event' => 'INVOICE_OVERDUE',
    ],

    [
        'key'      => 'finance_invoice_paid',
        'name'     => 'Fatura Paga - Confirmação',
        'category' => 'financeiro',
        'subject'  => '✅ Pagamento confirmado - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Pagamento confirmado! ✅</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Obrigado pelo pagamento</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Recebemos seu pagamento com sucesso. Obrigado!</p>
' . infoBox('<strong>✅ Valor pago:</strong> {{fatura.valor}}<br><strong>Data:</strong> {{data_atual}}', 'green') . '
<p>Seus serviços estão ativos e funcionando normalmente. Pode acompanhar tudo pelo painel.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Acessar Meu Painel') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nPagamento de {{fatura.valor}} confirmado em {{data_atual}}.\n\nObrigado!",
        'event' => 'INVOICE_PAID',
    ],

    // ============================================================
    // TICKETS / SUPORTE
    // ============================================================

    [
        'key'      => 'ticket_opened',
        'name'     => 'Ticket Aberto (Notif. Admin)',
        'category' => 'tickets',
        'subject'  => '🎫 Novo Ticket #{{ticket.id}} - {{ticket.assunto}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Novo ticket aberto 🎫</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Um novo chamado entrou na fila</p>
<hr class="divider">
<p>O cliente <strong>{{cliente.nome}}</strong> abriu um novo ticket de suporte.</p>
' . dataTable([
    'Ticket #'  => '<strong>{{ticket.id}}</strong>',
    'Assunto'   => '{{ticket.assunto}}',
    'Cliente'   => '{{cliente.nome}} ({{cliente.email}})',
    'Aberto em' => '{{data_atual}}',
]) . '
' . infoBox('<strong>Mensagem:</strong><br>{{ticket.mensagem}}') . '
' . btnPrimary($appUrl . '/suporte.php?id={{ticket.id}}', 'Abrir Ticket #{{ticket.id}}') . '
',
        'text'  => "Novo ticket #{{ticket.id}}\nCliente: {{cliente.nome}}\nAssunto: {{ticket.assunto}}\n\nVer ticket: {$appUrl}/suporte.php?id={{ticket.id}}",
        'event' => 'TICKET_OPENED',
    ],

    [
        'key'      => 'ticket_opened_client',
        'name'     => 'Ticket Recebido (Confirmação ao Cliente)',
        'category' => 'tickets',
        'subject'  => '✅ Ticket #{{ticket.id}} recebido - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Ticket recebido! ✅</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Sua solicitação está em análise</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Recebemos seu ticket de suporte. Nossa equipe irá analisar e responder em breve.</p>
' . dataTable([
    'Número'  => '<strong>#{{ticket.id}}</strong>',
    'Assunto' => '{{ticket.assunto}}',
    'Status'  => '<span style="background:#dbeafe;color:#1d4ed8;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;">Em análise</span>',
]) . '
' . btnPrimary($appUrl . '/area_cliente.php', 'Acompanhar no Painel') . '
<p style="font-size:13px;color:#6b7280;">Tempo médio de resposta: até 24 horas úteis. Para urgências, responda este e-mail.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nTicket #{{ticket.id}} recebido.\nAssunto: {{ticket.assunto}}\n\nAcompanhe: {$appUrl}/area_cliente.php",
        'event' => 'TICKET_OPENED',
    ],

    [
        'key'      => 'ticket_replied',
        'name'     => 'Resposta ao Ticket',
        'category' => 'tickets',
        'subject'  => '💬 Ticket #{{ticket.id}} atualizado - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Novo update no ticket #{{ticket.id}} 💬</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">{{responsavel.nome}} respondeu</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Há uma nova resposta no seu ticket.</p>
' . dataTable(['Assunto' => '{{ticket.assunto}}', 'Atendente' => '{{responsavel.nome}}']) . '
' . infoBox('<strong>Resposta:</strong><br>{{ticket.resposta}}') . '
' . btnPrimary($appUrl . '/area_cliente.php', 'Ver Ticket Completo') . '
<p style="font-size:13px;color:#6b7280;text-align:center;">Você pode responder acessando o painel ou respondendo este e-mail.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nNova resposta no Ticket #{{ticket.id}}.\nAtendente: {{responsavel.nome}}\n\nVer: {$appUrl}/area_cliente.php",
        'event' => 'TICKET_REPLIED',
    ],

    [
        'key'      => 'ticket_closed',
        'name'     => 'Ticket Encerrado',
        'category' => 'tickets',
        'subject'  => '🔒 Ticket #{{ticket.id}} encerrado - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Ticket encerrado 🔒</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Resolução concluída</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Seu ticket foi marcado como <strong>resolvido</strong>.</p>
' . dataTable(['Ticket #' => '<strong>{{ticket.id}}</strong>', 'Assunto' => '{{ticket.assunto}}']) . '
<p>Se o problema não foi resolvido ou se surgir novamente, basta abrir um novo ticket pelo painel — estamos sempre aqui!</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Abrir Novo Ticket') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nTicket #{{ticket.id}} encerrado.\n\nSe precisar de mais ajuda: {$appUrl}/area_cliente.php",
        'event' => 'TICKET_CLOSED',
    ],

    // ============================================================
    // PROJETOS
    // ============================================================

    [
        'key'      => 'project_created',
        'name'     => 'Projeto Criado',
        'category' => 'projeto',
        'subject'  => '🚀 Seu projeto foi iniciado - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Projeto iniciado! 🚀</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Vamos construir algo incrível juntos</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Ficamos felizes em anunciar que seu projeto foi criado e já está em andamento.</p>
' . dataTable(['Projeto' => '<strong>{{projeto.nome}}</strong>', 'Status' => 'Iniciado', 'Data' => '{{data_atual}}']) . '
<p>Nossa equipe já começou a trabalhar. Você pode acompanhar o progresso em tempo real pelo painel.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Acompanhar Projeto') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nSeu projeto \"{{projeto.nome}}\" foi criado!\n\nAcompanhe: {$appUrl}/area_cliente.php",
        'event' => 'PROJECT_CREATED',
    ],

    [
        'key'      => 'project_status_change',
        'name'     => 'Status do Projeto Alterado',
        'category' => 'projeto',
        'subject'  => '📋 Atualização no projeto {{projeto.nome}} - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Projeto atualizado 📋</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Status do seu projeto foi alterado</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Houve uma atualização no status do seu projeto.</p>
' . dataTable(['Projeto' => '<strong>{{projeto.nome}}</strong>', 'Novo status' => '{{projeto.status}}', 'Atualizado' => '{{data_atual}}']) . '
<p>Entre no painel para ver todos os detalhes e acompanhar as próximas etapas.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Ver Detalhes do Projeto') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nProjeto \"{{projeto.nome}}\" atualizado para: {{projeto.status}}\n\nVer: {$appUrl}/area_cliente.php",
        'event' => 'PROJECT_STATUS_CHANGE',
    ],

    [
        'key'      => 'project_completed',
        'name'     => 'Projeto Concluído',
        'category' => 'projeto',
        'subject'  => '🎉 Projeto entregue! {{projeto.nome}} - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Projeto concluído! 🎉</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Tudo pronto para você</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>!  Com muita dedicação, finalizamos o seu projeto. É um prazer entregar este resultado a você.</p>
' . infoBox('<strong>✅ {{projeto.nome}}</strong> foi concluído com sucesso em <strong>{{data_atual}}</strong>.', 'green') . '
<p>Acesse o painel para conferir tudo e, se precisar de ajustes ou tiver alguma dúvida, estamos à disposição.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Ver Projeto') . '
<hr class="divider">
<p style="font-size:13px;color:#6b7280;">Gostou do nosso trabalho? Indique para amigos e parceiros — isso nos ajuda muito! 💙</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nSeu projeto \"{{projeto.nome}}\" foi concluído! 🎉\n\nAcesse: {$appUrl}/area_cliente.php",
        'event' => 'PROJECT_COMPLETED',
    ],

    // ============================================================
    // HOSPEDAGEM
    // ============================================================

    [
        'key'      => 'hosting_created',
        'name'     => 'Hospedagem Criada',
        'category' => 'hosting',
        'subject'  => '🌐 Sua hospedagem está pronta - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Hospedagem ativada! 🌐</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Seu site já tem um lar</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Sua hospedagem foi configurada e está ativa.</p>
' . dataTable(['Domínio' => '<strong>{{hospedagem.dominio}}</strong>', 'Plano' => '{{hospedagem.plano}}', 'Status' => '<span style="background:#d1fae5;color:#065f46;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;">Ativo</span>']) . '
<p>Acesse o painel para gerenciar arquivos, banco de dados, e-mails e configurações avançadas.</p>
' . btnPrimary($appUrl . '/area_cliente.php', 'Gerenciar Hospedagem') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nHospedagem do domínio {{hospedagem.dominio}} está ativa.\n\nGerenciar: {$appUrl}/area_cliente.php",
        'event' => 'HOSTING_CREATED',
    ],

    [
        'key'      => 'hosting_expiring',
        'name'     => 'Hospedagem Expirando',
        'category' => 'hosting',
        'subject'  => '⚠️ Sua hospedagem expira em breve - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Hospedagem expirando ⚠️</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Renove para manter seu site online</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Sua hospedagem do domínio <strong>{{hospedagem.dominio}}</strong> está próxima do vencimento.</p>
' . infoBox('Para evitar que seu site fique fora do ar, renove com antecedência.', 'orange') . '
' . btnPrimary($appUrl . '/area_cliente.php', 'Renovar Agora') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nSua hospedagem {{hospedagem.dominio}} expira em breve.\n\nRenove: {$appUrl}/area_cliente.php",
        'event' => 'HOSTING_EXPIRING',
    ],

    [
        'key'      => 'hosting_suspended',
        'name'     => 'Hospedagem Suspensa',
        'category' => 'hosting',
        'subject'  => '🔴 Hospedagem suspensa - Ação necessária | {{company_name}}',
        'html'     => '
<h2 style="color:#dc2626;margin:0 0 4px;">Hospedagem suspensa 🔴</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Seu site está temporariamente fora do ar</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>. Lamentamos informar que a hospedagem do domínio <strong>{{hospedagem.dominio}}</strong> foi suspensa por inadimplência.</p>
' . infoBox('Regularize o pagamento para reativar imediatamente o seu serviço.', 'red') . '
' . btnPrimary($appUrl . '/area_cliente.php', 'Regularizar e Reativar') . '
<p style="font-size:13px;color:#6b7280;text-align:center;">Precisa de ajuda? Responda este e-mail.</p>
',
        'text'  => "Olá, {{cliente.nome}}!\n\nHospedagem {{hospedagem.dominio}} suspensa por inadimplência.\n\nRegularize: {$appUrl}/area_cliente.php",
        'event' => 'HOSTING_SUSPENDED',
    ],

    [
        'key'      => 'hosting_reactivated',
        'name'     => 'Hospedagem Reativada',
        'category' => 'hosting',
        'subject'  => '✅ Hospedagem reativada - {{company_name}}',
        'html'     => '
<h2 style="color:#111827;margin:0 0 4px;">Hospedagem reativada! ✅</h2>
<p style="color:#6b7280;margin:0 0 24px;font-size:14px;">Seu site está online novamente</p>
<hr class="divider">
<p>Olá, <strong>{{cliente.nome}}</strong>! Seu pagamento foi confirmado e a hospedagem do domínio <strong>{{hospedagem.dominio}}</strong> foi reativada com sucesso.</p>
' . infoBox('✅ Seu site está online novamente!', 'green') . '
' . btnPrimary($appUrl . '/area_cliente.php', 'Acessar Painel') . '
',
        'text'  => "Olá, {{cliente.nome}}!\n\nHospedagem {{hospedagem.dominio}} reativada com sucesso!\n\n{$appUrl}/area_cliente.php",
        'event' => 'HOSTING_REACTIVATED',
    ],
];

// --------------------------------------------------------
// INSERT / UPDATE via template_key
// --------------------------------------------------------
$upsert = $pdo->prepare("INSERT INTO email_templates 
    (template_key, name, category, subject, body_html, body_text, status, is_current, version, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, 'published', 1, 1, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        name=VALUES(name), category=VALUES(category), subject=VALUES(subject),
        body_html=VALUES(body_html), body_text=VALUES(body_text),
        status='published', is_current=1, updated_at=NOW()");

echo '<pre style="font-family:monospace;font-size:13px;background:#1e1e2e;color:#cdd6f4;padding:24px;border-radius:12px;">';
echo "🚀 Iniciando seeding de templates profissionais...\n\n";

$count = 0;
foreach ($templates as $tpl) {
    try {
        $upsert->execute([
            $tpl['key'],
            $tpl['name'],
            $tpl['category'],
            $tpl['subject'],
            $tpl['html'],
            $tpl['text']
        ]);
        echo "✅ Template inserido/atualizado: <strong>{$tpl['name']}</strong> ({$tpl['key']})\n";
        $count++;
    } catch (Exception $e) {
        echo "❌ Erro em {$tpl['key']}: " . $e->getMessage() . "\n";
    }
}

echo "\n✅ <strong style='color:#a6e3a1'>{$count} templates criados/atualizados!</strong>\n\n";

// Deletar o arquivo por segurança
echo "⚠️  Por segurança, REMOVA este arquivo do servidor após executar.\n";
echo '</pre>';
echo '<hr><p><a href="emails_templates.php">→ Ver Templates</a> | <a href="emails_automations.php">→ Ver Automações</a></p>';
?>
