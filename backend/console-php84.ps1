param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]] $ConsoleArgs
)

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$console = Join-Path $root 'bin\console'
& (Join-Path $root 'php84.ps1') $console @ConsoleArgs
exit $LASTEXITCODE
