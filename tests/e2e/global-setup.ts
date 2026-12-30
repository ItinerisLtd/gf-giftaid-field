import {request, type FullConfig} from '@playwright/test';
import {ADMIN_STATE} from './helpers';

/**
 * Logs in once for the whole run, as WordPress can lose one of two sessions that start at the same time.
 */
export default async function globalSetup({
  projects: [project],
}: FullConfig): Promise<void> {
  const context = await request.newContext({baseURL: project.use.baseURL});
  const response = await context.post('/wp-login.php', {
    form: {log: 'admin', pwd: 'password'},
  });
  if (!response.url().endsWith('/wp-admin/')) {
    throw new Error(`Logging in failed, and ended at ${response.url()}`);
  }
  await context.storageState({path: ADMIN_STATE});
  await context.dispose();
}
