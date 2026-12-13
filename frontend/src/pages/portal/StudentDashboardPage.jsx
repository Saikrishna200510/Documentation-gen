import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { cachedGet } from '../../api/client';
import StatusBadge from '../../components/StatusBadge';
import { DashboardSkeleton } from '../../components/SkeletonLoader';

export default function StudentDashboardPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    cachedGet('/dashboard/student', {}, 20000)
      .then((res) => mounted && setData(res.data.data))
      .catch((err) => mounted && setError(err.response?.data?.message || err.message || 'Failed to load student dashboard.'))
      .finally(() => mounted && setLoading(false));
    return () => {
      mounted = false;
    };
  }, []);

  if (loading && !data) return <DashboardSkeleton cards={4} rows={4} />;
  if (error && !data) return <div className="alert alert-danger m-3">{error}</div>;

  const stats = data?.stats || {};

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Student Project Documentation Dashboard</h1>
        <Link to="/projects/new" className="btn btn-sm btn-primary">
          + Create New Project
        </Link>
      </div>

      <div className="row g-3 mb-3">
        <div className="col-6 col-md-3">
          <div className="sl-stat-box">
            <div className="sl-stat-label">My Projects</div>
            <div className="sl-stat-value">{stats.total_projects ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-3">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Generated Reports</div>
            <div className="sl-stat-value">{stats.generated_documents ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-3">
          <div className="sl-stat-box" style={{ borderTopColor: '#1b6e35' }}>
            <div className="sl-stat-label">Approved</div>
            <div className="sl-stat-value">{stats.approved_projects ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-3">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Recent Exports</div>
            <div className="sl-stat-value">{stats.total_downloads ?? 0}</div>
          </div>
        </div>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>My Projects</span>
          <Link to="/projects" className="btn btn-sm btn-outline-primary">
            View All Projects
          </Link>
        </div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>Project Title</th>
                <th>Domain</th>
                <th>Status</th>
                <th>Latest Review Remarks</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {(data?.projects || []).length === 0 ? (
                <tr>
                  <td colSpan="5" className="text-center py-3 text-muted">
                    No projects created yet. Click "+ Create New Project" above.
                  </td>
                </tr>
              ) : (
                data.projects.map((p) => (
                  <tr key={p.id}>
                    <td className="fw-bold">{p.project_title}</td>
                    <td>{p.project_domain}</td>
                    <td>
                      <StatusBadge status={p.status} />
                    </td>
                    <td className="small">{p.approvals?.[0]?.remarks || '—'}</td>
                    <td>
                      <div className="d-flex flex-wrap gap-1">
                        <Link to={`/projects/${p.id}/edit`} className="btn btn-sm btn-outline-secondary">
                          Edit Info
                        </Link>
                        {p.latest_document ? (
                          <>
                            <Link to={`/documents/${p.latest_document.id}/edit`} className="btn btn-sm btn-primary">
                              Edit Chapters
                            </Link>
                            <Link to={`/documents/${p.latest_document.id}/preview`} className="btn btn-sm btn-success">
                              Export PDF / DOCX
                            </Link>
                          </>
                        ) : (
                          <Link to="/projects" className="btn btn-sm btn-primary">
                            Generate Report
                          </Link>
                        )}
                      </div>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
