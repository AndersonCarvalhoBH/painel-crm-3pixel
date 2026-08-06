<?php
/**
 * Script pontual (rodar uma vez, pelo navegador, logado como admin):
 * atualiza o template "Boas-vindas - Cliente" existente (email_templates,
 * evento client.welcome) com o novo layout aprovado.
 *
 * Variaveis disponiveis nesse contexto (ver api_public_register.php,
 * sync_asaas.php::ensureClientLogin e classes/EmailTemplateRenderer.php::injectGlobalVars):
 *   {{cliente.nome}}, {{cliente.email}}, {{email}}, {{set_password_link}}, {{login_url}}
 *   {{company_name}}, {{company_email}}, {{site_url}}, {{logo_url}}, {{ano_atual}}
 *
 * NUNCA usar {{password}} — o cliente define a propria senha pelo link de
 * token (mesmo mecanismo de forgot_password_cliente.php/reset_password_cliente.php),
 * nunca recebe senha em texto puro por e-mail.
 *
 * body_html aqui NAO tem <!DOCTYPE>/<html> de proposito: o renderer
 * (EmailTemplateRenderer::buildFullEmail) detecta isso e envolve o
 * conteudo automaticamente com o cabecalho/rodape padrao (logo real,
 * classes .btn/.info-box/.data-table ja definidas no <style> dele) —
 * mesma moldura que todos os outros e-mails do sistema usam.
 */

session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$bodyHtml = <<<'HTML'
<h1 style="margin:0 0 16px 0;">Olá, {{cliente.nome}}! Seu acesso ao Painel está liberado 🎉</h1>
<p>A partir de agora você pode acompanhar tudo o que fazemos pra você em um só lugar: projetos, hospedagem, financeiro e suporte — direto pelo nosso Painel do Cliente, 24 horas por dia.</p>

<div style="text-align:center; margin:28px 0;">
  <a href="{{set_password_link}}" class="btn btn-primary">Definir minha senha e acessar →</a>
</div>

<div class="info-box">
  <h3 style="margin:0 0 14px 0; font-size:16px;">🔑 Como fazer login</h3>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td style="width:30px; vertical-align:top; padding-bottom:12px;">
        <div style="width:22px; height:22px; background-color:#6366f1; color:#fff; border-radius:50%; text-align:center; line-height:22px; font-size:11px; font-weight:700;">1</div>
      </td>
      <td style="padding-bottom:12px; font-size:14px; line-height:1.5;">
        Clique no botão acima pra criar sua senha (o link expira em alguns dias, por segurança).
      </td>
    </tr>
    <tr>
      <td style="width:30px; vertical-align:top; padding-bottom:12px;">
        <div style="width:22px; height:22px; background-color:#6366f1; color:#fff; border-radius:50%; text-align:center; line-height:22px; font-size:11px; font-weight:700;">2</div>
      </td>
      <td style="padding-bottom:12px; font-size:14px; line-height:1.5;">
        Depois disso é só entrar em <a href="{{login_url}}">{{login_url}}</a> com o e-mail <strong>{{email}}</strong> e a senha que você acabou de criar.
      </td>
    </tr>
    <tr>
      <td style="width:30px; vertical-align:top;">
        <div style="width:22px; height:22px; background-color:#6366f1; color:#fff; border-radius:50%; text-align:center; line-height:22px; font-size:11px; font-weight:700;">3</div>
      </td>
      <td style="font-size:14px; line-height:1.5;">
        Se o link expirar ou você esquecer a senha depois, é só clicar em <strong>"Esqueceu a senha?"</strong> na tela de login.
      </td>
    </tr>
  </table>
</div>

