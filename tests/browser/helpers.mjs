import { expect } from '@playwright/test';
import { randomUUID } from 'node:crypto';

export async function post(page, path, data, form = false) {
    const token = await page.locator('#csrf-token').getAttribute('content');
    return page.request.post(path, {
        headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
        ...(form ? { form: data } : { data }),
    });
}

export async function register(page) {
    await page.goto('/');
    const email = `release-${randomUUID()}@example.test`;
    const response = await post(page, '/auth/register', {
        name: 'Release Test User', email, password: 'Synthetic-user-password-123',
    });
    expect((await response.json()).status).toBe('success');
    await page.reload();
    return email;
}

export async function send(page, prompt) {
    await page.selectOption('#providerSelect', 'webiq');
    await page.evaluate(() => {
        webSearchMode = 'off';
        updateWebSearchUI();
    });
    await page.fill('#chatInput', prompt);
    const result = page.waitForResponse(response => response.url().endsWith('/chat/send'));
    await page.click('#sendBtn');
    return (await result).json();
}
