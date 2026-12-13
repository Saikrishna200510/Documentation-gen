import React from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth/AuthContext';
import PublicLayout from './components/PublicLayout';
import PortalLayout from './components/PortalLayout';

import HomePage from './pages/public/HomePage';
import AboutPage from './pages/public/AboutPage';
import ServicesPage from './pages/public/ServicesPage';
import DocumentationServicesPage from './pages/public/DocumentationServicesPage';
import ContactPage from './pages/public/ContactPage';
import LoginPage from './pages/public/LoginPage';

import AdminDashboardPage from './pages/portal/AdminDashboardPage';
import StaffDashboardPage from './pages/portal/StaffDashboardPage';
import StudentDashboardPage from './pages/portal/StudentDashboardPage';
import ProjectsListPage from './pages/portal/ProjectsListPage';
import ProjectFormPage from './pages/portal/ProjectFormPage';
import DocumentEditorPage from './pages/portal/DocumentEditorPage';
import DocumentPreviewPage from './pages/portal/DocumentPreviewPage';
import DownloadsHistoryPage from './pages/portal/DownloadsHistoryPage';
import UsersManagementPage from './pages/portal/UsersManagementPage';
import TemplatesChaptersPage from './pages/portal/TemplatesChaptersPage';
import CategoriesPage from './pages/portal/CategoriesPage';
import ActivityLogsPage from './pages/portal/ActivityLogsPage';
import SettingsPage from './pages/portal/SettingsPage';

function RequireAuth({ roles, children }) {
  const { user, loading } = useAuth();
  if (loading) {
    return <div className="p-4 text-center">Verifying session...</div>;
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
      </BrowserRouter>
    </AuthProvider>
  );
}
