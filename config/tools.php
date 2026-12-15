<?php

return [

    /*
    | Optional: full path to the helper programs, if they are installed somewhere unusual.
    | They are normally found automatically. Set these in .env, for example:
    |   GHOSTSCRIPT_PATH="C:\Program Files\gs\gs10.04.0\bin\gswin64c.exe"
    |   LIBREOFFICE_PATH="C:\Program Files\LibreOffice\program\soffice.exe"
    */
    'paths' => [
        'ghostscript' => env('GHOSTSCRIPT_PATH'),
        'libreoffice' => env('LIBREOFFICE_PATH'),
    ],

    /*
    | The tools shown on the home page and in the menu.
    | The slug must match a route in routes/web.php and a view in resources/views/tools/.
    */
    'items' => [
        ['slug' => 'image-to-pdf', 'group' => 'PDF tools', 'icon' => '🖼️', 'title' => 'Image to PDF', 'desc' => 'Turn JPG, PNG, WebP and other images into one PDF. A4 is optional.'],
        ['slug' => 'pdf-merge', 'group' => 'PDF tools', 'icon' => '🧩', 'title' => 'Merge PDF', 'desc' => 'Join several PDF files into a single PDF.'],
        ['slug' => 'pdf-compress', 'group' => 'PDF tools', 'icon' => '🗜️', 'title' => 'Compress PDF', 'desc' => 'Make a PDF smaller, or shrink it under a size limit in KB or MB.'],
        ['slug' => 'docx-to-pdf', 'group' => 'Documents', 'icon' => '📄', 'title' => 'Word to PDF', 'desc' => 'Convert DOCX, DOC, ODT, RTF, TXT, Excel and PowerPoint files to PDF.'],
        ['slug' => 'pdf-to-docx', 'group' => 'Documents', 'icon' => '📝', 'title' => 'PDF to Word', 'desc' => 'Convert a PDF into an editable DOCX file.'],
        ['slug' => 'image-convert', 'group' => 'Image tools', 'icon' => '🔁', 'title' => 'Change image format', 'desc' => 'Change the extension: PNG, JPG, WebP, GIF or BMP.'],
        ['slug' => 'image-resize', 'group' => 'Image tools', 'icon' => '📐', 'title' => 'Resize image', 'desc' => 'Change the width and height in pixels, or scale by percentage.'],
        ['slug' => 'image-size', 'group' => 'Image tools', 'icon' => '⚖️', 'title' => 'JPG file size (KB)', 'desc' => 'Reduce a photo under a size limit, or raise it to a minimum size.'],
    ],
];
