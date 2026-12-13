import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { cachedGet } from '../../api/client';
import StatusBadge from '../../components/StatusBadge';
import { DashboardSkeleton } from '../../components/SkeletonLoader';

export default function StaffDashboardPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    cachedGet('/dashboard/staff', {}, 20000)
      .then((res) => mounted && setData(res.data.data))
      .catch((err) => mounted && setError(err.response?.data?.message || err.message || 'Failed to load staff dashboard.'))
      .finally(() => mounted && setLoading(false));
    return () => {
      mounted = false;
    };
  }, []);

  if (loading && !data) return <DashboardSkeleton cards={3} rows={5} />;
  if (error && !data) return <div className="alert alert-danger m-3">{error}</div>;

  const stats = data?.stats || {};

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Staff / Documentation Team Dashboard</h1>
        <Link to="/projects/new" className="btn btn-sm btn-primary">
          + Create Student Project
        </Link>
      </div>

      <div className="row g-3 mb-3">
        <div className="col-md-4">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Assigned / Accessible Projects</div>
            <div className="sl-stat-value">{stats.assigned_projects ?? 0}</div>
          </div>
        </div>
        <div className="col-md-4">
          <div className="sl-stat-box" style={{ borderTopColor: '#9a6700' }}>
            <div className="sl-stat-label">Pending Reviews</div>
            <div className="sl-stat-value">{stats.pending_reviews ?? 0}</div>
          </div>
        </div>
        <div className="col-md-4">
          <div className="sl-stat-box" style={{ borderTopColor: '#1b6e35' }}>
            <div className="sl-stat-label">Approved by You</div>
            <div className="sl-stat-value">{stats.approved_count ?? 0}</div>
          </div>
        </div>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>Projects for Review &amp; Documentation Editing</span>
          <Link to="/projects" className="btn btn-sm btn-outline-primary">
            Manage All Assigned Projects
          </Link>
        </div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>Project Title</th>
                <th>Student (Roll No)</th>
                <th>Status</th>
                <th>Document</th>
              </tr>
            </thead>
            <tbody>
              {(data?.projects || []).map((p) => (
                <tr key={p.id}>
                  <td className="fw-bold">{p.project_title}</td>
                  <td>
                    {p.student_name} ({p.roll_number})
                  </td>
                  <td>
                    <StatusBadge status={p.status} />
                  </td>
                  <td>
                    {p.latest_document ? (
                      <div className="d-flex gap-1">
                        <Link to={`/documents/${p.latest_document.id}/edit`} className="btn btn-sm btn-primary">
                          Edit Report
                        </Link>
                        <Link to={`/documents/${p.latest_document.id}/preview`} className="btn btn-sm btn-outline-primary">
                          Preview
                        </Link>
                      </div>
                    ) : (
                      <Link to="/projects" className="btn btn-sm btn-outline-secondary">
                        Open Project
                      </Link>
                    )}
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
