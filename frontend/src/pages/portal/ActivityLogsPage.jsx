import React, { useEffect, useState, useCallback } from 'react';
import { cachedGet } from '../../api/client';
import PaginationBar from '../../components/PaginationBar';
import { TableSkeleton } from '../../components/SkeletonLoader';
import useDebouncedValue from '../../hooks/useDebouncedValue';

export default function ActivityLogsPage() {
  const [logs, setLogs] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const debouncedSearch = useDebouncedValue(search, 350);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);

  const loadLogs = useCallback(async () => {
    setLoading(true);
    try {
      const res = await cachedGet('/admin/activity-logs', {
        params: { page, search: debouncedSearch || undefined },
      }, 15000);
      setLogs(res.data.data || []);
      setMeta(res.data.meta || null);
    } finally {
      setLoading(false);
    }
  }, [page, debouncedSearch]);

  useEffect(() => {
    loadLogs();
  }, [loadLogs]);

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">System Activity &amp; Audit Logs</h1>
        <input
          type="text"
          className="form-control form-control-sm"
          style={{ maxWidth: 280 }}
          placeholder="Filter by action or description..."
          value={search}
          onChange={(e) => {
            setSearch(e.target.value);
            setPage(1);
          }}
        />
      </div>

      {loading && logs.length === 0 ? (
        <TableSkeleton rows={8} cols={6} />
      ) : (
        <div className="sl-panel">
          <div className="sl-panel-header">
            <span>Audit Trail</span>
            {loading && <span className="small text-muted fw-normal">Updating...</span>}
          </div>
          <div className="sl-panel-body p-0 table-responsive">
            <table className="sl-table">
              <thead>
                <tr>
                  <th>Date &amp; Time</th>
                  <th>User</th>
                  <th>Action</th>
                  <th>Entity</th>
                  <th>Description</th>
                  <th>IP Address</th>
                </tr>
              </thead>
              <tbody>
                {logs.map((l) => (
                  <tr key={l.id}>
                    <td className="small text-nowrap">{new Date(l.created_at).toLocaleString()}</td>
                    <td>{l.user ? `${l.user.name} (${l.user.email})` : 'System'}</td>
                    <td className="small fw-bold">{l.action}</td>
                    <td className="small">{l.entity_type || '-'}</td>
                    <td>{l.description}</td>
                    <td className="small">{l.ip_address || '-'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {meta && (
            <div className="p-3 border-top">
              <PaginationBar meta={meta} onPageChange={setPage} />
            </div>
          )}
        </div>
      )}
    </div>
  );
}
