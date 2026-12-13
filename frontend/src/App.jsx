import React, { Suspense, lazy } from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth/AuthContext';
import PublicLayout from './components/PublicLayout';
import PortalLayout from './components/PortalLayout';
import { PageLoader } from './components/SkeletonLoader';

// Code-split every major page module via React.lazy()
const HomePage = lazy(() => import('./pages/public/HomePage'));
const AboutPage = lazy(() => import('./pages/public/AboutPage'));
const ServicesPage = lazy(() => import('./pages/public/ServicesPage'));
const DocumentationServicesPage = lazy(() => import('./pages/public/DocumentationServicesPage'));
const ContactPage = lazy(() => import('./pages/public/ContactPage'));
const LoginPage = lazy(() => import('./pages/public/LoginPage'));

const AdminDashboardPage = lazy(() => import('./pages/portal/AdminDashboardPage'));
const StaffDashboardPage = lazy(() => import('./pages/portal/StaffDashboardPage'));
const StudentDashboardPage = lazy(() => import('./pages/portal/StudentDashboardPage'));
const ProjectsListPage = lazy(() => import('./pages/portal/ProjectsListPage'));
const ProjectFormPage = lazy(() => import('./pages/portal/ProjectFormPage'));
const DocumentEditorPage = lazy(() => import('./pages/portal/DocumentEditorPage'));
const DocumentPreviewPage = lazy(() => import('./pages/portal/DocumentPreviewPage'));
const DownloadsHistoryPage = lazy(() => import('./pages/portal/DownloadsHistoryPage'));
const UsersManagementPage = lazy(() => import('./pages/portal/UsersManagementPage'));
const TemplatesChaptersPage = lazy(() => import('./pages/portal/TemplatesChaptersPage'));
const CategoriesPage = lazy(() => import('./pages/portal/CategoriesPage'));
const ActivityLogsPage = lazy(() => import('./pages/portal/ActivityLogsPage'));
const SettingsPage = lazy(() => import('./pages/portal/SettingsPage'));

function RequireAuth({ roles, children }) {
  const { user, loading } = useAuth();
  if (loading && !user) {
    return <PageLoader label="Verifying portal session..." />;
  }
  if (!user) {
    return <Navigate to="/login" replace />;
  }
  if (roles && !roles.includes(user.role)) {
    const fallback =
      user.role === 'super_admin'
        ? '/admin/dashboard'
        : user.role === 'staff'
        ? '/staff/dashboard'
        : '/student/dashboard';
    return <Navigate to={fallback} replace />;
  }
  return children;
}

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Suspense fallback={<PageLoader label="Loading page..." />}>
          <Routes>
            {/* Public Pages */}
            <Route element={<PublicLayout />}>
              <Route path="/" element={<HomePage />} />
              <Route path="/about" element={<AboutPage />} />
              <Route path="/services" element={<ServicesPage />} />
              <Route path="/documentation-services" element={<DocumentationServicesPage />} />
              <Route path="/contact" element={<ContactPage />} />
              <Route path="/login" element={<LoginPage />} />
            </Route>

            {/* Private Portal Pages */}
            <Route
              element={
                <RequireAuth>
                  <PortalLayout />
                </RequireAuth>
              }
            >
              <Route
                path="/admin/dashboard"
                element={
                  <RequireAuth roles={['super_admin']}>
                    <AdminDashboardPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/staff/dashboard"
                element={
                  <RequireAuth roles={['super_admin', 'staff']}>
                    <StaffDashboardPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/student/dashboard"
                element={
                  <RequireAuth roles={['super_admin', 'staff', 'student']}>
                    <StudentDashboardPage />
                  </RequireAuth>
                }
              />

              <Route path="/projects" element={<ProjectsListPage />} />
              <Route path="/projects/new" element={<ProjectFormPage />} />
              <Route path="/projects/:id/edit" element={<ProjectFormPage />} />

              <Route path="/documents/:documentId/edit" element={<DocumentEditorPage />} />
              <Route path="/documents/:documentId/preview" element={<DocumentPreviewPage />} />
              <Route path="/downloads" element={<DownloadsHistoryPage />} />

              <Route
                path="/admin/templates"
                element={
                  <RequireAuth roles={['super_admin', 'staff']}>
                    <TemplatesChaptersPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/admin/users"
                element={
                  <RequireAuth roles={['super_admin']}>
                    <UsersManagementPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/admin/categories"
                element={
                  <RequireAuth roles={['super_admin']}>
                    <CategoriesPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/admin/logs"
                element={
                  <RequireAuth roles={['super_admin']}>
                    <ActivityLogsPage />
                  </RequireAuth>
                }
              />
              <Route
                path="/admin/settings"
                element={
                  <RequireAuth roles={['super_admin']}>
                    <SettingsPage />
                  </RequireAuth>
                }
              />
            </Route>

            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </Suspense>
      </BrowserRouter>
    </AuthProvider>
  );
}
