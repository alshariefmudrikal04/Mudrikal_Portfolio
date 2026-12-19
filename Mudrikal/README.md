# Alsharief Mudrikal — Portfolio

A personal portfolio built with pure PHP 8+, MySQL, HTML, CSS, and a little vanilla JavaScript.
All content (profile, projects, skills, experience, contact messages) is stored in a MySQL
database and edited through an admin panel (CMS). A small JSON API lets you test projects in Postman.

## Project structure

```text
portfolio/
├── index.php                  # Home: hero, about, projects, skills, experience, contact
├── project.php                # Project detail page (?slug=...)
├── contact.php                # Contact form handler (POST) -> messages table
├── setup-admin.php            # CLI-only one-time admin creator (delete after use)
├── .env.example               # Copy to .env and fill in your MySQL settings
├── .htaccess                  # Blocks .env, dotfiles, app/, database/, partials/
├── api/
│   └── projects.php           # REST API: GET / POST / PUT / DELETE projects (JSON)
├── admin/                     # CMS: login, dashboard, profile, projects, skills, experience, messages
├── app/config/                # bootstrap.php (.env + session), database.php (PDO)
├── app/helpers/functions.php  # e(), CSRF, flash, auth, validation helpers
├── assets/css, assets/js      # Styles and the theme toggle / mobile menu script
├── assets/images/             # portrait.webp, BantayNuevo screenshots, favicon, uploads/
├── partials/                  # Shared header and footer (public and admin)
└── database/
    ├── schema.sql             # Creates portfolio_ads and its six tables
    └── seed.sql               # Starter content (profile, projects, skills, experience)
```

## Setup (XAMPP)

1. Copy the `portfolio` folder into `C:\xampp\htdocs\`.
2. Copy `.env.example` to `.env` and set your MySQL details. Also change `API_KEY` to a long random value.
3. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`.
4. Create your admin account from the project folder:
   ```powershell
   C:\xampp\php\php.exe setup-admin.php your_username
   ```
   Type a password of at least 12 characters, then delete `setup-admin.php`.
5. Open `http://localhost/portfolio/` for the site and `http://localhost/portfolio/admin/login.php` for the CMS.

## Admin panel (CMS)

- **Profile:** name, title, bio, photo (upload or path), email, GitHub, LinkedIn.
- **Projects:** add, edit, delete. Each project can have a **cover image** — copy a screenshot into
  `assets/images/` and enter its path (for example `assets/images/bantaynuevo-web.webp`), or paste an https:// image URL.
- **Skills / Experience:** add, edit, delete.
- **Messages:** read and delete messages sent through the contact form.

Every form uses CSRF tokens, every query uses prepared statements, and all output is escaped.

## API (for Postman)

Base URL: `http://localhost/portfolio/api/projects.php`

| Method | URL | Key needed | What it does |
|---|---|---|---|
| GET | `api/projects.php` | No | List all projects |
| GET | `api/projects.php?id=1` | No | Get one project |
| POST | `api/projects.php` | Yes | Create a project |
| PUT | `api/projects.php?id=1` | Yes | Update a project (send only the fields to change) |
| DELETE | `api/projects.php?id=1` | Yes | Delete a project |

For POST, PUT, and DELETE, add a header in Postman: **Headers → `X-API-Key`** = the `API_KEY` from your `.env`.
For POST and PUT, use **Body → raw → JSON**, for example:

```json
{
  "title": "My New Project",
  "short_description": "One-line summary for the card.",
  "long_description": "Longer write-up.\n\nSecond paragraph.",
  "tech_tags": ["PHP", "MySQL"],
  "github_url": "https://github.com/alshariefmudrikal04/my-new-project",
  "demo_url": "",
  "cover_image": "",
  "featured": false
}
```

Responses: `200` OK, `201` created, `400` bad request, `401` missing or wrong key,
`404` not found, `422` validation failed (with a `fields` object explaining each error).
Changes made through the API show up on the website right away.

## Hosting note

This version needs PHP and MySQL, so it cannot run on Netlify (Netlify only serves static files).
Use a PHP host with MySQL, such as InfinityFree, any shared hosting with PHP and MySQL, or a VPS.
Set `APP_ENV=production` in `.env` on the live server.
