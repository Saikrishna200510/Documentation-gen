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
  const [submitting, setSubmitting] = useState(false);

  const redirectForRole = (role) => {
    if (role === 'super_admin') navigate('/admin/dashboard');
    else if (role === 'staff') navigate('/staff/dashboard');
    else navigate('/student/dashboard');
  };

  const handleLogin = async (e) => {
    e.preventDefault();
    setError('');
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

  const handleQuickDemo = async (demoEmail, demoPassword) => {
    setEmail(demoEmail);
    setPassword(demoPassword);
    setError('');
    setSubmitting(true);
    try {
      const user = await login(demoEmail, demoPassword, 'dev');
      redirectForRole(user.role);
    } catch (err) {
      setError(err.response?.data?.message || 'Demo login failed. Ensure database is seeded.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleRegister = async (e) => {
    e.preventDefault();
    setError('');
    setSubmitting(true);
    try {
      const user = await registerStudent(regForm);
      redirectForRole(user.role);
    } catch (err) {
      setError(err.response?.data?.message || 'Registration failed.');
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
                  }}
                >
                  Student Registration
                </button>
              </li>
            </ul>

            <div className="alert alert-info py-2 small mb-3">
              <strong>Identity Provider:</strong>{' '}
              {hasLiveNeonAuth
                ? 'Neon Auth (JWKS JWT Verification Active)'
                : 'Neon Auth Compatible JWT Verification (Local Dev / Demo Mode Active)'}
            </div>

            {error && <div className="alert alert-danger py-2 small">{error}</div>}

            {mode === 'login' ? (
              <>
                <form onSubmit={handleLogin}>
                  <div className="mb-3">
                    <label className="form-label">Email Address</label>
                    <input
                      type="email"
                      className="form-control"
                      required
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      placeholder="user@slitsolutions.in"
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

                {import.meta.env.VITE_ENABLE_DEV_AUTH !== 'false' && (
                  <div className="sl-section-grey mt-3">
                    <div className="fw-bold small mb-2">
                      Demonstration Accounts (Seeded Sample Users):
                    </div>
                    <div className="d-flex flex-wrap gap-2">
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-primary"
                        disabled={submitting}
                        onClick={() => handleQuickDemo('admin@slitsolutions.in', 'Admin@12345')}
                      >
                        Super Admin Demo
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-primary"
                        disabled={submitting}
                        onClick={() => handleQuickDemo('staff@slitsolutions.in', 'Staff@12345')}
                      >
                        Staff Demo
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-primary"
                        disabled={submitting}
                        onClick={() => handleQuickDemo('student@slitsolutions.in', 'Student@12345')}
                      >
                        Student Demo
                      </button>
                    </div>
                  </div>
                )}
              </>
            ) : (
              <form onSubmit={handleRegister}>
                <div className="row g-2">
                  <div className="col-md-6">
                    <label className="form-label">Student Full Name *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.name}
                      onChange={(e) => setRegForm({ ...regForm, name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Roll Number *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.roll_number}
                      onChange={(e) => setRegForm({ ...regForm, roll_number: e.target.value })}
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
                    <label className="form-label">College Name *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.college_name}
                      onChange={(e) => setRegForm({ ...regForm, college_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Department *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.department_name}
                      onChange={(e) => setRegForm({ ...regForm, department_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-8">
                    <label className="form-label">University Name *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.university_name}
                      onChange={(e) => setRegForm({ ...regForm, university_name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="form-label">Academic Year *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={regForm.academic_year}
                      onChange={(e) => setRegForm({ ...regForm, academic_year: e.target.value })}
                    />
                  </div>
                </div>
                <button type="submit" className="btn btn-primary w-100 mt-3" disabled={submitting}>
                  {submitting ? 'Creating Account...' : 'Register as Student'}
                </button>
              </form>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
