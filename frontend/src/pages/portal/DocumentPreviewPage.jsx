import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api, { cachedGet } from '../../api/client';
import { PageLoader } from '../../components/SkeletonLoader';

export default function DocumentPreviewPage() {
  const { documentId } = useParams();
  const [doc, setDoc] = useState(null);
  const [versions, setVersions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState('');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const [docRes, verRes] = await Promise.all([
          cachedGet(`/documents/${documentId}`, {}, 10000),
          cachedGet(`/documents/${documentId}/versions`, {}, 10000),
        ]);
        if (!mounted) return;
        setDoc(docRes.data.data);
        setVersions(verRes.data.data || []);
      } catch (err) {
        if (mounted) setError(err.response?.data?.message || 'Unable to load preview.');
      } finally {
        if (mounted) setLoading(false);
      }
    }
    load();
    return () => {
      mounted = false;
    };
  }, [documentId]);

  const handleExport = async (format) => {
    setExporting(format);
    setError('');
    setNotice('');
    try {
      const res = await api.post(`/documents/${documentId}/export`, { format });
      const file = res.data.data;
      const dl = await api.get(`/generated-files/${file.id}/download`, {
        responseType: 'blob',
      });
      const url = window.URL.createObjectURL(new Blob([dl.data]));
      const a = document.createElement('a');
      a.href = url;
      a.download = file.file_name;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
      setNotice(
        res.data.reused
          ? `Downloaded cached ${file.file_name} instantly (content unchanged).`
          : `Exported ${file.file_name} successfully.`
      );
    } catch (err) {
      setError(err.response?.data?.message || `Failed to export ${format.toUpperCase()}.`);
    } finally {
      setExporting('');
    }
  };

  if (loading) return <PageLoader label="Loading A4 Document Preview..." />;
  if (!doc) return <div className="alert alert-danger">{error || 'Document not found.'}</div>;

  return (
    <div>
      <div className="sl-page-header">
        <div>
          <h1 className="sl-page-title">Document Preview: {doc.title}</h1>
          <div className="small text-muted">
            Standard A4 | Times New Roman 12pt | 1.5 Line Spacing | SL IT Solutions
          </div>
        </div>
        <div className="d-flex flex-wrap gap-2">
          <Link to={`/documents/${documentId}/edit`} className="btn btn-sm btn-outline-primary">
            Back to Editor
          </Link>
          <button
            type="button"
            className="btn btn-sm btn-success"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('docx')}
          >
            {exporting === 'docx' ? 'Generating DOCX...' : 'Export Microsoft Word (.docx)'}
          </button>
          <button
            type="button"
            className="btn btn-sm btn-danger"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('pdf')}
          >
            {exporting === 'pdf' ? 'Generating PDF...' : 'Export PDF (.pdf)'}
          </button>
        </div>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      <div className="row g-3">
        <div className="col-lg-9">
          <div className="sl-a4-canvas-wrap">
            {(doc.chapters || []).map((ch, idx) => (
              <div className="sl-a4-page" key={ch.id}>
                <div className="sl-a4-header">
                  <span>{doc.header_text || doc.title}</span>
                  <span>{ch.title}</span>
                </div>
                <div
                  className="sl-editable-area"
                  dangerouslySetInnerHTML={{ __html: ch.content_html || '' }}
                />
                <div className="sl-a4-footer">
                  <span>{doc.footer_text || 'SL IT Solutions — Final Year Project Report'}</span>
                  <span>{doc.show_page_numbers !== false ? `Page ${idx + 1}` : ''}</span>
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="col-lg-3">
          <div className="sl-panel">
            <div className="sl-panel-header">Version History ({versions.length})</div>
            <div className="sl-panel-body p-0">
              <table className="sl-table">
                <thead>
                  <tr>
                    <th>Ver</th>
                    <th>Summary</th>
                  </tr>
                </thead>
                <tbody>
                  {versions.length === 0 ? (
                    <tr>
                      <td colSpan="2" className="text-muted text-center">
                        No manual snapshots yet.
                      </td>
                    </tr>
                  ) : (
                    versions.map((v) => (
                      <tr key={v.id}>
                        <td>v{v.version_number}</td>
                        <td className="small">
                          <div>{v.change_summary}</div>
                          <div className="text-muted">
                            {new Date(v.created_at).toLocaleString()}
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
      </div>
    </div>
  );
}
