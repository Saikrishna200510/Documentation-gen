import React, { useEffect, useState, useCallback } from 'react';
import api from '../../api/client';
import PaginationBar from '../../components/PaginationBar';

export default function DownloadsHistoryPage() {
  const [files, setFiles] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const [fileType, setFileType] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const loadFiles = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.get('/generated-files', {
        params: {
          page,
          search: search || undefined,
          file_type: fileType || undefined,
        },
      });
      setFiles(res.data.data || []);
      setMeta(res.data.meta || null);
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to load generated files.');
    } finally {
      setLoading(false);
    }
  }, [page, search, fileType]);

  useEffect(() => {
    loadFiles();
  }, [loadFiles]);

  const handleDownload = async (file) => {
    try {
      const res = await api.get(`/generated-files/${file.id}/download`, { responseType: 'blob' });
      const url = window.URL.createObjectURL(new Blob([res.data]));
      const a = document.createElement('a');
      a.href = url;
      a.download = file.file_name;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
      loadFiles();
    } catch (err) {
      setError(err.response?.data?.message || 'Download failed.');
    }
  };

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Generated Documents &amp; Download History</h1>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-body">
          <div className="row g-2">
            <div className="col-md-5">
              <input
                type="text"
                className="form-control"
                placeholder="Search file name or project title..."
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
              />
            </div>
            <div className="col-md-3">
              <select
                className="form-select"
                value={fileType}
                onChange={(e) => {
                  setFileType(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">All Formats (DOCX &amp; PDF)</option>
                <option value="docx">Microsoft Word (.docx)</option>
                <option value="pdf">PDF (.pdf)</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}

      <div className="sl-panel">
        <div className="sl-panel-header">Exported Files</div>
        <div className="sl-panel-body p-0 table-responsive">
          {loading ? (
            <div className="p-3">Loading download history...</div>
          ) : (
            <table className="sl-table">
              <thead>
                <tr>
                  <th>File Name</th>
                  <th>Project Title</th>
                  <th>Format</th>
                  <th>Size</th>
                  <th>Downloads</th>
                  <th>Generated At</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                {files.length === 0 ? (
                  <tr>
                    <td colSpan="7" className="text-center py-4 text-muted">
                      No exported documents yet. Open a project document and click Download DOCX or PDF.
                    </td>
                  </tr>
                ) : (
                  files.map((f) => (
                    <tr key={f.id}>
                      <td className="fw-bold">{f.file_name}</td>
                      <td>{f.project?.project_title || '-'}</td>
                      <td className="text-uppercase fw-bold">{f.file_type}</td>
                      <td>{Math.max(1, Math.round((f.file_size || 0) / 1024))} KB</td>
                      <td>{f.download_count}</td>
                      <td className="small">{new Date(f.created_at).toLocaleString()}</td>
                      <td>
                        <button
                          type="button"
                          className="btn btn-sm btn-primary"
                          onClick={() => handleDownload(f)}
                        >
                          Download
                        </button>
                      </td>
                    </tr>
                  ))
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
