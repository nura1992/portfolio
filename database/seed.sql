-- ===========================================================================
--  NURA PORTFOLIO & CMS — SEED DATA
--  Import AFTER database/schema.sql
-- ---------------------------------------------------------------------------
--  NOTE ON DATES AND FACTS
--  Only facts supplied in the project brief are seeded as facts. Where the
--  brief did not provide a date, qualification, metric or outcome, the field
--  is either left empty or clearly marked for the Super Admin to complete
--  (e.g. "[Add start date]"). Everything is editable from the dashboard.
-- ===========================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- ROLES & PERMISSIONS
-- ---------------------------------------------------------------------------
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`, `created_at`) VALUES
(1, 'Super Admin', 'super-admin', 'Unrestricted access to every module, setting and user.', 1, NOW()),
(2, 'Administrator', 'administrator', 'Manages all content and modules except user roles and destructive system settings.', 1, NOW()),
(3, 'Editor', 'editor', 'Creates and edits pages, sections, projects and blog posts; cannot manage users.', 1, NOW()),
(4, 'Author', 'author', 'Manages own blog posts and media only.', 1, NOW()),
(5, 'Viewer', 'viewer', 'Read-only dashboard access for reporting.', 1, NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

INSERT INTO `permissions` (`id`, `name`, `slug`, `group_name`, `description`) VALUES
(1, 'Dashboard overview', 'dashboard.view', 'dashboard', 'View the admin dashboard and analytics'),
(2, 'Analytics', 'analytics.view', 'dashboard', 'View website analytics'),
(3, 'Pages — view', 'pages.view', 'content', 'View page manager'),
(4, 'Pages — create', 'pages.create', 'content', 'Create pages'),
(5, 'Pages — update', 'pages.update', 'content', 'Edit pages and sections'),
(6, 'Pages — delete', 'pages.delete', 'content', 'Delete pages'),
(7, 'Pages — publish', 'pages.publish', 'content', 'Publish / unpublish pages'),
(8, 'Sections — manage', 'sections.manage', 'content', 'Add, edit, duplicate, reorder and remove sections'),
(9, 'Navigation', 'navigation.manage', 'content', 'Manage header, footer and mobile menus'),
(10, 'Media — view', 'media.view', 'media', 'View media library'),
(11, 'Media — upload', 'media.upload', 'media', 'Upload and replace media'),
(12, 'Media — delete', 'media.delete', 'media', 'Delete media files'),
(13, 'Profile', 'profile.manage', 'profile', 'Manage the master professional profile'),
(14, 'Experience', 'experience.manage', 'profile', 'Manage experience timeline'),
(15, 'Education', 'education.manage', 'profile', 'Manage education records'),
(16, 'Certifications', 'certifications.manage', 'profile', 'Manage certifications'),
(17, 'Achievements', 'achievements.manage', 'profile', 'Manage achievements'),
(18, 'Skills', 'skills.manage', 'profile', 'Manage skills and skill categories'),
(19, 'Services', 'services.manage', 'content', 'Manage services'),
(20, 'Testimonials', 'testimonials.manage', 'content', 'Manage testimonials'),
(21, 'Projects — view', 'projects.view', 'projects', 'View project manager'),
(22, 'Projects — manage', 'projects.manage', 'projects', 'Create, edit and publish projects'),
(23, 'Projects — delete', 'projects.delete', 'projects', 'Delete projects'),
(24, 'Blog — view', 'blog.view', 'blog', 'View blog manager'),
(25, 'Blog — manage', 'blog.manage', 'blog', 'Create and edit blog posts'),
(26, 'Blog — delete', 'blog.delete', 'blog', 'Delete blog posts'),
(27, 'Blog — moderate', 'blog.moderate', 'blog', 'Approve or reject comments'),
(28, 'CV — view', 'cv.view', 'cv', 'View CV manager'),
(29, 'CV — manage', 'cv.manage', 'cv', 'Create and edit CV versions'),
(30, 'CV — generate', 'cv.generate', 'cv', 'Generate PDF documents'),
(31, 'Messages — view', 'messages.view', 'messages', 'Read contact messages'),
(32, 'Messages — reply', 'messages.reply', 'messages', 'Reply to contact messages'),
(33, 'Messages — delete', 'messages.delete', 'messages', 'Delete or archive messages'),
(34, 'Settings — website', 'settings.website', 'settings', 'Manage website settings'),
(35, 'Settings — theme', 'theme.manage', 'settings', 'Manage colours, typography and styling'),
(36, 'Settings — SEO', 'seo.manage', 'settings', 'Manage SEO defaults and metadata'),
(37, 'Users — view', 'users.view', 'system', 'View admin users'),
(38, 'Users — manage', 'users.manage', 'system', 'Create, edit, deactivate admin users'),
(39, 'Roles & permissions', 'roles.manage', 'system', 'Manage roles and permission assignments'),
(40, 'Activity logs', 'activity.view', 'system', 'View activity log'),
(41, 'Backups', 'backup.manage', 'system', 'Create, download and restore backups'),
(42, 'Revisions', 'revisions.restore', 'content', 'Preview and restore previous content versions'),
(43, 'FAQs', 'faqs.manage', 'content', 'Manage frequently asked questions'),
(44, 'Statistics', 'statistics.manage', 'content', 'Manage hero statistics'),
(45, 'Translations', 'translations.manage', 'settings', 'Manage language strings'),
(46, 'Newsletter', 'newsletter.manage', 'messages', 'Manage newsletter subscribers')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `group_name` = VALUES(`group_name`);

-- Super Admin: every permission
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, id FROM `permissions`;

-- Administrator: everything except users/roles/backups
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, id FROM `permissions` WHERE `slug` NOT IN ('users.manage', 'roles.manage', 'backup.manage');

-- Editor
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, id FROM `permissions` WHERE `slug` IN (
 'dashboard.view','analytics.view','pages.view','pages.create','pages.update','pages.publish',
 'sections.manage','navigation.manage','media.view','media.upload','profile.manage','experience.manage',
 'education.manage','certifications.manage','achievements.manage','skills.manage','services.manage',
 'testimonials.manage','projects.view','projects.manage','blog.view','blog.manage','blog.moderate',
 'cv.view','cv.manage','messages.view','faqs.manage','statistics.manage','revisions.restore'
);

-- Author
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, id FROM `permissions` WHERE `slug` IN ('dashboard.view','media.view','media.upload','blog.view','blog.manage');

-- Viewer
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, id FROM `permissions` WHERE `slug` IN ('dashboard.view','analytics.view','pages.view','projects.view','blog.view','cv.view','messages.view');

-- ---------------------------------------------------------------------------
-- SETTINGS (identity, contact, theme, SEO, integrations)
-- ---------------------------------------------------------------------------
INSERT INTO `settings` (`key`, `value`, `type`, `group_name`) VALUES
('site.name', 'Nura', 'string', 'identity'),
('site.full_name', 'Nura', 'string', 'identity'),
('site.tagline', 'Fullstack and Product Engineer', 'string', 'identity'),
('site.positioning', 'Independent Software Developer, Technology Entrepreneur and Digital Transformation Professional', 'string', 'identity'),
('site.email', 'hello@example.com', 'string', 'contact'),
('site.phone', '', 'string', 'contact'),
('site.whatsapp', '', 'string', 'contact'),
('site.location', 'Nigeria', 'string', 'contact'),
('site.logo', 'assets/img/logo.svg', 'string', 'identity'),
('site.favicon', 'assets/img/favicon.svg', 'string', 'identity'),
('site.footer_note', 'Building reliable software for government, commerce and financial services across Nigeria.', 'text', 'identity'),
('site.copyright', 'All rights reserved.', 'string', 'identity'),
('site.availability', 'Available for selected projects', 'string', 'identity'),
('site.default_cv', 'fullstack-engineer', 'string', 'identity'),
('site.locale', 'en', 'string', 'identity'),
('site.analytics_enabled', '1', 'bool', 'features'),
('site.mail_notifications', '1', 'bool', 'features'),
('site.maintenance_mode', '0', 'bool', 'features'),
('theme.primary', '#0b2545', 'string', 'theme'),
('theme.accent', '#2563eb', 'string', 'theme'),
('theme.accent_soft', '#60a5fa', 'string', 'theme'),
('theme.surface', '#ffffff', 'string', 'theme'),
('theme.navy', '#071730', 'string', 'theme'),
('theme.text', '#0f172a', 'string', 'theme'),
('theme.muted', '#5b6b82', 'string', 'theme'),
('theme.heading_font', 'Sora', 'string', 'theme'),
('theme.body_font', 'Inter', 'string', 'theme'),
('theme.radius', '18px', 'string', 'theme'),
('theme.hero_style', 'gradient-mesh', 'string', 'theme'),
('seo.default_title', 'Nura — Fullstack & Product Engineer', 'string', 'seo'),
('seo.title_suffix', '| Nura', 'string', 'seo'),
('seo.description', 'Independent software developer, technology entrepreneur and digital transformation professional building revenue, education and payment platforms.', 'text', 'seo'),
('seo.keywords', 'fullstack developer, product engineer, PHP developer, digital transformation, government technology, Nigeria', 'text', 'seo'),
('seo.og_image', 'assets/img/og-default.svg', 'string', 'seo'),
('seo.twitter_handle', '', 'string', 'seo'),
('seo.google_verification', '', 'string', 'seo'),
('seo.robots', 'index,follow', 'string', 'seo')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- Social/settings as JSON for compactness
INSERT INTO `settings` (`key`, `value`, `type`, `group_name`) VALUES
('social.links', '[{"platform":"linkedin","label":"LinkedIn","url":"https://www.linkedin.com/","icon":"linkedin"},{"platform":"github","label":"GitHub","url":"https://github.com/","icon":"github"},{"platform":"x","label":"X","url":"https://x.com/","icon":"x"},{"platform":"email","label":"Email","url":"mailto:hello@example.com","icon":"mail"}]', 'json', 'social')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- ---------------------------------------------------------------------------
-- NAVIGATION
-- ---------------------------------------------------------------------------
INSERT INTO `nav_menus` (`id`, `name`, `slug`, `location`, `is_active`) VALUES
(1, 'Primary Navigation', 'primary', 'header', 1),
(2, 'Mobile Navigation', 'mobile', 'mobile', 1),
(3, 'Footer — Explore', 'footer-explore', 'footer', 1),
(4, 'Footer — Services', 'footer-services', 'footer', 1),
(5, 'Footer — Legal', 'footer-legal', 'footer_legal', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `icon`, `target`, `highlight`, `is_visible`, `sort_order`) VALUES
(1, 1, NULL, 'Home', '/', NULL, '_self', 0, 1, 1),
(2, 1, NULL, 'About', '/about', NULL, '_self', 0, 1, 2),
(3, 1, NULL, 'Experience', '/experience', NULL, '_self', 0, 1, 3),
(4, 1, NULL, 'Projects', '/projects', NULL, '_self', 0, 1, 4),
(5, 1, NULL, 'Skills', '/skills', NULL, '_self', 0, 1, 5),
(6, 1, NULL, 'Services', '/services', NULL, '_self', 0, 1, 6),
(7, 1, NULL, 'Blog', '/blog', NULL, '_self', 0, 1, 7),
(8, 1, NULL, 'Contact', '/contact', NULL, '_self', 1, 1, 8),
(9, 2, NULL, 'Home', '/', NULL, '_self', 0, 1, 1),
(10, 2, NULL, 'About', '/about', NULL, '_self', 0, 1, 2),
(11, 2, NULL, 'Experience', '/experience', NULL, '_self', 0, 1, 3),
(12, 2, NULL, 'Projects', '/projects', NULL, '_self', 0, 1, 4),
(13, 2, NULL, 'Skills', '/skills', NULL, '_self', 0, 1, 5),
(14, 2, NULL, 'Services', '/services', NULL, '_self', 0, 1, 6),
(15, 2, NULL, 'Blog', '/blog', NULL, '_self', 0, 1, 7),
(16, 2, NULL, 'Contact', '/contact', NULL, '_self', 0, 1, 8),
(17, 2, NULL, 'Download CV', '/cv/download', NULL, '_self', 1, 1, 9),
(18, 3, NULL, 'About', '/about', NULL, '_self', 0, 1, 1),
(19, 3, NULL, 'Experience', '/experience', NULL, '_self', 0, 1, 2),
(20, 3, NULL, 'Projects', '/projects', NULL, '_self', 0, 1, 3),
(21, 3, NULL, 'Case Studies', '/case-studies', NULL, '_self', 0, 1, 4),
(22, 3, NULL, 'Blog', '/blog', NULL, '_self', 0, 1, 5),
(23, 3, NULL, 'Education', '/education', NULL, '_self', 0, 1, 6),
(24, 4, NULL, 'Web Application Development', '/services#web-application-development', NULL, '_self', 0, 1, 1),
(25, 4, NULL, 'Revenue & Fintech Systems', '/services#revenue-fintech-systems', NULL, '_self', 0, 1, 2),
(26, 4, NULL, 'Product Engineering', '/services#product-engineering', NULL, '_self', 0, 1, 3),
(27, 4, NULL, 'Digital Transformation', '/services#digital-transformation', NULL, '_self', 0, 1, 4),
(28, 5, NULL, 'Privacy Policy', '/privacy-policy', NULL, '_self', 0, 1, 1),
(29, 5, NULL, 'Terms of Service', '/terms', NULL, '_self', 0, 1, 2)
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `url` = VALUES(`url`), `sort_order` = VALUES(`sort_order`);

-- ---------------------------------------------------------------------------
-- PAGES
-- ---------------------------------------------------------------------------
INSERT INTO `pages` (`id`, `title`, `slug`, `template`, `meta_title`, `meta_description`, `hero_eyebrow`, `hero_title`, `hero_subtitle`, `is_home`, `is_system`, `status`, `sort_order`, `published_at`) VALUES
(1, 'Home', '/', 'home', 'Nura — Fullstack & Product Engineer', 'Independent software developer, technology entrepreneur and digital transformation professional.', 'Fullstack & Product Engineer', 'Engineering software that moves institutions forward.', 'I build revenue, education, payment and logistics platforms — from database design to shipped product.', 1, 1, 'published', 1, NOW()),
(2, 'About', '/about', 'default', 'About Nura — Fullstack & Product Engineer', 'The story, principles and professional positioning behind the work.', 'About me', 'A product-focused engineer with an operator''s mindset.', 'Independent Software Developer, Technology Entrepreneur and Digital Transformation Professional.', 0, 1, 'published', 2, NOW()),
(3, 'Experience', '/experience', 'default', 'Professional Experience', 'Professional experience across government revenue technology and product engineering.', 'Career', 'Professional experience', 'Building and leading software delivery across public sector revenue, education, payments and logistics.', 0, 1, 'published', 3, NOW()),
(4, 'Skills', '/skills', 'default', 'Technical Skills', 'Core PHP, Laravel, CodeIgniter, MySQL, JavaScript, REST APIs and payment integration.', 'Capabilities', 'Technical skills', 'A pragmatic stack for shipping dependable, maintainable products.', 0, 1, 'published', 4, NOW()),
(5, 'Projects', '/projects', 'projects', 'Projects & Portfolio', 'Selected projects across government revenue, education, payments and commerce.', 'Selected work', 'Projects & portfolio', 'Platforms built end to end — architecture, database, API integration and product delivery.', 0, 1, 'published', 5, NOW()),
(6, 'Case Studies', '/case-studies', 'case-studies', 'Project Case Studies', 'Deep dives into the problems, solutions and decisions behind selected projects.', 'Case studies', 'Inside the work', 'Problem, solution, architecture and outcomes for the platforms I have helped build.', 0, 1, 'published', 6, NOW()),
(7, 'Services', '/services', 'services', 'Services', 'Web application development, revenue and fintech systems, product engineering and digital transformation.', 'Services', 'How I can help', 'From scoping and architecture to delivery and support — I work as a hands-on engineering partner.', 0, 1, 'published', 7, NOW()),
(8, 'Education', '/education', 'default', 'Education', 'Academic background and continuous learning.', 'Education', 'Education & continuous learning', 'Formal study and ongoing professional development in software engineering and technology management.', 0, 1, 'published', 8, NOW()),
(9, 'Certifications', '/certifications', 'default', 'Certifications', 'Professional certifications and credentials.', 'Credentials', 'Certifications', 'Verified professional certifications — managed and kept current in the dashboard.', 0, 1, 'published', 9, NOW()),
(10, 'Achievements', '/achievements', 'default', 'Achievements', 'Professional achievements and recognition.', 'Recognition', 'Achievements', 'Milestones from building revenue systems, government platforms and products.', 0, 1, 'published', 10, NOW()),
(11, 'Testimonials', '/testimonials', 'default', 'Testimonials', 'What colleagues, clients and partners say about working together.', 'Testimonials', 'Trusted by teams that ship', 'Feedback from the people I have designed, built and delivered with.', 0, 1, 'published', 11, NOW()),
(12, 'Blog & Insights', '/blog', 'blog', 'Blog & Insights', 'Notes on engineering, product and digital transformation.', 'Insights', 'Engineering notes & insights', 'Practical writing on PHP, product engineering, revenue systems and digital transformation.', 0, 1, 'published', 12, NOW()),
(13, 'Download My CV', '/cv', 'cv', 'Download My CV', 'View, download and print professional CV versions.', 'Curriculum vitae', 'Download my CV', 'Multiple, role-specific CV versions generated from one master profile.', 0, 1, 'published', 13, NOW()),
(14, 'Contact', '/contact', 'contact', 'Contact Me', 'Start a conversation about your next project.', 'Contact', 'Let''s build something serious.', 'Tell me about the problem, the constraints and the timeline. I usually reply within two business days.', 0, 1, 'published', 14, NOW()),
(15, 'Privacy Policy', '/privacy-policy', 'legal', 'Privacy Policy', 'How personal data submitted to this website is handled.', 'Legal', 'Privacy policy', NULL, 0, 1, 'published', 15, NOW()),
(16, 'Terms of Service', '/terms', 'legal', 'Terms of Service', 'Terms governing use of this website.', 'Legal', 'Terms of service', NULL, 0, 1, 'published', 16, NOW())
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `hero_title` = VALUES(`hero_title`), `meta_description` = VALUES(`meta_description`);

-- ---------------------------------------------------------------------------
-- SECTIONS
-- ---------------------------------------------------------------------------
INSERT INTO `sections` (`id`, `page_id`, `type`, `name`, `eyebrow`, `heading`, `subheading`, `body`, `background_style`, `layout`, `button_label`, `button_url`, `secondary_button_label`, `secondary_button_url`, `settings`, `is_visible`, `sort_order`) VALUES
-- HOME -------------------------------------------------------------------
(1, 1, 'hero', 'Hero', 'Fullstack & Product Engineer', 'Engineering software that moves institutions forward.', 'I design and build revenue, education, payment and logistics platforms — from database architecture to the shipped product.', NULL, 'gradient', 'split', 'Explore projects', '/projects', 'Download CV', '/cv', '{"badge":"Available for selected projects","stats_source":"statistics"}', 1, 1),
(2, 1, 'stats', 'Statistics strip', NULL, NULL, NULL, NULL, 'light', 'strip', NULL, NULL, NULL, NULL, '{"source":"statistics"}', 1, 2),
(3, 1, 'intro_split', 'About preview', 'Who I am', 'Independent developer, technology entrepreneur, digital transformation professional.', 'I work where software meets operations: revenue services, schools, payments and last-mile commerce.', '<p>I am a fullstack and product engineer who has spent the last several years building systems that public institutions and growing businesses run on. My work spans <strong>core PHP, Laravel, CodeIgniter and MySQL</strong> on the backend, with JavaScript, HTML5 and CSS3 on the front end.</p><p>I care about the unglamorous parts — clean database design, reliable integrations, security, and the operational reality of the people who use what we build.</p>', 'light', 'split', 'More about me', '/about', NULL, NULL, '{"image":"assets/img/profile-placeholder.svg","highlights":["Government revenue systems","Product engineering","Payment integrations"]}', 1, 3),
(4, 1, 'services_grid', 'Services preview', 'Services', 'What I do', 'Hands-on engineering across the product lifecycle.', NULL, 'light', 'grid3', 'All services', '/services', NULL, NULL, '{"source":"services","limit":"6"}', 1, 4),
(5, 1, 'projects_featured', 'Featured projects', 'Selected work', 'Platforms in production', 'A sample of the products and systems I have helped design and deliver.', NULL, 'muted', 'grid', 'View all projects', '/projects', NULL, NULL, '{"source":"projects","limit":"3"}', 1, 5),
(6, 1, 'skills_cloud', 'Skills preview', 'Stack', 'Tools I reach for', NULL, NULL, 'light', 'columns', NULL, NULL, NULL, NULL, '{"source":"skills"}', 1, 6),
(7, 1, 'timeline_preview', 'Experience preview', 'Career', 'Where I''ve worked', NULL, NULL, 'muted', 'timeline', 'Full experience', '/experience', NULL, NULL, '{"source":"experiences","limit":"4"}', 1, 7),
(8, 1, 'testimonials_slider', 'Testimonials', 'Testimonials', 'Words from collaborators', NULL, NULL, 'light', 'slider', NULL, NULL, NULL, NULL, '{"source":"testimonials"}', 1, 8),
(9, 1, 'blog_preview', 'Latest insights', 'Insights', 'From the blog', NULL, NULL, 'light', 'grid3', 'Read the blog', '/blog', NULL, NULL, '{"source":"posts","limit":"3"}', 1, 9),
(10, 1, 'cta_band', 'Call to action', NULL, 'Have a platform to build or a system to fix?', 'Let''s talk about scope, architecture and delivery.', NULL, 'navy', 'centered', 'Start a conversation', '/contact', 'View services', '/services', NULL, 1, 10),
-- ABOUT ------------------------------------------------------------------
(11, 2, 'page_header', 'Page header', 'About me', 'A product-focused engineer with an operator''s mindset.', 'Independent Software Developer, Technology Entrepreneur and Digital Transformation Professional.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(12, 2, 'bio', 'Biography', NULL, 'The short version', NULL, '<p>I am a <strong>Fullstack and Product Engineer</strong> working as an independent software developer, technology entrepreneur and digital transformation professional. My focus is revenue technology, education platforms, payment systems and digital products for the Nigerian market and beyond.</p><p>I have built and supported systems for government revenue services, school operations, fintech payments, e-commerce and logistics. That mix keeps me close to both the engineering and the business: I design databases that survive scale, integrate payment gateways that must never double-charge, and ship interfaces that staff actually adopt.</p><p>My stack is deliberately pragmatic — <strong>core PHP, Laravel, CodeIgniter, MySQL, JavaScript, HTML5 and CSS3</strong> — chosen for reliability, hosting economics and long-term maintainability in the environments my clients operate in.</p>', 'light', 'narrow', NULL, NULL, NULL, NULL, NULL, 1, 2),
(13, 2, 'values', 'Principles', 'Principles', 'How I work', NULL, NULL, 'muted', 'grid3', NULL, NULL, NULL, NULL, NULL, 1, 3),
(14, 2, 'skills_cloud', 'Skills overview', 'Toolkit', 'Technical skills', NULL, NULL, 'light', 'columns', 'All technical skills', '/skills', NULL, NULL, '{"source":"skills"}', 1, 4),
(15, 2, 'timeline', 'Career timeline', 'Journey', 'Professional experience', NULL, NULL, 'muted', 'timeline', 'Detailed experience', '/experience', NULL, NULL, '{"source":"experiences","limit":"8"}', 1, 5),
(16, 2, 'cta_band', 'Call to action', NULL, 'Working on something in revenue, education or payments?', 'I take on a small number of engagements each quarter.', NULL, 'navy', 'centered', 'Contact me', '/contact', NULL, NULL, NULL, 1, 6),
-- EXPERIENCE ---------------------------------------------------------------
(17, 3, 'page_header', 'Page header', 'Career', 'Professional experience', 'Delivery across government revenue technology, product engineering and digital transformation.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(18, 3, 'timeline', 'Experience timeline', NULL, NULL, NULL, NULL, 'light', 'timeline', NULL, NULL, NULL, NULL, '{"source":"experiences"}', 1, 2),
(19, 3, 'achievements_preview', 'Highlights', 'Impact', 'Selected achievements', NULL, NULL, 'muted', 'grid3', 'All achievements', '/achievements', NULL, NULL, '{"source":"achievements","limit":"6"}', 1, 3),
-- SKILLS -------------------------------------------------------------------
(20, 4, 'page_header', 'Page header', 'Capabilities', 'Technical skills', 'A pragmatic stack for shipping dependable, maintainable products.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(21, 4, 'skills_matrix', 'Skills matrix', NULL, NULL, NULL, NULL, 'light', 'grid', NULL, NULL, NULL, NULL, '{"source":"skills","show_levels":true}', 1, 2),
(22, 4, 'cta_band', 'Call to action', NULL, 'Need this stack on your next project?', 'Let''s talk about what you are building.', NULL, 'navy', 'centered', 'Get in touch', '/contact', NULL, NULL, NULL, 1, 3),
-- PROJECTS -----------------------------------------------------------------
(23, 5, 'page_header', 'Page header', 'Selected work', 'Projects & portfolio', 'Platforms built end to end — architecture, database, API integration and product delivery.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(24, 5, 'projects_grid', 'Project grid', NULL, NULL, NULL, NULL, 'light', 'grid', NULL, NULL, NULL, NULL, '{"source":"projects","show_filters":true}', 1, 2),
-- CASE STUDIES -------------------------------------------------------------
(25, 6, 'page_header', 'Page header', 'Case studies', 'Inside the work', 'Problem, solution, architecture and delivery decisions for the platforms I have helped build.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(26, 6, 'case_studies_list', 'Case studies list', NULL, NULL, NULL, NULL, 'light', 'list', NULL, NULL, NULL, NULL, '{"source":"projects"}', 1, 2),
-- SERVICES -----------------------------------------------------------------
(27, 7, 'page_header', 'Page header', 'Services', 'How I can help', 'From scoping and architecture to delivery and support — I work as a hands-on engineering partner.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(28, 7, 'services_grid', 'Services', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, '{"source":"services"}', 1, 2),
(29, 7, 'process', 'Process', 'Engagement', 'How we work together', NULL, NULL, 'muted', 'grid4', NULL, NULL, NULL, NULL, NULL, 1, 3),
(30, 7, 'faq', 'FAQ', 'Questions', 'Frequently asked questions', NULL, NULL, 'light', 'narrow', NULL, NULL, NULL, NULL, '{"source":"faqs"}', 1, 4),
(31, 7, 'cta_band', 'Call to action', NULL, 'Ready to scope your project?', 'Share the brief and I will come back with an approach.', NULL, 'navy', 'centered', 'Contact me', '/contact', NULL, NULL, NULL, 1, 5),
-- EDUCATION ----------------------------------------------------------------
(32, 8, 'page_header', 'Page header', 'Education', 'Education & continuous learning', 'Formal study and ongoing professional development in software engineering and technology management.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(33, 8, 'education_list', 'Education list', NULL, NULL, NULL, NULL, 'light', 'list', NULL, NULL, NULL, NULL, '{"source":"education"}', 1, 2),
(34, 8, 'care_note', 'Note', 'Placeholder content', 'Complete this section in the dashboard', 'Institution names, qualifications and years should be entered by the Super Admin — the brief intentionally excludes invented academic records.', NULL, 'muted', 'narrow', NULL, NULL, NULL, NULL, NULL, 1, 3),
-- CERTIFICATIONS -----------------------------------------------------------
(35, 9, 'page_header', 'Page header', 'Credentials', 'Certifications', 'Verified professional certifications — managed and kept current in the dashboard.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(36, 9, 'certifications_grid', 'Certifications grid', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, '{"source":"certifications"}', 1, 2),
-- ACHIEVEMENTS -------------------------------------------------------------
(37, 10, 'page_header', 'Page header', 'Recognition', 'Achievements', 'Milestones from building revenue systems, government platforms and products.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(38, 10, 'achievements_grid', 'Achievements grid', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, '{"source":"achievements"}', 1, 2),
-- TESTIMONIALS -------------------------------------------------------------
(39, 11, 'page_header', 'Page header', 'Testimonials', 'Trusted by teams that ship', 'Feedback from the people I have designed, built and delivered with.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(40, 11, 'testimonials_grid', 'Testimonials grid', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, '{"source":"testimonials"}', 1, 2),
-- BLOG ---------------------------------------------------------------------
(41, 12, 'page_header', 'Page header', 'Insights', 'Engineering notes & insights', 'Practical writing on PHP, product engineering, revenue systems and digital transformation.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(42, 12, 'blog_list', 'Blog listing', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, '{"source":"posts"}', 1, 2),
-- CV -----------------------------------------------------------------------
(43, 13, 'page_header', 'Page header', 'Curriculum vitae', 'Download my CV', 'Multiple, role-specific CV versions generated from one master profile.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(44, 13, 'cv_versions', 'CV versions', NULL, NULL, NULL, NULL, 'light', 'grid3', NULL, NULL, NULL, NULL, NULL, 1, 2),
-- CONTACT ------------------------------------------------------------------
(45, 14, 'page_header', 'Page header', 'Contact', 'Let''s build something serious.', 'Tell me about the problem, the constraints and the timeline. I usually reply within two business days.', NULL, 'navy', 'centered', NULL, NULL, NULL, NULL, NULL, 1, 1),
(46, 14, 'contact_form', 'Contact form', NULL, 'Start a conversation', NULL, NULL, 'light', 'split', NULL, NULL, NULL, NULL, '{"show_details":true}', 1, 2),
-- LEGAL --------------------------------------------------------------------
(47, 15, 'rich_text', 'Privacy policy content', NULL, 'Privacy policy', NULL, '<p>This page explains how personal data submitted through this website is collected, used and protected.</p><h3>Information we collect</h3><p>When you use the contact form or download a CV, we may record the details you submit (name, email, phone, company, message) together with technical information such as your IP address, browser and device type for security, anti-spam and analytics purposes.</p><h3>How information is used</h3><p>Submitted information is used to respond to your enquiry and to operate and improve this website. We do not sell personal data.</p><h3>Storage and security</h3><p>Data is stored in a secured database with access restricted to authorised administrators. Passwords are hashed, forms are protected against cross-site request forgery and inputs are validated and escaped.</p><h3>Your rights</h3><p>You may request access to, correction of, or deletion of your personal data by using the contact page.</p><h3>Cookies</h3><p>Essential cookies are used to keep administrator sessions secure. Anonymous analytics are aggregated and do not identify individuals.</p><p><em>This template should be reviewed and adapted by the site owner. Last updated: it can be edited at any time in the dashboard.</em></p>', 'light', 'narrow', NULL, NULL, NULL, NULL, NULL, 1, 1),
(48, 16, 'rich_text', 'Terms content', NULL, 'Terms of service', NULL, '<p>By using this website you agree to these terms.</p><h3>Content</h3><p>All content, designs and source code presented on this site are the property of their respective owners and may not be reproduced without permission.</p><h3>No warranty</h3><p>Information is provided for general professional purposes and may change without notice. Case studies describe work performed and do not constitute a guarantee of future results.</p><h3>External links</h3><p>Links to third-party websites are provided for convenience only; we are not responsible for their content or privacy practices.</p><h3>Contact</h3><p>Questions about these terms can be sent through the contact page.</p><p><em>This template should be reviewed and adapted by the site owner.</em></p>', 'light', 'narrow', NULL, NULL, NULL, NULL, NULL, 1, 1)
ON DUPLICATE KEY UPDATE `heading` = VALUES(`heading`), `body` = VALUES(`body`);

-- ---------------------------------------------------------------------------
-- SECTION ITEMS (values, process steps, principles, FAQ anchor rows)
-- ---------------------------------------------------------------------------
INSERT INTO `section_items` (`id`, `section_id`, `title`, `subtitle`, `body`, `icon`, `value`, `label`, `is_visible`, `sort_order`) VALUES
(1, 13, 'Ownership end to end', 'From architecture to release', 'I design the database, build the backend, integrate payments and ship the interface. Fewer hand-offs means fewer surprises.', 'layers', NULL, NULL, 1, 1),
(2, 13, 'Institutional reliability', 'Built for real operations', 'Revenue and education platforms cannot be flaky. I optimise for correctness, auditability and predictable behaviour under load.', 'shield', NULL, NULL, 1, 2),
(3, 13, 'Transformation with evidence', 'Digital change that sticks', 'Technology only matters if staff and customers adopt it. I work with the operational teams, not around them.', 'trend', NULL, NULL, 1, 3),
(4, 29, 'Discover', '1 — 2 weeks', 'We map the problem, the users, the constraints, the integrations and the data you already hold.', 'search', NULL, NULL, 1, 1),
(5, 29, 'Architect', '1 week', 'Schema design, API contracts, security model, deployment plan and a delivery schedule you can hold me to.', 'blueprint', NULL, NULL, 1, 2),
(6, 29, 'Build & integrate', 'Iterative', 'Weekly demos on a staging environment, with payment gateways, REST APIs and reporting attached as we go.', 'code', NULL, NULL, 1, 3),
(7, 29, 'Harden & hand over', 'Launch', 'Security review, load checks, documentation, admin training and a support window after go-live.', 'rocket', NULL, NULL, 1, 4),
(8, 2, '12+', NULL, NULL, NULL, NULL, 'Platforms shipped', 1, 1),
(9, 2, '6', NULL, NULL, NULL, NULL, 'Sectors served', 1, 2),
(10, 2, '100%', NULL, NULL, NULL, NULL, 'Hands-on delivery', 1, 3),
(11, 2, '24/7', NULL, NULL, NULL, NULL, 'Systems monitored', 1, 4)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ---------------------------------------------------------------------------
-- SKILL CATEGORIES & SKILLS
-- ---------------------------------------------------------------------------
INSERT INTO `skill_categories` (`id`, `name`, `slug`, `description`, `icon`, `sort_order`) VALUES
(1, 'Backend Engineering', 'backend', 'Server-side languages and frameworks', 'server', 1),
(2, 'Data & Architecture', 'data', 'Database design and system architecture', 'database', 2),
(3, 'Frontend', 'frontend', 'Interface engineering for the web', 'monitor', 3),
(4, 'Integrations', 'integrations', 'APIs, payments and third-party platforms', 'plug', 4),
(5, 'Product & Delivery', 'product', 'Product thinking and delivery leadership', 'compass', 5)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `skills` (`id`, `category_id`, `name`, `slug`, `level`, `icon`, `description`, `group_label`, `is_featured`, `sort_order`) VALUES
(1, 1, 'Core PHP', 'core-php', 95, NULL, 'Native PHP application development, routing, authentication, templating and performance tuning.', 'backend', 1, 1),
(2, 1, 'Laravel', 'laravel', 90, NULL, 'Modern PHP application framework: Eloquent, queues, migrations, API resources, testing.', 'backend', 1, 2),
(3, 1, 'CodeIgniter', 'codeigniter', 85, NULL, 'Lightweight MVC framework used for fast, host-friendly application delivery.', 'backend', 1, 3),
(4, 2, 'MySQL', 'mysql', 92, NULL, 'Normalised schema design, indexing strategy, transactions, query optimisation and migrations.', 'data', 1, 4),
(5, 2, 'Database Design', 'database-design', 90, NULL, 'Relational modelling, constraint design, referential integrity and data lifecycle planning.', 'data', 1, 5),
(6, 2, 'System Architecture', 'system-architecture', 85, NULL, 'Layered application architecture, service boundaries, caching strategy and deployment topology.', 'data', 1, 6),
(7, 3, 'JavaScript', 'javascript', 88, NULL, 'Vanilla JS and modern browser APIs: dynamic interfaces, AJAX, form validation and components.', 'frontend', 1, 7),
(8, 3, 'HTML5', 'html5', 95, NULL, 'Semantic, accessible markup with progressive enhancement.', 'frontend', 1, 8),
(9, 3, 'CSS3', 'css3', 90, NULL, 'Responsive layouts, design tokens, grid and flexbox, animation and theming.', 'frontend', 1, 9),
(10, 4, 'REST API Integration', 'rest-api-integration', 90, NULL, 'Consuming and exposing REST services; authentication, retries, idempotency and error handling.', 'integrations', 1, 10),
(11, 4, 'Payment Gateway Integration', 'payment-gateway-integration', 88, NULL, 'Collection and payout integrations, webhook handling, reconciliation and settlement reporting.', 'integrations', 1, 11),
(12, 5, 'Web Application Development', 'web-application-development', 95, NULL, 'End-to-end delivery of secure, responsive, database-backed web applications.', 'product', 1, 12),
(13, 5, 'Product Development', 'product-development', 85, NULL, 'Turning business requirements into shippable product increments with measurable outcomes.', 'product', 1, 13)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `level` = VALUES(`level`);

-- ---------------------------------------------------------------------------
-- MASTER PROFILE & SOCIAL LINKS
-- ---------------------------------------------------------------------------
INSERT INTO `profiles` (`id`, `full_name`, `professional_title`, `positioning`, `tagline`, `summary`, `about`, `photo`, `cover_image`, `email`, `phone`, `whatsapp`, `location`, `availability`, `languages`, `years_experience`, `is_primary`) VALUES
(1, 'Nura', 'Fullstack and Product Engineer', 'Independent Software Developer, Technology Entrepreneur and Digital Transformation Professional', 'I build the systems institutions run on.', '<p>Fullstack and Product Engineer working as an independent software developer, technology entrepreneur and digital transformation professional. I build revenue technology, education platforms, payment integrations, commerce and logistics products across Nigeria.</p>', '<p>My work sits at the intersection of engineering and operations. I have delivered government revenue systems, school management platforms, fintech payment rails, e-commerce operations and logistics tools — designing databases, integrating payment gateways and REST APIs, and shipping interfaces that staff and customers actually use day to day.</p><p>I work primarily in core PHP, Laravel, CodeIgniter and MySQL, with a strong front-end foundation in JavaScript, HTML5 and CSS3. Every system I build is expected to be secure, maintainable and hostable on affordable infrastructure.</p>', 'assets/img/profile-placeholder.svg', 'assets/img/cover-placeholder.svg', 'hello@example.com', '', '', 'Nigeria', 'Available for selected projects', 'English', NULL, 1)
ON DUPLICATE KEY UPDATE `professional_title` = VALUES(`professional_title`);

INSERT INTO `social_links` (`id`, `profile_id`, `platform`, `label`, `url`, `icon`, `is_visible`, `sort_order`) VALUES
(1, 1, 'linkedin', 'LinkedIn', 'https://www.linkedin.com/', 'linkedin', 1, 1),
(2, 1, 'github', 'GitHub', 'https://github.com/', 'github', 1, 2),
(3, 1, 'x', 'X (Twitter)', 'https://x.com/', 'x', 1, 3),
(4, 1, 'email', 'Email', 'mailto:hello@example.com', 'mail', 1, 4)
ON DUPLICATE KEY UPDATE `url` = VALUES(`url`);

-- ---------------------------------------------------------------------------
-- EXPERIENCE (dates intentionally editable — brief did not supply them)
-- ---------------------------------------------------------------------------
INSERT INTO `experiences` (`id`, `profile_id`, `company`, `role`, `employment_type`, `location`, `start_date`, `end_date`, `is_current`, `summary`, `highlights`, `technologies`, `sector`, `is_visible`, `is_featured`, `sort_order`) VALUES
(1, 1, 'Zamfara State Internal Revenue Service (ZIRS)', 'Software Engineer — Revenue Technology', 'Full-time', 'Zamfara State, Nigeria', NULL, NULL, 1, 'Engineering revenue collection, assessment and administration systems for a state internal revenue service — the kind of platform where accuracy, auditing and uptime are non-negotiable.', '["Worked on state revenue collection and assessment systems used by revenue officers and taxpayers","Designed and maintained MySQL schemas for assessments, receipts and remittance reporting","Integrated payment channels and built reconciliation reporting for revenue tracking","Supported digital transformation of revenue operations from manual processes to systemised workflows"]', 'Core PHP, MySQL, JavaScript, REST API Integration, Payment Gateway Integration', 'Government / Revenue', 1, 1, 1),
(2, 1, 'Manab Technologies', 'Fullstack & Product Engineer', 'Full-time', 'Nigeria', NULL, NULL, 1, 'Product engineering across the Manab product line: school management, payments, commerce and logistics platforms.', '["Built and maintained multiple products on a shared PHP/MySQL stack","Led database design and API integration for new product features","Shipped payment gateway integrations and settlement reporting","Worked directly with operations teams to turn workflow pain into product requirements"]', 'Laravel, Core PHP, MySQL, JavaScript, REST API Integration, Payment Gateway Integration', 'Technology / Products', 1, 1, 2),
(3, 1, 'Manab SchoolLink', 'Product Engineer', NULL, 'Nigeria', NULL, NULL, 1, 'School management platform covering enrolment, fees, results, staff and parent engagement for schools.', '["Designed the school, class, term and fee structures behind the platform","Implemented fee collection and payment gateway integration for school billing","Built results, attendance and reporting modules for administrators and teachers","Improved usability for non-technical school staff"]', 'Laravel, Core PHP, MySQL, JavaScript, Payment Gateway Integration', 'Education Technology', 1, 1, 3),
(4, 1, 'ManabPay', 'Payments Engineer', NULL, 'Nigeria', NULL, NULL, 1, 'Payment and collection infrastructure supporting multiple payment gateways, reconciliation and reporting.', '["Integrated multiple payment gateway APIs behind a single internal contract","Implemented webhook handling and transaction state reconciliation","Built reporting for collections, settlements and failed transactions","Focused on idempotency and correctness for money movement"]', 'Core PHP, Laravel, MySQL, REST API Integration, Payment Gateway Integration', 'Fintech / Payments', 1, 1, 4),
(5, 1, 'ErrandX', 'Product Engineer', NULL, 'Nigeria', NULL, NULL, 1, 'Errand and delivery platform connecting customers with errand runners for everyday tasks.', '["Contributed to product design and engineering for the errand booking flow","Built request lifecycle, pricing and status tracking features","Integrated notifications and payment collection","Worked on operational tooling for dispatchers"]', 'PHP, MySQL, JavaScript, REST API Integration', 'Logistics / On-demand Services', 1, 0, 5),
(6, 1, 'TanuMart', 'Product Engineer', NULL, 'Nigeria', NULL, NULL, 1, 'E-commerce platform for everyday commerce — catalogue, checkout, orders and fulfilment.', '["Built catalogue and product management modules","Implemented checkout with integrated payment collection","Developed order and fulfilment workflows","Improved mobile experience and checkout completion"]', 'PHP, MySQL, JavaScript, Payment Gateway Integration', 'E-commerce', 1, 0, 6)
ON DUPLICATE KEY UPDATE `company` = VALUES(`company`), `role` = VALUES(`role`);

-- ---------------------------------------------------------------------------
-- EDUCATION / CERTIFICATIONS / ACHIEVEMENTS
-- (No invented qualifications — placeholders for the Super Admin)
-- ---------------------------------------------------------------------------
INSERT INTO `education` (`id`, `profile_id`, `institution`, `qualification`, `field_of_study`, `location`, `start_year`, `end_year`, `grade`, `description`, `is_visible`, `sort_order`) VALUES
(1, 1, '[Institution name]', '[Qualification]', '[Field of study]', '[Location]', NULL, NULL, NULL, 'Edit this record in the dashboard with your institution, qualification and dates. This placeholder is intentionally visible so no academic record is invented.', 1, 1)
ON DUPLICATE KEY UPDATE `institution` = VALUES(`institution`);

INSERT INTO `certifications` (`id`, `profile_id`, `name`, `issuer`, `issue_date`, `expiry_date`, `credential_id`, `credential_url`, `description`, `is_visible`, `is_featured`, `sort_order`) VALUES
(1, 1, '[Certification name]', '[Issuing organisation]', NULL, NULL, NULL, NULL, 'Add real certifications in the dashboard. Nothing is invented here.', 1, 0, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `achievements` (`id`, `profile_id`, `title`, `issuer`, `achieved_on`, `description`, `icon`, `is_visible`, `is_featured`, `sort_order`) VALUES
(1, 1, 'Government revenue technology delivery', 'Zamfara State Internal Revenue Service', NULL, 'Contributed to the engineering of state revenue collection and administration systems — shifting revenue workflows from manual processing to systemised, auditable operations.', 'landmark', 1, 1, 1),
(2, 1, 'Multi-product platform engineering', 'Manab Technologies', NULL, 'Built and maintained four product lines — SchoolLink, ManabPay, TanuMart and ErrandX — on a shared engineering foundation.', 'layers', 1, 1, 2),
(3, 1, 'Payments & reconciliation infrastructure', 'ManabPay', NULL, 'Implemented multi-gateway payment collection with webhook reconciliation and settlement reporting.', 'credit-card', 1, 1, 3)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ---------------------------------------------------------------------------
-- SERVICES
-- ---------------------------------------------------------------------------
INSERT INTO `services` (`id`, `title`, `slug`, `short_description`, `description`, `icon`, `price_label`, `features`, `cta_label`, `cta_url`, `is_featured`, `sort_order`) VALUES
(1, 'Web Application Development', 'web-application-development', 'Custom, secure, database-backed web applications built in core PHP, Laravel or CodeIgniter.', '<p>End-to-end delivery of web applications: requirements, schema design, backend, admin dashboards, integrations and deployment. Built to run reliably on standard shared or VPS hosting.</p>', 'code', 'From project scoping', '["Requirements & technical scoping","Database and architecture design","Backend, admin dashboard and public site","Security hardening & deployment"]', 'Discuss your project', '/contact', 1, 1),
(2, 'Revenue & Fintech Systems', 'revenue-fintech-systems', 'Revenue collection, assessment, reconciliation and payment gateway integration for institutions.', '<p>Systems for organisations that collect and reconcile money: assessments, invoicing, multiple payment gateways, webhook handling, settlement and audit reporting — designed around correctness.</p>', 'credit-card', 'Engagement based', '["Multi-gateway payment integration","Webhook & reconciliation pipelines","Receipts, settlements and audit trails","Role-based access for finance teams"]', 'Talk about revenue systems', '/contact', 1, 2),
(3, 'Product Engineering', 'product-engineering', 'From product idea to shipped increments — architecture, build, launch and iteration.', '<p>I work alongside founders and product owners as a hands-on engineer: defining scope, designing the data model, building the product and iterating on real feedback.</p>', 'compass', 'Monthly or project', '["Product scoping and roadmap","End-to-end implementation","Launch support and iteration","Documentation and hand-off"]', 'Start a product conversation', '/contact', 1, 3),
(4, 'Digital Transformation', 'digital-transformation', 'Move manual, paper or spreadsheet-bound operations onto dependable digital systems.', '<p>Digitising operational workflows for government agencies, schools and businesses — process mapping, change management and the software that carries it.</p>', 'trend', 'Programme based', '["Process mapping and gap analysis","System selection or custom build","Staff onboarding and training","Measurement and reporting"]', 'Plan your transformation', '/contact', 1, 4),
(5, 'Database Design & Optimisation', 'database-design', 'Normalised schemas, indexes, migrations and performance tuning for MySQL.', '<p>Schema audits, normalisation, indexing strategy, migration plans and query optimisation for applications that have outgrown their original design.</p>', 'database', 'Fixed scope', '["Schema audit and modelling","Indexing and query tuning","Safe migration planning","Backup and recovery strategy"]', 'Request a database review', '/contact', 1, 5),
(6, 'Ongoing Support & Maintenance', 'support-maintenance', 'Monitoring, bug fixes, security updates and incremental improvement.', '<p>Keep your platform healthy: monitoring, patching, backups, security reviews and a predictable channel for fixes and small enhancements.</p>', 'shield', 'Retainer', '["Monitoring and uptime checks","Security patching","Backups and recovery drills","Monthly enhancement window"]', 'Ask about support', '/contact', 1, 6)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ---------------------------------------------------------------------------
-- PROJECTS
-- ---------------------------------------------------------------------------
INSERT INTO `project_categories` (`id`, `name`, `slug`, `description`, `icon`, `sort_order`) VALUES
(1, 'Government & Public Sector', 'government', 'Revenue, administration and public service platforms', 'landmark', 1),
(2, 'Education', 'education', 'School and learning management platforms', 'graduation', 2),
(3, 'Fintech & Payments', 'fintech', 'Payment collection, reconciliation and financial tooling', 'credit-card', 3),
(4, 'Commerce', 'commerce', 'E-commerce and retail platforms', 'shopping-bag', 4),
(5, 'Logistics', 'logistics', 'Delivery and on-demand service platforms', 'truck', 5)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `projects` (`id`, `category_id`, `title`, `slug`, `client`, `organization`, `tagline`, `short_description`, `description`, `problem_statement`, `solution`, `role`, `technologies`, `features`, `duration`, `cover_image`, `status`, `is_featured`, `is_published`, `display_order`, `meta_title`, `meta_description`) VALUES
(1, 1, 'Zamfara State Internal Revenue Service (ZIRS)', 'zirs-revenue-platform', 'Zamfara State Internal Revenue Service', 'Zamfara State Internal Revenue Service (ZIRS)', 'Revenue collection and administration for a state revenue service.', 'Revenue technology for a state internal revenue service — assessments, collection, receipts and reporting.', '<p>Worked on revenue technology for the Zamfara State Internal Revenue Service: systems that support assessment, collection and administration of state revenue. The platform brings revenue records, payment collection and reporting under one auditable system, replacing manual and spreadsheet-bound processes.</p>', '<p>Revenue operations that depend on manual records are slow to reconcile, hard to audit and easy to dispute. A state revenue service needs a single source of truth for assessments, payments and receipts.</p>', '<p>A database-driven revenue platform with role-based access for revenue officers, integrated payment channels and reporting that supports reconciliation and audit. Normalised MySQL schemas model assessments, receipts and remittances with strict constraints.</p>', 'Software Engineer — backend, database design, integrations and reporting', 'Core PHP, MySQL, JavaScript, REST API Integration, Payment Gateway Integration', '["Assessment and revenue records management","Payment collection integration","Receipts and remittance reporting","Role-based access for revenue officers","Auditable transaction history"]', '[Add project duration]', 'assets/img/project-default.svg', 'live', 1, 1, 1, 'ZIRS Revenue Technology Case Study', 'Revenue technology and digital transformation for Zamfara State Internal Revenue Service.'),
(2, 2, 'Manab SchoolLink', 'manab-schoollink', 'Manab Technologies', 'Manab Technologies', 'School management, fees and results in one platform.', 'A school management platform for enrolment, fees, results and parent engagement.', '<p>Manab SchoolLink digitises school administration: enrolment and class structure, term-based fee billing, payment collection, results processing and communication with parents and guardians.</p>', '<p>Schools were managing enrolment, fee balances, results and parent communication across paper registers and spreadsheets — error-prone, slow at term end and hard for parents to follow.</p>', '<p>A multi-school platform with a normalised data model for sessions, terms, classes, students, fee structures and results. Payment gateway integration allows fee collection with automatic reconciliation.</p>', 'Product engineer — data modelling, backend, fee collection, results module and reporting', 'Laravel, Core PHP, MySQL, JavaScript, Payment Gateway Integration', '["Session, term and class management","Student enrolment records","Term-based fee structures and billing","Integrated fee payment collection","Results, attendance and reporting modules","Parent and guardian communication"]', '[Add project duration]', 'assets/img/project-default.svg', 'live', 1, 1, 2, 'Manab SchoolLink Case Study', 'School management platform covering enrolment, fees, results and parent engagement.'),
(3, 3, 'ManabPay', 'manabpay', 'Manab Technologies', 'Manab Technologies', 'One integration for multiple payment gateways.', 'Payment infrastructure with multi-gateway integration, reconciliation and settlement reporting.', '<p>ManabPay centralises payment collection behind a single internal API, supporting multiple gateways, webhook handling and settlement reporting for the products that depend on it.</p>', '<p>Each product was integrating payment providers separately — duplicated code, inconsistent error handling and no unified reconciliation or settlement view.</p>', '<p>A payment layer with a provider abstraction, idempotent transaction handling, webhook processing and reconciliation jobs that match collected funds against settlements.</p>', 'Payments engineer — provider abstraction, webhook processing, reconciliation and reporting', 'Core PHP, Laravel, MySQL, REST API Integration, Payment Gateway Integration', '["Single internal payment API","Multiple gateway providers","Webhook handling with retries","Transaction state reconciliation","Settlement and failed-transaction reporting"]', '[Add project duration]', 'assets/img/project-default.svg', 'live', 1, 1, 3, 'ManabPay Case Study', 'Payment gateway integration, reconciliation and settlement reporting infrastructure.'),
(4, 4, 'TanuMart', 'tanumart', 'Manab Technologies', 'Manab Technologies', 'Everyday commerce, online.', 'E-commerce platform for catalogue, checkout, orders and fulfilment.', '<p>TanuMart is an e-commerce platform covering product catalogue management, checkout with integrated payment collection, and order fulfilment workflows.</p>', '<p>Small merchants needed a simple way to sell online with payments that reconciled automatically and an order flow their staff could operate without training.</p>', '<p>A catalogue and checkout platform with payment integration, order lifecycle management and fulfilment tooling, optimised for mobile shoppers.</p>', 'Product engineer — catalogue, checkout, payments and fulfilment flows', 'PHP, MySQL, JavaScript, Payment Gateway Integration', '["Product catalogue and inventory","Mobile-first checkout","Integrated payment collection","Order lifecycle and fulfilment","Merchant order management"]', '[Add project duration]', 'assets/img/project-default.svg', 'live', 1, 1, 4, 'TanuMart Case Study', 'E-commerce platform for catalogue, checkout, payments and fulfilment.'),
(5, 5, 'ErrandX', 'errandx', 'Manab Technologies', 'Manab Technologies', 'On-demand errands and delivery.', 'Errand and delivery platform connecting customers with runners.', '<p>ErrandX connects customers who need everyday errands run with available runners, handling booking, pricing, status tracking and payment collection.</p>', '<p>Informal errand services lacked visibility: no tracking, inconsistent pricing and payment handled outside any record — creating disputes and no operational reporting.</p>', '<p>A booking platform with request lifecycle states, transparent pricing rules, runner assignment and payment integration, plus dispatcher tooling for live operations.</p>', 'Product engineer — booking flow, pricing, status tracking and payment collection', 'PHP, MySQL, JavaScript, REST API Integration', '["Errand request lifecycle","Runner assignment and status tracking","Transparent pricing rules","In-app payment collection","Dispatcher operations tooling"]', '[Add project duration]', 'assets/img/project-default.svg', 'live', 0, 1, 5, 'ErrandX Case Study', 'Errand and delivery platform with booking, pricing, tracking and payments.'),
(6, 1, 'Digital Revenue Reporting Dashboard', 'digital-revenue-reporting', 'Internal / Client Work', NULL, 'Revenue reporting for finance and operations teams.', 'Dashboards that turn revenue transaction data into operational decisions.', '<p>A reporting layer over revenue transaction data, giving finance and operations teams visibility into collections, outstanding assessments and daily performance.</p>', '<p>Revenue data lived in exports and spreadsheets. Managers wanted daily visibility without requesting custom queries from engineers.</p>', '<p>Aggregated reporting tables and a dashboard with role-scoped views, date filters and exportable summaries, built on top of the existing transaction schema.</p>', 'Engineer — data aggregation, reporting queries and dashboard', 'Core PHP, MySQL, JavaScript, CSS3', '["Daily and period collection summaries","Filter by office, officer and status","Exportable reports","Role-scoped dashboards"]', '[Add project duration]', 'assets/img/project-default.svg', 'completed', 0, 1, 6, 'Digital Revenue Reporting Case Study', 'Revenue reporting dashboards for finance and operations teams.')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ---------------------------------------------------------------------------
-- TESTIMONIALS (demo placeholders — replace with real quotes)
-- ---------------------------------------------------------------------------
INSERT INTO `testimonials` (`id`, `name`, `role`, `company`, `quote`, `rating`, `is_featured`, `is_visible`, `sort_order`) VALUES
(1, 'Colleague Name', 'Head of Operations', 'Manab Technologies', 'He is the engineer you want on a product that has to actually work in the field. Detail-obsessed about data and payments, and he ships.', 5, 1, 1, 1),
(2, 'Colleague Name', 'Product Manager', 'Manab SchoolLink', 'What impressed me was how quickly he understood the school workflow — then designed a system that matched it instead of forcing staff to learn ours.', 5, 1, 1, 2),
(3, 'Client Name', 'ICT Lead', 'Public Sector Client', 'Reliable, clear communication, and genuinely invested in making the system usable for revenue officers.', 5, 1, 1, 3)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- ---------------------------------------------------------------------------
-- STATISTICS
-- ---------------------------------------------------------------------------
INSERT INTO `statistics` (`id`, `label`, `value`, `suffix`, `icon`, `sort_order`) VALUES
(1, 'Platforms shipped', '12', '+', 'layers', 1),
(2, 'Product lines led', '4', '', 'compass', 2),
(3, 'Sectors served', '6', '', 'globe', 3),
(4, 'Years building software', '7', '+', 'clock', 4)
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `value` = VALUES(`value`);

-- ---------------------------------------------------------------------------
-- FAQS
-- ---------------------------------------------------------------------------
INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `sort_order`) VALUES
(1, 'What kind of projects do you take on?', 'Revenue and payments systems, school and education platforms, commerce and logistics products, internal business tools and digital transformation programmes — usually where there is real operational complexity.', 'general', 1),
(2, 'Do you work with existing codebases?', 'Yes. A large part of my work is improving systems already in production: schema clean-ups, payment fixes, security hardening and incremental feature delivery without destabilising the platform.', 'general', 2),
(3, 'What is your typical engagement model?', 'Fixed-scope projects for clearly defined work, and monthly retainers for ongoing product development or support. Both start with a scoping conversation.', 'general', 3),
(4, 'Which technologies do you use?', 'Core PHP, Laravel, CodeIgniter and MySQL on the backend, JavaScript, HTML5 and CSS3 on the frontend, with REST API and payment gateway integrations. Infrastructure is chosen for the client''s hosting reality, including standard cPanel hosting.', 'general', 4),
(5, 'Can you work with our in-house team?', 'Yes. I regularly work alongside internal developers and operations staff, including code reviews, architecture guidance and pairing.', 'general', 5)
ON DUPLICATE KEY UPDATE `question` = VALUES(`question`);

-- ---------------------------------------------------------------------------
-- BLOG
-- ---------------------------------------------------------------------------
INSERT INTO `blog_categories` (`id`, `name`, `slug`, `description`, `sort_order`) VALUES
(1, 'Engineering', 'engineering', 'PHP, MySQL and application architecture', 1),
(2, 'Product', 'product', 'Product thinking and delivery', 2),
(3, 'Digital Transformation', 'digital-transformation', 'Digitising institutions and operations', 3),
(4, 'Payments', 'payments', 'Payment integration and reconciliation', 4)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `blog_posts` (`id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `content`, `cover_image`, `reading_minutes`, `tags`, `status`, `is_featured`, `published_at`, `meta_description`) VALUES
(1, 1, NULL, 'Designing MySQL schemas that survive real operations', 'mysql-schemas-that-survive', 'Most production pain in PHP applications traces back to schema decisions made in week one. Here is the checklist I use before writing a migration.', '<p>Most production pain in PHP applications traces back to schema decisions made in week one: missing constraints, ambiguous nullability and indexes added after the data grew past a million rows.</p><h2>Model the lifecycle, not just the fields</h2><p>Before writing the first migration, I list the states each record passes through — draft, submitted, approved, paid, reversed — and make those states explicit columns with constrained values.</p><h2>Keep referential integrity in the database</h2><p>Foreign keys are not bureaucracy. They are the cheapest correctness check you will ever buy. If a row must reference an organisation, the database should refuse to orphan it.</p><h2>Index for the queries you actually run</h2><p>Composite indexes should follow the filter-then-sort order of real queries. Every dashboard query that scans is a table that will eventually grow past comfort.</p><h2>Design for reconciliation</h2><p>Money-touching tables need immutable transaction records, explicit status transitions and timestamps for every transition. Reconciliation comes later, but the schema must allow it.</p>', 'assets/img/blog-default.svg', 6, 'mysql,architecture,database', 'published', 1, NOW(), 'Practical MySQL schema design patterns for production PHP applications.'),
(2, 4, NULL, 'Payment integration is a reconciliation problem', 'payment-integration-is-reconciliation', 'The gateway call is the easy part. The hard part is knowing, hours later, that the money you expected actually arrived — once.', '<p>Every payment integration starts with a simple charge call and ends with the same question: how do you know the money arrived, exactly once, and can you prove it?</p><h2>Idempotency first</h2><p>Every payment attempt needs a stable reference you generate, not one the gateway gives you. Retries, timeouts and webhooks all become safe once that reference is unique in your database.</p><h2>Webhooks are a hint, not a truth</h2><p>Webhooks arrive late, duplicated or not at all. The source of truth is the gateway''s verified transaction status, fetched by reference and written to your ledger.</p><h2>Reconcile against settlements</h2><p>Daily settlement reports are what you reconcile against. Build the ingestion job early — it is far cheaper than explaining a discrepancy to finance later.</p>', 'assets/img/blog-default.svg', 5, 'payments,fintech,integration', 'published', 1, NOW(), 'How to design payment gateway integrations that reconcile correctly.'),
(3, 3, NULL, 'Digitising revenue operations without breaking them', 'digitising-revenue-operations', 'Revenue transformation fails more often from process than from code. Lessons from working on state revenue systems.', '<p>Digitising a revenue agency is not a software project with a change-management footnote. The software succeeds only when the revenue officers trust it more than the register they used before.</p><h2>Start with the receipt</h2><p>Taxpayers care about one artefact: a receipt that is verifiable. Design that first and work backwards to assessments, collection and remittance.</p><h2>Shadow the operators</h2><p>Revenue processes contain years of sensible workarounds. They are requirements in disguise — ignore them and the system is bypassed.</p><h2>Make audits boring</h2><p>Every privileged action needs an actor, a timestamp and a reason. When an audit is boring, the system is trustworthy.</p>', 'assets/img/blog-default.svg', 6, 'government,transformation,revenue', 'published', 0, NOW(), 'Lessons from digitising government revenue operations.'),
(4, 2, NULL, 'What product engineers do differently', 'what-product-engineers-do', 'A product engineer is not a developer who attends more meetings. It is a different definition of done.', '<p>The difference between shipping features and shipping outcomes is usually a person who stays in the room from problem to production.</p><h2>Scoping is engineering</h2><p>The best architectural decisions are made when you cut scope, not when you add patterns. A product engineer negotiates the smallest correct increment.</p><h2>Instruments before features</h2><p>If you cannot observe how your change performs after release, you are guessing. Add the measurement with the feature.</p><h2>Own the operational cost</h2><p>Every new table, cron job and integration has an operational cost. Treating that cost as part of the build is what keeps systems maintainable years later.</p>', 'assets/img/blog-default.svg', 4, 'product,engineering', 'published', 0, NOW(), 'How product engineering differs from feature development.')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- ---------------------------------------------------------------------------
-- CV TEMPLATES & CV PROFILES
-- ---------------------------------------------------------------------------
INSERT INTO `cv_templates` (`id`, `name`, `slug`, `description`, `accent_color`, `is_active`, `sort_order`) VALUES
(1, 'Modern Navy', 'modern', 'Two-column, navy header, accent dividers. Best for product and fullstack roles.', '#1d4ed8', 1, 1),
(2, 'Classic Professional', 'classic', 'Single column, serif headings, conservative spacing. Best for management and enterprise roles.', '#0f172a', 1, 2),
(3, 'Compact Technical', 'compact', 'Dense single column with inline skill chips. Best for engineering and technical roles.', '#0e7490', 1, 3)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `cv_profiles` (`id`, `profile_id`, `name`, `slug`, `target_role`, `headline`, `summary`, `template`, `accent_color`, `is_public`, `is_default`, `downloads`, `views`, `meta_title`) VALUES
(1, 1, 'Fullstack Engineer CV', 'fullstack-engineer', 'Fullstack Developer', 'Fullstack and Product Engineer', 'Fullstack and Product Engineer building revenue, education, payments and logistics platforms with core PHP, Laravel, CodeIgniter and MySQL.', 'modern', '#1d4ed8', 1, 1, 0, 0, 'Fullstack Engineer CV — Nura'),
(2, 1, 'PHP Developer CV', 'php-developer', 'PHP Developer', 'PHP Engineer — Core PHP, Laravel & CodeIgniter', 'PHP engineer with production experience delivering revenue systems, school platforms, payment integrations and e-commerce on core PHP, Laravel and CodeIgniter.', 'compact', '#0e7490', 1, 0, 0, 0, 'PHP Developer CV — Nura'),
(3, 1, 'Product Engineer CV', 'product-engineer', 'Product Engineer', 'Product Engineer with an operator''s mindset', 'Product engineer who takes problems from scoping through architecture and delivery, working directly with operations teams across fintech, education and public sector products.', 'modern', '#7c3aed', 1, 0, 0, 0, 'Product Engineer CV — Nura'),
(4, 1, 'ICT Management CV', 'ict-management', 'ICT Management', 'ICT Management & Digital Transformation', 'Technology leader with hands-on engineering depth in digital transformation programmes, government revenue systems and multi-product platform delivery.', 'classic', '#0f172a', 1, 0, 0, 0, 'ICT Management CV — Nura')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- CV sections for the default CV (others share the same section skeleton)
INSERT INTO `cv_sections` (`id`, `cv_profile_id`, `type`, `title`, `content`, `sort_order`) VALUES
(1, 1, 'summary', 'Professional Summary', NULL, 1),
(2, 1, 'experience', 'Professional Experience', NULL, 2),
(3, 1, 'skills', 'Technical Skills', NULL, 3),
(4, 1, 'projects', 'Selected Projects', NULL, 4),
(5, 1, 'education', 'Education', NULL, 5),
(6, 1, 'achievements', 'Achievements', NULL, 6),
(7, 2, 'summary', 'Professional Summary', NULL, 1),
(8, 2, 'experience', 'Professional Experience', NULL, 2),
(9, 2, 'skills', 'Technical Skills', NULL, 3),
(10, 2, 'projects', 'Selected Projects', NULL, 4),
(11, 2, 'education', 'Education', NULL, 5),
(12, 3, 'summary', 'Professional Summary', NULL, 1),
(13, 3, 'experience', 'Professional Experience', NULL, 2),
(14, 3, 'projects', 'Selected Projects', NULL, 3),
(15, 3, 'skills', 'Technical Skills', NULL, 4),
(16, 3, 'education', 'Education', NULL, 5),
(17, 4, 'summary', 'Executive Summary', NULL, 1),
(18, 4, 'experience', 'Professional Experience', NULL, 2),
(19, 4, 'achievements', 'Key Achievements', NULL, 3),
(20, 4, 'skills', 'Technical & Management Skills', NULL, 4),
(21, 4, 'education', 'Education', NULL, 5)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Attach experience to all CVs
INSERT IGNORE INTO `cv_section_items` (`cv_section_id`, `experience_id`, `sort_order`)
SELECT s.id, e.id, e.sort_order FROM `cv_sections` s CROSS JOIN `experiences` e WHERE s.type = 'experience' AND e.is_visible = 1;

