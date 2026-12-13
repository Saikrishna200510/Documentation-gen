import React from 'react';

export function DashboardSkeleton({ cards = 4, rows = 5 }) {
  return (
    <div>
      <div className="sl-page-header">
        <div className="sl-skeleton-line" style={{ width: 260, height: 22 }} />
        <div className="sl-skeleton-line" style={{ width: 130, height: 28 }} />
      </div>
      <div className="row g-3 mb-3">
        {Array.from({ length: cards }).map((_, i) => (
          <div className="col-6 col-md-3" key={i}>
            <div className="sl-stat-box">
              <div className="sl-skeleton-line mb-2" style={{ width: '65%', height: 12 }} />
              <div className="sl-skeleton-line" style={{ width: '40%', height: 26 }} />
            </div>
          </div>
        ))}
      </div>
      <TableSkeleton rows={rows} cols={4} />
    </div>
  );
}

export function TableSkeleton({ rows = 5, cols = 5 }) {
  return (
    <div className="sl-panel">
      <div className="sl-panel-header">
        <div className="sl-skeleton-line" style={{ width: 180, height: 16 }} />
      </div>
      <div className="sl-panel-body p-0">
        <table className="sl-table">
          <tbody>
            {Array.from({ length: rows }).map((_, r) => (
              <tr key={r}>
                {Array.from({ length: cols }).map((__, c) => (
                  <td key={c}>
                    <div className="sl-skeleton-line" style={{ width: c === 0 ? '80%' : '60%', height: 13 }} />
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}

export function PageLoader({ label = 'Loading module...' }) {
  return (
    <div className="sl-panel m-2">
      <div className="sl-panel-body d-flex align-items-center gap-2 small text-muted">
        <span className="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true" />
        <span>{label}</span>
      </div>
    </div>
  );
}
