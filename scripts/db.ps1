<#
    BODA STORE - local portable MariaDB control script.
    Usage:  .\scripts\db.ps1 start | stop | status | cli
#>
param([Parameter(Position = 0)][ValidateSet('start', 'stop', 'status', 'cli')][string]$Action = 'status')

$Root    = Split-Path -Parent $PSScriptRoot
$MariaDb = Join-Path $Root '_db\mariadb-11.4.5-winx64\bin'
$DataDir = Join-Path $Root '_db\data'
$Defaults = Join-Path $DataDir 'my.ini'

# Credentials come from the git-ignored .env file, never from this script.
function Get-EnvValue([string]$Name) {
    $line = Get-Content (Join-Path $Root '.env') | Where-Object { $_ -match "^$Name=" } | Select-Object -First 1
    if ($line) { ($line -split '=', 2)[1].Trim('"') } else { '' }
}

function Test-DbUp {
    (Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -WarningAction SilentlyContinue).TcpTestSucceeded
}

switch ($Action) {
    'start' {
        if (Test-DbUp) { Write-Output 'MariaDB already running on 127.0.0.1:3306'; break }
        Start-Process -FilePath (Join-Path $MariaDb 'mariadbd.exe') `
            -ArgumentList "--defaults-file=`"$Defaults`"", "--datadir=`"$DataDir`"", '--port=3306' `
            -WindowStyle Hidden
        for ($i = 0; $i -lt 30; $i++) {
            Start-Sleep -Milliseconds 500
            if (Test-DbUp) { Write-Output 'MariaDB started on 127.0.0.1:3306'; break }
        }
        if (-not (Test-DbUp)) { Write-Error 'MariaDB failed to start. See _db\mariadb-error.log' }
    }
    'stop' {
        # MYSQL_PWD keeps the password out of the process list.
        $env:MYSQL_PWD = Get-EnvValue 'DB_ROOT_PASSWORD'
        & (Join-Path $MariaDb 'mariadb-admin.exe') -u root -h 127.0.0.1 -P 3306 shutdown
        Remove-Item Env:MYSQL_PWD
        Write-Output 'MariaDB stopped'
    }
    'status' {
        if (Test-DbUp) { Write-Output 'MariaDB is RUNNING on 127.0.0.1:3306' } else { Write-Output 'MariaDB is STOPPED' }
    }
    'cli' {
        $env:MYSQL_PWD = Get-EnvValue 'DB_PASSWORD'
        & (Join-Path $MariaDb 'mariadb.exe') -u (Get-EnvValue 'DB_USERNAME') -h 127.0.0.1 -P 3306 (Get-EnvValue 'DB_DATABASE')
        Remove-Item Env:MYSQL_PWD
    }
}
