# Daily File Tools (Laravel)

One Laravel app with 8 everyday tools. Files are processed in a temporary folder and deleted right after the response.

| Tool | What it does | Needs |
|------|--------------|-------|
| Image to PDF | JPG/PNG/WebP/GIF/BMP to one PDF. Page size is optional: "Same as the image" or A4/A3/A5/Letter/Legal | nothing extra |
| Merge PDF | Join PDFs in a chosen order | nothing extra (Ghostscript helps with some newer PDFs) |
| Compress PDF | Light / recommended / maximum, or "smaller than N KB/MB" | Ghostscript |
| Word to PDF | DOCX, DOC, ODT, RTF, TXT, XLSX, PPTX to PDF | LibreOffice |
| PDF to Word | PDF to editable DOCX | LibreOffice |
| Change image format | PNG / JPG / WebP / GIF / BMP | nothing extra |
| Resize image | Pixels or percent, passport/HD presets | nothing extra |
| JPG file size | Reduce under N KB/MB, or increase to at least N KB/MB | nothing extra |

## Setup (Windows + XAMPP)

1. In your existing project (`C:\Sameer\Laravel\imagetopdf`):
   ```powershell
   composer require setasign/fpdf setasign/fpdi
   ```
   (You no longer need `barryvdh/laravel-dompdf`; it can stay installed.)
2. Copy everything from this zip into the project, keeping the folders, and overwrite when asked.
   Delete the old `resources\views\image-to-pdf` folder (not used any more).
3. Make sure `extension=gd` and `extension=zip` are enabled in `C:\xampp\php\php.ini` (remove the `;`).
4. For big files, set in `php.ini`: `upload_max_filesize = 100M`, `post_max_size = 200M`, `memory_limit = 1024M`, `max_execution_time = 300`.
5. Clear caches and start:
   ```powershell
   php artisan optimize:clear
   php artisan serve
   ```

## Free programs for three tools

- **LibreOffice** (Word to PDF, PDF to Word): https://www.libreoffice.org/download/download-libreoffice/
- **Ghostscript** (Compress PDF): https://ghostscript.com/releases/gsdnld.html (64-bit Windows installer)

Install with default options, then reload the page. Each tool page shows a notice if its program is missing. If a program is installed in an odd place, add its full path to `.env`:

```
GHOSTSCRIPT_PATH="C:\Program Files\gs\gs10.04.0\bin\gswin64c.exe"
LIBREOFFICE_PATH="C:\Program Files\LibreOffice\program\soffice.exe"
```

## Notes

- PDF to Word works best on text PDFs. Scanned PDFs need OCR, which is not included.
- "Increase JPG size" adds invisible padding; the picture is unchanged.
- To add a tool: add an entry in `config/tools.php`, a route in `routes/web.php`, a view in `resources/views/tools/`, and a controller method.
