# Online Application & Registration Form

A responsive web application built with **HTML5**, **CSS3**, **JavaScript**, **jQuery**, and **PHP 8** that validates applicant details, submits them via jQuery AJAX to PHP (`submit.php`), and displays a formatted, printable confirmation slip upon success.

## Project Structure

- `index.html` — Semantic HTML5 application & registration form
- `css/styles.css` — Modern responsive UI styling and `@media print` receipt layout
- `js/app.js` — Client-side validation, progress bar, character counter, and jQuery AJAX submission
- `submit.php` — Server-side PHP validation, sanitization, Reference ID generation, and JSON/HTML output
- `Dockerfile` & `render.yaml` — Cloud container configuration (`php:8.3-apache`)

## Local Run

With PHP installed:

```bash
php -S localhost:8000
```

Or with Docker:

```bash
docker build -t registration-form .
docker run -p 8080:80 registration-form
```

Then open `http://localhost:8000` (or `http://localhost:8080`).

## Cloud Deployment (Render / Railway / Fly.io)

### Option 1: Render (Free Docker Web Service)
1. Push this folder to a GitHub repository.
2. Go to [Render](https://render.com) -> **New +** -> **Blueprint** (or **Web Service** -> choose **Docker**).
3. Connect your repository (`render.yaml` is already configured).
4. Deploy and open the generated `https://*.onrender.com` URL.

### Option 2: Railway / Fly.io
- **Railway**: Create a new project from your GitHub repo; Railway detects the `Dockerfile` and binds `$PORT` automatically.
- **Fly.io**: Run `fly launch` in the project directory and `fly deploy`.
