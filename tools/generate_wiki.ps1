param(
  [string]$Root = (Get-Location).Path,
  [string]$OutDir = ""
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function New-Dir([string]$Path) {
  if (-not (Test-Path -LiteralPath $Path)) {
    New-Item -ItemType Directory -Path $Path | Out-Null
  }
}

function Write-Utf8([string]$Path, [string]$Content) {
  $dir = Split-Path -Parent $Path
  if ($dir) { New-Dir $dir }
  # Windows PowerShell 5.1: utf8 emits BOM; that's fine for Markdown in this repo.
  Set-Content -LiteralPath $Path -Value $Content -Encoding UTF8
}

function Read-Utf8([string]$Path) {
  # Try UTF-8 first (most of the repo). Fallback to default if needed.
  try { return Get-Content -LiteralPath $Path -Raw -Encoding UTF8 } catch { return Get-Content -LiteralPath $Path -Raw }
}

function New-StringSet() {
  return New-Object 'System.Collections.Generic.HashSet`1[System.String]'
}

function Normalize-Text([string]$s) {
  if ($null -eq $s) { return "" }
  $t = $s
  $t = $t -replace "`r`n", "`n"
  $t = $t -replace "<script[^>]*>.*?</script>", ""  # keep docs focused on UI/markup
  $t = $t -replace "<style[^>]*>.*?</style>", ""
  return $t
}

function Strip-Tags([string]$s) {
  if ($null -eq $s) { return "" }
  $t = $s -replace "<[^>]+>", " "
  $t = $t -replace "\s+", " "
  return $t.Trim()
}

function Get-Attr([string]$attrs, [string]$name) {
  $escaped = [regex]::Escape($name)
  $pattern = '(?i)\b' + $escaped + '\s*=\s*(["' + "'" + '])(?<v>.*?)\1'
  $m = [regex]::Match($attrs, $pattern)
  if ($m.Success) { return $m.Groups["v"].Value.Trim() }
  return ""
}

function Extract-Buttons([string]$content) {
  $res = @()
  $optIS = [System.Text.RegularExpressions.RegexOptions]::IgnoreCase -bor [System.Text.RegularExpressions.RegexOptions]::Singleline
  $rx = [regex]::new("<button\b(?<attrs>[^>]*)>(?<text>.*?)</button>", $optIS)
  foreach ($m in $rx.Matches($content)) {
    $attrs = $m.Groups["attrs"].Value
    $text = Strip-Tags($m.Groups["text"].Value)
    $id = Get-Attr $attrs "id"
    $cls = Get-Attr $attrs "class"
    $onclick = Get-Attr $attrs "onclick"
    $type = Get-Attr $attrs "type"
    if (-not $type) { $type = "button" }
    $res += [pscustomobject]@{
      tag = "button"
      text = $text
      id = $id
      class = $cls
      onclick = $onclick
      type = $type
    }
  }

  # Anchors that act like buttons (have onclick or role=button)
  $rxA = [regex]::new("<a\b(?<attrs>[^>]*)>(?<text>.*?)</a>", $optIS)
  foreach ($m in $rxA.Matches($content)) {
    $attrs = $m.Groups["attrs"].Value
    $onclick = Get-Attr $attrs "onclick"
    $role = Get-Attr $attrs "role"
    if (-not $onclick -and $role -ne "button") { continue }
    $text = Strip-Tags($m.Groups["text"].Value)
    $id = Get-Attr $attrs "id"
    $cls = Get-Attr $attrs "class"
    $href = Get-Attr $attrs "href"
    $res += [pscustomobject]@{
      tag = "a"
      text = $text
      id = $id
      class = $cls
      onclick = $onclick
      href = $href
    }
  }

  return $res
}

function Extract-Inputs([string]$content) {
  $res = @()
  $optIS = [System.Text.RegularExpressions.RegexOptions]::IgnoreCase -bor [System.Text.RegularExpressions.RegexOptions]::Singleline
  $rx = [regex]::new("<(input|select|textarea)\b(?<attrs>[^>]*)>", $optIS)
  foreach ($m in $rx.Matches($content)) {
    $tag = $m.Groups[1].Value.ToLowerInvariant()
    $attrs = $m.Groups["attrs"].Value
    $id = Get-Attr $attrs "id"
    $name = Get-Attr $attrs "name"
    $type = Get-Attr $attrs "type"
    $placeholder = Get-Attr $attrs "placeholder"
    $value = Get-Attr $attrs "value"
    if (-not $type -and $tag -eq "input") { $type = "text" }
    $res += [pscustomobject]@{
      tag = $tag
      id = $id
      name = $name
      type = $type
      placeholder = $placeholder
      value = $value
    }
  }
  return $res
}

function Extract-ApiRefs([string]$content) {
  $rx = [regex]::new("\b(api_[a-z0-9_]+\.php)\b", [System.Text.RegularExpressions.RegexOptions]::IgnoreCase)
  $set = New-StringSet
  foreach ($m in $rx.Matches($content)) { $null = $set.Add($m.Groups[1].Value) }
  return @($set) | Sort-Object
}

function Extract-InternalRefs([string]$content) {
  # internal endpoints used by fetch() besides api_*.php
  $rx = [regex]::new('(?i)\b(fetch|AjaxHelper\.(get|post))\s*\(\s*[''"](?<url>[^''"]+)[''"]')
  $set = New-StringSet
  foreach ($m in $rx.Matches($content)) {
    $url = $m.Groups["url"].Value
    if ($url -match "^(https?:)?//") { continue }
    if ($url -match "^api_[^/]+\.php") { continue }
    if ($url -match '^[a-z0-9_-]+\.php') { $null = $set.Add($url) }
  }
  return @($set) | Sort-Object
}

function Extract-Roles([string]$content) {
  $roles = New-StringSet
  foreach ($m in [regex]::Matches($content, '(?i)\$_SESSION\[(?:''|")role(?:''|")\]\s*={2,3}\s*(?:''|")(?<r>[^''"]+)(?:''|")')) {
    $null = $roles.Add($m.Groups["r"].Value)
  }
  foreach ($m in [regex]::Matches($content, '(?i)in_array\(\s*\$[a-z0-9_]+\s*,\s*\[(?<arr>[^\]]+)\]')) {
    $arr = $m.Groups["arr"].Value
    foreach ($rm in [regex]::Matches($arr, '[''"](?<r>[^''"]+)[''"]')) { $null = $roles.Add($rm.Groups["r"].Value) }
  }
  return @($roles) | Sort-Object
}

function Extract-DbTables([string]$content) {
  $tables = New-StringSet
  $bad = @(
    '', 'or', 'and', 'with', 'table', 'root', 'existing', 'content',
    'current_timestamp', 'db', 'user', 'client', 'config'
  )

  function Add-Table([string]$t) {
    if ($null -eq $t) { return }
    $name = $t.Trim().ToLowerInvariant()
    if (-not $name) { return }
    if ($name -notmatch '^[a-z][a-z0-9_]*$') { return }
    if ($bad -contains $name) { return }
    $null = $tables.Add($name)
  }

  foreach ($m in [regex]::Matches($content, "(?i)\bFROM\s+`?(?<t>[a-z0-9_]+)`?")) { Add-Table $m.Groups["t"].Value }
  foreach ($m in [regex]::Matches($content, "(?i)\bJOIN\s+`?(?<t>[a-z0-9_]+)`?")) { Add-Table $m.Groups["t"].Value }
  foreach ($m in [regex]::Matches($content, "(?i)\bUPDATE\s+`?(?<t>[a-z0-9_]+)`?")) { Add-Table $m.Groups["t"].Value }
  foreach ($m in [regex]::Matches($content, "(?i)\bINTO\s+`?(?<t>[a-z0-9_]+)`?")) { Add-Table $m.Groups["t"].Value }
  return @($tables) | Sort-Object
}

function Md-Escape([string]$s) {
  if ($null -eq $s) { return "" }
  # Keep it simple for tables.
  $t = $s -replace '\|', '\\|'
  $t = $t -replace '\r?\n', ' '
  return $t.Trim()
}

function Render-Table($rows, [string[]]$cols) {
  $rows = @($rows)
  if (-not $rows -or $rows.Count -eq 0) { return "_(nenhum)_`n" }
  $hdr = "| " + (($cols | ForEach-Object { Md-Escape $_ }) -join " | ") + " |`n"
  $sep = "| " + (($cols | ForEach-Object { "---" }) -join " | ") + " |`n"
  $body = ""
  foreach ($r in $rows) {
    $vals = @()
    foreach ($c in $cols) {
      $v = ""
      if ($null -ne $r -and $r.PSObject -and ($r.PSObject.Properties.Name -contains $c)) {
        $v = [string]$r.$c
      }
      $vals += (Md-Escape $v)
    }
    $body += "| " + ($vals -join " | ") + " |`n"
  }
  return $hdr + $sep + $body
}

function Extract-Admin-Sections([string]$adminPath) {
  $content = Normalize-Text (Read-Utf8 $adminPath)
  $sections = @{}
  $optIS = [System.Text.RegularExpressions.RegexOptions]::IgnoreCase -bor [System.Text.RegularExpressions.RegexOptions]::Singleline
  $rx = [regex]::new("(?is)<div\s+id=\x22section-(?<name>[^\x22]+)\x22[^>]*>(?<body>.*?)(?=<div\s+id=\x22section-|\z)", $optIS)
  foreach ($m in $rx.Matches($content)) {
    $name = $m.Groups["name"].Value.Trim()
    $body = $m.Groups["body"].Value
    if (-not $sections.ContainsKey($name)) { $sections[$name] = $body }
  }
  return $sections
}

if (-not $OutDir) { $OutDir = Join-Path $Root "documentacao\\wiki\\auto" }

# This directory is generated; safe to recreate.
if (Test-Path -LiteralPath $OutDir) {
  Remove-Item -LiteralPath $OutDir -Recurse -Force
}
New-Dir $OutDir
New-Dir (Join-Path $OutDir "Telas")
New-Dir (Join-Path $OutDir "Telas\\Admin")
New-Dir (Join-Path $OutDir "API")
New-Dir (Join-Path $OutDir "DB")

# File inventory
$excludeDirRx = '\\(vendor|node_modules|uploads|logs|backups|__pycache__)\\'
$allPhp = Get-ChildItem -LiteralPath $Root -Recurse -File -Filter *.php |
  Where-Object { $_.FullName -notmatch $excludeDirRx }

$apiPhp = $allPhp | Where-Object { $_.Name -match "^api_.*\.php$" } | Sort-Object Name,FullName -Unique
$webhookPhp = $allPhp | Where-Object { $_.Name -match "^webhook_.*\.php$" } | Sort-Object Name,FullName -Unique
$cronPhp = $allPhp | Where-Object { $_.Name -match "^cron_.*\.php$" } | Sort-Object Name,FullName -Unique

$rootPhp = Get-ChildItem -LiteralPath $Root -File -Filter *.php | Sort-Object Name

# "Telas" principais (web) - raiz + checkout/ + public/
$userFacingRoot = $rootPhp | Where-Object {
  $_.Name -match "^(index|login(_cliente)?|logout|admin|dashboard(_cliente(_.*)?)?|clientes|cobrancas|tickets_admin|project_admin|ficha_cliente|checkout(_(process|success))?|pagar|briefing_publico|view_document|view_briefing|forgot_password(_cliente)?|reset_password(_cliente)?|change_password|session_timeout)\.php$"
} | Sort-Object Name

$checkoutDir = Join-Path $Root "checkout"
$checkoutPages = @()
if (Test-Path -LiteralPath $checkoutDir) {
  $checkoutPages = Get-ChildItem -LiteralPath $checkoutDir -File -Filter *.php | Sort-Object Name
}

$publicDir = Join-Path $Root "public"
$publicPages = @()
if (Test-Path -LiteralPath $publicDir) {
  $publicPages = Get-ChildItem -LiteralPath $publicDir -File -Filter *.php | Sort-Object Name
}

$userFacing = @($userFacingRoot + $checkoutPages + $publicPages) | Sort-Object FullName -Unique

$sectionsPartials = $rootPhp | Where-Object { $_.Name -match "^(load_section|section_).*\.php$" } | Sort-Object Name
$userFacingNames = @($userFacingRoot | ForEach-Object { $_.Name })
$sectionsPartialsNames = @($sectionsPartials | ForEach-Object { $_.Name })
$scripts = $rootPhp | Where-Object {
  ($userFacingNames -notcontains $_.Name) -and
  ($sectionsPartialsNames -notcontains $_.Name) -and
  ($_.Name -notmatch "^api_|^cron_|^webhook_")
} | Sort-Object Name

function Doc-Page([string]$title, [string]$body) {
  return @"
# $title

$body
"@
}

function Doc-File([System.IO.FileInfo]$file) {
  $path = $file.FullName
  $rel = $path.Substring($Root.Length).TrimStart('\','/')
  $content = Normalize-Text (Read-Utf8 $path)

  $roles = @(Extract-Roles $content)
  $apiRefs = @(Extract-ApiRefs $content)
  $internalRefs = @(Extract-InternalRefs $content)
  $tables = @(Extract-DbTables $content)

  $btns = Extract-Buttons $content
  $inputs = Extract-Inputs $content

  $body = ""
  $body += "**Arquivo:** $rel`n`n"

  if ($roles.Count -gt 0) {
    $body += "## Acesso / roles`n`n"
    $body += ($roles | ForEach-Object { "- $_`n" }) -join ""
    $body += "`n"
  }

  if ($apiRefs.Count -gt 0 -or $internalRefs.Count -gt 0) {
    $body += "## Chamadas (frontend -> backend)`n`n"
    if ($apiRefs.Count -gt 0) {
      $body += "**API (api_*.php)**`n`n"
      $body += ($apiRefs | ForEach-Object { "- $_`n" }) -join ""
      $body += "`n"
    }
    if ($internalRefs.Count -gt 0) {
      $body += "**Outros endpoints (*.php)**`n`n"
      $body += ($internalRefs | ForEach-Object { "- $_`n" }) -join ""
      $body += "`n"
    }
  }

  if ($tables.Count -gt 0) {
    $body += "## Tabelas (heuristica via SQL no arquivo)`n`n"
    $body += ($tables | ForEach-Object { "- $_`n" }) -join ""
    $body += "`n"
  }

  $body += "## Botoes / acoes (extraido do HTML)`n`n"
  $body += Render-Table $btns @("tag","text","id","type","onclick","href","class")
  $body += "`n"

  $body += "## Inputs (extraido do HTML)`n`n"
  $body += Render-Table $inputs @("tag","id","name","type","placeholder","value")
  $body += "`n"

  $body += "## Notas`n`n"
  $body += "- Esta pagina foi documentada de forma automatica. Para detalhar regras de negocio e KPI por KPI, o proximo passo e mapear cada secao/handler JS e cada action= das APIs relacionadas.`n"
  return Doc-Page $file.Name $body
}

# Home / indices
$homeMd = @()
$homeMd += "Esta wiki e gerada a partir do codigo do projeto e serve como base para documentar: telas, botoes, KPIs, APIs, banco e rotinas.`n"
$homeMd += "## Atalhos`n"
$homeMd += "- [Mapa de telas](Mapa-de-Telas.md)`n"
$homeMd += "- [Admin (SPA)](Telas/Admin.md)`n"
$homeMd += "- [API (index)](API/Index.md)`n"
$homeMd += "- [Permissoes](Permissoes.md)`n"
$homeMd += "- [Banco de dados](DB/Index.md)`n"
$homeMd += "- [Jobs/Crons/Webhooks](Jobs-e-Webhooks.md)`n"
$homeMd += "- [Arquitetura](Arquitetura.md)`n"
$homeMd += "- [Componentes](Componentes.md)`n"
$homeMd += "- [Integracoes](Integracoes.md)`n"
$homeMd += "- [KPIs](KPIs.md)`n"
Write-Utf8 (Join-Path $OutDir "Home.md") (Doc-Page "Wiki - Painel CRM 3 Pixel" ($homeMd -join ""))

# Arquitetura (inventario de pastas principais)
$arch = @()
$arch += "## Pastas (top-level)`n`n"
$dirs = Get-ChildItem -LiteralPath $Root -Directory -Force |
  Where-Object { $_.Name -notin @('node_modules','vendor','uploads','logs','backups','__pycache__') } |
  Sort-Object Name
foreach ($d in $dirs) {
  $phpCount = (Get-ChildItem -LiteralPath $d.FullName -Recurse -File -Filter *.php -ErrorAction SilentlyContinue | Measure-Object).Count
  $jsCount = (Get-ChildItem -LiteralPath $d.FullName -Recurse -File -Filter *.js -ErrorAction SilentlyContinue | Measure-Object).Count
  $sqlCount = (Get-ChildItem -LiteralPath $d.FullName -Recurse -File -Filter *.sql -ErrorAction SilentlyContinue | Measure-Object).Count
  $arch += "- $($d.Name) (php=$phpCount, js=$jsCount, sql=$sqlCount)`n"
}
$arch += "`n## Arquivos (top-level) relevantes`n`n"
$topFiles = Get-ChildItem -LiteralPath $Root -File -Force |
  Where-Object { $_.Name -match '^(admin|index|login|login_cliente|dashboard|dashboard_cliente|checkout|clientes|cobrancas|tickets_admin)\.php$|^(composer\.json|package\.json|\.env(\.server)?|db\.sql|\.htaccess)$' } |
  Sort-Object Name
foreach ($f in $topFiles) { $arch += "- $($f.Name)`n" }
Write-Utf8 (Join-Path $OutDir "Arquitetura.md") (Doc-Page "Arquitetura" ($arch -join ""))

# Componentes (classes/helpers/config)
$comp = @()
$comp += "## Config`n`n"
$cfgDir = Join-Path $Root "config"
if (Test-Path -LiteralPath $cfgDir) {
  Get-ChildItem -LiteralPath $cfgDir -File -Filter *.php | Sort-Object Name | ForEach-Object { $comp += "- config/$($_.Name)`n" }
} else {
  $comp += "_(sem pasta config)_`n"
}
$comp += "`n## Classes`n`n"
$clsDir = Join-Path $Root "classes"
if (Test-Path -LiteralPath $clsDir) {
  foreach ($f in (Get-ChildItem -LiteralPath $clsDir -File -Filter *.php | Sort-Object Name)) {
    $txt = Read-Utf8 $f.FullName
    $m = [regex]::Match($txt, '(?m)^\s*class\s+(?<c>[A-Za-z_][A-Za-z0-9_]*)\b')
    $cn = if ($m.Success) { $m.Groups['c'].Value } else { '' }
    $comp += "- classes/$($f.Name)" + ($(if ($cn) { " (class $cn)" } else { "" })) + "`n"
  }
} else {
  $comp += "_(sem pasta classes)_`n"
}
$comp += "`n## Helpers`n`n"
$helpersDir = Join-Path $Root "helpers"
if (Test-Path -LiteralPath $helpersDir) {
  Get-ChildItem -LiteralPath $helpersDir -File -Filter *.php | Sort-Object Name | ForEach-Object { $comp += "- helpers/$($_.Name)`n" }
} else {
  $comp += "_(sem pasta helpers)_`n"
}
Write-Utf8 (Join-Path $OutDir "Componentes.md") (Doc-Page "Componentes" ($comp -join ""))

# Integracoes (mapa rapido por arquivos)
$int = @()
$int += "## Asaas (pagamentos/cobrancas)`n`n"
@('config_asaas.php','webhook_asaas.php','sync_asaas.php','api_charges.php','api_financeiro.php','api_dashboard.php','checkout\\AsaasAPI.php','checkout\\webhook.php') |
  ForEach-Object { if (Test-Path -LiteralPath (Join-Path $Root $_)) { $int += "- $_`n" } }

$int += "`n## WHM / cPanel`n`n"
@('config\\whm.php','api_whm.php','test_whm_connection.php','classes\\WhmService.php') |
  ForEach-Object { if (Test-Path -LiteralPath (Join-Path $Root $_)) { $int += "- $_`n" } }

$int += "`n## SMTP / Email`n`n"
@('config\\smtp.php','save_smtp.php','test_smtp.php','classes\\MailSender.php','classes\\EmailQueueService.php','cron_email_queue.php','track_email.php') |
  ForEach-Object { if (Test-Path -LiteralPath (Join-Path $Root $_)) { $int += "- $_`n" } }

$int += "`n## reCAPTCHA`n`n"
@('config\\recaptcha.php','save_recaptcha.php') |
  ForEach-Object { if (Test-Path -LiteralPath (Join-Path $Root $_)) { $int += "- $_`n" } }

$int += "`n## IA (fila/prompts)`n`n"
@('api_ai_config.php','install_ai_system.php','install_ai_system_manual.php','cron_process_ai_queue.php','trigger_queue.php') |
  ForEach-Object { if (Test-Path -LiteralPath (Join-Path $Root $_)) { $int += "- $_`n" } }

Write-Utf8 (Join-Path $OutDir "Integracoes.md") (Doc-Page "Integracoes" ($int -join ""))

# KPIs (inventario inicial por heuristica)
$kpi = @()
$kpi += "## Admin (admin.php)`n`n"
$adminKpiPath = Join-Path $Root "admin.php"
if (Test-Path -LiteralPath $adminKpiPath) {
  $txt = Read-Utf8 $adminKpiPath
  $vars = @()
  foreach ($m in [regex]::Matches($txt, '(?m)^\s*\$(?<v>[A-Za-z_][A-Za-z0-9_]*)\s*=\s*(0|0\.0|\[\]|\[\s*\]);')) {
    $vars += $m.Groups['v'].Value
  }
  $vars = @($vars | Sort-Object -Unique)
  $vars = $vars | Where-Object { $_ -match '(total|active|overdue|suspend|inactive|mrr|plan|subscription|receb|venc|paid|ticket)' }
  if ($vars.Count -gt 0) { $kpi += ($vars | ForEach-Object { "- $_`n" }) -join "" } else { $kpi += "_(nao encontrado via heuristica)_`n" }
} else {
  $kpi += "_(admin.php nao encontrado)_`n"
}

$kpi += "`n## Dashboard agregado (api_dashboard.php)`n`n"
$apiDash = Join-Path $Root "api_dashboard.php"
if (Test-Path -LiteralPath $apiDash) {
  $txt = Read-Utf8 $apiDash
  $keys = @()
  $m = [regex]::Match($txt, '(?is)\$financeiro\s*=\s*\[(?<b>.*?)\];')
  if ($m.Success) {
    foreach ($km in [regex]::Matches($m.Groups['b'].Value, '''(?<k>[^'']+)''\s*=>')) { $keys += $km.Groups['k'].Value }
  }
  $keys = @($keys | Sort-Object -Unique)
  if ($keys.Count -gt 0) {
    $kpi += ($keys | ForEach-Object { "- financeiro.$_`n" }) -join ""
  } else {
    $kpi += "_(nao encontrado)_`n"
  }
} else {
  $kpi += "_(api_dashboard.php nao encontrado)_`n"
}
Write-Utf8 (Join-Path $OutDir "KPIs.md") (Doc-Page "KPIs" ($kpi -join ""))

# Permissions
$permPath = Join-Path $Root "config\\permissions.php"
if (Test-Path -LiteralPath $permPath) {
  $permContent = Read-Utf8 $permPath
  $permBody = @()
  $permBody += "**Arquivo:** config/permissions.php`n`n"
  $permBody += "Regras principais observadas no codigo:`n`n"
  $permBody += "- userHasPermission(permission) retorna false se nao houver sessao, se nao houver user_id, ou se role != admin.`n"
  $permBody += "- Usuarios admin com user_type vazio ou slug=admin tem acesso total (bypass).`n"
  $permBody += "- Caso contrario, permissoes vem de user_types.permissions_json (array de slugs) e sao validadas por in_array.`n`n"
  $permBody += "Permissoes encontradas no menu do admin.php:`n`n"
  $adminPath = Join-Path $Root "admin.php"
  if (Test-Path -LiteralPath $adminPath) {
    $admin = Read-Utf8 $adminPath
    $found = @()
    foreach ($m in [regex]::Matches($admin, "userHasPermission\\('(?<p>[^']+)'\\)")) {
      $found += $m.Groups["p"].Value
    }
    $found = @($found | Sort-Object -Unique)
    if ($found.Count -gt 0) {
      $permBody += ($found | ForEach-Object { "- $_`n" }) -join ""
    } else {
      $permBody += "_(nenhuma encontrada)_`n"
    }
  }
  Write-Utf8 (Join-Path $OutDir "Permissoes.md") (Doc-Page "Permissoes" ($permBody -join ""))
}

# Mapa de telas
$mapBody = @()
$mapBody += "## Telas principais (user-facing)`n`n"
foreach ($f in $userFacing) {
  $rel = $f.FullName.Substring($Root.Length).TrimStart('\','/')
  $relLink = $rel -replace '\\','/'
  $mapBody += "- [$relLink](Telas/$relLink.md)`n"
}
$mapBody += "`n## Secoes/partials`n`n"
foreach ($f in $sectionsPartials) {
  $mapBody += "- $($f.Name)`n"
}
$mapBody += "`n## Scripts utilitarios / migracoes / debug (top-level)`n`n"
foreach ($f in $scripts) {
  $mapBody += "- $($f.Name)`n"
}
Write-Utf8 (Join-Path $OutDir "Mapa-de-Telas.md") (Doc-Page "Mapa de Telas" ($mapBody -join ""))

# Admin SPA + sections
$adminPath2 = Join-Path $Root "admin.php"
if (Test-Path -LiteralPath $adminPath2) {
  $adminContent = Normalize-Text (Read-Utf8 $adminPath2)
  $sections = Extract-Admin-Sections $adminPath2
  $secNames = $sections.Keys | Sort-Object

  $adminBody = @()
  $adminBody += "**Arquivo:** admin.php`n`n"
  $adminBody += "O admin.php e uma SPA (single page) em PHP + HTML + JS, com navegacao por secoes e chamadas fetch() para endpoints api_*.php.`n`n"
  $adminBody += '### Secoes internas (<div id="section-...">)' + "`n`n"
  foreach ($s in $secNames) {
    $adminBody += "- [$s](Admin/Section-$s.md)`n"
  }
  $adminBody += "`n### Endpoints usados no admin (extraido do codigo)`n`n"
  $adminApis = @(Extract-ApiRefs $adminContent)
  $adminInternals = @(Extract-InternalRefs $adminContent)
  if ($adminApis.Count -gt 0) { $adminBody += ($adminApis | ForEach-Object { "- $_`n" }) -join "" }
  if ($adminInternals.Count -gt 0) {
    $adminBody += "`nOutros:`n`n"
    $adminBody += ($adminInternals | ForEach-Object { "- $_`n" }) -join ""
  }

  Write-Utf8 (Join-Path $OutDir "Telas\\Admin.md") (Doc-Page "Tela - Admin (SPA)" ($adminBody -join ""))

  foreach ($s in $secNames) {
    $bodyHtml = $sections[$s]
    $btns = Extract-Buttons $bodyHtml
    $inputs = Extract-Inputs $bodyHtml

    $secBody = @()
    $secBody += "**Secao:** section-$s (dentro de admin.php)`n`n"
    $secBody += "## Botoes / acoes (extraido do HTML da secao)`n`n"
    $secBody += Render-Table $btns @("tag","text","id","type","onclick","href","class")
    $secBody += "`n## Inputs (extraido do HTML da secao)`n`n"
    $secBody += Render-Table $inputs @("tag","id","name","type","placeholder","value")
    $secBody += "`n## KPIs (TODO)`n`n"
    $secBody += "- Para documentar KPI por KPI, mapear os cards/valores exibidos nesta secao e quais consultas/APIs os alimentam.`n"
    Write-Utf8 (Join-Path $OutDir ("Telas\\Admin\\Section-$s.md")) (Doc-Page ("Admin - Secao $s") ($secBody -join ""))
  }
}

# User-facing pages docs
foreach ($f in $userFacing) {
  $doc = Doc-File $f
  $rel = $f.FullName.Substring($Root.Length).TrimStart('\','/')
  Write-Utf8 (Join-Path $OutDir ("Telas\\" + $rel + ".md")) $doc
}

# API index + per-api
$apiIdx = @()
$apiIdx += "Lista de endpoints api_*.php encontrados no projeto.`n`n"
$apiIdx += "## Endpoints`n`n"
foreach ($f in $apiPhp) {
  $apiIdx += "- [$($f.Name)]($($f.Name).md)`n"
}
Write-Utf8 (Join-Path $OutDir "API\\Index.md") (Doc-Page "API - Index" ($apiIdx -join ""))

foreach ($f in $apiPhp) {
  $path = $f.FullName
  $rel = $path.Substring($Root.Length).TrimStart('\','/')
  $content = Read-Utf8 $path
  $roles = @(Extract-Roles $content)
  $tables = @(Extract-DbTables $content)

  $actions = @()
  foreach ($m in [regex]::Matches($content, '(?im)case\s+[''"](?<a>[^''"]+)[''"]\s*:')) {
    $actions += $m.Groups["a"].Value
  }
  $actions = @($actions | Sort-Object -Unique)

  $apiBody = @()
  $apiBody += "**Arquivo:** $rel`n`n"
  if ($roles.Count -gt 0) {
    $apiBody += "## Roles (extraido)`n`n"
    $apiBody += ($roles | ForEach-Object { "- $_`n" }) -join ""
    $apiBody += "`n"
  }
  if ($actions.Count -gt 0) {
    $apiBody += "## Actions (via ?action=)`n`n"
    $apiBody += ($actions | ForEach-Object { "- $_`n" }) -join ""
    $apiBody += "`n"
  }
  if ($tables.Count -gt 0) {
    $apiBody += "## Tabelas (heuristica via SQL)`n`n"
    $apiBody += ($tables | ForEach-Object { "- $_`n" }) -join ""
    $apiBody += "`n"
  }
  $apiBody += "## Notas`n`n"
  $apiBody += "- Para documentacao completa, detalhar parametros de entrada (GET/POST/JSON), validacoes e formato de resposta para cada action.`n"

  Write-Utf8 (Join-Path $OutDir ("API\\" + $f.Name + ".md")) (Doc-Page ("API - " + $f.Name) ($apiBody -join ""))
}

# DB index (heuristica por arquivos SQL + referencias)
$dbBody = @()
$dbBody += "## Arquivos SQL encontrados`n`n"
$sqlFiles = Get-ChildItem -LiteralPath $Root -Recurse -File -Filter *.sql |
  Where-Object { $_.FullName -notmatch $excludeDirRx } |
  Sort-Object FullName
foreach ($f in $sqlFiles) {
  $rel = $f.FullName.Substring($Root.Length).TrimStart('\','/')
  $dbBody += "- $rel`n"
}

$dbBody += "`n## Tabelas referenciadas nas APIs (heuristica)`n`n"
$allTables = New-StringSet
foreach ($f in $apiPhp) {
  $tables = Extract-DbTables (Read-Utf8 $f.FullName)
  foreach ($t in $tables) { $null = $allTables.Add($t) }
}
$dbBody += (@($allTables) | Sort-Object | ForEach-Object { "- $_`n" }) -join ""
$dbBody += "`n## Notas`n`n"
$dbBody += "- Este inventario e por heuristica (regex em SQL embutido no PHP). O proximo passo e gerar ERD real a partir de `db.sql`/migrations.`n"
Write-Utf8 (Join-Path $OutDir "DB\\Index.md") (Doc-Page "Banco de Dados" ($dbBody -join ""))

# Jobs/Webhooks
$jw = @()
$jw += "## Crons`n`n"
foreach ($f in $cronPhp) { $jw += "- $($f.Name)`n" }
$jw += "`n## Webhooks`n`n"
foreach ($f in $webhookPhp) { $jw += "- $($f.Name)`n" }
$jw += "`n## Notas`n`n"
$jw += "- Para cada cron/webhook: documentar gatilho, payload, idempotencia, tabelas afetadas e logs.`n"
Write-Utf8 (Join-Path $OutDir "Jobs-e-Webhooks.md") (Doc-Page "Jobs e Webhooks" ($jw -join ""))

Write-Output ("Wiki gerada em: " + $OutDir)
