# 🧰 Daily File Tools

A small, self-hosted Laravel app for everyday file jobs: convert images to PDF, merge and compress PDFs, convert Word and PDF files, and resize or shrink photos. No sign-up, no ads, and uploaded files are deleted right after each conversion.

## Features

| Tool | What it does |
|------|--------------|
| **Image to PDF** | JPG, PNG, WebP, GIF, BMP to one PDF. Page size is optional (same as the image, A4, A3, A5, Letter, Legal), with reordering and margins |
| **Merge PDF** | Join several PDFs in the order you choose |
| **Compress PDF** | Light / recommended / maximum, or reduce under a size limit (KB or MB) |
| **Word to PDF** | DOCX, DOC, ODT, RTF, TXT, XLSX, PPTX to PDF |
| **PDF to Word** | PDF to an editable DOCX (works best on text PDFs) |
| **Change image format** | PNG, JPG, WebP, GIF, BMP |
| **Resize image** | By pixels or percentage, with common presets |
| **JPG file size** | Reduce under N KB, or increase to at least N KB |

Multiple images are downloaded together as one ZIP. Dark mode is supported.

## Tech stack

- PHP 8.2+ and Laravel 12
- [FPDF](http://www.fpdf.org/) + [FPDI](https://www.setasign.com/products/fpdi/about/) for building and merging PDFs
- PHP GD for image processing
- [Ghostscript](https://ghostscript.com/) for PDF compression
- [LibreOffice](https://www.libreoffice.org/) (headless) for Word and PDF conversion
- Plain HTML, CSS and JavaScript on the front end (no build step)

## Requirements

- PHP 8.2 or newer with the `gd`, `zip`, `mbstring`, `fileinfo` and `exif` extensions
- Composer
- Optional programs for three tools:
  - **Ghostscript** for Compress PDF
  - **LibreOffice** for Word to PDF and PDF to Word

Each tool page shows a notice if its program is missing, so the other tools keep working.

## Installation

```bash
git clone https://github.com/YOUR-USERNAME/YOUR-REPO.git
cd YOUR-REPO
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

Then open http://127.0.0.1:8000.

For large files, raise these in `php.ini`:

```
upload_max_filesize = 100M
post_max_size = 200M
memory_limit = 1024M
max_execution_time = 300
```

### Windows (XAMPP)

Enable `extension=gd` and `extension=zip` in `php.ini`, install LibreOffice and Ghostscript with the default options, and reload the page. If a program is installed in an unusual place, set its path in `.env`:

```
GHOSTSCRIPT_PATH="C:\Program Files\gs\gs10.08.1\bin\gswin64c.exe"
LIBREOFFICE_PATH="C:\Program Files\LibreOffice\program\soffice.exe"
```

## Deployment

Static hosts such as GitHub Pages cannot run PHP, so use a PHP host.

- **Shared hosting** (for example Hostinger Premium or Business) runs Image to PDF, Merge PDF and the three image tools. Compress PDF and the Word tools need programs that shared hosting cannot install.
- **A VPS with 2 GB RAM or more** runs all eight tools:

```bash
sudo apt install nginx php8.3-fpm php8.3-cli php8.3-gd php8.3-zip php8.3-mbstring php8.3-xml php8.3-sqlite3 composer ghostscript libreoffice-writer libreoffice-calc libreoffice-impress fonts-liberation
composer install --no-dev --optimize-autoloader
```

In production set `APP_ENV=production` and `APP_DEBUG=false`, point the web root at the `public` folder, enable HTTPS, and set `client_max_body_size 200M;` in Nginx.

## Privacy

Uploaded files are processed in a temporary folder and deleted as soon as the response is sent. Nothing is stored in a database. Requests are rate limited to 30 per minute per visitor.

## Limitations

- PDF to Word cannot read scanned PDFs (that needs OCR).
- Word to PDF layout can differ slightly when the original fonts are not installed.
- Increasing a JPG's size adds invisible padding; the picture itself is unchanged.
- There is no login or user accounts.

## Adding a tool

1. Add an entry in `config/tools.php`
2. Add a route in `routes/web.php`
3. Add a view in `resources/views/tools/`
4. Add a controller method

## License

MIT. Add a `LICENSE` file before publishing. Note that Ghostscript is licensed under the AGPL and LibreOffice under the MPL; this project only calls them as separate programs.