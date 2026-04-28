param(
    [string] $BindAddress = '127.0.0.1',
    [int] $Port = 8090
)

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Push-Location $root
try {
    & (Join-Path $root 'php84.ps1') '-S' ("{0}:{1}" -f $BindAddress, $Port) '-t' 'public'
}
finally {
    Pop-Location
}

exit $LASTEXITCODE
