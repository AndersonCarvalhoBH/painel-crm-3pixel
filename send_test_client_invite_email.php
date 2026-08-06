<?php
/**
 * Script pontual (rodar uma unica vez, pelo navegador, logado como admin):
 * envia o RASCUNHO do e-mail de convite ao Painel do Cliente para
 * andersondesigner@gmail.com, pra validacao antes de enviar aos clientes de
 * verdade. Usa o SMTP ja configurado no sistema (classes/MailSender.php).
 *
 * Depois de validado, pode ser apagado - o envio de verdade pra todos os
 * clientes deve ser feito por um fluxo separado (em lote, com log de quem
 * ja recebeu), nao por este script.
 */

session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/MailSender.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado. Faca login no painel como admin e abra esta pagina pelo navegador.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$destino = 'andersondesigner@gmail.com';

$html = <<<'HTML'
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seu Painel do Cliente — 3 Pixel Design</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Arial, sans-serif; color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:32px 12px;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(0,0,0,0.06);">

  <tr>
    <td style="background:linear-gradient(135deg,#4f46e5,#7c3aed); padding:40px 32px; text-align:center;">
      <div style="color:#ffffff; font-size:22px; font-weight:800; letter-spacing:0.5px;">3 PIXEL DESIGN</div>
      <div style="color:#e0e7ff; font-size:14px; margin-top:4px;">Painel do Cliente</div>
    </td>
  </tr>

  <tr>
    <td style="padding:36px 32px 8px 32px;">
      <h1 style="margin:0 0 16px 0; font-size:22px; color:#0f172a;">Seu acesso ao Painel está liberado! 🎉</h1>
      <p style="margin:0 0 12px 0; font-size:15px; line-height:1.6; color:#334155;">
        Olá! A partir de agora você pode acompanhar tudo o que fazemos pra você em um só lugar: projetos, hospedagem, financeiro e suporte — direto pelo nosso Painel do Cliente, 24 horas por dia.
      </p>
    </td>
  </tr>

  <tr>
    <td style="padding:16px 32px 32px 32px; text-align:center;">
      <a href="https://painel.3pixeldesign.com.br/login_cliente" style="display:inline-block; background-color:#4f46e5; color:#ffffff; text-decoration:none; font-weight:700; font-size:15px; padding:14px 36px; border-radius:10px;">
        Acessar o Painel →
      </a>
      <div style="margin-top:10px; font-size:12px; color:#94a3b8;">painel.3pixeldesign.com.br</div>
    </td>
  </tr>

  <tr>
    <td style="padding:0 32px 8px 32px;">
      <div style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h2 style="margin:0 0 16px 0; font-size:16px; color:#0f172a;">🔑 Como fazer login</h2>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
          <tr>
            <td style="width:32px; vertical-align:top; padding-bottom:14px;">
              <div style="width:24px; height:24px; background-color:#4f46e5; color:#fff; border-radius:50%; text-align:center; line-height:24px; font-size:12px; font-weight:700;">1</div>
            </td>
            <td style="padding-bottom:14px; font-size:14px; line-height:1.5; color:#334155;">
              <strong>E-mail:</strong> use o mesmo e-mail que você já usa com a gente (o mesmo do cadastro/Asaas).
            </td>
          </tr>
          <tr>
            <td style="width:32px; vertical-align:top; padding-bottom:14px;">
              <div style="width:24px; height:24px; background-color:#4f46e5; color:#fff; border-radius:50%; text-align:center; line-height:24px; font-size:12px; font-weight:700;">2</div>
            </td>
            <td style="padding-bottom:14px; font-size:14px; line-height:1.5; color:#334155;">
              <strong>Senha:</strong> no primeiro acesso, sua senha é o seu <strong>CPF ou CNPJ, somente números</strong> (sem pontos, traço ou barra). Exemplo: se o seu CPF é 123.456.789-00, a senha é <code style="background:#e2e8f0; padding:2px 6px; border-radius:4px;">12345678900</code>.
            </td>
          </tr>
          <tr>
            <td style="width:32px; vertical-align:top;">
              <div style="width:24px; height:24px; background-color:#4f46e5; color:#fff; border-radius:50%; text-align:center; line-height:24px; font-size:12px; font-weight:700;">3</div>
            </td>
            <td style="font-size:14px; line-height:1.5; color:#334155;">
              Quer trocar sua senha (recomendado) ou esqueceu o acesso? Na tela de login, clique em <strong>"Esqueceu a senha?"</strong> e informe seu e-mail — você define uma nova senha na hora.
            </td>
          </tr>
        </table>
      </div>
    </td>
  </tr>

  <tr>
    <td style="padding:28px 32px 8px 32px;">
      <h2 style="margin:0 0 16px 0; font-size:16px; color:#0f172a;">🧭 O que você encontra no Painel</h2>
    </td>
  </tr>

  <tr>
    <td style="padding:0 32px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:12px;">
        <tr>
          <td style="width:40px; vertical-align:top; padding:10px 0;">
            <div style="width:32px; height:32px; background-color:#eef2ff; color:#4f46e5; border-radius:8px; text-align:center; line-height:32px; font-size:15px;">🏠</div>
          </td>
          <td style="padding:10px 0; font-size:14px; color:#334155; line-height:1.5;">
            <strong style="color:#0f172a;">Dashboard</strong> — visão geral: seus projetos ativos, valor total, projetos recentes e um resumo se está tudo em dia com o financeiro.
          </td>
        </tr>
        <tr>
          <td style="width:40px; vertical-align:top; padding:10px 0;">
            <div style="width:32px; height:32px; background-color:#eef2ff; color:#4f46e5; border-radius:8px; text-align:center; line-height:32px; font-size:15px;">📁</div>
          </td>
          <td style="padding:10px 0; font-size:14px; color:#334155; line-height:1.5;">
            <strong style="color:#0f172a;">Projetos</strong> — todos os seus sites e sistemas. Clique em qualquer projeto pra ver detalhes, hospedagem, tarefas em andamento, arquivos, contratos e propostas.
          </td>
        </tr>
        <tr>
          <td style="width:40px; vertical-align:top; padding:10px 0;">
            <div style="width:32px; height:32px; background-color:#eef2ff; color:#4f46e5; border-radius:8px; text-align:center; line-height:32px; font-size:15px;">💳</div>
          </td>
          <td style="padding:10px 0; font-size:14px; color:#334155; line-height:1.5;">
            <strong style="color:#0f172a;">Financeiro</strong> — suas faturas pagas, pendentes e vencidas, com todo o histórico. Dá pra pagar direto por ali via Pix, cartão ou boleto.
          </td>
        </tr>
        <tr>
          <td style="width:40px; vertical-align:top; padding:10px 0;">
            <div style="width:32px; height:32px; background-color:#eef2ff; color:#4f46e5; border-radius:8px; text-align:center; line-height:32px; font-size:15px;">🎧</div>
          </td>
          <td style="padding:10px 0; font-size:14px; color:#334155; line-height:1.5;">
            <strong style="color:#0f172a;">Suporte</strong> — abra chamados quando precisar de ajuda e acompanhe o andamento de cada solicitação até a resolução.
          </td>
        </tr>
        <tr>
          <td style="width:40px; vertical-align:top; padding:10px 0;">
            <div style="width:32px; height:32px; background-color:#eef2ff; color:#4f46e5; border-radius:8px; text-align:center; line-height:32px; font-size:15px;">🎥</div>
          </td>
          <td style="padding:10px 0; font-size:14px; color:#334155; line-height:1.5;">
            <strong style="color:#0f172a;">Reuniões</strong> — agende uma videochamada com a gente quando quiser bater um papo sobre o seu projeto.
          </td>
        </tr>
      </table>
    </td>
  </tr>

  <tr>
    <td style="padding:8px 32px 32px 32px;">
      <p style="margin:0; font-size:14px; line-height:1.6; color:#334155;">
        Qualquer dúvida pra acessar, é só responder este e-mail que a gente te ajuda. 💬
      </p>
    </td>
  </tr>

  <tr>
    <td style="background-color:#0f172a; padding:24px 32px; text-align:center;">
      <div style="color:#94a3b8; font-size:12px; line-height:1.6;">
        © 2026 3 Pixel Design. Todos os direitos reservados.<br>
        Este e-mail foi enviado porque você é cliente da 3 Pixel Design.
      </div>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;

$text = "Seu acesso ao Painel do Cliente 3 Pixel Design esta liberado!\n\n"
    . "Acesse: https://painel.3pixeldesign.com.br/login_cliente\n\n"
    . "Como fazer login:\n"
    . "1. E-mail: use o mesmo e-mail cadastrado com a gente.\n"
    . "2. Senha inicial: seu CPF ou CNPJ, somente numeros (sem pontuacao).\n"
    . "3. Esqueceu a senha? Clique em 'Esqueceu a senha?' na tela de login.\n\n"
    . "O que voce encontra no Painel: Dashboard, Projetos, Financeiro, Suporte e Reunioes.\n";

try {
    $mailer = new MailSender();
    $result = $mailer->send([
        'to' => [$destino],
        'subject' => '[RASCUNHO PARA VALIDAÇÃO] Seu Painel do Cliente — 3 Pixel Design',
        'html' => $html,
        'text' => $text
    ]);

    if (!empty($result['success'])) {
        echo "OK - E-mail de teste enviado para {$destino}.\n";
    } else {
        echo "FALHA ao enviar: " . ($result['error'] ?? 'motivo desconhecido') . "\n";
    }
} catch (Throwable $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}
