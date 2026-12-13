import React from 'react';

export default function AboutPage() {
  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">About SL IT Solutions</h1>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">Company Profile</div>
        <div className="sl-panel-body">
          <p>
            <strong>SL IT Solutions</strong> is an academic software and technical documentation
            organization dedicated to assisting engineering colleges, university departments, and
            final-year students with standardized project development and IEEE/university-compliant
            project documentation.
          </p>
          <p className="mb-0">
            Our flagship platform, <strong>SL Project Documentation Generator</strong>, eliminates
            manual formatting errors by enforcing strict academic typography (A4, Times New Roman,
            12pt body, 14pt chapter titles, 1.5 line spacing, justified alignment, automatic table
            of contents, and sequential page numbering).
          </p>
        </div>
      </div>

      <div className="row g-3">
        <div className="col-md-6">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">Our Mission</div>
            <div className="sl-panel-body">
              To provide reliable, easy-to-use academic documentation tools for students, guides,
              and technical review teams so every final-year project report meets institutional
              standards.
            </div>
          </div>
        </div>
        <div className="col-md-6">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">Core Standards</div>
            <div className="sl-panel-body">
              <ul className="mb-0">
                <li>University-approved 21-chapter report hierarchy</li>
                <li>Role-based verification by Documentation Staff &amp; Admins</li>
                <li>Secure cloud document storage and audit logs</li>
                <li>Consistent DOCX &amp; PDF output ready for hardbound printing</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
