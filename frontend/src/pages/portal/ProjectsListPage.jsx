import React, { useEffect, useState, useCallback } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api from '../../api/client';
import { useAuth } from '../../auth/AuthContext';
import StatusBadge from '../../components/StatusBadge';
import PaginationBar from '../../components/PaginationBar';

export default function ProjectsListPage() {
  const { user } = useAuth();
  const navigate = useNavigate();

  const [projects, setProjects] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [busyId, setBusyId] = useState(null);
  const [error, setError] = useState('');

  const fetchProjects = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await api.get('/projects', {
        params: {
          page,
          per_page: 10,
          search: search || undefined,
          status: statusFilter || undefined,
        },
      });
      setProjects(res.data.data || []);
      setMeta(res.data.meta || null);
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to load projects.');
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => {
    fetchProjects();
  }, [fetchProjects]);

  const handleGenerate = async (project) => {
    setBusyId(project.id);
    try {
      const res = await api.post(`/projects/${project.id}/generate-document`, {
        template_id: project.template_id,
      });
      navigate(`/documents/${res.data.data.id}/edit`);
    } catch (err) {
      setError(err.response?.data?.message || 'Could not generate document.');
    } finally {
      setBusyId(null);
    }
  };

  const handleApprove = async (project, actionStatus) => {
    const remarks = window.prompt(
      `Enter review remarks for ${actionStatus === 'approved' ? 'approval' : 'revision'}:`,
      actionStatus === 'approved' ? 'Verified formatting and chapters.' : 'Please update Chapter 7 diagrams.'
    );
    if (remarks === null) return;
    setBusyId(project.id);
    try {
      await api.post(`/projects/${project.id}/review`, {
        status: actionStatus,
        remarks,
      });
      await fetchProjects();
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to submit review.');
    } finally {
      setBusyId(null);
    }
  };

  const handleSubmitForReview = async (project) => {
    setBusyId(project.id);
    try {
      await api.post(`/projects/${project.id}/submit`);
      await fetchProjects();
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to submit project.');
    } finally {
      setBusyId(null);
    }
  };

  const canReview = user?.role === 'super_admin' || user?.role === 'staff';

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">
          {user?.role === 'student' ? 'My Final-Year Projects' : 'Project Documentation Management'}
        </h1>
        <Link to="/projects/new" className="btn btn-primary btn-sm">
          + Create New Project
        </Link>
      </div>

      {/* Filter Bar */}
      <div className="sl-panel">
        <div className="sl-panel-body">
          <div className="row g-2 align-items-end">
            <div className="col-md-5">
              <label className="form-label">Search Title / Student / Roll No</label>
              <input
                type="text"
                className="form-control"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
                placeholder="Search projects..."
              />
            </div>
            <div className="col-md-3">
              <label className="form-label">Status Filter</label>
              <select
                className="form-select"
                value={statusFilter}
                onChange={(e) => {
                  setStatusFilter(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="in_progress">In Progress</option>
                <option value="submitted">Submitted</option>
                <option value="approved">Approved</option>
                <option value="revision_requested">Revision Requested</option>
                <option value="completed">Completed</option>
              </select>
            </div>
            <div className="col-md-2">
              <button
                type="button"
                className="btn btn-outline-secondary w-100"
                onClick={() => {
                  setSearch('');
                  setStatusFilter('');
                  setPage(1);
                }}
              >
                Reset
              </button>
            </div>
          </div>
        </div>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}

      <div className="sl-panel">
        <div className="sl-panel-header">Projects Table</div>
        <div className="sl-panel-body p-0 table-responsive">
          {loading ? (
            <div className="p-3">Loading projects...</div>
          ) : (
            <table className="sl-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Project Title</th>
                  <th>Student (Roll No)</th>
                  <th>Department / Year</th>
                  <th>Status</th>
                  <th>Documentation</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {projects.length === 0 ? (
                  <tr>
                    <td colSpan="7" className="text-center py-4 text-muted">
                      No projects found. Click "+ Create New Project" to get started.
                    </td>
                  </tr>
                ) : (
                  projects.map((p) => {
                    const doc = p.latest_document;
                    return (
                      <tr key={p.id}>
                        <td>#{p.id}</td>
                        <td>
                          <div className="fw-bold">{p.project_title}</div>
                          <div className="small text-muted">{p.project_domain}</div>
                        </td>
                        <td>
                          <div>{p.student_name}</div>
                          <div className="small text-muted">{p.roll_number}</div>
                        </td>
                        <td>
                          <div>{p.department}</div>
                          <div className="small text-muted">{p.academic_year}</div>
                        </td>
                        <td>
                          <StatusBadge status={p.status} />
                        </td>
                        <td>
                          {doc ? (
                            <div className="d-flex flex-wrap gap-1">
                              <Link to={`/documents/${doc.id}/edit`} className="btn btn-sm btn-primary">
                                Open Editor
                              </Link>
                              <Link to={`/documents/${doc.id}/preview`} className="btn btn-sm btn-outline-primary">
                                Preview / Export
                              </Link>
                            </div>
                          ) : (
                            <button
                              type="button"
                              className="btn btn-sm btn-success"
                              disabled={busyId === p.id}
                              onClick={() => handleGenerate(p)}
                            >
                              {busyId === p.id ? 'Generating...' : 'Generate Report'}
                            </button>
                          )}
                        </td>
                        <td>
                          <div className="d-flex flex-wrap gap-1">
                            <Link to={`/projects/${p.id}/edit`} className="btn btn-sm btn-outline-secondary">
                              Edit Details
                            </Link>
                            {p.status !== 'submitted' && p.status !== 'approved' && doc && (
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-primary"
                                disabled={busyId === p.id}
                                onClick={() => handleSubmitForReview(p)}
                              >
                                Submit Review
                              </button>
                            )}
                            {canReview && (
                              <>
                                <button
                                  type="button"
                                  className="btn btn-sm btn-success"
                                  disabled={busyId === p.id}
                                  onClick={() => handleApprove(p, 'approved')}
                                >
                                  Approve
                                </button>
                                <button
                                  type="button"
                                  className="btn btn-sm btn-outline-danger"
                                  disabled={busyId === p.id}
                                  onClick={() => handleApprove(p, 'revision_requested')}
                                >
                                  Revision
                                </button>
                              </>
                            )}
                          </div>
                        </td>
                      </tr>
                    );
                  })
                )}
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
