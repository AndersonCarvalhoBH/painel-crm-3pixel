<?php

class EmailTemplateRenderer {

    private $appUrl = '';
    private $logoUrl = '';
    private $brandColor = '#6366f1';
    private $companyName = '3 Pixel Design';

    public function __construct() {
        $config = require __DIR__ . '/../config/config.php';
        $this->appUrl = rtrim($config['app']['url'] ?? 'https://painel.3pixeldesign.com.br', '/');
        $this->logoUrl = $this->appUrl . '/assets/img/logo_login.png';
    }

    public function render(array $template, array $context = []) {
        $subject     = $template['subject'] ?? '';
        $bodyContent = $template['body_html'] ?? '';
        $text        = $template['body_text'] ?? '';

        // Inject global computed vars
        $context = $this->injectGlobalVars($context);

        $renderedSubject = $this->renderString($subject, $context);
        $renderedBody    = $this->renderString($bodyContent, $context);

        $fullHtml = $this->buildFullEmail($renderedBody, $context);

        return [
            'subject' => $renderedSubject,
            'html'    => $fullHtml,
            'text'    => $this->renderString($text ?: strip_tags($bodyContent), $context),
        ];
    }

    private function injectGlobalVars(array $context): array {
        // Try to load company settings from DB
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('company_name','company_email','company_phone','company_website','company_logo','company_address','smtp_config')");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $context[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) { /* silently skip */ }

        // Resolve logo URL
        $logoRaw = $context['company_logo'] ?? '';
        if ($logoRaw && !str_starts_with($logoRaw, 'http')) {
            $logoRaw = $this->appUrl . '/' . ltrim($logoRaw, '/');
        }
        $context['logo_url']      = $logoRaw ?: $this->logoUrl;
        $context['company_name']  = $context['company_name'] ?? $this->companyName;
        $context['company_email'] = $context['company_email'] ?? 'contato@3pixeldesign.com.br';
        $context['site_url']      = $this->appUrl;
        $context['data_atual']    = date('d/m/Y');
        $context['ano_atual']     = date('Y');
        $context['brand_color']   = $this->brandColor;

        // Aliases para templates em português
        if (isset($context['client'])) {
            $context['cliente'] = [
                'nome' => $context['client']['name'] ?? $context['client']['client_name'] ?? '',
                'email' => $context['client']['email'] ?? ''
            ];
        }
        if (isset($context['ticket'])) {
            $context['ticket']['assunto'] = $context['ticket']['subject'] ?? '';
            $context['ticket']['mensagem'] = $context['ticket']['message'] ?? '';
            $context['ticket']['resposta'] = $context['reply']['message'] ?? '';
        }
        if (isset($context['project'])) {
            $context['projeto'] = [
                'nome' => $context['project']['name'] ?? '',
                'status' => $context['project']['status'] ?? ''
            ];
        }
        if (isset($context['invoice'])) {
            $context['fatura'] = [
                'valor' => $context['invoice']['amount'] ?? '',
                'vencimento' => $context['invoice']['due_date'] ?? '',
                'descricao' => $context['invoice']['description'] ?? '',
                'link' => $context['invoice']['url'] ?? ''
            ];
        }
        if (isset($context['user'])) {
            $context['responsavel'] = [
                'nome' => $context['user']['name'] ?? '',
                'email' => $context['user']['email'] ?? ''
            ];
        }
        if (isset($context['hosting'])) {
            $context['hospedagem'] = [
                'dominio' => $context['hosting']['domain'] ?? '',
                'plano' => $context['hosting']['plan'] ?? '',
                'usuario' => $context['hosting']['username'] ?? ''
            ];
        }
        if (isset($context['subscription'])) {
            $context['assinatura'] = [
                'valor' => $context['subscription']['value'] ?? '',
                'id' => $context['subscription']['id'] ?? ''
            ];
        }

        return $context;
    }

