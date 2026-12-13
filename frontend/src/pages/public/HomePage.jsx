import React from 'react';
import { Link } from 'react-router-dom';

export default function HomePage() {
  return (
    <div>
      {/* Notice / Banner Box */}
      <div className="sl-panel">
        <div className="sl-panel-header">
          <span>Welcome to SL Project Documentation Generator — SL IT Solutions</span>
          <span className="small fw-normal">Academic Year 2025–2026</span>
        </div>
        <div className="sl-panel-body">
          <div className="row g-3 align-items-center">
            <div className="col-lg-8">
              <h1 className="h3 fw-bold text-primary mb-2" style={{ color: '#002b5c' }}>
                Engineering Final-Year Project Documentation Management Portal
              </h1>
              <p className="mb-3">
                <strong>SL IT Solutions</strong> provides a structured academic documentation system for
                B.E., B.Tech, M.Tech, MCA, and Diploma engineering students. Enter your project
                details once, select an approved university report template, customize each of the
                21 standard chapters, review with faculty or documentation staff, and export
                print-ready <strong>DOCX</strong> and <strong>PDF</strong> reports.
              </p>
              <div className="d-flex flex-wrap gap-2">
                <Link to="/login" className="btn btn-primary">
                  Student / Staff Login
                </Link>
                <Link to="/documentation-services" className="btn btn-outline-primary">
                  View Report Format (21 Chapters)
                </Link>
                <Link to="/contact" className="btn btn-secondary">
                  Contact SL IT Solutions
                </Link>
              </div>
            </div>
            <div className="col-lg-4">
              <div className="sl-section-grey">
                <div className="fw-bold border-bottom pb-1 mb-2 text-uppercase small" style={{ color: '#002b5c' }}>
                  Standard Academic Specifications
                </div>
                <table className="table table-sm table-bordered mb-0 bg-white small">
                  <tbody>
                    <tr>
                      <th>Page Size</th>
                      <td>A4 (210mm x 297mm)</td>
                    </tr>
                    <tr>
                      <th>Font Style</th>
                      <td>Times New Roman</td>
                    </tr>
                    <tr>
                      <th>Body / Heading</th>
                      <td>12pt Body / 14pt Chapters</td>
                    </tr>
                    <tr>
                      <th>Line Spacing</th>
                      <td>1.5 Lines, Justified</td>
                    </tr>
                    <tr>
                      <th>Export Formats</th>
                      <td>Microsoft Word (.docx) &amp; PDF</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* 3-Column Portal Overview */}
      <div className="row g-3 mb-3">
        <div className="col-md-4">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">1. Enter Project Information</div>
            <div className="sl-panel-body small">
              Submit student roll number, college, department, university name, project guide,
              team members, abstract, objectives, software/hardware requirements, and save drafts anytime.
            </div>
          </div>
        </div>
        <div className="col-md-4">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">2. Generate &amp; Edit 21 Chapters</div>
            <div className="sl-panel-body small">
              Automatically populate Title Page, Certificate, Declaration, Acknowledgement, TOC,
              Chapters 1 to 11, References, and Appendix. Edit chapters in our Word-like A4 editor.
            </div>
          </div>
        </div>
        <div className="col-md-4">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">3. Review, Approve &amp; Export</div>
            <div className="sl-panel-body small">
              Staff and Super Admins review submissions, request revisions or approve reports,
              and students download formatted DOCX and PDF reports stored securely on AWS S3.
            </div>
          </div>
        </div>
      </div>

      {/* Supported Roles Summary Table */}
      <div className="sl-panel">
        <div className="sl-panel-header">Portal Access &amp; User Roles</div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th>Role</th>
                <th>Primary Responsibilities</th>
                <th>Key Modules</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td className="fw-bold">Super Admin</td>
                <td>Manage students, staff, templates, chapters, categories, pricing, logs, and settings</td>
                <td>Admin Dashboard, Template &amp; Chapter Builder, User Management, Activity Logs</td>
              </tr>
              <tr>
                <td className="fw-bold">Staff / Documentation Team</td>
                <td>Review assigned student projects, edit reports, approve documentation</td>
                <td>Staff Dashboard, Project Review Queue, Document Editor &amp; Approval</td>
              </tr>
              <tr>
                <td className="fw-bold">Student</td>
                <td>Create projects, generate 21-chapter reports, edit content, export DOCX/PDF</td>
                <td>Student Dashboard, Project Form, Word-like Editor, Preview &amp; Downloads</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
