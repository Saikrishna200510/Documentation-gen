# SL IT Solutions — Installation & AWS Deployment Guide

## 1. Architecture Overview

- **Frontend:** React.js + Vite + Bootstrap 5 + Axios + React Router (`frontend/`) hosted on **AWS S3 + CloudFront**
- **Backend:** Laravel PHP REST API (`backend/`) hosted on **AWS EC2 (Nginx + PHP-FPM + Supervisor)**
- **Database:** **Neon Serverless PostgreSQL** (`pgsql` driver with `sslmode=require`)
- **Authentication:** **Neon Auth** on React frontend + server-side **JWKS JWT verification** in Laravel (`NeonJwtVerifier` & `NeonAuthMiddleware`)
- **Document Engine:** `PhpOffice\PhpWord` (`.docx`) and `Barryvdh\DomPDF` (`.pdf`) producing A4 Times New Roman 12pt/14pt reports with 1.5 line spacing, justified text, automatic Table of Contents, page numbers, and SL IT Solutions branding
- **Object Storage:** **AWS S3 Private Bucket** (`league/flysystem-aws-s3-v3`)

---

## 2. Local Development Setup

### Prerequisites
- PHP 8.3+ (with `pgsql`, `pdo_pgsql`, `gd`, `zip`, `xml`, `mbstring`, `openssl`)
- Composer 2.x
- Node.js 20+ & npm

### Backend Setup (`backend/`)
```bash
cd backend
cp .env.example .env
# Edit .env with your Neon PostgreSQL DB_URL (or local SQLite/PostgreSQL for testing)
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8000
```

### Frontend Setup (`frontend/`)
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Open `http://localhost:5173`.

### Demonstration Accounts (Seeded)
| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@slitsolutions.in` | `Admin@12345` |
| Staff / Documentation Team | `staff@slitsolutions.in` | `Staff@12345` |
| Student | `student@slitsolutions.in` | `Student@12345` |

---

## 3. Neon Serverless PostgreSQL & Neon Auth Configuration

1. Create a project in [Neon](https://neon.tech/) and copy your pooled/direct connection string:
   ```env
   DB_CONNECTION=pgsql
   DB_URL="postgresql://neondb_owner:PASSWORD@ep-xxxx.us-east-1.aws.neon.tech/neondb?sslmode=require"
   DB_SSLMODE=require
   ```
2. Enable **Neon Auth** in your Neon Console and copy your Auth URL:
   - In `frontend/.env`:
     ```env
     VITE_NEON_AUTH_URL=https://ep-xxxx.neonauth.us-east-1.aws.neon.tech/neondb/auth
     VITE_ENABLE_DEV_AUTH=false
     ```
   - In `backend/.env`:
     ```env
     NEON_AUTH_URL=https://ep-xxxx.neonauth.us-east-1.aws.neon.tech/neondb/auth
     NEON_AUTH_JWKS_URL=https://ep-xxxx.neonauth.us-east-1.aws.neon.tech/neondb/auth/.well-known/jwks.json
     ENABLE_DEV_AUTH=false
     ```
   Never expose `JWT_SECRET`, `DB_URL`, or `AWS_SECRET_ACCESS_KEY` in `frontend/.env`.

---

## 4. AWS Production Deployment

### A. S3 Private Storage Bucket (Generated DOCX & PDF)
1. Create private S3 bucket `sl-docgen-private-storage` with Block Public Access enabled.
2. Apply `deploy/s3-cloudfront-policy.json` (`PrivateDocumentsBucketPolicy`) to enforce TLS.
3. Set `FILESYSTEM_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, and `AWS_BUCKET` in EC2 `backend/.env`.

### B. Laravel Backend on AWS EC2
1. Launch Ubuntu 24.04 EC2 instance (`t3.small` or higher), attach Security Group allowing ports `22`, `80`, `443`.
2. Clone repository to `/var/www/sl-docgen`, configure `backend/.env` with Neon `DB_URL`, `NEON_AUTH_JWKS_URL`, `CORS_ALLOWED_ORIGINS=https://docs.slitsolutions.in`, and S3 credentials.
3. Run:
   ```bash
   chmod +x deploy/ec2-setup.sh
   ./deploy/ec2-setup.sh
   ```
4. Issue SSL certificate via `sudo certbot --nginx -d api.slitsolutions.in`.

### C. React Frontend on AWS S3 + CloudFront
1. Create S3 bucket `sl-docgen-frontend-prod` and CloudFront distribution with Origin Access Control (OAC) using `deploy/s3-cloudfront-policy.json`.
2. Configure CloudFront Custom Error Responses (`403` and `404` -> `/index.html` with `200 OK`) for React Router SPA routes.
3. Build & deploy:
   ```bash
   S3_FRONTEND_BUCKET=sl-docgen-frontend-prod \
   CLOUDFRONT_DISTRIBUTION_ID=E1234567890 \
   ./deploy/deploy-frontend-s3.sh
   ```
4. Attach ACM SSL certificate and Route 53 CNAME for your custom domain (e.g., `docs.slitsolutions.in`).
