import { test, expect } from '@playwright/test';
import { post, register } from './helpers.mjs';

test('regular users cannot administer settings or create administrators', async ({ page }) => {
    await register(page);
    const denied = await post(page, '/admin/settings', { default_provider: 'webiq', guest_query_limit: '1' }, true);
    expect(denied.status()).toBe(403);
    expect((await post(page, '/admin/create-admin', {
        name: 'Denied', email: 'denied@example.test', password: 'Synthetic-password',
    })).status()).toBe(403);
    await page.goto('/admin');
    await expect(page).toHaveURL('/');
    expect((await (await page.request.get('/chat/history')).json()).conversations).toEqual([]);
});

test('administrator must change the initial password before saving settings', async ({ page }) => {
    await page.goto('/');
    const login = await post(page, '/auth/login', {
        email: 'release-admin@example.test', password: 'Synthetic-admin-password-123',
    });
    expect((await login.json()).must_change_password).toBe(true);
    const blocked = await post(page, '/chat/send', { prompt: 'Blocked before password change', provider: 'webiq' });
    expect(blocked.status()).toBe(403);
    const weak = await post(page, '/auth/change-password', { new_password: 'weak' });
    expect(weak.status()).toBe(422);
    expect((await post(page, '/admin/settings', { default_provider: 'webiq', guest_query_limit: '1' }, true)).status()).toBe(403);

    await page.reload();
    const form = page.locator('#changePasswordForm');
    await expect(form).toBeVisible();
    await form.locator('[name=new_password]').fill('Replacement-admin-password-456');
    await form.getByRole('button', { name: 'Update Password & Continue' }).click();
    await expect(page.locator('#changePasswordModal')).not.toBeVisible();
    await page.getByRole('link', { name: /Admin$/ }).click();
    await expect(page.getByText('ChatIgniter Admin Panel')).toBeVisible();
    await page.getByRole('tab', { name: 'LLM Provider Settings' }).click();
    await page.locator('[name=guest_query_limit]').fill('1');
    await page.locator('[name=webiq_max_tokens]').fill('640');
    await page.locator('[name=webiq_temperature]').fill('0.3');
    await page.locator('[name=webiq_agent_enabled]').selectOption('0');
    const saved = page.waitForResponse(response => response.url().endsWith('/admin/settings'));
    await page.locator('#settingsForm button[type=submit]').click();
    expect((await (await saved).json()).status).toBe('success');
    await page.reload();
    await expect(page.locator('[name=guest_query_limit]')).toHaveValue('1');
    await expect(page.locator('[name=webiq_max_tokens]')).toHaveValue('640');
    await expect(page.locator('[name=webiq_temperature]')).toHaveValue('0.3');
    await expect(page.locator('[name=webiq_agent_enabled]')).toHaveValue('0');
    expect((await post(page, '/admin/settings', {
        default_provider: 'webiq', guest_query_limit: '-1',
    }, true)).status()).toBe(422);
    expect((await post(page, '/admin/settings', {
        default_provider: 'webiq', guest_query_limit: '1', webiq_max_tokens: '999999',
    }, true)).status()).toBe(422);
    const created = await post(page, '/admin/create-admin', {
        name: 'Secondary Admin', email: 'secondary-admin@example.test', password: 'Synthetic-admin-password',
    });
    expect((await created.json()).status).toBe('success');
    await page.reload();
    await expect(page.getByText('secondary-admin@example.test')).toBeVisible();
});
