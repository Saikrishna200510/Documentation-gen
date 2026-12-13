import React, { useEffect, useRef, useState, useCallback, useMemo } from 'react';
import { Link, useParams } from 'react-router-dom';
import api, { cachedGet } from '../../api/client';
import { PageLoader } from '../../components/SkeletonLoader';

export default function DocumentEditorPage() {
  const { documentId } = useParams();
  const editorRef = useRef(null);
  const fileInputRef = useRef(null);
  const autosaveTimerRef = useRef(null);

  const [doc, setDoc] = useState(null);
  const [chapters, setChapters] = useState([]);
  const [activeChapterId, setActiveChapterId] = useState(null);
  const [headerText, setHeaderText] = useState('');
  const [footerText, setFooterText] = useState('SL IT Solutions — Final Year Project Report');
  const [showPageNumbers, setShowPageNumbers] = useState(true);
  const [loading, setLoading] = useState(true);
  const [savingState, setSavingState] = useState('Saved');
  const [exporting, setExporting] = useState('');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const activeChapter = useMemo(
    () => chapters.find((c) => c.id === activeChapterId) || null,
    [chapters, activeChapterId]
  );

  const loadDocument = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await cachedGet(`/documents/${documentId}`, {}, 10000);
      const d = res.data.data;
      setDoc(d);
      setChapters(d.chapters || []);
      setHeaderText(d.header_text || d.title || '');
      setFooterText(d.footer_text || 'SL IT Solutions — Final Year Project Documentation');
      setShowPageNumbers(d.show_page_numbers !== false);
      if (d.chapters && d.chapters.length > 0) {
        setActiveChapterId((prev) => prev || d.chapters[0].id);
      }
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to load document.');
    } finally {
      setLoading(false);
    }
  }, [documentId]);

  useEffect(() => {
    loadDocument();
    return () => {
      if (autosaveTimerRef.current) clearTimeout(autosaveTimerRef.current);
    };
  }, [loadDocument]);

  // Sync contentEditable DOM when switching active chapter
  useEffect(() => {
    if (editorRef.current && activeChapter) {
      editorRef.current.innerHTML = activeChapter.content_html || '';
    }
  }, [activeChapterId]); // eslint-disable-line react-hooks/exhaustive-deps

  const saveChapterContent = useCallback(
    async (chapterId, html, createVersion = false) => {
      if (!chapterId) return;
      setSavingState('Saving...');
      try {
        const res = await api.put(`/documents/${documentId}/chapters/${chapterId}`, {
          content_html: html,
          create_version: createVersion,
        });
        const updated = res.data.data;
        setChapters((prev) =>
          prev.map((ch) => (ch.id === chapterId ? { ...ch, ...updated } : ch))
        );
        setSavingState(`Saved at ${new Date().toLocaleTimeString()}`);
      } catch (err) {
        setSavingState('Save Error');
        setError(err.response?.data?.message || 'Auto-save failed.');
      }
    },
    [documentId]
  );

  const handleEditorInput = () => {
    if (!editorRef.current || !activeChapterId) return;
    const html = editorRef.current.innerHTML;
    setChapters((prev) =>
      prev.map((ch) => (ch.id === activeChapterId ? { ...ch, content_html: html } : ch))
    );
    setSavingState('Unsaved changes...');
    if (autosaveTimerRef.current) clearTimeout(autosaveTimerRef.current);
    autosaveTimerRef.current = setTimeout(() => {
      saveChapterContent(activeChapterId, html, false);
    }, 1500);
  };

  const switchChapter = async (nextChapterId) => {
    if (autosaveTimerRef.current) {
      clearTimeout(autosaveTimerRef.current);
      if (editorRef.current && activeChapterId) {
        await saveChapterContent(activeChapterId, editorRef.current.innerHTML, false);
      }
    }
    setActiveChapterId(nextChapterId);
  };

  const execFormat = (cmd, value = null) => {
    if (!editorRef.current) return;
    editorRef.current.focus();
    document.execCommand(cmd, false, value);
    handleEditorInput();
  };

  const insertTable = () => {
    const rowsInput = window.prompt('Number of rows (including header):', '3');
    const colsInput = window.prompt('Number of columns:', '3');
    const rows = Math.min(Math.max(parseInt(rowsInput || '0', 10), 1), 15);
    const cols = Math.min(Math.max(parseInt(colsInput || '0', 10), 1), 10);
    if (!rows || !cols) return;

    let html = '<table><thead><tr>';
    for (let c = 0; c < cols; c += 1) {
      html += `<th>Column ${c + 1}</th>`;
    }
    html += '</tr></thead><tbody>';
    for (let r = 1; r < rows; r += 1) {
      html += '<tr>';
      for (let c = 0; c < cols; c += 1) {
        html += '<td>Data</td>';
      }
      html += '</tr>';
    }
    html += '</tbody></table><p><br/></p>';
    execFormat('insertHTML', html);
  };

  const insertPageBreak = () => {
    execFormat(
      'insertHTML',
      '<div class="sl-page-break" data-page-break="true">--- PAGE BREAK ---</div><p><br/></p>'
    );
  };

  const handleImageUpload = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('image', file);
    setError('');
    try {
      const res = await api.post(`/documents/${documentId}/upload-image`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      const url = res.data.data.url;
      execFormat('insertHTML', `<p style="text-align:center;"><img src="${url}" loading="lazy" alt="Figure" /></p>`);
      setNotice('Image uploaded and inserted into chapter.');
    } catch (err) {
      setError(err.response?.data?.message || 'Image upload failed (PNG/JPG/GIF max 5MB).');
    } finally {
      e.target.value = '';
    }
  };

  const saveDocumentMeta = async () => {
    setError('');
    try {
      await api.put(`/documents/${documentId}`, {
        header_text: headerText,
        footer_text: footerText,
        show_page_numbers: showPageNumbers,
      });
      setNotice('Header, footer, and page numbering settings saved.');
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to save document settings.');
    }
  };

  const handleExport = async (type) => {
    if (editorRef.current && activeChapterId) {
      await saveChapterContent(activeChapterId, editorRef.current.innerHTML, false);
    }
    setExporting(type);
    setError('');
    try {
      const res = await api.post(`/documents/${documentId}/export`, { format: type });
      const fileData = res.data.data;
      const downloadRes = await api.get(`/generated-files/${fileData.id}/download`, {
        responseType: 'blob',
      });
      const blobUrl = window.URL.createObjectURL(new Blob([downloadRes.data]));
      const a = document.createElement('a');
      a.href = blobUrl;
      a.download = fileData.file_name;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(blobUrl);
      setNotice(
        res.data.reused
          ? `Downloaded cached ${fileData.file_name} (no document changes since last export)`
          : `Generated and downloaded ${fileData.file_name}`
      );
    } catch (err) {
      setError(err.response?.data?.message || `Failed to export ${type.toUpperCase()}.`);
    } finally {
      setExporting('');
    }
  };

  if (loading) return <PageLoader label="Loading A4 Document Editor..." />;
  if (!doc) return <div className="alert alert-danger m-3">{error || 'Document not found.'}</div>;

  return (
    <div>
      <div className="sl-page-header">
        <div>
          <h1 className="sl-page-title">Document Editor: {doc.title}</h1>
          <div className="small text-muted">
            Project #{doc.project_id} | Auto-save status: <strong>{savingState}</strong>
          </div>
        </div>
        <div className="d-flex flex-wrap gap-2">
          <button
            type="button"
            className="btn btn-sm btn-primary"
            onClick={() =>
              editorRef.current &&
              activeChapterId &&
              saveChapterContent(activeChapterId, editorRef.current.innerHTML, true)
            }
          >
            Save Version Snapshot
          </button>
          <Link to={`/documents/${documentId}/preview`} className="btn btn-sm btn-outline-primary">
            Full Preview
          </Link>
          <button
            type="button"
            className="btn btn-sm btn-success"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('docx')}
          >
            {exporting === 'docx' ? 'Generating DOCX...' : 'Download DOCX'}
          </button>
          <button
            type="button"
            className="btn btn-sm btn-danger"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('pdf')}
          >
            {exporting === 'pdf' ? 'Generating PDF...' : 'Download PDF'}
          </button>
        </div>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      {/* Header, Footer & Page Numbering Bar */}
      <div className="sl-panel mb-3">
        <div className="sl-panel-header">Document Header, Footer &amp; Page Numbering</div>
        <div className="sl-panel-body py-2">
          <div className="row g-2 align-items-end">
            <div className="col-md-4">
              <label className="form-label">Header Text</label>
              <input
                type="text"
                className="form-control form-control-sm"
                value={headerText}
                onChange={(e) => setHeaderText(e.target.value)}
              />
            </div>
            <div className="col-md-4">
              <label className="form-label">Footer Text</label>
              <input
                type="text"
                className="form-control form-control-sm"
                value={footerText}
                onChange={(e) => setFooterText(e.target.value)}
              />
            </div>
            <div className="col-md-2">
              <div className="form-check mb-1">
                <input
                  id="showPageNumbers"
                  type="checkbox"
                  className="form-check-input"
                  checked={showPageNumbers}
                  onChange={(e) => setShowPageNumbers(e.target.checked)}
                />
                <label htmlFor="showPageNumbers" className="form-check-label small fw-bold">
                  Page Numbers
                </label>
              </div>
            </div>
            <div className="col-md-2">
              <button type="button" className="btn btn-sm btn-outline-primary w-100" onClick={saveDocumentMeta}>
                Apply Settings
              </button>
            </div>
          </div>
        </div>
      </div>

      <div className="row g-3">
        {/* Left Chapter List */}
        <div className="col-lg-3">
          <div className="sl-panel">
            <div className="sl-panel-header">Chapters ({chapters.length})</div>
            <div style={{ maxHeight: '72vh', overflowY: 'auto' }}>
              <ul className="list-group list-group-flush small">
                {chapters.map((ch, idx) => (
                  <li
                    key={ch.id}
                    className={`list-group-item list-group-item-action ${
                      ch.id === activeChapterId ? 'active' : ''
                    }`}
                    style={{ cursor: 'pointer', borderRadius: 0 }}
                    onClick={() => switchChapter(ch.id)}
                  >
                    <div className="fw-bold">
                      {idx + 1}. {ch.title}
                    </div>
                    <div style={{ fontSize: 11, opacity: 0.85 }}>
                      {ch.word_count || 0} words
                    </div>
                  </li>
                ))}
              </ul>
            </div>
          </div>
        </div>

        {/* Right Word-like Editor */}
        <div className="col-lg-9">
          {activeChapter ? (
            <div>
              <div className="bg-light border border-bottom-0 px-3 py-2 d-flex justify-content-between align-items-center">
                <strong style={{ color: '#002b5c' }}>
                  Editing: {activeChapter.title}
                </strong>
                <span className="small text-muted">
                  Times New Roman | 12pt Body / 14pt Headings | 1.5 Line Spacing | A4
                </span>
              </div>

              {/* Traditional Word Toolbar */}
              <div className="sl-editor-toolbar">
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('formatBlock', 'h1')}>
                  H1 (14pt)
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('formatBlock', 'h2')}>
                  H2
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('formatBlock', 'h3')}>
                  H3
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('formatBlock', 'p')}>
                  Paragraph
                </button>
                <span className="sl-toolbar-sep" />
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('bold')}>
                  <strong>B</strong>
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('italic')}>
                  <em>I</em>
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('underline')}>
                  <u>U</u>
                </button>
                <span className="sl-toolbar-sep" />
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('insertUnorderedList')}>
                  • Bullets
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('insertOrderedList')}>
                  1. Numbered
                </button>
                <span className="sl-toolbar-sep" />
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('justifyLeft')}>
                  Left
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('justifyCenter')}>
                  Center
                </button>
                <button type="button" className="sl-toolbar-btn" onClick={() => execFormat('justifyFull')}>
                  Justify
                </button>
                <span className="sl-toolbar-sep" />
                <button type="button" className="sl-toolbar-btn" onClick={insertTable}>
                  + Table
                </button>
                <button
                  type="button"
                  className="sl-toolbar-btn"
                  onClick={() => fileInputRef.current?.click()}
                >
                  + Image
                </button>
                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/png,image/jpeg,image/gif"
                  className="d-none"
                  onChange={handleImageUpload}
                />
                <button type="button" className="sl-toolbar-btn" onClick={insertPageBreak}>
                  + Page Break
                </button>
              </div>

              {/* A4 Page Editing Canvas */}
              <div className="sl-a4-canvas-wrap">
                <div className="sl-a4-page">
                  <div className="sl-a4-header">
                    <span>{headerText}</span>
                    <span>{activeChapter.title}</span>
                  </div>

                  <div
                    ref={editorRef}
                    className="sl-editable-area"
                    contentEditable
                    suppressContentEditableWarning
                    onInput={handleEditorInput}
                  />

                  <div className="sl-a4-footer">
                    <span>{footerText}</span>
                    <span>{showPageNumbers ? 'Page [Auto]' : ''}</span>
                  </div>
                </div>
              </div>
            </div>
          ) : (
            <div className="alert alert-warning">Select a chapter to begin editing.</div>
          )}
        </div>
      </div>
    </div>
  );
}
