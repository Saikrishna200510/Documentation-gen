import React, { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import BrandLogo from './BrandLogo';
import { useAuth } from '../auth/AuthContext';

export default function PortalLayout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const role = user?.role || 'student';

  const navItems = {
    super_admin: [
      { to: '/admin/dashboard', icon: 'bi-speedometer2', label: 'Admin Dashboard' },
      { to: '/projects', icon: 'bi-folder2-open', label: 'All Projects' },
      { to: '/projects/new', icon: 'bi-plus-square', label: 'Create Project' },
      { to: '/admin/users', icon: 'bi-people', label: 'Students & Staff' },
      { to: '/admin/templates', icon: 'bi-journal-richtext', label: 'Templates & Chapters' },
      { to: '/admin/categories', icon: 'bi-tags', label: 'Project Categories' },
      { to: '/downloads', icon: 'bi-file-earmark-arrow-down', label: 'Generated Documents' },
      { to: '/admin/logs', icon: 'bi-clock-history', label: 'System Activity Logs' },
      { to: '/admin/settings', icon: 'bi-gear', label: 'Settings & Pricing' },
    ],
    staff: [
      { to: '/staff/dashboard', icon: 'bi-speedometer2', label: 'Staff Dashboard' },
      { to: '/projects', icon: 'bi-folder2-open', label: 'Assigned Projects' },
      { to: '/projects/new', icon: 'bi-plus-square', label: 'Create Student Project' },
      { to: '/admin/templates', icon: 'bi-journal-richtext', label: 'Project Templates' },
      { to: '/downloads', icon: 'bi-file-earmark-arrow-down', label: 'Download History' },
    ],
    student: [
      { to: '/student/dashboard', icon: 'bi-speedometer2', label: 'Student Dashboard' },
      { to: '/projects/new', icon: 'bi-plus-square', label: 'New Project' },
      { to: '/projects', icon: 'bi-folder2-open', label: 'My Projects' },
      { to: '/downloads', icon: 'bi-file-earmark-arrow-down', label: 'Download History' },
    ],
  };

  const items = navItems[role] || navItems.student;

  const roleDisplay =
    role === 'super_admin'
      ? 'Super Admin'
      : role === 'staff'
      ? 'Staff / Documentation Team'
      : 'Student';

  return (
    <div className="d-flex flex-column min-vh-100">
      {/* Dark Blue Top Navigation Bar */}
      <header className="sl-topbar py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div className="d-flex align-items-center gap-3">
          <button
            type="button"
            className="btn btn-sm btn-outline-light d-lg-none"
            onClick={() => setMobileMenuOpen((v) => !v)}
            aria-label="Toggle sidebar"
          >
            <i className="bi bi-list"></i> Menu
          </button>
          <Link to="/" className="text-decoration-none">
            <BrandLogo />
          </Link>
        </div>

        <div className="d-flex align-items-center gap-3 small">
          <div className="text-end d-none sm-block d-sm-block">
            <div className="fw-bold text-white">{user?.name}</div>
            <div style={{ fontSize: 11, color: '#bfd4ee' }}>
              Role: {roleDisplay} | {user?.email}
            </div>
          </div>
          <Link to="/" className="btn btn-sm btn-outline-light">
            Public Site
          </Link>
          <button type="button" onClick={handleLogout} className="btn btn-sm btn-warning text-dark fw-bold">
            Logout
          </button>
        </div>
      </header>

      {/* Left Sidebar + White Main Content */}
      <div className="sl-portal-wrapper flex-grow-1">
        <aside className={`sl-sidebar ${mobileMenuOpen ? '' : 'collapsed-mobile'}`}>
          <div className="sl-sidebar-header">
            {roleDisplay} Menu
          </div>
          <ul className="sl-sidebar-menu">
            {items.map((item) => (
              <li key={item.to}>
                <NavLink
                  to={item.to}
                  onClick={() => setMobileMenuOpen(false)}
                  className={({ isActive }) => (isActive ? 'active' : '')}
                >
                  <i className={`bi ${item.icon}`}></i>
                  <span>{item.label}</span>
                </NavLink>
              </li>
            ))}
            <li>
              <button type="button" onClick={handleLogout}>
                <i className="bi bi-box-arrow-right"></i>
                <span>Sign Out</span>
              </button>
            </li>
          </ul>

          <div className="p-3 small text-muted border-top">
            <div className="fw-bold text-dark">SL IT Solutions</div>
            <div>Academic ERP Portal v1.0</div>
          </div>
        </aside>

        <main className="sl-main-content">
          <Outlet />
        </main>
      </div>

      <footer className="sl-site-footer">
        <div className="container-fluid px-3 d-flex justify-content-between flex-wrap gap-2">
          <span>SL IT Solutions — SL Project Documentation Generator</span>
          <span>Powered by Laravel API, Neon PostgreSQL &amp; AWS</span>
        </div>
      </footer>
    </div>
  );
}
