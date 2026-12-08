<div align="center">
  <img src="docs/assets/readme/portfolio-banner.svg" alt="Divyansh Maurya — Full Stack Developer and Data Enthusiast" width="100%" />
  <br />
  <a href="https://github.com/divyanshm-10"><img src="https://img.shields.io/badge/GitHub-divyanshm--10-181717?style=for-the-badge&logo=github" alt="GitHub profile" /></a>
  <a href="https://www.linkedin.com/in/divyansh--maurya"><img src="https://img.shields.io/badge/LinkedIn-Connect-0A66C2?style=for-the-badge&logo=linkedin" alt="LinkedIn" /></a>
  <a href="https://divyansh-maurya-portfolio.vercel.app/"><img src="https://img.shields.io/badge/Portfolio-Visit-0B789A?style=for-the-badge&logo=vercel&logoColor=white" alt="Portfolio website" /></a>
  <br /><br />
  <img src="https://readme-typing-svg.demolab.com?font=Outfit&weight=600&size=22&duration=2800&pause=900&color=0B789A&center=true&vCenter=true&width=700&height=55&lines=Full+Stack+Developer;Building+web+applications+and+data+solutions;Interested+in+backend+and+data+engineering" alt="Animated introduction" />
</div>

---

## About this project

This repository contains the source code for my personal developer portfolio. It presents my background, technical skills, selected projects, certifications, professional experience, achievements, resume, and contact information in a responsive single-page experience.

The project combines a browser-based frontend with a PHP application layer for contact and administration features, plus MySQL schema files for data storage.

