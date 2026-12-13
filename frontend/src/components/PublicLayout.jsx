import React from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import BrandLogo from './BrandLogo';
import { useAuth } from '../auth/AuthContext';

export default function PublicLayout() {
  const { user } = useAuth();

  const dashboardPath =
    user?.role === 'super_admin'
      ? '/admin/dashboard'
      : user?.role === 'staff'
      ? '/staff/dashboard'
      : '/student/dashboard';

  return (
    <div className="d-flex flex-column min-vh-100">
      {/* Top Header */}
      <header className="sl-topbar py-2">
        <div className="container d-flex justify-content-between align-items-center flex-wrap gap-2">
          <Link to="/" className="text-decoration-none">
            <BrandLogo />
          </Link>
          <div className="d-flex align-items-center gap-3 small">
            <span className="d-none d-md-inline text-light">
              Academic Project Documentation Portal
            </span>
            {user ? (
              <Link to={dashboardPath} className="btn btn-sm btn-warning text-dark fw-bold">
                Go to Portal ({user.name})
              </Link>
            ) : (
              <Link to="/login" className="btn btn-sm btn-light text-dark fw-bold">
                Portal Login
              </Link>
            )}
          </div>
        </div>
      </header>

      {/* Traditional Horizontal Navigation Bar */}
      <nav className="sl-public-nav">
        <div className="container">
          <ul className="nav flex-wrap">
            <li className="nav-item">
              <NavLink to="/" end className="nav-link">
                Home
              </NavLink>
            </li>
            <li className="nav-item">
              <NavLink to="/about" className="nav-link">
                About SL IT Solutions
              </NavLink>
            </li>
            <li className="nav-item">
              <NavLink to="/services" className="nav-link">
                Services
              </NavLink>
            </li>
            <li className="nav-item">
              <NavLink to="/documentation-services" className="nav-link">
                Documentation Services
              </NavLink>
            </li>
            <li className="nav-item">
              <NavLink to="/contact" className="nav-link">
                Contact Us
              </NavLink>
            </li>
            <li className="nav-item ms-auto">
              <NavLink to="/login" className="nav-link">
                {user ? 'Switch Account' : 'Login / Register'}
              </NavLink>
            </li>
          </ul>
        </div>
      </nav>

      {/* Main Public Content */}
      <main className="flex-grow-1 bg-white py-4">
        <div className="container">
          <Outlet />
        </div>
      </main>

      {/* Traditional Footer */}
      <footer className="sl-site-footer">
        <div className="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
          <div>
            <strong>SL IT Solutions</strong> — SL Project Documentation Generator &amp; Academic Portal
          </div>
          <div>
            &copy; {new Date().getFullYear()} SL IT Solutions. All Rights Reserved.
          </div>
        </div>
      </footer>
    </div>
  );
}
