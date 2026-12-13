import React from 'react';
import { Link } from 'react-router-dom';

const CHAPTERS = [
  '1. Title Page',
  '2. Certificate',
  '3. Declaration',
  '4. Acknowledgement',
  '5. Abstract',
  '6. Table of Contents',
  '7. List of Figures',
  '8. List of Tables',
  '9. Chapter 1 – Introduction',
  '10. Chapter 2 – Literature Survey',
  '11. Chapter 3 – Existing System',
  '12. Chapter 4 – Proposed System',
  '13. Chapter 5 – System Requirements',
  '14. Chapter 6 – System Architecture',
  '15. Chapter 7 – System Design',
  '16. Chapter 8 – Implementation',
  '17. Chapter 9 – Testing',
  '18. Chapter 10 – Results and Discussion',
  '19. Chapter 11 – Conclusion and Future Scope',
  '20. References',
  '21. Appendix',
];

export default function DocumentationServicesPage() {
  return (
    <div>
      <div className="sl-page-header">
        <h1 className="sl-page-title">Documentation Services &amp; Standard Chapter Structure</h1>
        <Link to="/login" className="btn btn-primary btn-sm">
          Start Generating Report
        </Link>
      </div>

      <div className="row g-3">
        <div className="col-lg-7">
          <div className="sl-panel">
            <div className="sl-panel-header">Predefined 21-Section Academic Structure</div>
            <div className="sl-panel-body p-0">
              <table className="sl-table">
                <thead>
                  <tr>
                    <th>Section</th>
                    <th>Included in DOCX &amp; PDF</th>
                  </tr>
                </thead>
                <tbody>
                  {CHAPTERS.map((ch) => (
                    <tr key={ch}>
                      <td>{ch}</td>
                      <td>Yes (Editable &amp; Reorderable by Admin)</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div className="col-lg-5">
          <div className="sl-panel">
            <div className="sl-panel-header">Formatting Rules Enforced</div>
            <div className="sl-panel-body">
              <ul className="mb-3">
                <li><strong>Paper Size:</strong> Standard A4</li>
                <li><strong>Margins:</strong> 1 inch (25.4 mm) academic margins</li>
                <li><strong>Font:</strong> Times New Roman across entire document</li>
                <li><strong>Body Text:</strong> 12 pt, 1.5 line spacing, justified</li>
                <li><strong>Chapter Headings:</strong> 14 pt bold uppercase/title</li>
                <li><strong>Pagination:</strong> Automatic page numbering &amp; Table of Contents</li>
                <li><strong>Branding:</strong> SL IT Solutions document footer &amp; metadata</li>
              </ul>
              <Link to="/login" className="btn btn-primary w-100">
                Login to Create Your Project Documentation
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
