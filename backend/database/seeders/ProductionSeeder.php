<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\DocumentationChapter;
use App\Models\DocumentationTemplate;
use App\Models\ProjectCategory;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Full platform administration and settings control']
        );
        Role::firstOrCreate(
            ['slug' => 'staff'],
            ['name' => 'Staff / Documentation Team', 'description' => 'Review, edit, and approve student project reports']
        );
        Role::firstOrCreate(
            ['slug' => 'student'],
            ['name' => 'Student', 'description' => 'Create projects, generate and edit documentation, export PDF/DOCX']
        );

        // 2. Project Categories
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

        // 3. Super Admin (only created via env vars or generated credentials)
        $adminEmail = env('ADMIN_EMAIL', 'admin@slitsolutions.in');
        $adminPassword = env('ADMIN_PASSWORD');

        $adminUser = User::where('email', $adminEmail)->first();
        if (!$adminUser && $adminPassword) {
            $adminUser = User::create([
                'role_id' => $adminRole->id,
                'name' => 'SL IT Solutions Super Admin',
                'email' => strtolower($adminEmail),
                'password' => Hash::make($adminPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            UserProfile::create([
                'user_id' => $adminUser->id,
                'phone' => '+91 54156872',
                'organization' => 'SL IT Solutions',
            ]);
        }

        // 4. Default Documentation Templates & 21 Predefined Chapters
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
                'created_by' => $adminUser?->id,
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
                'created_by' => $adminUser?->id,
            ]
        );

        foreach ([$defaultTemplate, $ieeeTemplate] as $tpl) {
            if ($tpl->chapters()->count() === 0) {
                foreach (DatabaseSeeder::predefinedChaptersDefinition() as $idx => $ch) {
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

        // 5. System Settings (SL IT Solutions official contact details)
        $settings = [
            ['setting_key' => 'company_name', 'setting_value' => 'SL IT Solutions', 'setting_group' => 'company', 'description' => 'Official company brand name', 'is_public' => true],
            ['setting_key' => 'product_name', 'setting_value' => 'SL Project Documentation Generator', 'setting_group' => 'company', 'description' => 'Platform display name', 'is_public' => true],
            ['setting_key' => 'company_email', 'setting_value' => 'doc@slitsolutions.in', 'setting_group' => 'company', 'description' => 'Official support email', 'is_public' => true],
            ['setting_key' => 'company_phone', 'setting_value' => '+91 54156872', 'setting_group' => 'company', 'description' => 'Support phone number', 'is_public' => true],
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

        if ($adminUser) {
            ActivityLog::create([
                'user_id' => $adminUser->id,
                'action' => 'system.initialized',
                'entity_type' => 'SystemSetting',
                'description' => 'Initialized clean production database with Super Admin and 21-chapter templates.',
            ]);
        }
    }
}
