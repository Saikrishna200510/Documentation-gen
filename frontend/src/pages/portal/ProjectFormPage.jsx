import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import api, { cachedGet } from '../../api/client';
import { useAuth } from '../../auth/AuthContext';
import { PageLoader } from '../../components/SkeletonLoader';

const DEFAULT_CATEGORIES = [
  { id: 1, name: 'Web & Cloud Computing' },
  { id: 2, name: 'Artificial Intelligence & ML' },
  { id: 3, name: 'Cybersecurity & Blockchain' },
  { id: 4, name: 'IoT & Embedded Systems' },
  { id: 5, name: 'Data Science & Analytics' },
];

const DEFAULT_TEMPLATES = [
  {
    id: 1,
    name: 'Standard B.Tech / B.E. Final Year Report (21 Sections)',
    university_format: 'JNTU / Anna / Autonomous Standard A4',
    is_default: true,
  },
  {
    id: 2,
    name: 'M.Tech / Research Thesis Format',
    university_format: 'Postgraduate Engineering A4',
    is_default: false,
  },
];

const EMPTY_FORM = {
  student_name: '',
  roll_number: '',
  college_name: '',
  department: '',
  university_name: '',
  academic_year: '2025-2026',
  project_title: '',
  project_domain: '',
  guide_name: '',
  guide_designation: '',
  category_id: '',
  template_id: '',
  assigned_staff_id: '',
  project_abstract: '',
  project_objectives: '',
  technologies_used: '',
  software_requirements: '',
  hardware_requirements: '',
  project_description: '',
  team_members: [{ member_name: '', roll_number: '', role_in_team: 'Team Member', email: '' }],
};