> **Project status:** The source code is maintained in this repository. The frontend and PHP/MySQL components have separate hosting requirements; see [Deployment architecture](#deployment-architecture) before publishing the complete application.

## Features

- Responsive portfolio layout for desktop, tablet, and mobile screens.
- Light and dark theme support.
- Animated loader and gradient-highlight text effects.
- Section navigation and interactive UI components.
- Project category filters and project-detail presentation.
- Certificate categories, previews, and verification links where available.
- Resume viewing and download links.
- Contact API endpoints and an administration area.
- PHP backend helpers for application, database, contact, and admin workflows.
- MySQL schema files for the application and admin data.
- Security-oriented configuration through environment variables rather than committed local secrets.

## Technology stack

<div align="center">
  <img src="https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white" alt="HTML5" />
  <img src="https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white" alt="CSS3" />
  <img src="https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=111111" alt="JavaScript" />
  <img src="https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  <img src="https://img.shields.io/badge/Git-F05032?style=for-the-badge&logo=git&logoColor=white" alt="Git" />
</div>

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP |
| Database | MySQL; SQL schema files are included |
| Web server | Apache-compatible configuration (`.htaccess` files are present) |
| Version control | Git and GitHub |

## Repository structure

```text
Divyansh--Maurya--Port/
├── admin/                  # PHP administration pages and admin assets
├── api/                    # PHP API endpoints (contact, CSRF, health)
├── backend/
│   ├── cli/                 # Administrative CLI utility
│   ├── config/              # Application and database configuration
│   ├── helpers/             # Contact, admin, and response helpers
│   └── logs/                # Runtime log directory (log files are ignored)
├── database/               # MySQL schema files
├── docs/assets/readme/     # README banner and documentation visuals
├── cert-*.webp             # Certificate thumbnails
├── proj-*.webp             # Project/dashboard thumbnails
├── div.webp                # Profile image used by the portfolio
├── index.html              # Portfolio entry page
├── style.css               # Main stylesheet
├── script.js               # Frontend interactions
├── .env.example            # Safe environment-variable template
├── .gitattributes           # Consistent text-file line endings
├── .gitignore               # Excludes local secrets and generated files
└── README.md
```

The exact set of assets may evolve as the portfolio is updated. Local environment files such as `.env` are intentionally not part of the repository.

## Run locally

### Prerequisites

- Apache web server (for example, WampServer or XAMPP).
- A PHP version compatible with the code in this repository.
- MySQL server.
- PHP database connectivity enabled (PDO MySQL or the extension required by the application configuration).

Check the PHP requirements in `backend/config/` before choosing or changing the PHP version. Do not assume that the version installed locally is the correct production version without testing it.

### 1. Clone the repository

```bash
git clone https://github.com/divyanshm-10/Divyansh--Maurya--Port.git
```

Place the project folder inside your Apache document root, such as `www/` (WampServer) or `htdocs/` (XAMPP), and start Apache and MySQL.

### 2. Create the local environment file

In PowerShell, from the project root:

```powershell
Copy-Item .env.example .env
```

Open `.env` locally and set the values for your own environment. The template documents the supported variable names, including application settings and database connection settings. Use a newly generated application key and a dedicated database user for each environment.

**Never commit `.env`.** Keep real passwords, application keys, API tokens, and production connection details in local environment configuration or the hosting provider's secret/environment-variable settings.

### 3. Create and configure the database

1. Create a local MySQL database matching `DB_NAME` in your `.env` file.
2. Inspect `database/schema.sql` and `database/admin_schema.sql` to understand the tables and dependencies.
3. Import the schema files using phpMyAdmin or the MySQL command-line client, following any dependency order required by the SQL definitions.
4. Set the database host, port, username, password, charset, and expected server version in `.env`.

Do not use the MySQL `root` account for a public production deployment. Create a dedicated database user with only the privileges the application needs.

### 4. Open the local portfolio

Open the project URL served by your local Apache installation. For example, if the cloned folder is named `Divyansh--Maurya--Port` under the document root:

```text
http://localhost/Divyansh--Maurya--Port/
```

The exact URL depends on your local folder name and Apache virtual-host configuration.

### 5. Configure the admin account

Review `backend/cli/create-admin.php` before running it. Use the prompts and requirements defined by that script to create the initial administrator. Do not store an admin password in this README or commit it to Git.

## API endpoints

The repository currently includes these PHP endpoint files:

| Endpoint file | Purpose |
|---|---|
| `api/health.php` | Application/API health check |
| `api/csrf.php` | CSRF token-related functionality |
| `api/contact.php` | Contact form handling |

The precise HTTP methods, request fields, validation rules, and response shapes should be taken from each endpoint's source code. Check those files before integrating another client or documenting a request payload.

## Database files

| File | Purpose |
|---|---|
| `database/schema.sql` | Main application database schema |
| `database/admin_schema.sql` | Admin-related database schema |

Keep database credentials outside source control. Back up production data before applying schema changes.

## Deployment architecture

The frontend and PHP/MySQL application need hosting environments that support their respective runtimes:

- **Frontend:** A static hosting platform such as Vercel can serve the HTML, CSS, JavaScript, and image assets.
- **PHP application:** Deploy `admin/`, `api/`, and `backend/` to a PHP-capable host running a compatible PHP version and Apache configuration.
- **Database:** Use a managed or hosted MySQL database, or a secured MySQL service on the PHP host.

A standard static Vercel deployment does **not** execute these PHP files. If the frontend and PHP backend use different domains, configure the frontend API base URL, CORS allow-list, HTTPS, cookies, CSRF protections, and credential settings for the production domains. Do not expose database credentials to browser JavaScript.

## Security notes

- `.env` and other local secret files are excluded through `.gitignore`.
- `.env.example` contains variable names and example placeholders only; replace placeholders locally.
- Never commit database passwords, application keys, access tokens, SMTP credentials, or admin credentials.
- Use HTTPS in production.
- Use a dedicated least-privilege database account in production.
- Keep PHP, the web server, and database software patched.
- Restrict access to configuration files, logs, SQL backups, and administrative utilities.
- Review authentication, authorization, CSRF protection, input validation, and rate limiting before making the admin area public.

## Development workflow

```bash
# Check working-tree changes
git status

# Stage reviewed changes
git add -A

# Commit changes
git commit -m "Describe your update"

# Push to the main branch
git push origin main
```

Review staged files before committing, especially `.env`, logs, SQL exports containing real data, and generated backups.

## Connect

- **GitHub:** [@divyanshm-10](https://github.com/divyanshm-10)
- **LinkedIn:** [Divyansh Maurya](https://www.linkedin.com/in/divyansh--maurya)
- **Portfolio:** [divyansh-maurya-portfolio.vercel.app](https://divyansh-maurya-portfolio.vercel.app/)

---

<div align="center">
  <sub>Designed and maintained by <a href="https://github.com/divyanshm-10">Divyansh Maurya</a>.</sub>
  <br />
  <sub>Built with curiosity, consistency, and a focus on practical software development.</sub>
</div>