    private function buildFullEmail(string $bodyHtml, array $context): string {
        $logoUrl     = htmlspecialchars($context['logo_url'] ?? $this->logoUrl);
        $companyName = htmlspecialchars($context['company_name'] ?? $this->companyName);
        $companyEmail= htmlspecialchars($context['company_email'] ?? '');
        $appUrl      = htmlspecialchars($context['site_url'] ?? $this->appUrl);
        $year        = date('Y');
        $brandColor  = $this->brandColor;

        // Check if body already contains full HTML
        if (stripos($bodyHtml, '<!DOCTYPE') !== false || stripos($bodyHtml, '<html') !== false) {
            return $bodyHtml;
        }

        // Try to use DB layout first
        $dbHeader = $this->getLayoutFromDb('header');
        $dbFooter = $this->getLayoutFromDb('footer');

        if ($dbHeader || $dbFooter) {
            $header = $dbHeader ? $this->renderString($dbHeader, $context) : '';
            $footer = $dbFooter ? $this->renderString($dbFooter, $context) : '';
            return $header . $bodyHtml . $footer;
        }

        // Build premium default layout
        return $this->getDefaultHeader($logoUrl, $companyName, $brandColor)
            . $bodyHtml
            . $this->getDefaultFooter($companyName, $companyEmail, $appUrl, $year, $brandColor);
    }