export default function ProjectFormPage() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();
  const { user } = useAuth();

  const [form, setForm] = useState(EMPTY_FORM);
  const [categories, setCategories] = useState([]);
  const [templates, setTemplates] = useState([]);
  const [staffList, setStaffList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  useEffect(() => {
    let mounted = true;
    async function loadData() {
      try {
        const [metaRes, projRes] = await Promise.all([
          cachedGet('/projects/metadata', {}, 60000),
          isEdit ? cachedGet(`/projects/${id}`, {}, 15000) : Promise.resolve(null),
        ]);
        if (!mounted) return;
        const meta = metaRes.data.data;
        setCategories(meta.categories || []);
        setTemplates(meta.templates || []);
        setStaffList(meta.staff || []);

        if (projRes) {
          const p = projRes.data.data;
          setForm({
            student_name: p.student_name || '',
            roll_number: p.roll_number || '',
            college_name: p.college_name || '',
            department: p.department || '',
            university_name: p.university_name || '',
            academic_year: p.academic_year || '2025-2026',
            project_title: p.project_title || '',
            project_domain: p.project_domain || '',
            guide_name: p.guide_name || '',
            guide_designation: p.guide_designation || '',
            category_id: p.category_id || '',
            template_id: p.template_id || '',
            assigned_staff_id: p.assigned_staff_id || '',
            project_abstract: p.project_abstract || '',
            project_objectives: p.project_objectives || '',
            technologies_used: p.technologies_used || '',
            software_requirements: p.software_requirements || '',
            hardware_requirements: p.hardware_requirements || '',
            project_description: p.project_description || '',
            team_members:
              p.members && p.members.length > 0
                ? p.members
                : [{ member_name: '', roll_number: '', role_in_team: 'Team Member', email: '' }],
          });
        } else {
          // Pre-fill from logged-in student profile when creating new project
          setForm((prev) => ({
            ...prev,
            student_name: user?.student?.student_name || user?.name || '',
            roll_number: user?.student?.roll_number || '',
            college_name: user?.student?.college_name || '',
            department: user?.student?.department_name || '',
            university_name: user?.student?.university_name || '',
            academic_year: user?.student?.academic_year || '2025-2026',
            template_id: (meta.templates || []).find((t) => t.is_default)?.id || meta.templates?.[0]?.id || '',
            category_id: meta.categories?.[0]?.id || '',
          }));
        }
      } catch (err) {
        if (mounted) {
          setCategories(DEFAULT_CATEGORIES);
          setTemplates(DEFAULT_TEMPLATES);
          if (!isEdit) {
            setForm((prev) => ({
              ...prev,
              student_name: prev.student_name || user?.student?.student_name || user?.name || '',
              roll_number: prev.roll_number || user?.student?.roll_number || '',
              college_name: prev.college_name || user?.student?.college_name || '',
              department: prev.department || user?.student?.department_name || '',
              university_name: prev.university_name || user?.student?.university_name || '',
              academic_year: prev.academic_year || user?.student?.academic_year || '2025-2026',
              category_id: prev.category_id || 1,
              template_id: prev.template_id || 1,
            }));
          }
          setError(
            err.response?.data?.message ||
              err.message ||
              'Failed to load project metadata from backend API.'
          );
        }
      } finally {
        if (mounted) setLoading(false);
      }
    }
    loadData();
    return () => {
      mounted = false;
    };
  }, [id, isEdit, user]);

  const updateField = (key, val) => setForm((prev) => ({ ...prev, [key]: val }));

  const updateMember = (idx, key, val) => {
    setForm((prev) => {
      const next = [...prev.team_members];
      next[idx] = { ...next[idx], [key]: val };
      return { ...prev, team_members: next };
    });
  };

  const addMember = () => {
    setForm((prev) => ({
      ...prev,
      team_members: [
        ...prev.team_members,
        { member_name: '', roll_number: '', role_in_team: 'Team Member', email: '' },
      ],
    }));
  };

  const removeMember = (idx) => {
    setForm((prev) => ({
      ...prev,
      team_members: prev.team_members.filter((_, i) => i !== idx),
    }));
  };

  const saveProject = async (andGenerate = false) => {
    setError('');
    setMessage('');
    setSaving(true);
    try {
      const payload = {
        ...form,
        category_id: form.category_id || null,
        template_id: form.template_id || null,
        assigned_staff_id: form.assigned_staff_id || null,
        team_members: form.team_members.filter((m) => m.member_name.trim() !== ''),
      };

      const res = isEdit
        ? await api.put(`/projects/${id}`, payload)
        : await api.post('/projects', payload);

      const saved = res.data.data;

      if (andGenerate) {
        const genRes = await api.post(`/projects/${saved.id}/generate-document`, {
          template_id: payload.template_id,
        });
        const doc = genRes.data.data;
        navigate(`/documents/${doc.id}/edit`);
        return;
      }

      setMessage('Project details saved successfully. You can continue editing anytime.');
      if (!isEdit) {
        navigate(`/projects/${saved.id}/edit`, { replace: true });
      }
    } catch (err) {
      const valErrors = err.response?.data?.errors;
      if (valErrors) {
        setError(Object.values(valErrors).flat().join(' '));
      } else {
        setError(err.response?.data?.message || err.message || 'Unable to save project.');
      }
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <PageLoader label="Loading project creation form..." />;

  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">
          {isEdit ? 'Edit Final-Year Project Information' : 'Create New Final-Year Project'}
        </h1>
        <Link to="/projects" className="btn btn-sm btn-secondary">
          Back to Projects
        </Link>
      </div>

      {error && <div className="alert alert-danger py-2 small">{error}</div>}
      {message && <div className="alert alert-success py-2 small">{message}</div>}

      <form
        onSubmit={(e) => {
          e.preventDefault();
          saveProject(false);
        }}
      >
        {/* Student & Institution Details */}
        <div className="sl-panel">
          <div className="sl-panel-header">1. Student &amp; Academic Institution Information</div>
          <div className="sl-panel-body">
            <div className="row g-3">
              <div className="col-md-4">
                <label className="form-label">Student Name *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.student_name}
                  onChange={(e) => updateField('student_name', e.target.value)}
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Roll Number *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.roll_number}
                  onChange={(e) => updateField('roll_number', e.target.value)}
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Academic Year *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.academic_year}
                  onChange={(e) => updateField('academic_year', e.target.value)}
                  placeholder="e.g. 2025-2026"
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">College Name *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.college_name}
                  onChange={(e) => updateField('college_name', e.target.value)}
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Department *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.department}
                  onChange={(e) => updateField('department', e.target.value)}
                  placeholder="e.g. Computer Science & Engineering"
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">University Name *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.university_name}
                  onChange={(e) => updateField('university_name', e.target.value)}
                />
              </div>
            </div>
          </div>
        </div>

        {/* Project Metadata & Guide */}
        <div className="sl-panel">
          <div className="sl-panel-header">2. Project Overview, Guide &amp; Template Selection</div>
          <div className="sl-panel-body">
            <div className="row g-3">
              <div className="col-md-8">
                <label className="form-label">Project Title *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.project_title}
                  onChange={(e) => updateField('project_title', e.target.value)}
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Project Domain *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.project_domain}
                  onChange={(e) => updateField('project_domain', e.target.value)}
                  placeholder="e.g. Artificial Intelligence / Cloud"
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Project Guide Name *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.guide_name}
                  onChange={(e) => updateField('guide_name', e.target.value)}
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Guide Designation *</label>
                <input
                  type="text"
                  className="form-control"
                  required
                  value={form.guide_designation}
                  onChange={(e) => updateField('guide_designation', e.target.value)}
                  placeholder="e.g. Assistant Professor"
                />
              </div>
              <div className="col-md-4">
                <label className="form-label">Project Category</label>
                <select
                  className="form-select"
                  value={form.category_id}
                  onChange={(e) => updateField('category_id', e.target.value)}
                >
                  <option value="">-- Select Category --</option>
                  {categories.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </div>
              <div className="col-md-6">
                <label className="form-label">Documentation Template *</label>
                <select
                  className="form-select"
                  required
                  value={form.template_id}
                  onChange={(e) => updateField('template_id', e.target.value)}
                >
                  <option value="">-- Select Documentation Template --</option>
                  {templates.map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.name} ({t.university_format})
                    </option>
                  ))}
                </select>
              </div>
              {(user?.role === 'super_admin' || user?.role === 'staff') && (
                <div className="col-md-6">
                  <label className="form-label">Assigned Staff Reviewer</label>
                  <select
                    className="form-select"
                    value={form.assigned_staff_id}
                    onChange={(e) => updateField('assigned_staff_id', e.target.value)}
                  >
                    <option value="">-- Unassigned --</option>
                    {staffList.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.user?.name} ({s.designation})
                      </option>
                    ))}
                  </select>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Team Members */}
        <div className="sl-panel">
          <div className="sl-panel-header">
            <span>3. Team Members</span>
            <button type="button" className="btn btn-sm btn-outline-primary" onClick={addMember}>
              + Add Team Member
            </button>
          </div>
          <div className="sl-panel-body p-0 table-responsive">
            <table className="sl-table">
              <thead>
                <tr>
                  <th>Member Name</th>
                  <th>Roll Number</th>
                  <th>Role in Team</th>
                  <th>Email</th>
                  <th style={{ width: 90 }}>Action</th>
                </tr>
              </thead>
              <tbody>
                {form.team_members.map((m, idx) => (
                  <tr key={idx}>
                    <td>
                      <input
                        type="text"
                        className="form-control form-control-sm"
                        value={m.member_name}
                        onChange={(e) => updateMember(idx, 'member_name', e.target.value)}
                        placeholder="Full Name"
                      />
                    </td>
                    <td>
                      <input
                        type="text"
                        className="form-control form-control-sm"
                        value={m.roll_number || ''}
                        onChange={(e) => updateMember(idx, 'roll_number', e.target.value)}
                        placeholder="Roll No"
                      />
                    </td>
                    <td>
                      <input
                        type="text"
                        className="form-control form-control-sm"
                        value={m.role_in_team || ''}
                        onChange={(e) => updateMember(idx, 'role_in_team', e.target.value)}
                        placeholder="Team Lead / Developer"
                      />
                    </td>
                    <td>
                      <input
                        type="email"
                        className="form-control form-control-sm"
                        value={m.email || ''}
                        onChange={(e) => updateMember(idx, 'email', e.target.value)}
                        placeholder="Email"
                      />
                    </td>
                    <td>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline-danger"
                        onClick={() => removeMember(idx)}
                        disabled={form.team_members.length <= 1}
                      >
                        Remove
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        {/* Technical Details */}
        <div className="sl-panel">
          <div className="sl-panel-header">4. Technical Specification &amp; Project Content</div>
          <div className="sl-panel-body">
            <div className="row g-3">
              <div className="col-12">
                <label className="form-label">Project Abstract *</label>
                <textarea
                  rows="4"
                  className="form-control"
                  required
                  value={form.project_abstract}
                  onChange={(e) => updateField('project_abstract', e.target.value)}
                ></textarea>
              </div>
              <div className="col-md-6">
                <label className="form-label">Project Objectives *</label>
                <textarea
                  rows="4"
                  className="form-control"
                  required
                  value={form.project_objectives}
                  onChange={(e) => updateField('project_objectives', e.target.value)}
                  placeholder="Enter one objective per line"
                ></textarea>
              </div>
              <div className="col-md-6">
                <label className="form-label">Technologies Used *</label>
                <textarea
                  rows="4"
                  className="form-control"
                  required
                  value={form.technologies_used}
                  onChange={(e) => updateField('technologies_used', e.target.value)}
                  placeholder="e.g. React.js, Laravel PHP, PostgreSQL, AWS S3"
                ></textarea>
              </div>
              <div className="col-md-6">
                <label className="form-label">Software Requirements *</label>
                <textarea
                  rows="3"
                  className="form-control"
                  required
                  value={form.software_requirements}
                  onChange={(e) => updateField('software_requirements', e.target.value)}
                ></textarea>
              </div>
              <div className="col-md-6">
                <label className="form-label">Hardware Requirements *</label>
                <textarea
                  rows="3"
                  className="form-control"
                  required
                  value={form.hardware_requirements}
                  onChange={(e) => updateField('hardware_requirements', e.target.value)}
                ></textarea>
              </div>
              <div className="col-12">
                <label className="form-label">Detailed Project Description *</label>
                <textarea
                  rows="5"
                  className="form-control"
                  required
                  value={form.project_description}
                  onChange={(e) => updateField('project_description', e.target.value)}
                ></textarea>
              </div>
            </div>
          </div>
        </div>

        {/* Submit Actions */}
        <div className="d-flex flex-wrap gap-2 justify-content-end mb-4">
          <button type="submit" className="btn btn-secondary" disabled={saving}>
            {saving ? 'Saving...' : 'Save Draft & Continue Later'}
          </button>
          <button
            type="button"
            className="btn btn-primary"
            disabled={saving}
            onClick={() => saveProject(true)}
          >
            {saving ? 'Generating...' : 'Save & Generate 21-Chapter Documentation'}
          </button>
        </div>
      </form>
    </div>
  );
}
