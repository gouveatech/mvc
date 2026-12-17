# GouveaTech MVC web example

This application demonstrates the public Core and HTTP contracts with the MVC package. It uses synthetic in-memory product data and has no database, login, or form submission.

From the repository root, install Composer dependencies and run:

    php -S 127.0.0.1:8080 -t examples/web/public

Then visit the root path, /about, /products, /products/101, /contact, or /api/health. The configured MVC middleware renders a safe 404 page for unknown paths. The /demo/error route intentionally throws a synthetic exception so the HTTP error handler can demonstrate a generic 500 response.

For Apache, set the virtual host's `DocumentRoot` to this example's `public` directory and allow the included `.htaccess` rewrite rules (`mod_rewrite` and `AllowOverride FileInfo`). Do not point the document root at the repository root. The rewrite file is local to this demo; no global Apache or XAMPP configuration is required.

The contact page accepts a name query parameter only to demonstrate HTML text and attribute escaping; it does not store or submit data.
