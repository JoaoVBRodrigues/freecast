import { chromium, expect as playwrightExpect } from '@playwright/test';
import { spawn, spawnSync } from 'node:child_process';
import { createHash, randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { existsSync, mkdirSync, readFileSync, realpathSync } from 'node:fs';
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
let stage = 'restore target validation';
let browser, server;

async function session() {
    const context = await browser.newContext({ baseURL: origin, viewport: { width: 1100, height: 740 } });
    await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    await context.routeWebSocket('**/*', socket => socket.close());
    return context;
}

async function login(context, email) {
    const page = await context.newPage();
    await page.goto('/login');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('Mesa2026!');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Início' })).toBeVisible();
    return page;
}

try {
    if (!runId || !mediaPath || existsSync(join(root, 'public', 'hot'))) {
        throw new Error('A restored disk and compiled assets are required');
    }
    const work = join(testingRoot, `cycle5-restore-${runId}`);
    const media = realpathSync(join(work, 'restored'));
    if (media !== realpathSync(mediaPath) || media !== join(realpathSync(testingRoot), `cycle5-restore-${runId}`, 'restored')) {
        throw new Error('The restored disk changed location');
    }
    const settings = new Map();
    for (const line of readFileSync(join(root, '.env'), 'utf8').split(/\r?\n/)) {
        const match = /^(APP_KEY|DB_HOST|DB_PORT|DB_USERNAME|DB_PASSWORD)=(.*)$/.exec(line);
        if (match) settings.set(match[1], match[2].trim().replace(/^(['"])(.*)\1$/, '$2'));
    }
    if (settings.get('DB_HOST') !== '127.0.0.1' || settings.get('DB_PORT') !== '5434'
        || settings.get('DB_USERNAME') !== 'freecast' || !settings.get('APP_KEY') || !settings.get('DB_PASSWORD')) {
        throw new Error('Local PostgreSQL and a preserved key are required');
    }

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

    stage = 'restored connection and fixture verification';
    const router = join(root, 'scripts', 'restore-smoke-router.php');
    const preflight = spawnSync('php', [router], { cwd: root, env, encoding: 'utf8', timeout: 15_000, windowsHide: true });
    if (preflight.status !== 0) throw new Error('Restore preflight failed');
    const { room_id: room, map_id: map, asset_id: asset, sha256 } = JSON.parse(preflight.stdout);
    if (![room, map, asset].every(id => Number.isSafeInteger(Number(id)) && Number(id) > 0) || !/^[a-f0-9]{64}$/.test(sha256)) {
        throw new Error('Fixture identity is invalid');
    }

    stage = 'loopback HTTP listener';
    server = spawn('php', ['-S', '127.0.0.1:8016', router], { cwd: join(root, 'public'), env, stdio: 'ignore', windowsHide: true });
    let serverError;
    server.once('error', error => { serverError = error; });
    let ready = false;
    for (let i = 0; i < 40 && !serverError && server.exitCode === null; i++) {
        const response = await fetch(`${origin}/up`, { redirect: 'manual', signal: AbortSignal.timeout(500) }).catch(() => null);
        if (response?.ok && response.headers.get('x-freecast-restore-run') === nonce) {
            ready = true;
            break;
        }
        await delay(250);
    }
    if (!ready) throw new Error('The restored application did not identify itself');

    stage = 'master login and restored room';
    browser = await chromium.launch();
    const masterSession = await session();
    const master = await login(masterSession, 'mestre@freecast.test');
    const roomPath = `/mesas/${room}`;
    const mapPath = `${roomPath}/mapas/${map}`;
    const assetPath = `${roomPath}/recursos/${asset}`;
    const roomOpen = await master.goto(roomPath);
    if (roomOpen?.headers()['x-freecast-restore-run'] !== nonce) throw new Error('Unexpected HTTP server');
    await expect(master.getByRole('button', { name: 'Aurora 4A', exact: true })).toBeVisible();

    stage = 'map, linked token and restored media';
    await master.getByRole('link', { name: 'Mapas e biblioteca', exact: true }).click();
    await master.getByRole('link', { name: 'Abrir mapa Campo 4A', exact: true }).click();
    await expect(master).toHaveURL(`${origin}${mapPath}`);
    const inspector = master.getByRole('button', { name: 'Propriedades e itens do mapa', exact: true });
    if (await inspector.getAttribute('aria-expanded') !== 'true') await inspector.click();
    await expect(master.locator('.map-object-list')).toContainText('Aurora 4A · PV 9/20');
    await expect(master.locator('canvas').first()).toBeVisible();
    const image = await masterSession.request.get(assetPath, { maxRedirects: 0 });
    if (image.status() !== 200 || !image.headers()['content-type']?.startsWith('image/png')
        || createHash('sha256').update(await image.body()).digest('hex') !== sha256) {
        throw new Error('Restored PNG response mismatch');
    }

    stage = 'restored map reload';
    await master.reload();
    if (await inspector.getAttribute('aria-expanded') !== 'true') await inspector.click();
    await expect(master.locator('.map-object-list')).toContainText('Aurora 4A · PV 9/20');
    stage = 'restored map evidence';
    await master.screenshot({ path: join(testingRoot, `cycle6-restored-map-${runId}.png`) });
    await masterSession.close();

    stage = 'guest media and observer login on restored application';
    const observerSession = await session();
    const denied = await observerSession.request.get(assetPath, { headers: { Accept: 'application/json' }, maxRedirects: 0 });
    if (denied.status() !== 401) throw new Error('Guest media access did not require authentication');
    const loginPage = await observerSession.request.get('/login', { maxRedirects: 0 });
    const token = (await observerSession.cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
    if (!loginPage.ok() || !token) throw new Error('The observer did not receive a CSRF token');
    const signedIn = await observerSession.request.post('/login', {
        data: { email: 'convidada@freecast.test', password: 'Mesa2026!', remember: false },
        headers: { 'X-XSRF-TOKEN': decodeURIComponent(token.value) },
        maxRedirects: 0,
    });
    stage = `restored observer login response (HTTP ${signedIn.status()})`;
    if (signedIn.status() !== 302) throw new Error('Observer did not authenticate');
    stage = 'restored observer projection';
    const sheet = await observerSession.request.get(`${roomPath}/personagens`, { headers: { Accept: 'application/json' }, maxRedirects: 0 });
    const projection = await sheet.text();
    if (!sheet.ok() || !projection.includes('Aurora 4A') || projection.includes('SEGREDO-PRIVADO-4A') || projection.includes('NPC-OCULTO-4A')) {
        throw new Error('Observer projection is unsafe');
    }
    console.log(JSON.stringify({ restoredRoomOpened: true, restoredMapOpened: true, linkedTokenAfterReload: true, mediaSha256Matched: true, observerAndGuestRestricted: true }));
} catch {
    console.error(`Restored campaign smoke failed during ${stage}.`);
    process.exitCode = 1;
} finally {
    try {
        await browser?.close();
    } finally {
        if (server?.pid && server.exitCode === null && server.signalCode === null) {
            const exited = once(server, 'exit');
            server.kill();
            await exited;
        }
    }
}
