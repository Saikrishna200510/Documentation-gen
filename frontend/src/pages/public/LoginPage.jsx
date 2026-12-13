import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../auth/AuthContext';
import BrandLogo from '../../components/BrandLogo';

export default function LoginPage() {
  const { login, registerStudent, hasLiveNeonAuth } = useAuth();
  const navigate = useNavigate();

  const [mode, setMode] = useState('login');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [regForm, setRegForm] = useState({
    name: '',
    email: '',
    password: '',
    roll_number: '',
    college_name: '',
    department_name: '',
    university_name: '',
    academic_year: '2025-2026',
  });
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const redirectForRole = (role) => {
    if (role === 'super_admin') navigate('/admin/dashboard');
    else if (role === 'staff') navigate('/staff/dashboard');
    else navigate('/student/dashboard');
  };

  const handleLogin = async (e) => {
    e.preventDefault();
    setError('');
    setNotice('');
    setSubmitting(true);
    try {
      const user = await login(email, password);
      redirectForRole(user.role);
    } catch (err) {
      setError(
        err.response?.data?.message ||
          err.message ||
          'Authentication failed. Please check your credentials.'
      );
    } finally {
      setSubmitting(false);
    }
  };

  const handleRegister = async (e) => {
    e.preventDefault();
    setError('');
    setNotice('');
    setSubmitting(true);
    try {
      const result = await registerStudent(regForm);
      if (result?.emailVerificationRequired && !result?.user) {
        setNotice('Account created! Please check your email for a verification link.');
        return;
      }
      if (result?.user) {
        redirectForRole(result.user.role);
      }
    } catch (err) {
      setError(err.response?.data?.message || err.message || 'Registration failed.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="row justify-content-center">
      <div className="col-lg-6 col-md-8">
        <div className="sl-panel">
          <div className="sl-panel-header" style={{ backgroundColor: '#002b5c', color: '#ffffff' }}>
            <BrandLogo compact />
            <span className="small">Portal Authentication</span>
          </div>
          <div className="sl-panel-body">
            <ul className="nav nav-tabs mb-3">
              <li className="nav-item">
                <button
                  type="button"
                  className={`nav-link ${mode === 'login' ? 'active fw-bold' : ''}`}
                  onClick={() => {
                    setMode('login');
                    setError('');
                    setNotice('');
                  }}
                >
                  Login to Portal
                </button>
              </li>
              <li className="nav-item">
                <button
                  type="button"
                  className={`nav-link ${mode === 'register' ? 'active fw-bold' : ''}`}
                  onClick={() => {
                    setMode('register');
                    setError('');
                    setNotice('');
                  }}
                >
                  Email Sign Up
                </button>
              </li>
            </ul>

            <div className="alert alert-info py-2 small mb-3">
              <strong>SL IT Solutions Portal:</strong>{' '}
              {hasLiveNeonAuth
                ? 'Neon Managed Better Auth Active'
                : 'Secure Role-Based Portal Authentication'}
            </div>

            {error && <div className="alert alert-danger py-2 small">{error}</div>}
            {notice && <div className="alert alert-success py-2 small">{notice}</div>}

            {mode === 'login' ? (
              <form onSubmit={handleLogin}>
                <div className="mb-3">
                  <label className="form-label">Email Address</label>
                  <input
                    type="email"
                    className="form-control"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="Enter your registered email"
                  />
                </div>
                <div className="mb-3">
                  <label className="form-label">Password</label>
                  <input
                    type="password"
                    className="form-control"
                    required
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Enter password"
                  />
                </div>
                <button type="submit" className="btn btn-primary w-100" disabled={submitting}>
                  {submitting ? 'Signing In...' : 'Sign In'}
                </button>
              </form>
            ) : (
              <form onSubmit={handleRegister}>
                <div className="row g-2">
                  <div className="col-md-6">
                    <label className="form-label">Full Name *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.name}
                      onChange={(e) => setRegForm({ ...regForm, name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Email *</label>
                    <input
                      type="email"
                      className="form-control"
                      required
                      value={regForm.email}
                      onChange={(e) => setRegForm({ ...regForm, email: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Password *</label>
                    <input
                      type="password"
                      className="form-control"
                      required
                      minLength={8}
                      value={regForm.password}
                      onChange={(e) => setRegForm({ ...regForm, password: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">
                      Roll Number {!hasLiveNeonAuth && '*'}
                    </label>
                    <input
                      type="text"
                      className="form-control"
                      required={!hasLiveNeonAuth}
                      value={regForm.roll_number}
                      onChange={(e) => setRegForm({ ...regForm, roll_number: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">
                      College Name {!hasLiveNeonAuth && '*'}
                    </label>
                    <input
                      type="text"
                      className="form-control"
                      required={!hasLiveNeonAuth}
                      value={regForm.college_name}
                      onChange={(e) => setRegForm({ ...regForm, college_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">
                      Department {!hasLiveNeonAuth && '*'}
                    </label>
                    <input
                      type="text"
                      className="form-control"
                      required={!hasLiveNeonAuth}
                      value={regForm.department_name}
                      onChange={(e) => setRegForm({ ...regForm, department_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-8">
                    <label className="form-label">
                      University Name {!hasLiveNeonAuth && '*'}
                    </label>
                    <input
                      type="text"
                      className="form-control"
                      required={!hasLiveNeonAuth}
                      value={regForm.university_name}
                      onChange={(e) => setRegForm({ ...regForm, university_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label">
                      Academic Year {!hasLiveNeonAuth && '*'}
                    </label>
                    <input
                      type="text"
                      className="form-control"
                      required={!hasLiveNeonAuth}
                      value={regForm.academic_year}
                      onChange={(e) => setRegForm({ ...regForm, academic_year: e.target.value })}
                    />
                  </div>
                </div>
                <button type="submit" className="btn btn-primary w-100 mt-3" disabled={submitting}>
                  {submitting ? 'Creating Account...' : 'Sign Up with Email'}
                </button>
              </form>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
