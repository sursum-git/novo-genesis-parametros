param(
    [string] $NewPhpDir = 'C:\Users\tasil\php-8.4',
    [string] $OldPhpDir = 'C:\php-8.2.29'
)

$ErrorActionPreference = 'Stop'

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

$entries = New-Object System.Collections.Generic.List[string]
$entries.Add($NewPhpDir)

foreach ($entry in (Normalize-PathEntries ([Environment]::GetEnvironmentVariable('Path', 'User')))) {
    if ((Test-SamePath $entry $NewPhpDir) -or (Test-SamePath $entry $OldPhpDir)) {
        continue
    }

    $entries.Add($entry)
}

$updatedUserPath = ($entries | Select-Object -Unique) -join ';'
[Environment]::SetEnvironmentVariable('Path', $updatedUserPath, 'User')
$env:PATH = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + $updatedUserPath

Write-Host 'PATH do usuario atualizado para PHP 8.4.'
Write-Host 'Feche e abra um novo PowerShell, depois rode: php -v'
Write-Host 'Se o sistema continuar resolvendo para o PHP 8.2, o PATH da maquina ainda esta com precedencia e voce precisara do script administrativo.'
