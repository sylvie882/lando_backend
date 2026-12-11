# Product image background removal

New product thumbnails and gallery images uploaded through product create, update,
gallery-update and gallery-replace endpoints are sent to remove.bg and saved as
transparent PNG files. The API key remains on the backend.

## Configure

Add this to the Laravel backend environment:

```dotenv
REMOVE_BG_API_KEY=your_remove_bg_api_key
```

Refresh Laravel configuration:

```bash
php artisan config:clear
php artisan config:cache
```

remove.bg may charge per image or enforce account limits. Uploads return an error
if the key is missing or processing fails; they do not silently save the original
image with its background.

## Process existing product images

Run from the Laravel backend directory:

```bash
php artisan products:remove-backgrounds
```

Optional limits:

```bash
php artisan products:remove-backgrounds --limit=100
php artisan products:remove-backgrounds --force
```

The command processes locally stored thumbnails and gallery images on Laravel's
public disk. It writes a new `-nobg.png` file and updates each product record only
after successful processing. Original files are retained for rollback. External
URLs and missing files are skipped; reruns skip images already marked `-nobg.png`.
