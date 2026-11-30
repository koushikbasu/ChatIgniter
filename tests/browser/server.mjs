import { mkdtempSync, mkdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { spawn, spawnSync } from 'node:child_process';

const directory = mkdtempSync(join(tmpdir(), 'chatigniter-browser-'));
mkdirSync(join(directory, 'sessions'));
const env = {
    ...process.env,
    CHATIGNITER_TEST_DIRECTORY: directory,
    CI_ENVIRONMENT: 'production',
    LLM_PROVIDER: 'webiq',
    GUEST_QUERY_LIMIT: '1',
    OPENROUTER_API_KEY: '',
    HUGGINGFACE_API_KEY: '',
    WEBIQ_AGENT_ENABLED: 'false',
    SUPERADMIN_EMAIL: 'release-admin@example.test',
    SUPERADMIN_PASSWORD: 'Synthetic-admin-password-123',
    'app.baseURL': 'http://127.0.0.1:8082/',
    'app.forceGlobalSecureRequests': 'false',
    'database.default.database': join(directory, 'chat.sqlite'),
    'database.default.DBDriver': 'SQLite3',
    'session.savePath': join(directory, 'sessions'),
    'cookie.secure': 'false',
    'cache.handler': 'dummy',
    'logger.threshold': '0',
};

const cleanup = () => rmSync(directory, { recursive: true, force: true });
process.on('exit', cleanup);
for (const args of [
    ['tests/browser/bootstrap.php', 'migrate'],
    ['tests/browser/bootstrap.php', 'db:seed', 'SuperAdminSeeder'],
]) {
    const result = spawnSync('php', args, { env, stdio: 'inherit' });
    if (result.error) throw result.error;
    if (result.status !== 0) process.exit(result.status ?? 1);
}

const server = spawn('php', [
    '-S', '127.0.0.1:8082', '-t', 'public',
    'tests/browser/bootstrap.php',
], { env, stdio: 'inherit' });

server.on('error', error => {
    console.error(error);
    process.exitCode = 1;
});
server.on('exit', code => process.exit(code ?? 0));
for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => server.kill(signal));
}
