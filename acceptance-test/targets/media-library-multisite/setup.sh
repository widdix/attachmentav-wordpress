# The same rewrite rules as in multisite-setup.sh, needed for /site1/.
cat > .htaccess <<'HTACCESS'
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?wp-admin$ $1wp-admin/ [R=301,L]
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?(wp-(content|admin|includes).*) $2 [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?(.*\.php)$ $2 [L]
RewriteRule . index.php [L]
HTACCESS

wp site create --slug=site1 --title='Test Site 1' --email=admin@example.com

# Networks limit uploads to 1500 KB by default, WordPress would reject the large
# files before attachmentAV sees them.
wp network meta update 1 fileupload_maxk 30720
wp network meta update 1 upload_filetypes 'txt zip'
