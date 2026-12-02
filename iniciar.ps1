# Tamagon: sobe tudo localmente no Windows (PowerShell 5.1+).
# 1) acha PHP e MySQL  2) cria banco, usuário e config na primeira vez  3) cria um admin
# 4) sobe o servidor PHP  5) abre o site no navegador e o projeto no VS Code
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$Raiz = $PSScriptRoot

function Passo($t) { Write-Host "`n==> $t" -ForegroundColor Cyan }
function Ok($t)    { Write-Host "    $t" -ForegroundColor Green }
function Falha($t) { Write-Host "`nNAO DEU: $t" -ForegroundColor Red; exit 1 }
function GravarUtf8SemBom($caminho, $texto) { [System.IO.File]::WriteAllText($caminho, $texto, (New-Object System.Text.UTF8Encoding $false)) }
function Aleatorio($n) { -join ((48..57) + (65..90) + (97..122) | Get-Random -Count $n | ForEach-Object { [char]$_ }) }

# ---------- 1. PHP ----------
Passo 'Procurando o PHP'
$php = $null
$cmd = Get-Command php -ErrorAction SilentlyContinue
if ($cmd) { $php = $cmd.Source }
if (-not $php) { foreach ($c in @('C:\xampp\php\php.exe', 'C:\php\php.exe', 'C:\tools\php\php.exe')) { if (Test-Path $c) { $php = $c; break } } }
if (-not $php) {
    Write-Host '    PHP nao encontrado.'
    if (Get-Command winget -ErrorAction SilentlyContinue) {
        if ((Read-Host '    Instalar o PHP 8.3 agora pelo winget? (s/n)') -eq 's') {
            winget install --id PHP.PHP.8.3 -e --accept-source-agreements --accept-package-agreements
            Falha 'PHP instalado. Feche esta janela e rode o INICIAR.bat de novo (o PATH so atualiza numa janela nova).'
        }
    }
    Falha 'Instale o PHP 8 (https://windows.php.net/download) e rode de novo.'
}
$versao = [int](& $php -r 'echo PHP_VERSION_ID;')
if ($versao -lt 80000) { Falha "Seu PHP e antigo ($versao). Precisa ser 8.0 ou mais novo." }
Ok "PHP: $php"

# Extensões: liga na linha de comando as que faltarem (não mexe no seu php.ini)
$modulos = (& $php -m) -join ' '
$extDir = Join-Path (Split-Path $php) 'ext'
$extArgs = @()
foreach ($e in @('pdo_mysql', 'mbstring', 'fileinfo', 'curl', 'openssl')) {
    if ($modulos -notmatch "(?im)\b$e\b") { $extArgs += @('-d', "extension=$e") }
}
if ($extArgs.Count -gt 0) {
    $extArgs = @('-d', "extension_dir=$extDir") + $extArgs
    $modulos = (& $php @extArgs -m) -join ' '
    if ($modulos -notmatch '(?im)\bpdo_mysql\b') { Falha "Nao consegui ligar a extensao pdo_mysql. Confira a pasta $extDir." }
    Ok 'Extensoes ligadas para esta execucao.'
}

# ---------- 2. MySQL ----------
Passo 'Procurando o MySQL'
$mysql = $null
$cmd = Get-Command mysql -ErrorAction SilentlyContinue
if ($cmd) { $mysql = $cmd.Source }
if (-not $mysql) {
    $achado = Get-ChildItem 'C:\Program Files\MySQL\MySQL Server *\bin\mysql.exe' -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1
    if ($achado) { $mysql = $achado.FullName }
}
if (-not $mysql) { Falha 'MySQL nao encontrado. Instale o MySQL Community Server 8 (https://dev.mysql.com/downloads/mysql/) e rode de novo.' }
$verMysql = (& $mysql --version) -join ' '
if ($verMysql -match 'MariaDB') { Write-Host "    Aviso: este cliente e MariaDB ($verMysql). Voce pediu MySQL; funciona, mas o ideal e o MySQL 8." -ForegroundColor Yellow }
Ok "MySQL: $mysql"

# ---------- 3. Banco, usuário e config (só na primeira vez) ----------
$config = Join-Path $Raiz 'config\config.php'
$acesso = Join-Path $Raiz 'ACESSO-LOCAL.txt'
$porta = 8000
if (Get-NetTCPConnection -LocalPort $porta -State Listen -ErrorAction SilentlyContinue) { $porta = 8010 }
$url = "http://127.0.0.1:$porta"

$instalar = -not (Test-Path $config)
if (-not $instalar) {
    Ok 'Ja instalado antes (config/config.php existe).'
    $resp = [Environment]::GetEnvironmentVariable('TAMAGON_RECRIAR')
    if ($null -eq $resp) { $resp = Read-Host '    Recriar o banco do zero? Isso apaga contas e progresso. (s/N)' }
    if ($resp -eq 's') { $instalar = $true }
}

