import React, { useState } from 'react';
import api from '../../api/client';

export default function ContactPage() {
  const [form, setForm] = useState({ name: '', email: '', phone: '', subject: '', message: '' });
  const [status, setStatus] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSubmitting(true);
    setStatus(null);
    try {
      await api.post('/public/contact', form);
      setStatus({ type: 'success', text: 'Your inquiry has been submitted to SL IT Solutions.' });
      setForm({ name: '', email: '', phone: '', subject: '', message: '' });
    } catch (err) {
      setStatus({
        type: 'danger',
        text: err.response?.data?.message || 'Unable to submit inquiry. Please verify your inputs.',
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Contact SL IT Solutions</h1>
      </div>

      <div className="row g-3">
        <div className="col-md-5">
          <div className="sl-panel h-100">
            <div className="sl-panel-header">Office Details</div>
            <div className="sl-panel-body">
              <p className="fw-bold mb-1">SL IT Solutions</p>
              <p className="small text-muted mb-3">
                Academic Project &amp; Documentation Division
              </p>
              <table className="table table-sm table-bordered small mb-0">
                <tbody>
                  <tr>
                    <th>Email</th>
                    <td>support@slitsolutions.in</td>
                  </tr>
                  <tr>
                    <th>Phone</th>
                    <td>+91 98765 43210</td>
                  </tr>
                  <tr>
                    <th>Office Hours</th>
                    <td>Mon – Sat, 9:30 AM – 6:30 PM</td>
                  </tr>
                  <tr>
                    <th>Support</th>
                    <td>Final Year Engineering Project Teams</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div className="col-md-7">
          <div className="sl-panel">
            <div className="sl-panel-header">Send Inquiry</div>
            <div className="sl-panel-body">
              {status && <div className={`alert alert-${status.type} py-2 small`}>{status.text}</div>}
              <form onSubmit={handleSubmit}>
                <div className="row g-2">
                  <div className="col-md-6">
                    <label className="form-label">Full Name *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={form.name}
                      onChange={(e) => setForm({ ...form, name: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Email Address *</label>
                    <input
                      type="email"
                      className="form-control"
                      required
                      value={form.email}
                      onChange={(e) => setForm({ ...form, email: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Phone Number</label>
                    <input
                      type="text"
                      className="form-control"
                      value={form.phone}
                      onChange={(e) => setForm({ ...form, phone: e.target.value })}
                    />
                  </div>
                  <div className="col-md-6">
                    <label className="form-label">Subject *</label>
                    <input
                      type="text"
                      className="form-control"
                      required
                      value={form.subject}
                      onChange={(e) => setForm({ ...form, subject: e.target.value })}
                    />
                  </div>
                  <div className="col-12">
                    <label className="form-label">Message *</label>
                    <textarea
                      rows="4"
                      className="form-control"
                      required
                      value={form.message}
                      onChange={(e) => setForm({ ...form, message: e.target.value })}
                    ></textarea>
                  </div>
                </div>
                <div className="mt-3">
                  <button type="submit" className="btn btn-primary" disabled={submitting}>
                    {submitting ? 'Submitting...' : 'Submit Inquiry'}
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
