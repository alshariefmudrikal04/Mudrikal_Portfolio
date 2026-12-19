-- Starter content for the portfolio.
-- Import this file after schema.sql. It resets profile, projects, skills, and
-- experience to these starter values; messages and admins are left untouched.

USE portfolio_ads;

SET NAMES utf8mb4;

TRUNCATE TABLE profile;
TRUNCATE TABLE projects;
TRUNCATE TABLE skills;
TRUNCATE TABLE experience;

-- Profile (LinkedIn can be added later from the admin panel)
INSERT INTO profile (id, name, title, bio, photo_url, email, github_url, linkedin_url) VALUES
(1,
 'Alsharief Mudrikal',
 'Mobile and Web Software Developer',
 'I''m an undergraduate at Western Mindanao State University in Zamboanga City, and I''m also pursuing cybersecurity. I like making software that people around me can use, and I want to know how to keep it secure.',
 'assets/images/portrait.webp',
 'alshariefmudrikal04@gmail.com',
 'https://github.com/alshariefmudrikal04',
 NULL
);

-- Projects
INSERT INTO projects (id, title, slug, short_description, long_description, cover_image, tech_tags, github_url, demo_url, featured) VALUES
(1,
 'BantayNuevo',
 'bantaynuevo',
 'My thesis project: an emergency and incident reporting app for Barangay Camino Nuevo.',
 'BantayNuevo is my thesis project, an emergency and incident reporting app for Barangay Camino Nuevo.\n\nResidents report emergencies and incidents from their phones, and barangay staff receive and manage those reports on an admin side.\n\nStatus: live on the web, with an Android version in progress.',
 'assets/images/bantaynuevo-web.webp',
 'Flutter, Dart, Firebase',
 NULL,
 'https://bantaynuevo.web.app',
 1
),
(2,
 'IntelliProc',
 'intelliproc',
 'A procurement management system for a confidential client.',
 'IntelliProc is a procurement management system that helps an office handle its purchasing in one place.\n\nThis project is confidential, so I can''t show its screens, code or client here.',
 NULL,
 'Laravel, PHP, MySQL',
 NULL,
 NULL,
 1
);

-- Skills
INSERT INTO skills (id, category, name) VALUES
(1, 'Mobile', 'Flutter'),
(2, 'Mobile', 'Dart'),
(3, 'Mobile', 'Firebase'),
(4, 'Web', 'PHP'),
(5, 'Web', 'Laravel'),
(6, 'Web', 'MySQL'),
(7, 'Tools', 'Git'),
(8, 'Tools', 'GitHub');

-- Experience (dates can be added from the admin panel)
INSERT INTO experience (id, title, organization, start_date, end_date, description) VALUES
(1,
 'Thesis project: BantayNuevo',
 'Western Mindanao State University',
 NULL,
 NULL,
 'Building an emergency and incident reporting app for Barangay Camino Nuevo with Flutter and Firebase. It is live on the web, with an Android version in progress.'
),
(2,
 'Undergraduate',
 'Western Mindanao State University',
 NULL,
 NULL,
 'Studying in Zamboanga City, with a focus on software development and cybersecurity.'
);
