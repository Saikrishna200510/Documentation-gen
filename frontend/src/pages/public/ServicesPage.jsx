import React from 'react';
import { Link } from 'react-router-dom';

export default function ServicesPage() {
  const services = [
    {
      title: 'Final-Year Project Guidance & Mentoring',
      detail:
        'Full-cycle engineering project support for CSE, IT, ECE, EEE, Mechanical, and AI/ML domains including architecture and implementation.',
    },
    {
      title: 'Automated Academic Report Generation',
      detail:
        'Generate structured university project reports from structured inputs with predefined templates and customizable chapter structures.',
    },
    {
      title: 'Staff Review & Quality Approval',
      detail:
        'Dedicated SL IT Solutions documentation reviewers verify abstract clarity, system diagrams, testing tables, and formatting compliance.',
    },
    {
      title: 'Institutional Portal & ERP Integration',
      detail:
        'Multi-college and multi-department management with centralized template control, activity logs, and secure cloud archiving.',
    },
  ];

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Services — SL IT Solutions</h1>
        <Link to="/login" className="btn btn-primary btn-sm">
          Access Student Portal
        </Link>
      </div>

      <div className="sl-panel">
        <div className="sl-panel-header">Academic &amp; Technical Services</div>
        <div className="sl-panel-body p-0 table-responsive">
          <table className="sl-table">
            <thead>
              <tr>
                <th style={{ width: '6%' }}>#</th>
                <th style={{ width: '32%' }}>Service Name</th>
                <th>Description</th>
              </tr>
            </thead>
            <tbody>
              {services.map((s, idx) => (
                <tr key={s.title}>
                  <td>{idx + 1}</td>
                  <td className="fw-bold">{s.title}</td>
                  <td>{s.detail}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
