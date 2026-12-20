$ErrorActionPreference = 'Stop'
$adminDir = Join-Path $PSScriptRoot 'admin'
$runtime = Join-Path $PSScriptRoot '.local'
$php = 'C:/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe'
$renderer = Join-Path $PSScriptRoot 'landing/target/debug/landing-mebel.exe'
if (-not (Test-Path $php) -or -not (Test-Path $renderer)) {
    throw 'PHP Laragon atau binary Rust belum tersedia. Lihat README.md.'
}

$dotenv = Get-Content -LiteralPath (Join-Path $adminDir '.env')
$token = ($dotenv | Where-Object { $_ -match '^LANDING_PREVIEW_TOKEN=' } | Select-Object -First 1) -replace '^LANDING_PREVIEW_TOKEN=', ''
if (-not $token) { throw 'Atur LANDING_PREVIEW_TOKEN di admin/.env.' }

if (-not (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue)) {
    $mysqlDir = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64'
    Start-Process -FilePath "$mysqlDir/bin/mysqld.exe" -ArgumentList "--defaults-file=$mysqlDir/my.ini", '--bind-address=127.0.0.1' -WindowStyle Hidden -WorkingDirectory $mysqlDir
    & "$mysqlDir/bin/mysqladmin.exe" -h 127.0.0.1 -u root --wait=8 ping
    if ($LASTEXITCODE -ne 0) { throw 'MySQL belum siap.' }
}

New-Item -ItemType Directory -Path $runtime -Force | Out-Null
$env:LANDING_PREVIEW_TOKEN = $token
$env:LANDING_API_URL = 'http://127.0.0.1:8000'
$env:LANDING_BIND = '127.0.0.1:3000'

function Start-LocalService($HealthUrl, $Port, $Executable, $Arguments, $WorkingDirectory, $LogName) {
    try {
        $response = Invoke-WebRequest -UseBasicParsing -Uri $HealthUrl -TimeoutSec 2
        if ($response.StatusCode -eq 200) { return }
    } catch {
        if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) {
            throw "Port $Port sudah dipakai."
        }
    }
    $launch = @{
        FilePath = $Executable
        WorkingDirectory = $WorkingDirectory
        WindowStyle = 'Hidden'
        RedirectStandardOutput = (Join-Path $runtime "$LogName.out.log")
        RedirectStandardError = (Join-Path $runtime "$LogName.err.log")
    }
    if ($Arguments) { $launch.ArgumentList = $Arguments }
    Start-Process @launch
}

$router = '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
Start-LocalService 'http://127.0.0.1:8000/up' 8000 $php @('-d','upload_max_filesize=5M','-d','post_max_size=60M','-S','127.0.0.1:8000',$router) (Join-Path $adminDir 'public') 'laravel'
Start-LocalService 'http://127.0.0.1:3000/health' 3000 $renderer $null (Split-Path $renderer) 'rust'
Write-Output 'Panel admin: http://127.0.0.1:8000/admin'
Write-Output 'Katalog Mabel Furniture Nabire: http://127.0.0.1:3000/lp/mabel-furniture-nabire'
