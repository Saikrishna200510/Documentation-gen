import React, { useEffect, useState } from 'react';
import api from '../../api/client';

export default function SettingsPage() {
  const [settings, setSettings] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    api
      .get('/admin/settings')
      .then((res) => setSettings(res.data.data || []))
      .catch((err) => setError(err.response?.data?.message || 'Failed to load settings.'))
      .finally(() => setLoading(false));
  }, []);

  const updateVal = (key, val) => {
    setSettings((prev) =>
      prev.map((s) => (s.setting_key === key ? { ...s, setting_value: val } : s))
    );
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setNotice('');
    setError('');
    try {
      await api.put('/admin/settings', {
        settings: settings.map((s) => ({
          setting_key: s.setting_key,
          setting_value: s.setting_value,
        })),
      });
      setNotice('Website, company, and pricing settings saved.');
    } catch (err) {
      setError(err.response?.data?.message || 'Failed to save settings.');
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <div className="p-3">Loading system settings...</div>;

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Website Settings, Company Info &amp; Pricing</h1>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {notice && <div className="alert alert-success py-2 small">{notice}</div>}

      <form onSubmit={handleSave}>
        <div className="sl-panel">
          <div className="sl-panel-header">SL IT Solutions Configuration</div>
          <div className="sl-panel-body">
            {settings.map((s) => (
              <div className="mb-3" key={s.setting_key}>
                <label className="form-label">
                  {s.setting_key} <span className="text-muted fw-normal">({s.setting_group})</span>
                </label>
                {s.setting_key === 'pricing_plans' ? (
                  <textarea
                    rows="4"
                    className="form-control font-monospace"
                    value={s.setting_value || ''}
                    onChange={(e) => updateVal(s.setting_key, e.target.value)}
                  />
                ) : (
                  <input
                    type="text"
                    className="form-control"
                    value={s.setting_value || ''}
                    onChange={(e) => updateVal(s.setting_key, e.target.value)}
                  />
                )}
                {s.description && <div className="form-text small">{s.description}</div>}
              </div>
            ))}
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? 'Saving...' : 'Save Settings'}
            </button>
          </div>
        </div>
      </form>
    </div>
  );
}
