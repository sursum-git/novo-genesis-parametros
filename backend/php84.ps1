param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]] $PhpArgs
)

$php84 = 'C:\Users\tasil\php-8.4\php.exe'

if (-not (Test-Path $php84)) {
    throw "PHP 8.4 nao encontrado em $php84"
}

& $php84 @PhpArgs
exit $LASTEXITCODE
