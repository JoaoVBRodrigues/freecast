import { chromium, expect as playwrightExpect } from '@playwright/test';
import { spawn, spawnSync } from 'node:child_process';
import { createHash, randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { appendFileSync, existsSync, mkdirSync, readFileSync, realpathSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const expect = playwrightExpect.configure({ timeout: 15_000 });
const origin = 'http://127.0.0.1:8016';
const root = dirname(dirname(fileURLToPath(import.meta.url)));
const [database, mediaPath] = process.argv.slice(2);
const runId = /^freecast_restore_c5_([a-f0-9]{32})$/.exec(database ?? '')?.[1];
const testingRoot = join(root, 'storage', 'app', 'testing');
const nonce = randomBytes(16).toString('hex');
let evidence, browser, server;

class CheckFailure extends Error {}

function verify(condition, description) {
    if (!condition) throw new CheckFailure(description);
}

async function check(name, context, path, action) {
    const record = { check: name, context, url: path ? origin + path : null, status: null };
    const started = Date.now();
    try {
        const result = await action(record);
        record.result = 'pass';
        return result;
    } catch (error) {
        record.result = 'fail';
        record.error = error instanceof CheckFailure ? error.message : error.name;
        throw error;
    } finally {
        record.durationMs = Date.now() - started;
        const line = JSON.stringify(record);
        if (evidence) appendFileSync(evidence, line + '\n');
        console.log(line);
    }
}

function identify(response, record, expectedStatus = 200) {
    record.status = response?.status() ?? null;
    verify(response?.headers()['x-freecast-restore-run'] === nonce, 'The response did not identify the restored application');
    verify(record.status === expectedStatus, `Expected HTTP ${expectedStatus}`);
}

function restoreServerCommand(router, work, env) {
    const phpDirectory = process.env.PHP_PATH ? dirname(process.env.PHP_PATH) : null;
    const apacheDirectory = phpDirectory ? join(dirname(phpDirectory), 'apache') : null;
    const httpd = apacheDirectory ? join(apacheDirectory, 'bin', 'httpd.exe') : null;
    if (process.platform !== 'win32' || !httpd || !existsSync(httpd) || !existsSync(join(phpDirectory, 'php8apache2_4.dll'))) {
        return { command: 'php', args: ['-S', '127.0.0.1:8016', router], server: 'php-cli' };
    }

    const shortPath = spawnSync(process.env.ComSpec ?? 'cmd.exe', [
        '/d', '/c', 'for %I in ("%FREECAST_RESTORE_PROJECT%") do @echo %~sI',
    ], { env: { ...env, FREECAST_RESTORE_PROJECT: root }, encoding: 'utf8', timeout: 5_000, windowsHide: true, windowsVerbatimArguments: true });
    const publicRoot = shortPath.stdout?.trim().replaceAll('\\', '/');
    verify(shortPath.status === 0 && /^[\x20-\x7e]+$/.test(publicRoot)
        && realpathSync.native(publicRoot) === realpathSync.native(root), 'The local Apache requires an ASCII path to the project');
    const config = join(work, 'httpd.conf');
    const asciiWork = `${publicRoot}/storage/app/testing/cycle5-restore-${runId}`;
    const php = phpDirectory.replaceAll('\\', '/');
    const apache = apacheDirectory.replaceAll('\\', '/');
    writeFileSync(config, `ServerRoot "${apache}"
Listen 127.0.0.1:8016
ServerName 127.0.0.1:8016
PidFile "${asciiWork}/httpd.pid"
ErrorLog "${asciiWork}/apache-error.log"
LogLevel warn
LoadFile "${php}/php8ts.dll"
LoadFile "${php}/libpq.dll"
LoadFile "${php}/libsqlite3.dll"
LoadModule authz_core_module "${apache}/modules/mod_authz_core.so"
LoadModule authz_host_module "${apache}/modules/mod_authz_host.so"
LoadModule dir_module "${apache}/modules/mod_dir.so"
LoadModule mime_module "${apache}/modules/mod_mime.so"
LoadModule rewrite_module "${apache}/modules/mod_rewrite.so"
LoadModule php_module "${php}/php8apache2_4.dll"
TypesConfig "${apache}/conf/mime.types"
PHPIniDir "${php}"
php_admin_value auto_prepend_file "${publicRoot}/scripts/restore-smoke-router.php"
<FilesMatch "\\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
<Directory />
    AllowOverride None
    Require all denied
</Directory>
DocumentRoot "${publicRoot}/public"
<Directory "${publicRoot}/public">
    Options FollowSymLinks
    AllowOverride All
    Require local
</Directory>
DirectoryIndex index.php
`);
    return { command: httpd, args: ['-X', '-f', `${asciiWork}/httpd.conf`], server: 'apache' };
}

async function startServer(restoreServer, env, record) {
    let failed = false;
    record.server = restoreServer.server;
    server = spawn(restoreServer.command, restoreServer.args, {
        cwd: join(root, 'public'), env, stdio: 'ignore', windowsHide: true,
    });
    server.once('error', () => { failed = true; });
    for (let attempt = 0; attempt < 40 && !failed && server.exitCode === null; attempt++) {
        const response = await fetch(`${origin}/up`, { redirect: 'manual', signal: AbortSignal.timeout(500) }).catch(() => null);
        record.status = response?.status ?? null;
        if (response?.ok && response.headers.get('x-freecast-restore-run') === nonce) return;
        await delay(250);
    }
    throw new CheckFailure('The isolated listener did not become ready');
}

async function stopServer() {
    if (!server?.pid || server.exitCode !== null || server.signalCode !== null) return;
    const exited = once(server, 'exit');
    server.kill();
    await exited;
}

async function session() {
    const context = await browser.newContext({
        baseURL: origin, viewport: { width: 1100, height: 740 }, serviceWorkers: 'block',
    });
    await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    await context.routeWebSocket('**/*', socket => socket.close());
    return context;
}

async function login(context, role, email) {
    const page = await context.newPage();
    page.setDefaultTimeout(15_000);
    page.setDefaultNavigationTimeout(15_000);
    await check('login_form_and_csrf_cookies', role, '/login', async record => {
        verify((await context.cookies()).length === 0, 'The browser profile started with cookies');
        identify(await page.goto('/login', { waitUntil: 'commit' }), record);
        const cookies = await context.cookies(origin);
        verify(cookies.some(cookie => cookie.name === 'XSRF-TOKEN'), 'The login form did not issue a CSRF cookie');
        verify(cookies.some(cookie => cookie.name === 'freecast_restore_smoke' && cookie.httpOnly), 'The restored session cookie is missing');
    });
    await check('login_submission', role, '/login', async record => {
        await page.getByLabel('E-mail').fill(email);
        await page.getByLabel('Senha', { exact: true }).fill('Mesa2026!');
        const [response] = await Promise.all([
            page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname === '/login'),
            page.getByRole('button', { name: 'Entrar', exact: true }).click(),
        ]);
        identify(response, record, 302);
        const location = new URL(response.headers().location ?? '/login', origin);
        verify(location.origin === origin && location.pathname === '/', 'Login did not redirect to the authenticated dashboard');
    });
    await check('authenticated_dashboard', role, '/', async () => {
        await expect(page.getByRole('heading', { name: 'Início', exact: true })).toBeVisible();
    });
    return page;
}

async function openRoom(page, role, roomPath) {
    await check('campaign', role, roomPath, async record => {
        identify(await page.goto(roomPath, { waitUntil: 'commit' }), record);
        await expect(page.getByRole('link', { name: /^Mesa: Parte4A / })).toBeVisible();
    });
}

async function verifyLinkedToken(page) {
    const inspector = page.getByRole('button', { name: 'Propriedades e itens do mapa', exact: true });
    if (await inspector.getAttribute('aria-expanded') !== 'true') await inspector.click();
    await expect(page.locator('.map-object-list')).toContainText('Aurora 4A · PV 9/20');
}

try {
    const { work, media, settings } = await check('restore_target_configuration', 'runner', null, () => {
        verify(runId && mediaPath, 'A disposable database and media directory are required');
        verify(!existsSync(join(root, 'public', 'hot')) && existsSync(join(root, 'public', 'build', 'manifest.json')),
            'Compiled assets must be available without a Vite dev server');
        const work = join(testingRoot, `cycle5-restore-${runId}`);
        const media = realpathSync(join(work, 'restored'));
        verify(media === realpathSync(mediaPath) && media === join(realpathSync(testingRoot), `cycle5-restore-${runId}`, 'restored'),
            'The restored disk changed location');
        evidence = join(testingRoot, `cycle7-restore-smoke-${runId}.jsonl`);

        const settings = new Map();
        for (const line of readFileSync(join(root, '.env'), 'utf8').split(/\r?\n/)) {
            const match = /^(APP_KEY|DB_HOST|DB_PORT|DB_USERNAME|DB_PASSWORD)=(.*)$/.exec(line);
            if (match) settings.set(match[1], match[2].trim().replace(/^(['"])(.*)\1$/, '$2'));
        }
        verify(settings.get('DB_HOST') === '127.0.0.1' && settings.get('DB_PORT') === '5434'
            && settings.get('DB_USERNAME') === 'freecast' && settings.get('APP_KEY') && settings.get('DB_PASSWORD'),
            'Local PostgreSQL and a preserved key are required');
        return { work, media, settings };
    });

    const runtime = join(work, 'runtime');
    for (const name of ['framework/cache', 'framework/sessions', 'framework/views', 'logs']) {
        mkdirSync(join(runtime, name), { recursive: true });
    }
    const env = {
        ...Object.fromEntries(['Path', 'PATH', 'SystemRoot', 'WINDIR', 'TEMP', 'TMP', 'PHPRC', 'PHP_INI_SCAN_DIR']
            .filter(name => process.env[name]).map(name => [name, process.env[name]])),
        ...Object.fromEntries(settings),
        APP_ENV: 'production', APP_DEBUG: 'false', APP_URL: origin, ASSET_URL: '', APP_MAINTENANCE_DRIVER: 'file',
        DB_DATABASE: database, DB_CONNECTION: 'pgsql', DB_URL: '',
        FREECAST_TEST_RUNTIME: '0', FREECAST_PRIVATE_ROOT: media, FREECAST_RESTORE_NONCE: nonce,
        LARAVEL_STORAGE_PATH: runtime, SESSION_DRIVER: 'file', SESSION_CONNECTION: '', SESSION_COOKIE: 'freecast_restore_smoke',
        SESSION_DOMAIN: '', SESSION_SECURE_COOKIE: 'false', CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync',
        BROADCAST_CONNECTION: 'null', LOG_CHANNEL: 'stderr', MAIL_MAILER: 'array',
    };

    const router = join(root, 'scripts', 'restore-smoke-router.php');
    const { room_id: room, map_id: map, asset_id: asset, sha256 } = await check('restored_database_disk_and_fixture', 'runner', null, () => {
        const preflight = spawnSync('php', [router], { cwd: root, env, encoding: 'utf8', timeout: 15_000, windowsHide: true });
        const problems = {
            2: 'Unsafe restore launch settings or a cached Laravel configuration',
            3: 'Laravel did not resolve the expected database, disk, key, origin or session settings',
            4: 'The restored database lacks the synthetic campaign, linked token or character with saved hit points',
            5: 'The synthetic PNG is missing from the restored disk',
            6: 'The restored campaign lacks one or more synthetic members',
        };
        verify(preflight.status === 0, problems[preflight.status] ?? `Restore preflight exit status ${preflight.status ?? 'unavailable'}`);
        const fixture = JSON.parse(preflight.stdout);
        verify([fixture.room_id, fixture.map_id, fixture.asset_id].every(id => Number.isSafeInteger(Number(id)) && Number(id) > 0)
            && /^[a-f0-9]{64}$/.test(fixture.sha256), 'Fixture identity is invalid');
        return fixture;
    });
    const restoreServer = await check('listener_configuration', 'runner', null, () => restoreServerCommand(router, work, env));
    await check('listener_ready', 'runner', '/up', record => startServer(restoreServer, env, record));
    browser = await check('chromium_launch', 'runner', null, () => chromium.launch());

    const roomPath = `/mesas/${room}`;
    const libraryPath = `${roomPath}/mapas`;
    const mapPath = `${libraryPath}/${map}`;
    const assetPath = `${roomPath}/recursos/${asset}`;
    const characterPath = `${roomPath}/personagens`;
    const masterSession = await session();
    const master = await login(masterSession, 'master', 'mestre@freecast.test');
    await openRoom(master, 'master', roomPath);

    await check('character_sheet', 'master', roomPath, async () => {
        await master.getByRole('button', { name: 'Aurora 4A', exact: true }).click();
        await expect(master.getByLabel('Anotações privadas')).toHaveValue('SEGREDO-PRIVADO-4A');
    });
    await check('saved_hit_points', 'master', roomPath, async () => {
        await expect(master.getByLabel('PV atual')).toHaveValue('9');
        await expect(master.getByLabel('PV máximo')).toHaveValue('20');
        await master.getByRole('button', { name: 'Fechar ficha', exact: true }).click();
    });
    await check('library', 'master', libraryPath, async record => {
        const [response] = await Promise.all([
            master.waitForResponse(response => new URL(response.url()).pathname === libraryPath),
            master.getByRole('link', { name: 'Mapas e biblioteca', exact: true }).click(),
        ]);
        identify(response, record);
        await expect(master.getByRole('heading', { name: 'Mapas e biblioteca', exact: true })).toBeVisible();
    });
    await check('map', 'master', mapPath, async record => {
        const [response] = await Promise.all([
            master.waitForResponse(response => new URL(response.url()).pathname === mapPath),
            master.getByRole('link', { name: 'Abrir mapa Campo 4A', exact: true }).click(),
        ]);
        identify(response, record);
        await expect(master).toHaveURL(`${origin}${mapPath}`);
        await expect(master.locator('canvas').first()).toBeVisible();
    });
    await check('linked_token', 'master', mapPath, () => verifyLinkedToken(master));
    const image = await check('served_png', 'master', assetPath, async record => {
        const response = await masterSession.request.get(assetPath, { maxRedirects: 0 });
        identify(response, record);
        verify(response.headers()['content-type']?.startsWith('image/png'), 'Asset was not served as PNG');
        return response.body();
    });
    await check('served_png_sha256', 'master', assetPath, record => {
        verify(createHash('sha256').update(image).digest('hex') === sha256, 'The served bytes differ from the restored file');
        record.sha256 = sha256;
    });
    await check('map_reload', 'master', mapPath, async record => {
        identify(await master.reload({ waitUntil: 'commit' }), record);
        await verifyLinkedToken(master);
        record.screenshot = `cycle7-restored-map-${runId}.png`;
        await master.screenshot({ path: join(testingRoot, record.screenshot) });
    });

    const playerSession = await session();
    try {
        const player = await login(playerSession, 'player', 'jogador@freecast.test');
        await openRoom(player, 'player', roomPath);
        await check('member_media_access', 'player', assetPath, async record => {
            identify(await playerSession.request.get(assetPath, { maxRedirects: 0 }), record);
        });
    } finally {
        await playerSession.close();
    }

    const observerSession = await session();
    try {
        await check('anonymous_media_denied', 'anonymous', assetPath, async record => {
            identify(await observerSession.request.get(assetPath, {
                headers: { Accept: 'application/json' }, maxRedirects: 0,
            }), record, 401);
        });
        // The unauthorized probe can issue an anonymous session cookie.
        await observerSession.clearCookies();
        const observer = await login(observerSession, 'observer', 'convidada@freecast.test');
        await openRoom(observer, 'observer', roomPath);
        const settingsPath = `${roomPath}/configuracoes`;
        await check('observer_administration_denied', 'observer', settingsPath, async record => {
            identify(await observerSession.request.get(settingsPath, {
                headers: { Accept: 'application/json' }, maxRedirects: 0,
            }), record, 403);
        });
        await check('observer_projection', 'observer', characterPath, async record => {
            const response = await observerSession.request.get(characterPath, {
                headers: { Accept: 'application/json' }, maxRedirects: 0,
            });
            identify(response, record);
            const { characters } = await response.json();
            const hero = characters.find(character => character.name === 'Aurora 4A');
            verify(hero?.hp_current === 9 && hero.hp_max === 20, 'The observer did not receive the current public character summary');
            verify(!Object.hasOwn(hero, 'notes') && !hero.can_edit, 'The observer received private character permissions or notes');
            verify(!characters.some(character => character.name === 'NPC-OCULTO-4A'), 'The observer received a hidden character');
        });
    } finally {
        await observerSession.close();
    }

    await check('listener_restart', 'runner', '/up', async record => {
        await stopServer();
        await startServer(restoreServer, env, record);
    });
    await check('existing_session_after_restart', 'master', mapPath, async record => {
        identify(await master.reload({ waitUntil: 'commit' }), record);
        await expect(master).toHaveURL(`${origin}${mapPath}`);
        await verifyLinkedToken(master);
    });
    await check('private_media_after_restart', 'master', assetPath, async record => {
        const response = await masterSession.request.get(assetPath, { maxRedirects: 0 });
        identify(response, record);
        verify(createHash('sha256').update(await response.body()).digest('hex') === sha256, 'The served PNG changed after restart');
        record.realtime = 'excluded_from_isolated_restore; browser WebSockets blocked';
    });
} catch {
    console.error('Restored campaign smoke failed. See the individual checkpoint results.');
    process.exitCode = 1;
} finally {
    try {
        await browser?.close();
    } finally {
        await stopServer();
    }
}
