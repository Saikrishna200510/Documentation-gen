import { createAuthClient } from '@neon/auth';
import { BetterAuthReactAdapter } from '@neon/auth/react/adapters';

const NEON_AUTH_URL = import.meta.env.VITE_NEON_AUTH_URL || '';

export const hasNeonAuthConfigured =
  Boolean(NEON_AUTH_URL) && !NEON_AUTH_URL.includes('ep-example');

export const authClient = hasNeonAuthConfigured
  ? createAuthClient(NEON_AUTH_URL, {
      adapter: BetterAuthReactAdapter(),
    })
  : null;
