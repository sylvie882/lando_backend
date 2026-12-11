-- Update first 5 products with available thumbnails
UPDATE products SET thumbnail = 'products/thumbnails/thumbnail-1765099478-693547d63990a.jpg' WHERE id = 822;
UPDATE products SET thumbnail = 'products/thumbnails/thumbnail-1765099682-693548a2bbc8a.jpg' WHERE id = 834;
UPDATE products SET thumbnail = 'products/thumbnails/thumbnail-1766085582-694453ce4d11c.png' WHERE id = 862;
UPDATE products SET thumbnail = 'products/thumbnails/thumbnail-1766085833-694454c94b3ab.png' WHERE id = 888;
UPDATE products SET thumbnail = 'products/thumbnails/thumbnail-1766085959-69445547c8a44.jpg' WHERE id = 940;

-- Verify updates
SELECT id, name, thumbnail FROM products WHERE id IN (822, 834, 862, 888, 940);
