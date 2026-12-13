import React from 'react';

export default function PaginationBar({ meta, onPageChange }) {
  if (!meta || meta.last_page <= 1) return null;

  const pages = [];
  for (let i = 1; i <= meta.last_page; i += 1) {
    pages.push(i);
  }

  return (
    <div className="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
      <div className="small text-muted">
        Showing page <strong>{meta.current_page}</strong> of <strong>{meta.last_page}</strong> ({meta.total} total records)
      </div>
      <nav aria-label="Table pagination">
        <ul className="pagination pagination-sm mb-0">
          <li className={`page-item ${meta.current_page <= 1 ? 'disabled' : ''}`}>
            <button
              type="button"
              className="page-link"
              onClick={() => onPageChange(meta.current_page - 1)}
              disabled={meta.current_page <= 1}
            >
              Previous
            </button>
          </li>
          {pages.map((p) => (
            <li key={p} className={`page-item ${p === meta.current_page ? 'active' : ''}`}>
              <button type="button" className="page-link" onClick={() => onPageChange(p)}>
                {p}
              </button>
            </li>
          ))}
          <li className={`page-item ${meta.current_page >= meta.last_page ? 'disabled' : ''}`}>
            <button
              type="button"
              className="page-link"
              onClick={() => onPageChange(meta.current_page + 1)}
              disabled={meta.current_page >= meta.last_page}
            >
              Next
            </button>
          </li>
        </ul>
      </nav>
    </div>
  );
}
