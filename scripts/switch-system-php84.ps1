param(
    [string] $NewPhpDir = 'C:\Users\tasil\php-8.4',
    [string] $OldPhpDir = 'C:\php-8.2.29'
)

$ErrorActionPreference = 'Stop'

function Test-IsAdministrator {
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object Security.Principal.WindowsPrincipal($identity)
    return $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function Normalize-PathEntries {
    param([string] $PathValue)

    if (-not $PathValue) {
        return @()
    }

    return $PathValue -split ';' | Where-Object { $_ }
}

function Test-SamePath {
    param(
        [string] $Left,
        [string] $Right
    )

    return $Left -ieq $Right
}

if (-not (Test-Path (Join-Path $NewPhpDir 'php.exe'))) {
    throw "PHP 8.4 nao encontrado em $NewPhpDir"
}

if (-not (Test-IsAdministrator)) {
    Write-Error "Este script precisa ser executado em um PowerShell aberto como administrador. Se voce nao quiser elevar, use scripts\\switch-user-php84.ps1."
    exit 1
}

$machinePath = [Environment]::GetEnvironmentVariable('Path', 'Machine')
if (-not $machinePath) {
    throw 'Nao foi possivel ler o PATH da maquina.'
}

$entries = New-Object System.Collections.Generic.List[string]
$foundNew = $false

foreach ($entry in (Normalize-PathEntries $machinePath)) {
    if (Test-SamePath $entry $OldPhpDir) {
        if (-not $foundNew) {
            $entries.Add($NewPhpDir)
            $foundNew = $true
        }
        continue
    }

    if (Test-SamePath $entry $NewPhpDir) {
        if (-not $foundNew) {
            $entries.Add($NewPhpDir)
            $foundNew = $true
        }
        continue
    }

    $entries.Add($entry)
}

if (-not $foundNew) {
    $entries.Insert(0, $NewPhpDir)
}

$updatedMachinePath = ($entries | Select-Object -Unique) -join ';'
[Environment]::SetEnvironmentVariable('Path', $updatedMachinePath, 'Machine')
$env:PATH = $updatedMachinePath + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')

Write-Host 'PATH da maquina atualizado para PHP 8.4.'
Write-Host 'Feche e abra um novo terminal, depois rode: php -v'
Write-Host 'PHP encontrado agora em:'
where.exe php
