const DEFAULT_NEON_AUTH_URL =
  'https://ep-spring-shape-avm645fo.neonauth.c-11.us-east-1.aws.neon.tech/Documentation%20Generator/auth';

const NEON_AUTH_URL = import.meta.env.VITE_NEON_AUTH_URL || DEFAULT_NEON_AUTH_URL;

export const hasNeonAuthConfigured =
  Boolean(NEON_AUTH_URL) && !NEON_AUTH_URL.includes('ep-example');

let clientPromise = null;

// Dynamically load @neon/auth only when needed so initial public pages stay tiny
export async function getNeonAuthClient() {
  if (!hasNeonAuthConfigured) return null;
  if (!clientPromise) {
    clientPromise = Promise.all([
      import('@neon/auth'),
      import('@neon/auth/react/adapters'),
    ]).then(([{ createAuthClient }, { BetterAuthReactAdapter }]) =>
      createAuthClient(NEON_AUTH_URL, {
        adapter: BetterAuthReactAdapter(),
      })
    );
  }
  return clientPromise;
}
