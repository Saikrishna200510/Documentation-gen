# SL IT Solutions — REST API Documentation

Base URL: `https://api.slitsolutions.in/api` (Local Dev: `http://127.0.0.1:8000/api`)

All protected endpoints require `Authorization: Bearer <JWT>` verified server-side by `NeonAuthMiddleware` (supporting Neon Auth JWKS asymmetric verification and local HS256 JWT in development mode).

## 1. Public Endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/health` | Service health check |
| `GET` | `/api/public/settings` | Fetch public company info and pricing tiers |
| `POST` | `/api/public/contact` | Submit Contact Us inquiry (`name`, `email`, `subject`, `message`, optional `phone`) |

## 2. Authentication Endpoints

| Method | Endpoint | Access | Description |
| --- | --- | --- | --- |
| `POST` | `/api/auth/login` | Public (dev JWT mode) | Sign in with email & password, returns `{ token, user }` |
| `POST` | `/api/auth/register` | Public | Register a new student account |
| `GET` | `/api/auth/me` | Authenticated | Verify JWT & return current user profile, role, student/staff info |
| `POST` | `/api/auth/sync-profile` | Authenticated | Sync student academic profile after Neon Auth sign-up |
| `POST` | `/api/auth/logout` | Authenticated | Record logout audit log |

## 3. Role Dashboards

| Method | Endpoint | Roles | Description |
| --- | --- | --- | --- |
| `GET` | `/api/dashboard/admin` | `super_admin` | Total students, projects, generated docs, pending approvals, completed projects, status/dept charts, recent logs |
| `GET` | `/api/dashboard/staff` | `super_admin`, `staff` | Assigned projects, pending review count, recent submissions |
| `GET` | `/api/dashboard/student` | `super_admin`, `staff`, `student` | Student's projects, document statuses, recent downloads |

## 4. Projects & Review Workflow

| Method | Endpoint | Roles | Description |
| --- | --- | --- | --- |
| `GET` | `/api/projects/metadata` | Authenticated | Active categories, templates, and staff list |
| `GET` | `/api/projects` | Authenticated | Paginated projects (`?search=`, `?status=`, `?category_id=`, `?per_page=`). Students see only own projects. |
| `POST` | `/api/projects` | Authenticated | Create project with all 17 fields + `team_members[]` |
| `GET` | `/api/projects/{id}` | Owner / Staff / Admin | View single project details & approvals |
| `PUT` | `/api/projects/{id}` | Owner / Staff / Admin | Update project details & team members |
| `DELETE` | `/api/projects/{id}` | Owner / Staff / Admin | Delete project |
| `POST` | `/api/projects/{id}/submit` | Owner / Staff / Admin | Submit project for documentation review |
| `POST` | `/api/projects/{id}/review` | `super_admin`, `staff` | Approve, request revision, or reject (`status`, `remarks`) |

## 5. Documentation Generator, Editor & Export

| Method | Endpoint | Roles | Description |
| --- | --- | --- | --- |
| `POST` | `/api/projects/{id}/generate-document` | Owner / Staff / Admin | Generate 21-chapter document from selected template |
| `GET` | `/api/documents/{id}` | Owner / Staff / Admin | Fetch document metadata & all ordered chapters |
| `PUT` | `/api/documents/{id}` | Owner / Staff / Admin | Update `header_text`, `footer_text`, `show_page_numbers` |
| `PUT` | `/api/documents/{id}/chapters/{chapterId}` | Owner / Staff / Admin | Auto-save chapter HTML (`content_html`, optional `create_version`) |
| `GET` | `/api/documents/{id}/versions` | Owner / Staff / Admin | Fetch saved document version snapshots |
| `POST` | `/api/documents/{id}/upload-image` | Owner / Staff / Admin | Upload PNG/JPG/GIF image (max 5MB) for chapter insertion |
| `POST` | `/api/documents/{id}/export` | Owner / Staff / Admin | Generate formatted A4 Times New Roman `docx` or `pdf` (`{ "format": "docx" \| "pdf" }`) |
| `GET` | `/api/generated-files` | Authenticated | Paginated download history (`?file_type=`, `?search=`) |
| `GET` | `/api/generated-files/{id}/download` | Owner / Staff / Admin | Download generated DOCX/PDF file stream |

## 6. Admin & Template Management

| Method | Endpoint | Roles | Description |
| --- | --- | --- | --- |
| `GET` | `/api/admin/templates` | `super_admin`, `staff` | List templates and ordered chapters |
| `POST` | `/api/admin/templates` | `super_admin`, `staff` | Create template pre-populated with 21 sections |
| `POST` | `/api/admin/templates/{id}/chapters` | `super_admin`, `staff` | Add custom chapter to template |
| `PUT` | `/api/admin/chapters/{id}` | `super_admin`, `staff` | Rename or update template chapter |
| `DELETE` | `/api/admin/chapters/{id}` | `super_admin`, `staff` | Remove chapter and re-index order |
| `POST` | `/api/admin/templates/{id}/reorder-chapters` | `super_admin`, `staff` | Reorder chapters (`chapter_ids[]`) |
| `GET` / `POST` | `/api/admin/users` | `super_admin` | List/filter/paginate users or create student/staff/admin |
| `PATCH` | `/api/admin/users/{id}/toggle-active` | `super_admin` | Activate/deactivate user account |
| `GET` / `POST` / `DELETE` | `/api/admin/categories` | `super_admin` | Manage project categories |
| `GET` | `/api/admin/activity-logs` | `super_admin` | Paginated system activity audit logs |
| `GET` / `PUT` | `/api/admin/settings` | `super_admin` | Manage company info, formatting, and pricing plans |
