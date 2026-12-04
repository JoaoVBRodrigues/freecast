param([Parameter(Mandatory=$true)][ValidateSet('Prepare', 'Build', 'Serve', 'Reverb', 'Worker', 'Browser', 'Browser4A', 'Browser4B', 'Browser4C', 'Browser4D', 'Visual4D', 'Regression4D', 'CrossMap4B', 'Regression4B', 'Realtime', 'VideoSheet', 'BrowserVideo', 'RegressionVideo', 'RealtimeVideo', 'BrowserBeta', 'BrowserArchive', 'RegressionBeta')][string]$Action)
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Use-Part4ATestEnvironment.ps1')
Set-Location $part4Root
if ($env:DB_DATABASE -ne 'freecast_test' -or $env:FREECAST_PRIVATE_ROOT -ne (Join-Path $part4Root 'storage/app/testing/browser-4a-private')) { throw 'Isolation is required.' }
& php (Join-Path $PSScriptRoot 'test-action.php') assert
if ($LASTEXITCODE -ne 0) { throw 'Runtime isolation check failed.' }
switch ($Action) {
    'Prepare' {
        & php (Join-Path $PSScriptRoot 'test-action.php') prepare
    }
    'Build' { npm.cmd run build -- --configLoader runner }
    'Serve' { & (Join-Path $PSScriptRoot 'Start-Part4ATestApache.ps1') }
    'Reverb' { php artisan reverb:start --host=127.0.0.1 --port=8084 }
    'Worker' { php artisan queue:work --tries=5 --timeout=20 --sleep=1 }
    'Browser' { npx.cmd playwright test tests/Browser/characters.spec.ts tests/Browser/rooms.spec.ts tests/Browser/maps.spec.ts }
    'Browser4C' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4c'; npx.cmd playwright test tests/Browser/dd2vtt.spec.ts }
    'Browser4D' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d'; npx.cmd playwright test tests/Browser/integrated.spec.ts }
    'BrowserBeta' {
        $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle7-beta'
        npx.cmd playwright test tests/Browser/beta-acceptance.spec.ts --workers=1
    }
    'BrowserArchive' {
        $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle7-portability'
        npx.cmd playwright test tests/Browser/campaign-archive.spec.ts --workers=1
    }
    'RegressionBeta' {
        $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle7-regression'
        $regressions = @(
            'characters', 'cycle2', 'cycle3', 'cycle4', 'cycle5', 'cycle5-library',
            'cycle5-groups', 'cycle5-macros', 'cycle6-library-markdown',
            'cycle6-roll-audiences', 'cycle6-room-administration'
        ) | ForEach-Object { "tests/Browser/$_.spec.ts" }
        npx.cmd playwright test @regressions --workers=1
    }
    'Visual4D' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-references'; npx.cmd playwright test tests/Browser/visual-references.spec.ts }
    'Regression4D' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-regression'; npx.cmd playwright test tests/Browser/rooms.spec.ts tests/Browser/maps.spec.ts tests/Browser/dd2vtt.spec.ts }
    'Browser4B' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4b'; npx.cmd playwright test tests/Browser/map-tools.spec.ts }
    'Regression4B' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4b-regression'; npx.cmd playwright test tests/Browser/characters.spec.ts tests/Browser/maps.spec.ts }
    'CrossMap4B' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4b-cross-map'; npx.cmd playwright test tests/Browser/map-tools.spec.ts --grep cross-map }
    'Browser4A' { npx.cmd playwright test tests/Browser/characters.spec.ts }
    'Realtime' { npx.cmd playwright test tests/Browser/realtime.spec.ts }
    'VideoSheet' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-video-sheet'; npx.cmd playwright test tests/Browser/character-sheet.spec.ts }
    'BrowserVideo' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/paridade-video'; npx.cmd playwright test tests/Browser/parity-video.spec.ts }
    'RealtimeVideo' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/paridade-video-realtime'; npx.cmd playwright test tests/Browser/realtime.spec.ts }
    'RegressionVideo' { $env:FREECAST_TEST_OUTPUT_DIR = 'test-results/paridade-video-regression'; npx.cmd playwright test tests/Browser/rooms.spec.ts tests/Browser/maps.spec.ts tests/Browser/characters.spec.ts tests/Browser/dd2vtt.spec.ts tests/Browser/map-tools.spec.ts tests/Browser/integrated.spec.ts tests/Browser/character-sheet.spec.ts }
}
if ($LASTEXITCODE -ne 0) { throw "Action $Action failed." }
