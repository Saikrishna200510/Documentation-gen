import { createAuthClient } from '@neon/auth';
import { BetterAuthReactAdapter } from '@neon/auth/react/adapters';

const DEFAULT_NEON_AUTH_URL =
  'https://ep-spring-shape-avm645fo.neonauth.c-11.us-east-1.aws.neon.tech/Documentation%20Generator/auth';

const NEON_AUTH_URL = import.meta.env.VITE_NEON_AUTH_URL || DEFAULT_NEON_AUTH_URL;

export const hasNeonAuthConfigured =
  Boolean(NEON_AUTH_URL) && !NEON_AUTH_URL.includes('ep-example');

export const authClient = hasNeonAuthConfigured
  ? createAuthClient(NEON_AUTH_URL, {
      adapter: BetterAuthReactAdapter(),
    })
  : null;
