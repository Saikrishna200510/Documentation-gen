import React, { useEffect, useState, useCallback } from 'react';
import api, { cachedGet } from '../../api/client';
import PaginationBar from '../../components/PaginationBar';
import { TableSkeleton } from '../../components/SkeletonLoader';
import useDebouncedValue from '../../hooks/useDebouncedValue';

export default function UsersManagementPage() {
  const [users, setUsers] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const debouncedSearch = useDebouncedValue(search, 350);
  const [roleFilter, setRoleFilter] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const [newUser, setNewUser] = useState({
    name: '',
    email: '',
    password: '',
    role: 'student',
    roll_number: '',
    college_name: '',
    department_name: '',
    designation: 'Documentation Reviewer',
  });

  const loadUsers = useCallback(async () => {
    setLoading(true);
    try {
      const res = await cachedGet('/admin/users', {
        params: {
          page,
          search: debouncedSearch || undefined,
          role: roleFilter || undefined,
        },
      }, 15000);
      setUsers(res.data.data || []);
      setMeta(res.data.meta || null);
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to load users.');
    } finally {
      setLoading(false);
    }
  }, [page, debouncedSearch, roleFilter]);

  useEffect(() => {
    loadUsers();
  }, [loadUsers]);

  const handleCreateUser = async (e) => {
    e.preventDefault();
    setError('');
    setNotice('');
    try {
      await api.post('/admin/users', newUser);
      setNotice(`Created ${newUser.role} account for ${newUser.email}.`);
      setNewUser({
        name: '',
        email: '',
        password: '',
        role: 'student',
        roll_number: '',
        college_name: '',
        department_name: '',
        designation: 'Documentation Reviewer',
      });
      loadUsers();
    } catch (err) {
      setError(err.response?.data?.message || 'Could not create user.');
    }
  };

  const toggleActive = async (u) => {
    try {
      await api.patch(`/admin/users/${u.id}/toggle-active`);
      loadUsers();
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to update status.');
    }
  };

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Students &amp; Staff User Management</h1>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      <div className="sl-panel">
        <div className="sl-panel-header">Add New Student / Staff / Admin</div>
        <div className="sl-panel-body">
          <form onSubmit={handleCreateUser} className="row g-2">
            <div className="col-md-3">
              <label className="form-label">Full Name *</label>
              <input
                type="text"
                className="form-control form-control-sm"
                required
                value={newUser.name}
                onChange={(e) => setNewUser({ ...newUser, name: e.target.value })}
              />
            </div>
            <div className="col-md-3">
              <label className="form-label">Email *</label>
              <input
                type="email"
                className="form-control form-control-sm"
                required
                value={newUser.email}
                onChange={(e) => setNewUser({ ...newUser, email: e.target.value })}
              />
            </div>
            <div className="col-md-2">
              <label className="form-label">Password *</label>
              <input
                type="password"
                className="form-control form-control-sm"
                required
                minLength={8}
                value={newUser.password}
                onChange={(e) => setNewUser({ ...newUser, password: e.target.value })}
              />
            </div>
            <div className="col-md-2">
              <label className="form-label">Role *</label>
              <select
                className="form-select form-select-sm"
                value={newUser.role}
                onChange={(e) => setNewUser({ ...newUser, role: e.target.value })}
              >
                <option value="student">Student</option>
                <option value="staff">Staff</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </div>
            <div className="col-md-2 d-flex align-items-end">
              <button type="submit" className="btn btn-sm btn-primary w-100">
                Create User
              </button>
            </div>
            {newUser.role === 'student' && (
              <>
                <div className="col-md-3">
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    placeholder="Roll Number"
                    value={newUser.roll_number}
                    onChange={(e) => setNewUser({ ...newUser, roll_number: e.target.value })}
                  />
                </div>
                <div className="col-md-4">
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    placeholder="College Name"
                    value={newUser.college_name}
                    onChange={(e) => setNewUser({ ...newUser, college_name: e.target.value })}
                  />
                </div>
                <div className="col-md-3">
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    placeholder="Department"
                    value={newUser.department_name}
                    onChange={(e) => setNewUser({ ...newUser, department_name: e.target.value })}
                  />
                </div>
              </>
            )}
          </form>
        </div>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>Users Directory</span>
          <div className="d-flex gap-2">
            <input
              type="text"
              className="form-control form-control-sm"
              placeholder="Search name/email..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
            />
            <select
              className="form-select form-select-sm"
              value={roleFilter}
              onChange={(e) => {
                setRoleFilter(e.target.value);
                setPage(1);
              }}
            >
              <option value="">All Roles</option>
              <option value="student">Students</option>
              <option value="staff">Staff</option>
              <option value="super_admin">Super Admin</option>
            </select>
          </div>
        </div>
        <div className="sl-panel-body p-0 table-responsive">
          {loading && users.length === 0 ? (
            <TableSkeleton rows={6} cols={7} />
          ) : (
            <table className="sl-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Details</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                {users.map((u) => (
                  <tr key={u.id}>
                    <td>{u.id}</td>
                    <td className="fw-bold">{u.name}</td>
                    <td>{u.email}</td>
                    <td>{u.role?.name}</td>
                    <td className="small">
                      {u.student
                        ? `Roll: ${u.student.roll_number} (${u.student.department_name})`
                        : u.staff
                        ? `${u.staff.employee_code} — ${u.staff.designation}`
                        : 'Platform Admin'}
                    </td>
                    <td>
                      <span className={`sl-badge ${u.is_active ? 'sl-badge-approved' : 'sl-badge-rejected'}`}>
                        {u.is_active ? 'Active' : 'Inactive'}
                      </span>
                    </td>
                    <td>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-secondary"
                        onClick={() => toggleActive(u)}
                      >
                        {u.is_active ? 'Deactivate' : 'Activate'}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
        {meta && (
          <div className="p-3 border-top">
            <PaginationBar meta={meta} onPageChange={setPage} />
          </div>
        )}
      </div>
    </div>
  );
}
