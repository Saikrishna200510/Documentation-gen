import React, { useEffect, useState, useMemo } from 'react';
import { Link } from 'react-router-dom';
import { cachedGet } from '../../api/client';
import StatusBadge from '../../components/StatusBadge';
import { DashboardSkeleton } from '../../components/SkeletonLoader';

export default function AdminDashboardPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let mounted = true;
    cachedGet('/dashboard/admin', {}, 25000)
      .then((res) => mounted && setData(res.data.data))
      .catch((err) => mounted && setError(err.response?.data?.message || err.message || 'Failed to load dashboard.'))
      .finally(() => mounted && setLoading(false));
    return () => {
      mounted = false;
    };
  }, []);

  const stats = useMemo(() => data?.stats || {}, [data]);
  const statusMap = useMemo(() => data?.status_breakdown || {}, [data]);
  const totalProj = Math.max(stats.total_projects || 1, 1);
  const deptRows = useMemo(() => data?.department_breakdown || [], [data]);
  const maxDept = useMemo(
    () => Math.max(...deptRows.map((d) => Number(d.count || 0)), 1),
    [deptRows]
  );

  if (loading && !data) return <DashboardSkeleton cards={5} rows={6} />;
  if (error && !data) return <div className="alert alert-danger m-3">{error}</div>;

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Super Admin Dashboard — SL IT Solutions</h1>
        <div className="d-flex gap-2">
          <Link to="/admin/users" className="btn btn-sm btn-outline-primary">
            Manage Users
          </Link>
          <Link to="/admin/templates" className="btn btn-sm btn-primary">
            Manage 21 Chapters
          </Link>
        </div>
      </div>

      {/* Key Metrics (Primary Summary) */}
      <div className="row g-3 mb-3">
        <div className="col-6 col-md-4 col-xl">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Total Students</div>
            <div className="sl-stat-value">{stats.total_students ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-4 col-xl">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Total Projects</div>
            <div className="sl-stat-value">{stats.total_projects ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-4 col-xl">
          <div className="sl-stat-box">
            <div className="sl-stat-label">Generated Docs</div>
            <div className="sl-stat-value">{stats.total_generated_documents ?? 0}</div>
          </div>
        </div>
        <div className="col-6 col-md-6 col-xl">
          <div className="sl-stat-box" style={{ borderTopColor: '#9a6700' }}>
            <div className="sl-stat-label">Pending Approvals</div>
            <div className="sl-stat-value">{stats.pending_approvals ?? 0}</div>
          </div>
        </div>
        <div className="col-12 col-md-6 col-xl">
          <div className="sl-stat-box" style={{ borderTopColor: '#1b6e35' }}>
            <div className="sl-stat-label">Completed Projects</div>
            <div className="sl-stat-value">{stats.completed_projects ?? 0}</div>
          </div>
        </div>
      </div>

      {/* Basic Academic Charts */}
      <div className="row g-3 mb-3">
        <div className="col-lg-6">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">Project Status Distribution</div>
            <div className="sl-panel-body">
              {Object.keys(statusMap).length === 0 ? (
                <div className="text-muted small">No project data yet.</div>
              ) : (
                Object.entries(statusMap).map(([statusKey, count]) => {
                  const pct = Math.round((Number(count) / totalProj) * 100);
                  return (
                    <div key={statusKey} className="mb-2">
                      <div className="d-flex justify-content-between small mb-1">
                        <span className="fw-bold text-uppercase">{statusKey.replace('_', ' ')}</span>
                        <span>
                          {count} ({pct}%)
                        </span>
                      </div>
                      <div className="progress" style={{ height: 14, borderRadius: 0 }}>
                        <div
                          className="progress-bar"
                          style={{ width: `${pct}%`, backgroundColor: '#0d47a1' }}
                        />
                      </div>
                    </div>
                  );
                })
              )}
            </div>
          </div>
        </div>

        <div className="col-lg-6">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">Projects by Department</div>
            <div className="sl-panel-body">
              {deptRows.length === 0 ? (
                <div className="text-muted small">No department data yet.</div>
              ) : (
                deptRows.map((d) => {
                  const pct = Math.round((Number(d.count) / maxDept) * 100);
                  return (
                    <div key={d.department} className="mb-2">
                      <div className="d-flex justify-content-between small mb-1">
                        <span className="fw-bold">{d.department}</span>
                        <span>{d.count} project(s)</span>
                      </div>
                      <div className="progress" style={{ height: 14, borderRadius: 0 }}>
                        <div className="progress-bar bg-success" style={{ width: `${pct}%` }} />
                      </div>
                    </div>
                  );
                })
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Pending Approvals Queue */}
      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>Pending Approval Queue</span>
          <Link to="/projects" className="btn btn-sm btn-outline-primary">
            View All Projects
          </Link>
        </div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>Project Title</th>
                <th>Student</th>
                <th>Department</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              {(data?.pending_queue || []).length === 0 ? (
                <tr>
                  <td colSpan="5" className="text-center text-muted py-3">
                    No pending approvals right now.
                  </td>
                </tr>
              ) : (
                data.pending_queue.map((p) => (
                  <tr key={p.id}>
                    <td className="fw-bold">{p.project_title}</td>
                    <td>
                      {p.student_name} ({p.roll_number})
                    </td>
                    <td>{p.department}</td>
                    <td>
                      <StatusBadge status={p.status} />
                    </td>
                    <td>
                      <Link to="/projects" className="btn btn-sm btn-primary">
                        Review
                      </Link>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Recent Activities */}
      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>Recent System Activities</span>
          <Link to="/admin/logs" className="btn btn-sm btn-outline-secondary">
            Full Audit Logs
          </Link>
        </div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>Timestamp</th>
                <th>User</th>
                <th>Action</th>
                <th>Description</th>
              </tr>
            </thead>
            <tbody>
              {(data?.recent_activities || []).map((log) => (
                <tr key={log.id}>
                  <td className="small text-nowrap">
                    {new Date(log.created_at).toLocaleString()}
                  </td>
                  <td>{log.user?.name || 'System'}</td>
                  <td className="small fw-bold">{log.action}</td>
                  <td>{log.description}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