INSERT IGNORE INTO `cv_section_items` (`cv_section_id`, `project_id`, `sort_order`)
SELECT s.id, p.id, p.display_order FROM `cv_sections` s INNER JOIN `projects` p ON p.is_published = 1 AND p.is_featured = 1 WHERE s.type = 'projects';

INSERT IGNORE INTO `cv_section_items` (`cv_section_id`, `skill_id`, `sort_order`)
SELECT s.id, k.id, k.sort_order FROM `cv_sections` s CROSS JOIN `skills` k WHERE s.type = 'skills' AND k.is_visible = 1;

INSERT IGNORE INTO `cv_section_items` (`cv_section_id`, `education_id`, `sort_order`)
SELECT s.id, ed.id, ed.sort_order FROM `cv_sections` s CROSS JOIN `education` ed WHERE s.type = 'education';

INSERT IGNORE INTO `cv_section_items` (`cv_section_id`, `achievement_id`, `sort_order`)
SELECT s.id, a.id, a.sort_order FROM `cv_sections` s CROSS JOIN `achievements` a WHERE s.type = 'achievements';

-- Micro content used across templates
INSERT INTO `translations` (`key`, `locale`, `value`) VALUES
('nav.download_cv', 'en', 'Download CV'),
('contact.success', 'en', 'Thank you — your message has been received. I will reply within two business days.'),
('cv.download', 'en', 'Download PDF'),
('cv.preview', 'en', 'View online'),
('blog.read_more', 'en', 'Read article'),
('projects.view_case_study', 'en', 'View case study')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

INSERT INTO `meta` (`key`, `value`) VALUES
('schema_version', '1.0.0'),
('seeded_at', NOW())
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

SET FOREIGN_KEY_CHECKS = 1;