<h2 style="margin:28px 0 16px 0; font-size:16px;">🧭 O que você encontra no Painel</h2>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
  <tr>
    <td style="width:38px; vertical-align:top; padding:8px 0;">
      <div style="width:30px; height:30px; background-color:#eef2ff; color:#6366f1; border-radius:8px; text-align:center; line-height:30px; font-size:14px;">🏠</div>
    </td>
    <td style="padding:8px 0; font-size:14px; line-height:1.5;">
      <strong>Dashboard</strong> — visão geral: seus projetos ativos, valor total, projetos recentes e um resumo se está tudo em dia com o financeiro.
    </td>
  </tr>
  <tr>
    <td style="width:38px; vertical-align:top; padding:8px 0;">
      <div style="width:30px; height:30px; background-color:#eef2ff; color:#6366f1; border-radius:8px; text-align:center; line-height:30px; font-size:14px;">📁</div>
    </td>
    <td style="padding:8px 0; font-size:14px; line-height:1.5;">
      <strong>Projetos</strong> — todos os seus sites e sistemas. Clique em qualquer projeto pra ver detalhes, hospedagem, tarefas em andamento, arquivos, contratos e propostas.
    </td>
  </tr>
  <tr>
    <td style="width:38px; vertical-align:top; padding:8px 0;">
      <div style="width:30px; height:30px; background-color:#eef2ff; color:#6366f1; border-radius:8px; text-align:center; line-height:30px; font-size:14px;">💳</div>
    </td>
    <td style="padding:8px 0; font-size:14px; line-height:1.5;">
      <strong>Financeiro</strong> — suas faturas pagas, pendentes e vencidas, com todo o histórico. Dá pra pagar direto por ali via Pix, cartão ou boleto.
    </td>
  </tr>
  <tr>
    <td style="width:38px; vertical-align:top; padding:8px 0;">
      <div style="width:30px; height:30px; background-color:#eef2ff; color:#6366f1; border-radius:8px; text-align:center; line-height:30px; font-size:14px;">🎧</div>
    </td>
    <td style="padding:8px 0; font-size:14px; line-height:1.5;">
      <strong>Suporte</strong> — abra chamados quando precisar de ajuda e acompanhe o andamento de cada solicitação até a resolução.
    </td>
  </tr>
  <tr>
    <td style="width:38px; vertical-align:top; padding:8px 0;">
      <div style="width:30px; height:30px; background-color:#eef2ff; color:#6366f1; border-radius:8px; text-align:center; line-height:30px; font-size:14px;">🎥</div>
    </td>
    <td style="padding:8px 0; font-size:14px; line-height:1.5;">
      <strong>Reuniões</strong> — agende uma videochamada com a gente quando quiser bater um papo sobre o seu projeto.
    </td>
  </tr>
</table>

<p style="margin-top:24px;">Qualquer dúvida pra acessar, é só responder este e-mail que a gente te ajuda. 💬</p>
HTML;

$bodyText = "Ola {{cliente.nome}}! Seu acesso ao Painel do Cliente 3 Pixel Design esta liberado.\n\n"
    . "Defina sua senha: {{set_password_link}}\n\n"
    . "Como fazer login:\n"
    . "1. Clique no link acima pra criar sua senha (expira em alguns dias, por seguranca).\n"
    . "2. Depois, entre em {{login_url}} com o e-mail {{email}} e a senha que voce criou.\n"
    . "3. Se o link expirar ou voce esquecer a senha depois, use 'Esqueceu a senha?' na tela de login.\n\n"
    . "O que voce encontra no Painel: Dashboard, Projetos, Financeiro, Suporte e Reunioes.\n";

$subject = 'Seu acesso ao Painel do Cliente está liberado! 🎉';

try {
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->prepare("SELECT id, name, template_key FROM email_templates WHERE name LIKE ? OR template_key LIKE ? ORDER BY id LIMIT 1");
    $stmt->execute(['%Boas-vindas%Cliente%', '%welcome%']);
    $tpl = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tpl) {
        echo "NAO ENCONTRADO: nenhum template com nome 'Boas-vindas...Cliente' ou key contendo 'welcome'.\n";
        echo "Rode diag_email_events.php de novo e me avise o nome/id exato.\n";
        exit;
    }

    echo "Template encontrado: #{$tpl['id']} \"{$tpl['name']}\" (key={$tpl['template_key']})\n";

    $upd = $pdo->prepare("UPDATE email_templates SET subject = ?, body_html = ?, body_text = ?, status = 'published', updated_at = NOW() WHERE id = ?");
    $upd->execute([$subject, $bodyHtml, $bodyText, $tpl['id']]);

    echo "OK - template atualizado com o novo layout e marcado como 'published'.\n";
} catch (Throwable $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}
