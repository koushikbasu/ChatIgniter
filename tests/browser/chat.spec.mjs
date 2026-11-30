import { test, expect } from '@playwright/test';
import { post, register, send } from './helpers.mjs';

test('chat UI persists separate conversations and exports Markdown', async ({ page }) => {
    await register(page);
    const first = await send(page, 'Hello, first conversation');
    expect(first.status).toBe('success');
    await expect(page.locator('.message-content').last()).toContainText('Offline demo');

    await page.getByRole('button', { name: 'New Chat' }).click();
    const second = await send(page, 'Hello, second conversation');
    expect(second.data.conversation_id).not.toBe(first.data.conversation_id);

    await page.reload();
    await expect(page.locator('.history-item')).toHaveCount(2);
    await page.locator('.history-item').filter({ hasText: 'first conversation' }).click();
    await expect(page.locator('.message-row.user')).toHaveText('Hello, first conversation');

    const downloadPromise = page.waitForEvent('download');
    await page.getByRole('link', { name: 'Export Chat' }).click();
    const download = await downloadPromise;
    expect(download.suggestedFilename()).toMatch(/\.md$/);
    const exported = await page.request.get('/chat/export');
    expect(await exported.text()).toContain('Hello, first conversation');
    expect(await exported.text()).toContain('Hello, second conversation');
});

test('HTTP boundary rejects missing CSRF, invalid input, and foreign conversations', async ({ page, browser }) => {
    await register(page);
    const saved = await post(page, '/chat/save-turn', {
        prompt: 'Private prompt', response: 'Private answer', provider: 'local_js',
    });
    const id = (await saved.json()).data.conversation_id;
    expect((await page.request.post('/chat/send', { data: { prompt: 'No token' } })).status()).toBe(403);
    expect((await post(page, '/chat/send', { prompt: ['invalid'] })).status()).toBe(422);
    expect((await post(page, '/chat/send', { prompt: 'Valid', provider: 'unknown' })).status()).toBe(422);
    expect((await post(page, '/chat/send', { prompt: 'Valid', provider: 'openrouter' })).status()).toBe(502);

    const other = await browser.newContext();
    try {
        const stranger = await other.newPage();
        await register(stranger);
        const thread = await stranger.request.get(`/chat/thread/${id}`);
        expect((await thread.json()).messages).toEqual([]);
        const append = await post(stranger, '/chat/save-turn', {
            prompt: 'Injected prompt', response: 'Injected answer', provider: 'local_js', conversation_id: id,
        });
        expect(append.status()).toBe(404);
    } finally {
        await other.close();
    }
    expect((await (await page.request.get(`/chat/thread/${id}`)).json()).messages).toHaveLength(1);
});

test('assistant Markdown is sanitized when saved history is rendered', async ({ page }) => {
    await register(page);
    const saved = await post(page, '/chat/save-turn', {
        prompt: 'Render this test',
        response: '**Safe Markdown** <img src="/missing-test-image" onerror="globalThis.unsafeMarkupExecuted=true"><a href="javascript:globalThis.unsafeMarkupExecuted=true">unsafe link</a>',
        provider: 'local_js',
    });
    const id = (await saved.json()).data.conversation_id;
    await page.reload();
    await page.locator('.history-item').click();
    await expect(page.locator('.message-content strong')).toHaveText('Safe Markdown');
    expect(await page.locator('.message-content [onerror]').count()).toBe(0);
    expect(await page.locator('.message-content a[href^="javascript:"]').count()).toBe(0);
    expect(await page.evaluate(() => globalThis.unsafeMarkupExecuted)).toBeUndefined();
    expect((await (await page.request.get(`/chat/thread/${id}`)).json()).messages).toHaveLength(1);
});
