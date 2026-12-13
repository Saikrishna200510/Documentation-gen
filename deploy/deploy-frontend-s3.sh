#!/usr/bin/env bash
set -euo pipefail

# Build React + Vite production bundle and deploy to AWS S3 + CloudFront
S3_BUCKET="${S3_FRONTEND_BUCKET:-sl-docgen-frontend-prod}"
CF_DIST_ID="${CLOUDFRONT_DISTRIBUTION_ID:-}"

cd "$(dirname "$0")/../frontend"
npm ci
npm run build

aws s3 sync dist/ "s3://${S3_BUCKET}/" --delete \
  --cache-control "public, max-age=31536000, immutable" \
  --exclude "index.html"

aws s3 cp dist/index.html "s3://${S3_BUCKET}/index.html" \
  --cache-control "no-cache, no-store, must-revalidate"

if [ -n "$CF_DIST_ID" ]; then
  aws cloudfront create-invalidation --distribution-id "$CF_DIST_ID" --paths "/*"
fi

echo "Frontend deployed to S3 bucket ${S3_BUCKET}."
