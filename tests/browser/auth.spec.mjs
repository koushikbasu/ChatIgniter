import { test, expect } from '@playwright/test';
import { post } from './helpers.mjs';
import { randomUUID } from 'node:crypto';

test('guest history survives registration, logout hides it, and login restores it', async ({ page }) => {
    await page.goto('/');
    const first = await post(page, '/chat/save-turn', {
        prompt: 'Guest persistence test', response: 'Synthetic browser response', provider: 'local_js',
    });
    expect(first.status()).toBe(200);
    const conversation = (await first.json()).data.conversation_id;

    const blocked = await post(page, '/chat/save-turn', {
        prompt: 'Second guest turn', response: 'Should not save', provider: 'local_js',
    });
    expect(blocked.status()).toBe(401);

    const invalid = await post(page, '/auth/register', { name: ' ', email: 'invalid', password: 'short' });
    expect(invalid.status()).toBe(422);

    await page.getByRole('button', { name: 'Login / Register' }).click();
    await page.getByRole('tab', { name: 'Register', exact: true }).click();
    const form = page.locator('#registerForm');
    const email = `auth-${randomUUID()}@example.test`;
    await form.locator('[name=name]').fill('Browser User');
    await form.locator('[name=email]').fill(email);
    await form.locator('[name=password]').fill('Synthetic-user-password-123');
    await form.getByRole('button', { name: 'Create Account' }).click();
    await expect(page.getByRole('button', { name: 'Logout' })).toBeVisible();
    await expect(page.locator('.history-item')).toContainText('Guest persistence test');

    const thread = await page.request.get(`/chat/thread/${conversation}`);
    expect((await thread.json()).messages).toHaveLength(1);
    await page.getByRole('button', { name: 'Logout' }).click();
    await expect(page.getByRole('button', { name: 'Login / Register' })).toBeVisible();
    expect((await (await page.request.get('/chat/history')).json()).conversations).toEqual([]);

    const wrongPassword = await post(page, '/auth/login', { email, password: 'wrong-password' });
    expect((await wrongPassword.json()).status).toBe('error');
    const login = await post(page, '/auth/login', { email, password: 'Synthetic-user-password-123' });
    expect((await login.json()).status).toBe('success');
    expect((await (await page.request.get(`/chat/thread/${conversation}`)).json()).messages).toHaveLength(1);
});
