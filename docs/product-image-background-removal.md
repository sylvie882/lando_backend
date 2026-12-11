# Free local product image background removal

Lando removes product-image backgrounds locally on the backend server. It does
not call remove.bg or any paid image API, and it does not require an API key.
The worker uses the open-source `rembg` package with the `u2net` model
(explicitly selected rather than rembg's default model).

## One-time server setup

Requirements: Python 3.11–3.13 and a working `python3` executable.

Run from the Laravel backend directory:

```bash
python3 -m venv .venv-bg
.venv-bg/bin/pip install --upgrade pip
.venv-bg/bin/pip install -r requirements-background-removal.txt
```

The U²-Net model is downloaded automatically the first time an image is
processed and then cached on the server. The first run therefore needs internet
access; subsequent processing is local. CPU processing is free but uses the
server's CPU and memory and may take time for large catalogs.

Optional environment settings:

```dotenv
BACKGROUND_REMOVAL_PYTHON=/absolute/path/to/backend/.venv-bg/bin/python
BACKGROUND_REMOVAL_MODEL=u2net
BACKGROUND_REMOVAL_TIMEOUT=300
```

If using the virtual environment above, set
`BACKGROUND_REMOVAL_PYTHON=/absolute/path/to/backend/.venv-bg/bin/python`
in the Laravel environment, then refresh configuration:

```bash
php artisan config:clear
php artisan config:cache
```

No `REMOVE_BG_API_KEY` is needed.

## New uploads

Product thumbnails and gallery images uploaded through the product create,
update, gallery-update and gallery-replace flows are processed before they are
saved. If local processing fails, the upload fails rather than silently keeping
the original background.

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
public disk. It writes a new `-nobg.png` file and updates each product record
only after successful processing. Original files are retained for rollback.
External URLs and missing files are skipped; reruns skip images already marked
`-nobg.png`.

## Licensing

The rembg software is MIT-licensed. This project explicitly uses the U²-Net
model; review the model repository's Apache-2.0 license and notices when
redistributing model files. This is local software, not a zero-resource service:
server CPU, RAM, and disk are still used.
