import React, { useEffect, useState } from 'react';
import api from '../../api/client';

export default function CategoriesPage() {
  const [categories, setCategories] = useState([]);
  const [form, setForm] = useState({ name: '', description: '' });
  const [error, setError] = useState('');

  const load = async () => {
    try {
      const res = await api.get('/admin/categories');
      setCategories(res.data.data || []);
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to load categories.');
    }
  };

  useEffect(() => {
    load();
  }, []);

  const handleAdd = async (e) => {
    e.preventDefault();
    setError('');
    try {
      await api.post('/admin/categories', form);
      setForm({ name: '', description: '' });
      load();
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to create category.');
    }
  };

  const handleDelete = async (id) => {
    if (!window.confirm('Delete this project category?')) return;
    await api.delete(`/admin/categories/${id}`);
    load();
  };

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Project Categories Management</h1>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}

      <div className="sl-panel">
        <div className="sl-panel-header">Add Project Category</div>
        <div className="sl-panel-body">
          <form onSubmit={handleAdd} className="row g-2">
            <div className="col-md-4">
              <input
                type="text"
                className="form-control form-control-sm"
                placeholder="Category Name"
                required
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
              />
            </div>
            <div className="col-md-6">
              <input
                type="text"
                className="form-control form-control-sm"
                placeholder="Description"
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
              />
            </div>
            <div className="col-md-2">
              <button type="submit" className="btn btn-sm btn-primary w-100">
                + Add Category
              </button>
            </div>
          </form>
        </div>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">Categories Table</div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Category Name</th>
                <th>Description</th>
                <th>Projects</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              {categories.map((c) => (
                <tr key={c.id}>
                  <td>{c.id}</td>
                  <td className="fw-bold">{c.name}</td>
                  <td>{c.description}</td>
                  <td>{c.projects_count ?? 0}</td>
                  <td>
                    <button
                      type="button"
                      className="btn btn-sm btn-outline-danger"
                      onClick={() => handleDelete(c.id)}
                    >
                      Delete
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
