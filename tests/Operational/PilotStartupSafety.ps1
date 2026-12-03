$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$launcher = Join-Path $project 'scripts/Start-Pilot.ps1'

function Assert-Refused {
    param([hashtable]$Options, [string]$Expected)

    try {
        & $launcher @Options
    } catch {
        if ($_.Exception.Message -notlike "$Expected*") { throw }
        Write-Output "PASS $Expected"
        return
    }
    throw "Expected preflight refusal: $Expected"
}

Assert-Refused -Options @{} -Expected 'Choose -PreflightOnly'
Assert-Refused -Options @{ PreflightOnly = $true; AllowPublicTunnel = $true } -Expected 'Choose -PreflightOnly'
Assert-Refused -Options @{ AllowPublicTunnel = $true } -Expected 'Provide the individual email addresses'
Assert-Refused -Options @{ AllowPublicTunnel = $true; AllowedEmail = @('*@example.test') } -Expected 'Provide the individual email addresses'
Assert-Refused -Options @{ AllowPublicTunnel = $true; UseTestDatabase = $true; AllowedEmail = @('synthetic@example.test') } -Expected 'The shared validation database'

$scratch = Join-Path $project ('storage/app/testing/pilot-startup-safety-' + [guid]::NewGuid().ToString('N'))
$scratchScripts = New-Item -ItemType Directory -Path (Join-Path $scratch 'scripts')
$launcher = Join-Path $scratchScripts.FullName 'Start-Pilot.ps1'
$fixture = Join-Path $scratch '.env'
try {
    Copy-Item -LiteralPath (Join-Path $project 'scripts/Start-Pilot.ps1') -Destination $launcher
    @('DB_HOST=127.0.0.1', 'DB_PORT=5434', 'DB_DATABASE=freecast') | Set-Content -LiteralPath $fixture -Encoding ASCII
    Assert-Refused -Options @{ PreflightOnly = $true } -Expected 'Choose the isolated checkout with freecast_beta'
} finally {
    foreach ($path in @($fixture, $launcher, $scratchScripts.FullName, $scratch)) {
        if (Test-Path -LiteralPath $path) { Remove-Item -LiteralPath $path }
    }
}