    private function getDefaultHeader(string $logoUrl, string $companyName, string $brandColor): string {
        return '<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
<style>
  * { box-sizing: border-box; }
  body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
  table { border-collapse: collapse; }
  img { border: 0; display: block; max-width: 100%; }
  a { text-decoration: none; }
  .email-wrapper { width: 100%; background-color: #f1f5f9; padding: 32px 16px; }
  .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
  .email-header { background: linear-gradient(135deg, ' . $brandColor . ' 0%, #8b5cf6 100%); padding: 32px 40px; text-align: center; }
  .email-header img { max-height: 48px; max-width: 200px; margin: 0 auto; }
  .email-header .logo-fallback { color: #ffffff; font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }
  .email-body { padding: 40px; color: #374151; font-size: 15px; line-height: 1.7; }
  .email-footer { background: #f8fafc; padding: 28px 40px; text-align: center; border-top: 1px solid #e2e8f0; }
  .btn { display: inline-block; padding: 14px 32px; border-radius: 8px; font-weight: 600; font-size: 15px; text-align: center; cursor: pointer; }
  .btn-primary { background: ' . $brandColor . '; color: #ffffff !important; }
  .btn-secondary { background: #ffffff; color: ' . $brandColor . ' !important; border: 2px solid ' . $brandColor . '; }
  .info-box { background: #f8f9ff; border-left: 4px solid ' . $brandColor . '; padding: 16px 20px; border-radius: 0 8px 8px 0; margin: 20px 0; }
  .info-box-green { background: #f0fdf4; border-left-color: #10b981; }
  .info-box-red { background: #fff5f5; border-left-color: #ef4444; }
  .info-box-orange { background: #fffbeb; border-left-color: #f59e0b; }
  .data-table { width: 100%; background: #f8fafc; border-radius: 10px; padding: 20px; margin: 20px 0; }
  .data-table tr td { padding: 6px 0; font-size: 14px; }
  .data-table tr td:first-child { color: #6b7280; font-weight: 500; width: 140px; }
  .data-table tr td:last-child { color: #111827; font-weight: 600; }
  .divider { border: 0; border-top: 1px solid #e5e7eb; margin: 24px 0; }
  h1, h2, h3 { color: #111827; margin: 0 0 8px 0; }
  p { margin: 0 0 16px 0; }
  @media only screen and (max-width: 600px) {
    .email-body { padding: 24px 20px; }
    .email-header { padding: 24px 20px; }
    .email-footer { padding: 20px; }
    .btn { display: block !important; text-align: center !important; }
  }
</style>
</head>
<body>
<div class="email-wrapper">
<div class="email-container">
  <div class="email-header">
    <img src="' . $logoUrl . '" alt="' . $companyName . '" onerror="this.style.display=\'none\';this.nextSibling.style.display=\'block\'">
    <div class="logo-fallback" style="display:none">' . $companyName . '</div>
  </div>
  <div class="email-body">';
    }

    private function getDefaultFooter(string $companyName, string $companyEmail, string $appUrl, string $year, string $brandColor): string {
        return '
  </div><!-- /.email-body -->
  <div class="email-footer">
    <p style="margin:0 0 8px;font-size:13px;color:#6b7280;">
      <strong style="color:#374151;">' . $companyName . '</strong>
    </p>
    <p style="margin:0 0 12px;font-size:12px;color:#9ca3af;">
      <a href="mailto:' . $companyEmail . '" style="color:#6b7280;text-decoration:none;">' . $companyEmail . '</a>
    </p>
    <div style="border-top:1px solid #e5e7eb;margin-top:16px;padding-top:16px;">
      <p style="margin:0;font-size:11px;color:#9ca3af;">&copy; ' . $year . ' ' . $companyName . '. Todos os direitos reservados.</p>
      <p style="margin:4px 0 0;font-size:11px;color:#d1d5db;">
        <a href="' . $appUrl . '" style="color:#a5b4fc;text-decoration:none;">Acessar Painel</a>
      </p>
    </div>
  </div>
</div><!-- /.email-container -->
</div><!-- /.email-wrapper -->
</body>
</html>';
    }

    private function getLayoutFromDb(string $type): ?string {
        try {
            $pdo  = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT html_content FROM email_layouts WHERE layout_key = ?");
            $stmt->execute([$type]);
            $result = $stmt->fetchColumn();
            return $result ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function renderString(?string $value, array $context = []): string {
        if ($value === null || $value === '') {
            return '';
        }
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_\.]+)\s*\}\}/', function ($matches) use ($context) {
            $path     = $matches[1] ?? '';
            $resolved = $this->resolvePath($context, $path);
            if (is_array($resolved) || is_object($resolved)) {
                return '';
            }
            return htmlspecialchars((string)$resolved, ENT_QUOTES, 'UTF-8');
        }, $value);
    }

    private function resolvePath(array $context, string $path) {
        if ($path === '') return '';
        $parts   = explode('.', $path);
        $current = $context;
        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
                continue;
            }
            return '';
        }
        return $current;
    }

    public static function buildPreviewContext(): array {
        return [
            'cliente'    => ['id' => 1, 'nome' => 'João Silva', 'email' => 'joao@exemplo.com'],
            'projeto'    => ['id' => 42, 'nome' => 'Site Institucional', 'status' => 'em_progresso', 'url' => 'https://painel.3pixeldesign.com.br/projeto/42'],
            'ticket'     => ['id' => 12, 'assunto' => 'Erro ao acessar o painel', 'status' => 'open', 'mensagem' => 'Estou com problema ao entrar no sistema.',
                             'url' => 'https://painel.3pixeldesign.com.br/suporte.php?id=12'],
            'responsavel'=> ['nome' => 'Equipe 3 Pixel', 'email' => 'suporte@3pixeldesign.com.br'],
            'fatura'     => ['id' => 99, 'valor' => 'R$ 299,90', 'vencimento' => date('d/m/Y', strtotime('+5 days')),
                             'link' => 'https://painel.3pixeldesign.com.br/fatura/99', 'descricao' => 'Manutenção Mensal - Março 2026'],
            'hospedagem' => ['dominio' => 'meusite.com.br', 'plano' => 'Pro', 'status' => 'ACTIVE',
                             'url' => 'https://painel.3pixeldesign.com.br/hospedagem'],
            'company_name'  => '3 Pixel Design',
            'company_email' => 'contato@3pixeldesign.com.br',
            'site_url'      => 'https://painel.3pixeldesign.com.br',
            'logo_url'      => 'https://painel.3pixeldesign.com.br/assets/img/logo_login.png',
            'data_atual'    => date('d/m/Y'),
            'ano_atual'     => date('Y'),
            'brand_color'   => '#6366f1',
        ];
    }
}
?>
