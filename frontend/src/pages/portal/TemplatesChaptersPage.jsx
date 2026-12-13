import React, { useEffect, useState, useCallback } from 'react';
import api from '../../api/client';

export default function TemplatesChaptersPage() {
  const [templates, setTemplates] = useState([]);
  const [selectedTplId, setSelectedTplId] = useState(null);
  const [newTpl, setNewTpl] = useState({ name: '', university_format: 'Standard A4' });
  const [newChapter, setNewChapter] = useState({ title: '', chapter_type: 'chapter' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const loadTemplates = useCallback(async () => {
    setLoading(true);
    try {
      const res = await api.get('/admin/templates');
      const list = res.data.data || [];
      setTemplates(list);
      if (list.length > 0) {
        setSelectedTplId((prev) => prev || list[0].id);
      }
    } catch (err) {
      setError(err.response?.data?.message || 'Unable to load templates.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadTemplates();
  }, [loadTemplates]);

  const activeTemplate = templates.find((t) => t.id === selectedTplId) || null;

  const handleCreateTemplate = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const res = await api.post('/admin/templates', newTpl);
      setNewTpl({ name: '', university_format: 'Standard A4' });
      setSelectedTplId(res.data.data.id);
      setNotice('Template created with 21 default chapters.');
      loadTemplates();
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to create template.');
    }
  };

  const handleAddChapter = async (e) => {
    e.preventDefault();
    if (!activeTemplate) return;
    setError('');
    try {
      await api.post(`/admin/templates/${activeTemplate.id}/chapters`, newChapter);
      setNewChapter({ title: '', chapter_type: 'chapter' });
      setNotice('Chapter added to template.');
      loadTemplates();
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to add chapter.');
    }
  };

  const handleRenameChapter = async (ch) => {
    const updatedTitle = window.prompt('Rename chapter title:', ch.title);
    if (!updatedTitle || updatedTitle.trim() === ch.title) return;
    try {
      await api.put(`/admin/chapters/${ch.id}`, { title: updatedTitle.trim() });
      setNotice('Chapter renamed.');
      loadTemplates();
    } catch (err) {
      setError(err.response?.data?.message || 'Rename failed.');
    }
  };

  const handleDeleteChapter = async (ch) => {
    if (!window.confirm(`Remove "${ch.title}" from this template?`)) return;
    try {
      await api.delete(`/admin/chapters/${ch.id}`);
      setNotice('Chapter removed.');
      loadTemplates();
    } catch (err) {
      setError(err.response?.data?.message || 'Delete failed.');
    }
  };

  const moveChapter = async (index, direction) => {
    if (!activeTemplate) return;
    const list = [...(activeTemplate.chapters || [])];
    const targetIdx = index + direction;
    if (targetIdx < 0 || targetIdx >= list.length) return;
    const [moved] = list.splice(index, 1);
    list.splice(targetIdx, 0, moved);
    try {
      await api.post(`/admin/templates/${activeTemplate.id}/reorder-chapters`, {
        chapter_ids: list.map((c) => c.id),
      });
      loadTemplates();
    } catch (err) {
      setError(err.response?.data?.message || 'Reorder failed.');
    }
  };

  if (loading) return <div className="p-3">Loading Templates &amp; Chapters...</div>;

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Report Templates &amp; Chapter Formats</h1>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      <div className="row g-3">
        <div className="col-lg-4">
          <div className="sl-panel">
            <div className="sl-panel-header">Documentation Templates</div>
            <div className="sl-panel-body p-0">
              <ul className="list-group list-group-flush small">
                {templates.map((t) => (
                  <li
                    key={t.id}
                    className={`list-group-item list-group-item-action ${
                      t.id === selectedTplId ? 'active' : ''
                    }`}
                    style={{ cursor: 'pointer', borderRadius: 0 }}
                    onClick={() => setSelectedTplId(t.id)}
                  >
                    <div className="fw-bold">{t.name}</div>
                    <div style={{ fontSize: 11, opacity: 0.85 }}>
                      {t.university_format} | {(t.chapters || []).length} chapters
                    </div>
                  </li>
                ))}
              </ul>
            </div>
          </div>

          <div className="sl-panel">
            <div className="sl-panel-header">Create New Template</div>
            <div className="sl-panel-body">
              <form onSubmit={handleCreateTemplate}>
                <div className="mb-2">
                  <label className="form-label">Template Name *</label>
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    required
                    value={newTpl.name}
                    onChange={(e) => setNewTpl({ ...newTpl, name: e.target.value })}
                  />
                </div>
                <div className="mb-2">
                  <label className="form-label">University Format *</label>
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    required
                    value={newTpl.university_format}
                    onChange={(e) => setNewTpl({ ...newTpl, university_format: e.target.value })}
                  />
                </div>
                <button type="submit" className="btn btn-sm btn-primary w-100">
                  + Add Template
                </button>
              </form>
            </div>
          </div>
        </div>

        <div className="col-lg-8">
          {activeTemplate && (
            <div className="sl-panel">
              <div className="sl-panel-header">
                <span>
                  Chapters in "{activeTemplate.name}" ({(activeTemplate.chapters || []).length})
                </span>
              </div>
              <div className="sl-panel-body">
                <form onSubmit={handleAddChapter} className="row g-2 mb-3">
                  <div className="col-md-6">
                    <input
                      type="text"
                      className="form-control form-control-sm"
                      placeholder="New Chapter Title..."
                      required
                      value={newChapter.title}
                      onChange={(e) => setNewChapter({ ...newChapter, title: e.target.value })}
                    />
                  </div>
                  <div className="col-md-3">
                    <select
                      className="form-select form-select-sm"
                      value={newChapter.chapter_type}
                      onChange={(e) => setNewChapter({ ...newChapter, chapter_type: e.target.value })}
                    >
                      <option value="front_matter">Front Matter</option>
                      <option value="chapter">Chapter</option>
                      <option value="back_matter">Back Matter</option>
                    </select>
                  </div>
                  <div className="col-md-3">
                    <button type="submit" className="btn btn-sm btn-primary w-100">
                      + Add Chapter
                    </button>
                  </div>
                </form>

                <div className="table-responsive">
                  <table className="sl-table">
                    <thead>
                      <tr>
                        <th style={{ width: 60 }}>Order</th>
                        <th>Chapter Title</th>
                        <th>Type</th>
                        <th style={{ width: 220 }}>Actions (Reorder / Rename / Remove)</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(activeTemplate.chapters || []).map((ch, idx) => (
                        <tr key={ch.id}>
                          <td>{idx + 1}</td>
                          <td className="fw-bold">{ch.title}</td>
                          <td className="small text-uppercase">{ch.chapter_type.replace('_', ' ')}</td>
                          <td>
                            <div className="d-flex gap-1">
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-secondary"
                                disabled={idx === 0}
                                onClick={() => moveChapter(idx, -1)}
                              >
                                Up
                              </button>
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-secondary"
                                disabled={idx === activeTemplate.chapters.length - 1}
                                onClick={() => moveChapter(idx, 1)}
                              >
                                Down
                              </button>
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-primary"
                                onClick={() => handleRenameChapter(ch)}
                              >
                                Rename
                              </button>
                              <button
                                type="button"
                                className="btn btn-sm btn-outline-danger"
                                onClick={() => handleDeleteChapter(ch)}
                              >
                                Remove
                              </button>
                            </div>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
