# SL IT Solutions — SL Project Documentation Generator

Full-stack Academic Final-Year Project Documentation Management System built for **SL IT Solutions**.

## Stack
- **Frontend:** React.js, Vite, Bootstrap 5, Axios, React Router (`frontend/`)
- **Backend:** Laravel PHP REST API (`backend/`)
- **Database & Auth:** Neon Serverless PostgreSQL + Neon Auth JWT verification
- **Document Export:** `PhpOffice\PhpWord` (`.docx`) & `Barryvdh\DomPDF` (`.pdf`) — A4, Times New Roman 12pt/14pt, 1.5 line spacing, justified alignment, automatic Table of Contents & page numbering
- **AWS Deployment:** EC2 + Nginx + Supervisor (`deploy/`), S3 + CloudFront

## Documentation
- [Installation & AWS Deployment Guide](docs/INSTALLATION_AND_DEPLOYMENT_GUIDE.md)
- [REST API Documentation](docs/API_DOCUMENTATION.md)