if ($instalar) {
    Passo 'Preparando o banco "tamagon"'
    # Para automatizar (ex.: Claude Code), defina TAMAGON_MYSQL_ROOT_SENHA antes de rodar; vazio = sem senha
    $senhaRoot = [Environment]::GetEnvironmentVariable('TAMAGON_MYSQL_ROOT_SENHA')
    if ($null -eq $senhaRoot) {
        $seg = Read-Host '    Senha do usuario root do MySQL (Enter se estiver vazia)' -AsSecureString
        $senhaRoot = [Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR($seg))
    }
    $env:MYSQL_PWD = $senhaRoot
    & $mysql -h 127.0.0.1 -u root -e 'SELECT 1' *> $null
    if ($LASTEXITCODE -ne 0) { Falha 'Nao conectei no MySQL. Ele esta rodando (services.msc > MySQL80)? A senha do root esta certa?' }

    $senhaDb = Aleatorio 24
    $sql = "DROP DATABASE IF EXISTS tamagon; CREATE DATABASE tamagon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; " +
           "CREATE USER IF NOT EXISTS 'tamagon'@'localhost' IDENTIFIED BY '$senhaDb'; ALTER USER 'tamagon'@'localhost' IDENTIFIED BY '$senhaDb'; " +
           "CREATE USER IF NOT EXISTS 'tamagon'@'127.0.0.1' IDENTIFIED BY '$senhaDb'; ALTER USER 'tamagon'@'127.0.0.1' IDENTIFIED BY '$senhaDb'; " +
           "GRANT ALL PRIVILEGES ON tamagon.* TO 'tamagon'@'localhost'; GRANT ALL PRIVILEGES ON tamagon.* TO 'tamagon'@'127.0.0.1'; FLUSH PRIVILEGES;"
    & $mysql -h 127.0.0.1 -u root -e $sql
    if ($LASTEXITCODE -ne 0) { Falha 'Nao consegui criar o banco e o usuario.' }
    $arquivoSql = (Join-Path $Raiz 'sql\tamagon.sql') -replace '\\', '/'
    & $mysql -h 127.0.0.1 -u root --default-character-set=utf8mb4 tamagon -e "source $arquivoSql"
    if ($LASTEXITCODE -ne 0) { Falha 'Falhou ao importar sql/tamagon.sql.' }
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
    Ok 'Banco criado e dados iniciais importados.'

    $conteudo = @"
<?php
// Gerado pelo iniciar.ps1 (ambiente local). Nao versionar.
return [
    'app'   => ['url' => '$url', 'ambiente' => 'dev'],
    'banco' => ['host' => '127.0.0.1', 'porta' => 3306, 'nome' => 'tamagon', 'usuario' => 'tamagon', 'senha' => '$senhaDb'],
    'email' => ['driver' => 'arquivo', 'remetente' => 'nao-responda@tamagon.local', 'destinatario_contato' => 'dono@tamagon.local'],
    'llm'   => ['chave' => '', 'modelo' => 'gemini-3.1-flash-lite', 'url_base' => 'https://generativelanguage.googleapis.com/v1beta', 'limite_por_hora' => 60],
];
"@
    GravarUtf8SemBom $config $conteudo
    Ok 'config/config.php criado (e-mails vao para logs/email.log; coloque a chave do Gemini em llm.chave).'

    Passo 'Criando a conta de administrador'
    $senhaAdmin = 'Tamagon' + (Get-Random -Minimum 1000 -Maximum 9999)
    $env:TAMAGON_ADMIN_SENHA = $senhaAdmin
    & $php @extArgs (Join-Path $Raiz 'install\criar_admin.php') 'Administrador' 'admin@tamagon.local'
    Remove-Item Env:\TAMAGON_ADMIN_SENHA -ErrorAction SilentlyContinue
    if ($LASTEXITCODE -ne 0) { Falha 'Nao consegui criar o administrador.' }
    GravarUtf8SemBom $acesso "Tamagon local`r`nSite: $url`r`nAdmin: admin@tamagon.local`r`nSenha: $senhaAdmin`r`n"
}

# ---------- 4. Servidor ----------
Passo "Subindo o site em $url"
$argsServidor = @()
foreach ($a in $extArgs) { $argsServidor += '"' + $a + '"' }
$argsServidor += @('-S', "127.0.0.1:$porta", '-t', ('"' + $Raiz + '"'), ('"' + (Join-Path $Raiz 'dev\router.php') + '"'))
Start-Process -FilePath $php -ArgumentList ($argsServidor -join ' ') -WorkingDirectory $Raiz -WindowStyle Minimized
$noAr = $false
for ($i = 0; $i -lt 20; $i++) {
    Start-Sleep -Milliseconds 500
    try { $r = Invoke-WebRequest "$url/MVC/Controller/authController.class.php?command=sessao" -UseBasicParsing -TimeoutSec 2; if ($r.StatusCode -eq 200) { $noAr = $true; break } } catch { }
}
if (-not $noAr) { Falha "O servidor nao respondeu em $url. Veja a janela minimizada do PHP." }
Ok 'Site no ar. Para parar, feche a janela minimizada do PHP.'

# ---------- 5. Abrir tudo ----------
Passo 'Abrindo o navegador e o VS Code'
Start-Process "$url/entrar"
if (Get-Command code -ErrorAction SilentlyContinue) { & code $Raiz } else { Write-Host '    VS Code nao encontrado no PATH. Abra a pasta manualmente.' -ForegroundColor Yellow }

Write-Host ''
Write-Host '================ PRONTO ================' -ForegroundColor Green
if (Test-Path $acesso) { Get-Content $acesso | ForEach-Object { Write-Host "  $_" } }
Write-Host '  Logs ao vivo: entre como admin e abra Logs no menu (ou veja logs/app.log).'
Write-Host '  Crie tambem uma conta de jogador pelo site para testar.'
