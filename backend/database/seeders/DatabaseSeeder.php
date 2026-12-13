<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\College;
use App\Models\Department;
use App\Models\DocumentationChapter;
use App\Models\DocumentationTemplate;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectDocument;
use App\Models\ProjectDocumentChapter;
use App\Models\ProjectMember;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Full platform administration and settings control']
        );
        $staffRole = Role::firstOrCreate(
            ['slug' => 'staff'],
            ['name' => 'Staff / Documentation Team', 'description' => 'Review, edit, and approve student project reports']
        );
        $studentRole = Role::firstOrCreate(
            ['slug' => 'student'],
            ['name' => 'Student', 'description' => 'Create projects, generate and edit documentation, export PDF/DOCX']
        );

        // 2. Colleges & Departments
        $college = College::firstOrCreate(
            ['code' => 'SLEC-HYD'],
            [
                'name' => 'Sri Lakshmi Institute of Technology & Engineering',
                'university_name' => 'Jawaharlal Nehru Technological University',
                'city' => 'Hyderabad',
                'state' => 'Telangana',
                'address' => 'Academic Campus Road, Hyderabad - 500072',
                'is_active' => true,
            ]
        );

        $cseDept = Department::firstOrCreate(
            ['college_id' => $college->id, 'code' => 'CSE'],
            ['name' => 'Computer Science and Engineering', 'hod_name' => 'Dr. R. Venkateswarlu', 'is_active' => true]
        );
        $itDept = Department::firstOrCreate(
            ['college_id' => $college->id, 'code' => 'IT'],
            ['name' => 'Information Technology', 'hod_name' => 'Dr. S. Padmavathi', 'is_active' => true]
        );

        // 3. Users
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@slitsolutions.in'],
            [
                'role_id' => $adminRole->id,
                'name' => 'SL Admin Director',
                'password' => Hash::make('Admin@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        UserProfile::firstOrCreate(
            ['user_id' => $adminUser->id],
            ['phone' => '+91 98765 43210', 'organization' => 'SL IT Solutions']
        );

        $staffUser = User::firstOrCreate(
            ['email' => 'staff@slitsolutions.in'],
            [
                'role_id' => $staffRole->id,
                'name' => 'K. Srinivas Rao',
                'password' => Hash::make('Staff@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        UserProfile::firstOrCreate(
            ['user_id' => $staffUser->id],
            ['phone' => '+91 98765 43211', 'organization' => 'SL IT Solutions']
        );
        $staffProfile = Staff::firstOrCreate(
            ['user_id' => $staffUser->id],
            [
                'department_id' => $cseDept->id,
                'employee_code' => 'SL-STAFF-001',
                'designation' => 'Senior Documentation Lead',
                'specialization' => 'Cloud & Software Architecture',
                'phone' => '+91 98765 43211',
            ]
        );

        $studentUser = User::firstOrCreate(
            ['email' => 'student@slitsolutions.in'],
            [
                'role_id' => $studentRole->id,
                'name' => 'P. Sai Krishna',
                'password' => Hash::make('Student@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        UserProfile::firstOrCreate(
            ['user_id' => $studentUser->id],
            ['phone' => '+91 90000 11122', 'organization' => $college->name]
        );
        $studentProfile = Student::firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'college_id' => $college->id,
                'department_id' => $cseDept->id,
                'roll_number' => '22SL1A0501',
                'college_name' => $college->name,
                'department_name' => $cseDept->name,
                'university_name' => $college->university_name,
                'academic_year' => '2025-2026',
                'batch' => '2022-2026',
                'phone' => '+91 90000 11122',
            ]
        );

        $student2User = User::firstOrCreate(
            ['email' => 'ananya@slitsolutions.in'],
            [
                'role_id' => $studentRole->id,
                'name' => 'M. Ananya Reddy',
                'password' => Hash::make('Student@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $student2Profile = Student::firstOrCreate(
            ['user_id' => $student2User->id],
            [
                'college_id' => $college->id,
                'department_id' => $itDept->id,
                'roll_number' => '22SL1A1208',
                'college_name' => $college->name,
                'department_name' => $itDept->name,
                'university_name' => $college->university_name,
                'academic_year' => '2025-2026',
                'batch' => '2022-2026',
                'phone' => '+91 90000 33344',
            ]
        );

        // 4. Categories
        $categories = [
            ['name' => 'Web & Cloud Computing', 'description' => 'Full-stack web applications and cloud-native architectures'],
            ['name' => 'Artificial Intelligence & ML', 'description' => 'Machine learning, deep learning, NLP, and computer vision projects'],
            ['name' => 'Cybersecurity & Blockchain', 'description' => 'Security auditing, cryptography, and decentralized applications'],
            ['name' => 'IoT & Embedded Systems', 'description' => 'Sensor networks, smart automation, and embedded controllers'],
            ['name' => 'Data Science & Analytics', 'description' => 'Big data pipelines, predictive modeling, and BI dashboards'],
        ];
        foreach ($categories as $cat) {
            ProjectCategory::firstOrCreate(
                ['slug' => Str::slug($cat['name'])],
                ['name' => $cat['name'], 'description' => $cat['description'], 'is_active' => true]
            );
        }
        $aiCat = ProjectCategory::where('slug', 'artificial-intelligence-ml')->first();
        $cloudCat = ProjectCategory::where('slug', 'web-cloud-computing')->first();

        // 5. Documentation Templates & 21 Predefined Chapters
        $defaultTemplate = DocumentationTemplate::firstOrCreate(
            ['slug' => 'standard-engineering-a4'],
            [
                'name' => 'Standard B.Tech / B.E. Final Year Report (21 Sections)',
                'description' => 'Official SL IT Solutions university-compliant format with Times New Roman 12pt, 1.5 spacing, A4 margins.',
                'university_format' => 'JNTU / Anna / Autonomous Standard A4',
                'font_family' => 'Times New Roman',
                'body_font_size' => 12,
                'heading_font_size' => 14,
                'line_spacing' => 1.50,
                'page_size' => 'A4',
                'margin_top_mm' => 25.40,
                'margin_bottom_mm' => 25.40,
                'margin_left_mm' => 25.40,
                'margin_right_mm' => 25.40,
                'header_text' => '{{PROJECT_TITLE}}',
                'footer_text' => 'SL IT Solutions — Department of {{DEPARTMENT}}',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $adminUser->id,
            ]
        );

        $ieeeTemplate = DocumentationTemplate::firstOrCreate(
            ['slug' => 'mtech-ieee-thesis-a4'],
            [
                'name' => 'M.Tech / Research Thesis Format',
                'description' => 'Extended research thesis template for postgraduate engineering submissions.',
                'university_format' => 'Postgraduate Engineering A4',
                'font_family' => 'Times New Roman',
                'body_font_size' => 12,
                'heading_font_size' => 14,
                'line_spacing' => 1.50,
                'page_size' => 'A4',
                'header_text' => '{{PROJECT_TITLE}}',
                'footer_text' => 'SL IT Solutions — Academic Thesis Portal',
                'is_default' => false,
                'is_active' => true,
                'created_by' => $adminUser->id,
            ]
        );

        $predefinedChapters = self::predefinedChaptersDefinition();
        foreach ([$defaultTemplate, $ieeeTemplate] as $tpl) {
            if ($tpl->chapters()->count() === 0) {
                foreach ($predefinedChapters as $idx => $ch) {
                    DocumentationChapter::create([
                        'template_id' => $tpl->id,
                        'chapter_number' => $idx + 1,
                        'title' => $ch['title'],
                        'slug' => Str::slug($ch['title']),
                        'chapter_type' => $ch['type'],
                        'default_content_html' => $ch['html'],
                        'instructions' => $ch['instructions'],
                        'sort_order' => $idx + 1,
                        'is_required' => true,
                        'is_active' => true,
                    ]);
                }
            }
        }

        // 6. Sample Projects
        if (Project::count() === 0) {
            $proj1 = Project::create([
                'student_id' => $studentProfile->id,
                'user_id' => $studentUser->id,
                'assigned_staff_id' => $staffProfile->id,
                'category_id' => $cloudCat?->id,
                'template_id' => $defaultTemplate->id,
                'student_name' => 'P. Sai Krishna',
                'roll_number' => '22SL1A0501',
                'college_name' => $college->name,
                'department' => $cseDept->name,
                'university_name' => $college->university_name,
                'academic_year' => '2025-2026',
                'project_title' => 'Cloud-Native Academic Project Documentation & Verification System',
                'project_domain' => 'Cloud Computing & Web Engineering',
                'guide_name' => 'Dr. A. Madhava Rao',
                'guide_designation' => 'Associate Professor, CSE',
                'project_abstract' => 'Engineering students spend considerable manual effort formatting final-year project reports across multiple university guidelines. This project presents a cloud-native academic documentation generator built with React, Laravel, Neon Serverless PostgreSQL, and AWS S3 that automates 21-chapter report assembly, collaborative staff review, and standardized DOCX/PDF generation.',
                'project_objectives' => "To standardize final-year engineering report formatting across departments.\nTo provide a Word-like browser editor with chapter-level auto-save and version control.\nTo automate Times New Roman 12pt/14pt A4 export in both DOCX and PDF formats.\nTo enforce role-based verification between students, documentation staff, and administrators.",
                'technologies_used' => 'React.js, Vite, Bootstrap 5, Laravel PHP, Neon Serverless PostgreSQL, Neon Auth, AWS EC2, AWS S3, CloudFront',
                'software_requirements' => 'PHP 8.3+, Laravel 12/13, Node.js 20+, PostgreSQL 16+, DomPDF, PHPWord, Nginx',
                'hardware_requirements' => 'Processor: Intel i5 / Apple Silicon or AWS t3.medium; RAM: 8 GB minimum; Storage: 20 GB SSD',
                'project_description' => 'The system streamlines academic project reporting by capturing structured project metadata once and transforming it into an editable 21-section university report. Staff reviewers inspect submissions through an audit-logged approval queue prior to final print export.',
                'status' => 'approved',
                'submitted_at' => now()->subDays(2),
                'approved_at' => now()->subDay(),
            ]);

            ProjectMember::create([
                'project_id' => $proj1->id,
                'member_name' => 'P. Sai Krishna',
                'roll_number' => '22SL1A0501',
                'role_in_team' => 'Team Leader & Backend Architect',
                'email' => 'student@slitsolutions.in',
                'sort_order' => 1,
            ]);
            ProjectMember::create([
                'project_id' => $proj1->id,
                'member_name' => 'R. Karthikeya',
                'roll_number' => '22SL1A0514',
                'role_in_team' => 'Frontend & UI Developer',
                'email' => 'karthik@slitsolutions.in',
                'sort_order' => 2,
            ]);

            // Auto-generate document for proj1 so demo users immediately see a live document
            $doc1 = ProjectDocument::create([
                'project_id' => $proj1->id,
                'template_id' => $defaultTemplate->id,
                'title' => $proj1->project_title,
                'header_text' => $proj1->project_title,
                'footer_text' => 'SL IT Solutions — ' . $proj1->department,
                'show_page_numbers' => true,
                'page_size' => 'A4',
                'status' => 'approved',
                'current_version' => 1,
                'generated_at' => now()->subDays(2),
                'created_by' => $studentUser->id,
            ]);

            foreach ($defaultTemplate->chapters as $tplChapter) {
                $renderedHtml = self::renderPlaceholders($tplChapter->default_content_html, $proj1);
                ProjectDocumentChapter::create([
                    'project_document_id' => $doc1->id,
                    'template_chapter_id' => $tplChapter->id,
                    'chapter_number' => $tplChapter->chapter_number,
                    'title' => $tplChapter->title,
                    'chapter_type' => $tplChapter->chapter_type,
                    'content_html' => $renderedHtml,
                    'sort_order' => $tplChapter->sort_order,
                    'word_count' => str_word_count(strip_tags($renderedHtml)),
                    'last_edited_by' => $studentUser->id,
                    'last_autosaved_at' => now()->subDays(2),
                ]);
            }

            Approval::create([
                'project_id' => $proj1->id,
                'project_document_id' => $doc1->id,
                'reviewer_id' => $staffUser->id,
                'status' => 'approved',
                'remarks' => 'All 21 chapters verified. Formatting complies with university A4 standard.',
                'reviewed_at' => now()->subDay(),
            ]);

            $proj2 = Project::create([
                'student_id' => $student2Profile->id,
                'user_id' => $student2User->id,
                'assigned_staff_id' => $staffProfile->id,
                'category_id' => $aiCat?->id,
                'template_id' => $defaultTemplate->id,
                'student_name' => 'M. Ananya Reddy',
                'roll_number' => '22SL1A1208',
                'college_name' => $college->name,
                'department' => $itDept->name,
                'university_name' => $college->university_name,
                'academic_year' => '2025-2026',
                'project_title' => 'Automated Diabetic Retinopathy Screening Using Deep Convolutional Networks',
                'project_domain' => 'Artificial Intelligence & Medical Imaging',
                'guide_name' => 'Dr. S. Padmavathi',
                'guide_designation' => 'Professor & HOD, IT',
                'project_abstract' => 'Early detection of diabetic retinopathy prevents irreversible vision loss. This work evaluates a lightweight convolutional neural network pipeline trained on retinal fundus images for rapid multi-stage severity grading.',
                'project_objectives' => "To preprocess retinal fundus images using CLAHE contrast enhancement.\nTo classify DR stages with high sensitivity and specificity.\nTo deploy a clinical screening portal for ophthalmologists.",
                'technologies_used' => 'Python, PyTorch, OpenCV, React.js, Laravel REST API, PostgreSQL',
                'software_requirements' => 'Python 3.11, PyTorch 2.x, Laravel 12, PostgreSQL 16',
                'hardware_requirements' => 'NVIDIA T4 / RTX GPU 8GB VRAM, 16 GB RAM, 50 GB SSD',
                'project_description' => 'An end-to-end medical AI screening system with explainable Grad-CAM overlays and automated clinical report generation.',
                'status' => 'submitted',
                'submitted_at' => now()->subHours(6),
            ]);

            Approval::create([
                'project_id' => $proj2->id,
                'reviewer_id' => $staffUser->id,
                'status' => 'pending',
                'remarks' => 'Awaiting documentation team review.',
            ]);
        }

        // 7. System Settings (Company info, branding, pricing/subscriptions)
        $settings = [
            ['setting_key' => 'company_name', 'setting_value' => 'SL IT Solutions', 'setting_group' => 'company', 'description' => 'Official company brand name', 'is_public' => true],
            ['setting_key' => 'product_name', 'setting_value' => 'SL Project Documentation Generator', 'setting_group' => 'company', 'description' => 'Platform display name', 'is_public' => true],
            ['setting_key' => 'company_email', 'setting_value' => 'support@slitsolutions.in', 'setting_group' => 'company', 'description' => 'Official support email', 'is_public' => true],
            ['setting_key' => 'company_phone', 'setting_value' => '+91 98765 43210', 'setting_group' => 'company', 'description' => 'Support phone number', 'is_public' => true],
            ['setting_key' => 'company_address', 'setting_value' => 'SL IT Solutions Tower, Madhapur, Hyderabad, Telangana', 'setting_group' => 'company', 'description' => 'Office address', 'is_public' => true],
            ['setting_key' => 'document_footer_brand', 'setting_value' => 'SL IT Solutions — Final Year Project Documentation', 'setting_group' => 'formatting', 'description' => 'Default footer branding on DOCX & PDF', 'is_public' => false],
            [
                'setting_key' => 'pricing_plans',
                'setting_value' => json_encode([
                    ['name' => 'Student Basic', 'price_inr' => 499, 'max_projects' => 1, 'exports' => 'PDF & DOCX', 'review' => 'Self-Service'],
                    ['name' => 'Team Standard', 'price_inr' => 1499, 'max_projects' => 4, 'exports' => 'PDF & DOCX + Unlimited Revisions', 'review' => 'Staff Review Included'],
                    ['name' => 'Department / College License', 'price_inr' => 19999, 'max_projects' => 100, 'exports' => 'Custom College Templates', 'review' => 'Dedicated Team'],
                ]),
                'setting_group' => 'pricing',
                'description' => 'Subscription and pricing tiers',
                'is_public' => true,
            ],
        ];
        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['setting_key' => $s['setting_key']], $s);
        }

        if (ActivityLog::count() === 0) {
            ActivityLog::create([
                'user_id' => $adminUser->id,
                'action' => 'system.seeded',
                'entity_type' => 'SystemSetting',
                'description' => 'Initialized SL IT Solutions default templates, 21 chapters, roles, and demonstration records.',
            ]);
        }
    }

    public static function renderPlaceholders(?string $html, Project $project): string
    {
        if (!$html) {
            return '';
        }

        $membersHtml = '<table><thead><tr><th>S.No</th><th>Student Name</th><th>Roll Number</th><th>Role</th></tr></thead><tbody>';
        if ($project->members->count() > 0) {
            foreach ($project->members as $i => $m) {
                $membersHtml .= '<tr><td>' . ($i + 1) . '</td><td>' . e($m->member_name) . '</td><td>' . e($m->roll_number ?: '-') . '</td><td>' . e($m->role_in_team ?: 'Member') . '</td></tr>';
            }
        } else {
            $membersHtml .= '<tr><td>1</td><td>' . e($project->student_name) . '</td><td>' . e($project->roll_number) . '</td><td>Team Member</td></tr>';
        }
        $membersHtml .= '</tbody></table>';

        $objectivesLines = preg_split('/\r\n|\r|\n/', trim($project->project_objectives));
        $objectivesHtml = '<ul>';
        foreach ($objectivesLines as $line) {
            $clean = trim($line);
            if ($clean !== '') {
                $objectivesHtml .= '<li>' . e($clean) . '</li>';
            }
        }
        $objectivesHtml .= '</ul>';

        $replacements = [
            '{{PROJECT_TITLE}}' => e($project->project_title),
            '{{PROJECT_TITLE_UPPER}}' => e(strtoupper($project->project_title)),
            '{{STUDENT_NAME}}' => e($project->student_name),
            '{{ROLL_NUMBER}}' => e($project->roll_number),
            '{{COLLEGE_NAME}}' => e($project->college_name),
            '{{DEPARTMENT}}' => e($project->department),
            '{{UNIVERSITY_NAME}}' => e($project->university_name),
            '{{ACADEMIC_YEAR}}' => e($project->academic_year),
            '{{PROJECT_DOMAIN}}' => e($project->project_domain),
            '{{GUIDE_NAME}}' => e($project->guide_name),
            '{{GUIDE_DESIGNATION}}' => e($project->guide_designation),
            '{{ABSTRACT}}' => '<p>' . nl2br(e($project->project_abstract)) . '</p>',
            '{{OBJECTIVES_LIST}}' => $objectivesHtml,
            '{{TECHNOLOGIES_USED}}' => '<p>' . nl2br(e($project->technologies_used)) . '</p>',
            '{{SOFTWARE_REQUIREMENTS}}' => '<p>' . nl2br(e($project->software_requirements)) . '</p>',
            '{{HARDWARE_REQUIREMENTS}}' => '<p>' . nl2br(e($project->hardware_requirements)) . '</p>',
            '{{PROJECT_DESCRIPTION}}' => '<p>' . nl2br(e($project->project_description)) . '</p>',
            '{{TEAM_MEMBERS_TABLE}}' => $membersHtml,
            '{{COMPANY_NAME}}' => 'SL IT Solutions',
        ];

        return strtr($html, $replacements);
    }

    public static function predefinedChaptersDefinition(): array
    {
        return [
            [
                'title' => 'Title Page',
                'type' => 'front_matter',
                'instructions' => 'Cover page with project title, student details, guide, department, and college.',
                'html' => '<div style="text-align:center;"><h1>{{PROJECT_TITLE_UPPER}}</h1><p><strong>A Project Report Submitted in Partial Fulfillment of the Requirements for the Award of Degree in {{DEPARTMENT}}</strong></p><p>Submitted By</p><p><strong>{{STUDENT_NAME}}</strong><br/>Roll No: {{ROLL_NUMBER}}</p>{{TEAM_MEMBERS_TABLE}}<p>Under the Esteemed Guidance of<br/><strong>{{GUIDE_NAME}}</strong><br/>{{GUIDE_DESIGNATION}}</p><p><strong>DEPARTMENT OF {{DEPARTMENT}}</strong><br/><strong>{{COLLEGE_NAME}}</strong><br/>Affiliated to {{UNIVERSITY_NAME}}<br/>Academic Year: {{ACADEMIC_YEAR}}</p><p><em>Documentation Partner: {{COMPANY_NAME}}</em></p></div>',
            ],
            [
                'title' => 'Certificate',
                'type' => 'front_matter',
                'instructions' => 'Bonafide certificate signed by the project guide and Head of Department.',
                'html' => '<h1 style="text-align:center;">BONAFIDE CERTIFICATE</h1><p>This is to certify that the project work entitled <strong>"{{PROJECT_TITLE}}"</strong> is a bonafide work carried out by <strong>{{STUDENT_NAME}} ({{ROLL_NUMBER}})</strong> in partial fulfillment of the requirements for the award of the degree in <strong>{{DEPARTMENT}}</strong> at <strong>{{COLLEGE_NAME}}</strong>, affiliated to <strong>{{UNIVERSITY_NAME}}</strong> during the academic year <strong>{{ACADEMIC_YEAR}}</strong>.</p><br/><br/><table><tr><td style="width:50%;"><strong>Internal Guide</strong><br/>{{GUIDE_NAME}}<br/>{{GUIDE_DESIGNATION}}</td><td style="width:50%;text-align:right;"><strong>Head of the Department</strong><br/>Department of {{DEPARTMENT}}<br/>{{COLLEGE_NAME}}</td></tr></table>',
            ],
            [
                'title' => 'Declaration',
                'type' => 'front_matter',
                'instructions' => 'Student originality declaration.',
                'html' => '<h1 style="text-align:center;">DECLARATION</h1><p>We hereby declare that the project report entitled <strong>"{{PROJECT_TITLE}}"</strong> submitted to the Department of <strong>{{DEPARTMENT}}</strong>, <strong>{{COLLEGE_NAME}}</strong>, is a record of an original work carried out by us under the guidance of <strong>{{GUIDE_NAME}}</strong>, {{GUIDE_DESIGNATION}}. The matter embodied in this report has not been submitted to any other university or institute for the award of any degree or diploma.</p><br/><p><strong>Student Name:</strong> {{STUDENT_NAME}}<br/><strong>Roll Number:</strong> {{ROLL_NUMBER}}<br/><strong>Academic Year:</strong> {{ACADEMIC_YEAR}}</p>',
            ],
            [
                'title' => 'Acknowledgement',
                'type' => 'front_matter',
                'instructions' => 'Acknowledgements to college management, HOD, guide, and SL IT Solutions.',
                'html' => '<h1 style="text-align:center;">ACKNOWLEDGEMENT</h1><p>We express our sincere gratitude to our project guide <strong>{{GUIDE_NAME}}</strong>, {{GUIDE_DESIGNATION}}, for their continuous guidance, valuable suggestions, and encouragement throughout the completion of this project.</p><p>We are deeply thankful to the Head of the Department of {{DEPARTMENT}} and the Principal of <strong>{{COLLEGE_NAME}}</strong> for providing the necessary laboratory facilities and academic environment.</p><p>We also acknowledge the technical documentation assistance provided through the <strong>{{COMPANY_NAME}}</strong> Project Documentation System, and extend our thanks to our parents and friends for their moral support.</p>',
            ],
            [
                'title' => 'Abstract',
                'type' => 'front_matter',
                'instructions' => 'Concise summary of problem statement, methodology, and outcomes.',
                'html' => '<h1 style="text-align:center;">ABSTRACT</h1>{{ABSTRACT}}<p><strong>Keywords:</strong> {{PROJECT_DOMAIN}}, {{TECHNOLOGIES_USED}}</p>',
            ],
            [
                'title' => 'Table of Contents',
                'type' => 'front_matter',
                'instructions' => 'Automatically indexed in generated DOCX and PDF exports.',
                'html' => '<h1 style="text-align:center;">TABLE OF CONTENTS</h1><p><em>Note: Full automatic Table of Contents with page numbers is dynamically generated during DOCX and PDF export.</em></p>',
            ],
            [
                'title' => 'List of Figures',
                'type' => 'front_matter',
                'instructions' => 'List of system diagrams and screenshots included in the report.',
                'html' => '<h1 style="text-align:center;">LIST OF FIGURES</h1><table><thead><tr><th>Figure No.</th><th>Figure Title</th><th>Chapter</th></tr></thead><tbody><tr><td>Fig 6.1</td><td>System Architecture Diagram</td><td>Chapter 6</td></tr><tr><td>Fig 7.1</td><td>Entity Relationship &amp; Data Flow Diagram</td><td>Chapter 7</td></tr><tr><td>Fig 10.1</td><td>Output &amp; Evaluation Screenshots</td><td>Chapter 10</td></tr></tbody></table>',
            ],
            [
                'title' => 'List of Tables',
                'type' => 'front_matter',
                'instructions' => 'List of tables across chapters.',
                'html' => '<h1 style="text-align:center;">LIST OF TABLES</h1><table><thead><tr><th>Table No.</th><th>Table Title</th><th>Chapter</th></tr></thead><tbody><tr><td>Table 5.1</td><td>Hardware and Software Requirements</td><td>Chapter 5</td></tr><tr><td>Table 9.1</td><td>Unit and Integration Test Cases</td><td>Chapter 9</td></tr><tr><td>Table 10.1</td><td>Performance Comparison Summary</td><td>Chapter 10</td></tr></tbody></table>',
            ],
            [
                'title' => 'Chapter 1 – Introduction',
                'type' => 'chapter',
                'instructions' => 'Introduce the domain, problem statement, objectives, and scope.',
                'html' => '<h1>CHAPTER 1: INTRODUCTION</h1><h2>1.1 Overview</h2><p>The project titled <strong>"{{PROJECT_TITLE}}"</strong> belongs to the domain of <strong>{{PROJECT_DOMAIN}}</strong>.</p>{{PROJECT_DESCRIPTION}}<h2>1.2 Objectives</h2>{{OBJECTIVES_LIST}}<h2>1.3 Scope of the Project</h2><p>This system is designed for scalable real-world deployment and academic evaluation during the {{ACADEMIC_YEAR}} academic session.</p>',
            ],
            [
                'title' => 'Chapter 2 – Literature Survey',
                'type' => 'chapter',
                'instructions' => 'Discuss existing research papers, methodologies, and comparative findings.',
                'html' => '<h1>CHAPTER 2: LITERATURE SURVEY</h1><p>A comprehensive review of recent literature in <strong>{{PROJECT_DOMAIN}}</strong> was conducted to identify technological gaps, architectural patterns, and validation benchmarks.</p><h2>2.1 Related Work</h2><p>Prior studies demonstrate the importance of modular architectures, reliable data validation, and automated verification workflows. However, legacy implementations frequently suffer from high manual overhead and lack unified cloud-based traceability.</p>',
            ],
            [
                'title' => 'Chapter 3 – Existing System',
                'type' => 'chapter',
                'instructions' => 'Describe legacy approaches and their limitations.',
                'html' => '<h1>CHAPTER 3: EXISTING SYSTEM</h1><h2>3.1 Description of Existing System</h2><p>In conventional workflows, processes are executed manually or through disconnected desktop utilities, leading to inconsistent formatting, version conflicts, and delayed faculty reviews.</p><h2>3.2 Limitations of Existing System</h2><ul><li>High manual effort and repetitive formatting work.</li><li>Lack of centralized database tracking and audit trails.</li><li>Limited scalability and insecure local file sharing.</li></ul>',
            ],
            [
                'title' => 'Chapter 4 – Proposed System',
                'type' => 'chapter',
                'instructions' => 'Explain the proposed solution, architecture improvements, and advantages.',
                'html' => '<h1>CHAPTER 4: PROPOSED SYSTEM</h1><h2>4.1 System Overview</h2><p>The proposed system resolves the limitations of traditional workflows using <strong>{{TECHNOLOGIES_USED}}</strong>.</p>{{PROJECT_DESCRIPTION}}<h2>4.2 Advantages of Proposed System</h2><ul><li>Automated, standardized output with minimal human error.</li><li>Role-based access control and centralized cloud storage.</li><li>Fast processing, real-time previews, and reliable audit logs.</li></ul>',
            ],
            [
                'title' => 'Chapter 5 – System Requirements',
                'type' => 'chapter',
                'instructions' => 'Functional, non-functional, hardware, and software requirements.',
                'html' => '<h1>CHAPTER 5: SYSTEM REQUIREMENTS</h1><h2>5.1 Software Requirements</h2>{{SOFTWARE_REQUIREMENTS}}<h2>5.2 Hardware Requirements</h2>{{HARDWARE_REQUIREMENTS}}<h2>5.3 Non-Functional Requirements</h2><ul><li>Security: Encrypted transport (HTTPS) and authenticated API access.</li><li>Availability: Reliable cloud hosting and automated backups.</li><li>Usability: Simple, clear interface responsive across desktop and mobile devices.</li></ul>',
            ],
            [
                'title' => 'Chapter 6 – System Architecture',
                'type' => 'chapter',
                'instructions' => 'High-level system architecture, modules, and cloud topology.',
                'html' => '<h1>CHAPTER 6: SYSTEM ARCHITECTURE</h1><p>The architecture follows a decoupled three-tier design separating the presentation layer, RESTful application logic layer, and persistent relational database and object storage layers.</p><h2>6.1 Architectural Components</h2><p>Technologies integrated: <strong>{{TECHNOLOGIES_USED}}</strong>.</p><p><em>(Insert your System Architecture Diagram here using the + Image button in the toolbar.)</em></p>',
            ],
            [
                'title' => 'Chapter 7 – System Design',
                'type' => 'chapter',
                'instructions' => 'UML diagrams, ER schema, DFD, and module design.',
                'html' => '<h1>CHAPTER 7: SYSTEM DESIGN</h1><h2>7.1 Database Design</h2><p>Normalized relational tables maintain strict referential integrity using primary keys, foreign keys, and unique constraints.</p><h2>7.2 UML &amp; Data Flow Design</h2><p>Use-case, sequence, and activity flows govern authenticated user operations from input submission through final output generation.</p>',
            ],
            [
                'title' => 'Chapter 8 – Implementation',
                'type' => 'chapter',
                'instructions' => 'Module-by-module implementation details and key algorithms.',
                'html' => '<h1>CHAPTER 8: IMPLEMENTATION</h1><h2>8.1 Technology Stack</h2><p>{{TECHNOLOGIES_USED}}</p><h2>8.2 Core Modules Implemented</h2><p>Each functional module was implemented following clean separation of concerns, strict server-side input validation, and structured error handling.</p>',
            ],
            [
                'title' => 'Chapter 9 – Testing',
                'type' => 'chapter',
                'instructions' => 'Unit, integration, security, and UAT test cases.',
                'html' => '<h1>CHAPTER 9: TESTING</h1><h2>9.1 Testing Methodology</h2><p>Unit testing, API integration testing, and user acceptance validation were conducted across all system roles.</p><table><thead><tr><th>Test ID</th><th>Test Case</th><th>Expected Output</th><th>Status</th></tr></thead><tbody><tr><td>TC-01</td><td>User Authentication &amp; Role Verification</td><td>Authorized role dashboard loaded</td><td>Pass</td></tr><tr><td>TC-02</td><td>Project Validation &amp; Persistence</td><td>Record saved in PostgreSQL</td><td>Pass</td></tr><tr><td>TC-03</td><td>Document Export (DOCX &amp; PDF)</td><td>Formatted A4 file downloaded</td><td>Pass</td></tr></tbody></table>',
            ],
            [
                'title' => 'Chapter 10 – Results and Discussion',
                'type' => 'chapter',
                'instructions' => 'Experimental results, performance metrics, and output screenshots.',
                'html' => '<h1>CHAPTER 10: RESULTS AND DISCUSSION</h1><p>The implemented system successfully met all stated objectives. Report generation latency remained under acceptable thresholds, and all exported documents adhered strictly to Times New Roman 12pt/14pt A4 academic guidelines.</p>',
            ],
            [
                'title' => 'Chapter 11 – Conclusion and Future Scope',
                'type' => 'chapter',
                'instructions' => 'Summarize achievements and outline future enhancements.',
                'html' => '<h1>CHAPTER 11: CONCLUSION AND FUTURE SCOPE</h1><h2>11.1 Conclusion</h2><p>The project <strong>"{{PROJECT_TITLE}}"</strong> demonstrates a dependable, scalable solution for {{PROJECT_DOMAIN}}, achieving significant efficiency gains over traditional manual approaches.</p><h2>11.2 Future Scope</h2><ul><li>Integration with institutional plagiarism checking APIs.</li><li>Automated LaTeX export and multi-university template marketplace.</li></ul>',
            ],
            [
                'title' => 'References',
                'type' => 'back_matter',
                'instructions' => 'IEEE-style citations and technical documentation references.',
                'html' => '<h1>REFERENCES</h1><ol><li>IEEE Standard Guidelines for Engineering Project Documentation and Technical Reports.</li><li>Laravel Framework Official Documentation — REST API, Validation, and Eloquent ORM.</li><li>React.js &amp; Vite Official Documentation — Component Architecture.</li><li>Neon Serverless PostgreSQL &amp; Neon Auth Architecture Reference.</li><li>AWS Well-Architected Framework — EC2, S3, and CloudFront Deployment Best Practices.</li></ol>',
            ],
            [
                'title' => 'Appendix',
                'type' => 'back_matter',
                'instructions' => 'Sample configuration snippets, API tables, or supplementary user guides.',
                'html' => '<h1>APPENDIX</h1><h2>Appendix A: User Manual Summary</h2><p>Students register or sign in, complete the Project Creation Form, select a Documentation Template, customize chapters inside the A4 Editor, and export DOCX or PDF reports.</p><p><em>Generated via SL Project Documentation Generator — SL IT Solutions.</em></p>',
            ],
        ];
    }
}
