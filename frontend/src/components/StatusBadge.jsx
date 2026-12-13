import React from 'react';

const LABELS = {
  draft: 'Draft',
  in_progress: 'In Progress',
  submitted: 'Submitted',
  under_review: 'Under Review',
  pending: 'Pending',
  approved: 'Approved',
  completed: 'Completed',
  revision_requested: 'Revision Requested',
  rejected: 'Rejected',
  generated: 'Generated',
  edited: 'Edited',
};

function StatusBadge({ status }) {
  const key = (status || 'draft').toLowerCase();
  return <span className={`sl-badge sl-badge-${key}`}>{LABELS[key] || status}</span>;
}

export default React.memo(StatusBadge);
