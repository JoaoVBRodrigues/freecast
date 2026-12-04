param([switch]$ServicesStopped, [switch]$FunctionalSmoke)

# Run after the isolated browser, HTTP, Reverb and queue processes have stopped.
# This rehearsal copies only freecast_test and the isolated Playwright private disk.
$ErrorActionPreference = 'Stop'
if (-not $ServicesStopped) { throw 'Stop the isolated Freecast services before running this rehearsal with -ServicesStopped.' }

$sourceDatabase = 'freecast_test'
$container = 'freecast-postgres-1'
$databaseUser = 'freecast'
$runId = [guid]::NewGuid().ToString('N')
$targetDatabase = "freecast_restore_c5_$runId"
$archiveDirectory = "/tmp/freecast-cycle5-$runId"
$archive = "$archiveDirectory/database.dump"

$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).ProviderPath
$testingRoot = Join-Path $projectRoot 'storage/app/testing'
$privateSource = Join-Path $testingRoot 'browser-4a-private'
$workDirectory = Join-Path $testingRoot "cycle5-restore-$runId"

foreach ($relativePath in @('storage', 'storage/app', 'storage/app/testing', 'storage/app/testing/browser-4a-private')) {
    $directory = Get-Item -LiteralPath (Join-Path $projectRoot $relativePath) -Force
    if (-not $directory.PSIsContainer -or ($directory.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'The rehearsal requires a regular, isolated private storage directory.'
    }
}

function Invoke-RestoreDocker {
    param([string]$Step, [string[]]$Arguments, [string]$StandardInput)

    # PostgreSQL can include source rows and hashes in stderr. Return only step and status on failure.
    $ErrorActionPreference = 'Continue'
    if ($PSBoundParameters.ContainsKey('StandardInput')) {
        $output = $StandardInput | & docker exec -i $container @Arguments 2>$null
    } else {
        $output = & docker exec $container @Arguments 2>$null
    }
    if ($LASTEXITCODE -ne 0) { throw "$Step failed (exit $LASTEXITCODE)." }
    $output
}

function Read-DatabaseManifest {
    param([string]$Database)

    # Row ordering is canonical. Sequence positions and is_called are checked separately.
    $sql = @'
SELECT format(
  'SELECT %L, count(*), md5(coalesce(string_agg(row_hash, '''' ORDER BY row_hash), '''')) FROM (SELECT md5(to_jsonb(source)::text) AS row_hash FROM %I.%I AS source) AS hashed_rows',
  'table:' || table_name, table_schema, table_name)
FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name
\gexec
SELECT format('SELECT %L, last_value, is_called FROM %I.%I', 'sequence:' || sequencename, schemaname, sequencename)
FROM pg_sequences
WHERE schemaname = 'public'
ORDER BY sequencename
\gexec
'@
    Invoke-RestoreDocker -Step 'Database fingerprint' -Arguments @('psql', '-X', '-A', '-t', '-q', '-v', 'ON_ERROR_STOP=1', '-U', $databaseUser, '-d', $Database) -StandardInput $sql
}

function Read-PrivateFileManifest {
    param([string]$Directory)

    $resolved = (Resolve-Path -LiteralPath $Directory).ProviderPath
    $entries = @(Get-ChildItem -LiteralPath $resolved -Force -Recurse)
    if ($entries | Where-Object { $_.Attributes -band [IO.FileAttributes]::ReparsePoint }) {
        throw 'Linked files or directories are outside the storage rehearsal scope.'
    }
    $entries | Where-Object { -not $_.PSIsContainer } | Sort-Object FullName | ForEach-Object {
        $relative = $_.FullName.Substring($resolved.Length + 1)
        $hash = (Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash
        "$relative|$($_.Length)|$hash"
    }
}

$connectionSql = "SELECT current_database() || ':' || count(*) FROM pg_stat_activity WHERE datname = current_database() AND pid <> pg_backend_pid();"
$connectionArguments = @('psql', '-X', '-A', '-t', '-q', '-v', 'ON_ERROR_STOP=1', '-U', $databaseUser, '-d', $sourceDatabase, '-c', $connectionSql)
if ((Invoke-RestoreDocker -Step 'Source isolation check' -Arguments $connectionArguments) -ne "$($sourceDatabase):0") {
    throw 'Other PostgreSQL sessions are still connected to freecast_test.'
}

$sourceFiles = @(Read-PrivateFileManifest $privateSource)
if ($sourceFiles.Count -eq 0) { throw 'Run the browser acceptance with synthetic uploads before rehearsing private storage restore.' }
$sourceManifest = @(Read-DatabaseManifest $sourceDatabase)
$tableRows = @($sourceManifest | Where-Object { $_.StartsWith('table:') })
if ($tableRows.Count -eq 0) { throw 'The isolated test database has no application tables.' }

$targetCreated = $false
$archiveCreated = $false
$workCreated = $false
$functionalSmokePassed = $false
try {
    $null = Invoke-RestoreDocker -Step 'Archive directory creation' -Arguments @('mkdir', '-m', '700', $archiveDirectory)
    $archiveCreated = $true
    $null = Invoke-RestoreDocker -Step 'PostgreSQL backup' -Arguments @('pg_dump', '-Fc', '--no-owner', '--no-acl', '-U', $databaseUser, '-d', $sourceDatabase, '-f', $archive)
    $null = Invoke-RestoreDocker -Step 'Archive catalog check' -Arguments @('pg_restore', '--list', $archive)
    $null = Invoke-RestoreDocker -Step 'Disposable database creation' -Arguments @('createdb', '-U', $databaseUser, '-T', 'template0', $targetDatabase)
    $targetCreated = $true
    $null = Invoke-RestoreDocker -Step 'PostgreSQL restore' -Arguments @('pg_restore', '--exit-on-error', '--no-owner', '--no-privileges', '-U', $databaseUser, '-d', $targetDatabase, $archive)
    $targetManifest = @(Read-DatabaseManifest $targetDatabase)
    if ($targetManifest.Count -eq 0 -or (Compare-Object $sourceManifest $targetManifest -CaseSensitive)) {
        throw 'Restored database differs in tables, rows, content, or sequence positions.'
    }

    $null = New-Item -ItemType Directory -Path $workDirectory
    $workCreated = $true
    $backupDisk = Join-Path $workDirectory 'backup'
    $restoredDisk = Join-Path $workDirectory 'restored'
    Copy-Item -LiteralPath $privateSource -Destination $backupDisk -Recurse
    Copy-Item -LiteralPath $backupDisk -Destination $restoredDisk -Recurse
    $backupFiles = @(Read-PrivateFileManifest $backupDisk)
    $restoredFiles = @(Read-PrivateFileManifest $restoredDisk)
    if ($backupFiles.Count -eq 0 -or $restoredFiles.Count -eq 0 -or
        (Compare-Object $sourceFiles $backupFiles -CaseSensitive) -or (Compare-Object $sourceFiles $restoredFiles -CaseSensitive)) {
        throw 'Restored private storage differs in file paths, sizes or SHA-256 hashes.'
    }

    if ($FunctionalSmoke) {
        # Let the source verification run even when the child reports an assertion failure.
        $PSNativeCommandUseErrorActionPreference = $false
        & node (Join-Path $PSScriptRoot 'smoke-restored-campaign.mjs') $targetDatabase $restoredDisk
        $functionalSmokePassed = $LASTEXITCODE -eq 0
    }

    if ((Invoke-RestoreDocker -Step 'Final source isolation check' -Arguments $connectionArguments) -ne "$($sourceDatabase):0" -or
        (Compare-Object $sourceManifest @(Read-DatabaseManifest $sourceDatabase) -CaseSensitive) -or
        (Compare-Object $sourceFiles @(Read-PrivateFileManifest $privateSource) -CaseSensitive)) {
        throw 'The synthetic source changed during backup or restore.'
    }
} finally {
    $cleanupErrors = @()
    if ($targetCreated) {
        try { $null = Invoke-RestoreDocker -Step 'Disposable database cleanup' -Arguments @('dropdb', '-U', $databaseUser, $targetDatabase) }
        catch { $cleanupErrors += "Disposable database $targetDatabase" }
    }
    if ($archiveCreated) {
        try {
            $null = Invoke-RestoreDocker -Step 'Archive cleanup' -Arguments @('rm', '-f', $archive)
            $null = Invoke-RestoreDocker -Step 'Archive directory cleanup' -Arguments @('rmdir', $archiveDirectory)
        } catch { $cleanupErrors += "Container temporary directory $archiveDirectory" }
    }
    if ($workCreated) {
        try {
            $resolvedWork = Get-Item -LiteralPath $workDirectory -Force
            $resolvedTesting = (Resolve-Path -LiteralPath $testingRoot).ProviderPath
            if ($resolvedWork.Parent.FullName -cne $resolvedTesting -or $resolvedWork.Name -cne "cycle5-restore-$runId" -or
                ($resolvedWork.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
                throw 'Unexpected cleanup path.'
            }
            Remove-Item -LiteralPath $resolvedWork.FullName -Recurse -Force
        } catch { $cleanupErrors += "Local temporary directory cycle5-restore-$runId" }
    }
    if ($cleanupErrors.Count) { throw ('Check cleanup of: ' + ($cleanupErrors -join ', ')) }
}

[pscustomobject]@{
    source = $sourceDatabase
    tables = $tableRows.Count
    rows = [long](($tableRows | ForEach-Object { [long]($_.Split('|')[1]) } | Measure-Object -Sum).Sum)
    sequences = @($sourceManifest | Where-Object { $_.StartsWith('sequence:') }).Count
    privateFiles = $sourceFiles.Count
    databaseFingerprintMatched = $true
    privateSha256Matched = $true
    sourceUnchanged = $true
    functionalSmokePassed = $functionalSmokePassed
    disposableCopiesRemoved = $true
} | ConvertTo-Json -Compress

if ($FunctionalSmoke -and -not $functionalSmokePassed) {
    throw 'The data was restored and checked, but the application smoke did not pass.'
}
