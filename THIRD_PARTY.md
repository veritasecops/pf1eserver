# Bundled software

The PHP dependencies, exact versions, source locations and licenses are recorded in composer.lock and vendor/. The application uses PHPMailer for SMTP and chillerlan/php-qrcode for local authenticator QR codes.

Browser-only assets in public/static/books/ are redistributed from the following packages. No Node.js installation or build step runs on the server.

- pdfjs-dist 6.5.438, Apache-2.0. See LICENSE.pdfjs.txt and the license files under cmaps, wasm, iccs and standard_fonts.
- tesseract.js 7.0.0 and tesseract.js-core 6.1.2, Apache-2.0. See LICENSE.tesseract.txt, LICENSE.core.txt and the bundled notices.
- @tesseract.js-data/eng 1.0.0, 4.0.0_best_int English language data. Package metadata credits Balearica and Jerome Wu (MIT). The trained model comes from the Tesseract project.

The original application assets and rule references retain their source notices.
