<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\BackgroundRemovalService;
use App\Models\Category;
use App\Models\Review;
use App\Models\PersonalizedOffer;
use App\Models\UserPreference;
use App\Models\UserProductView;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    private function syncSupermarketInventory(Product $product, ?int $mainStoreStock = null): void
    {
        $attributes = $product->attributes ?? [];
        $cost = (float) (is_array($attributes) ? ($attributes['cost_price'] ?? 0) : 0);
        foreach (DB::table('lando_stores')->where('is_active', true)->get() as $store) {
            $existing = DB::table('lando_store_inventory')
                ->where('store_id', $store->id)->where('product_id', $product->id)->first();
            if ($existing) {
                $updates = ['min_stock_quantity' => $product->min_stock_threshold ?? 10, 'updated_at' => now()];
                if ($cost > 0 && (float) $existing->average_cost <= 0) $updates['average_cost'] = $cost;
                if ((int) $store->id === 1 && $mainStoreStock !== null) $updates['stock_quantity'] = $mainStoreStock;
                DB::table('lando_store_inventory')->where('id', $existing->id)->update($updates);
            } else {
                DB::table('lando_store_inventory')->insert([
                    'store_id' => $store->id, 'product_id' => $product->id,
                    'stock_quantity' => ((int) $store->id === 1 ? ($mainStoreStock ?? 0) : 0),
                    'min_stock_quantity' => $product->min_stock_threshold ?? 10,
                    'average_cost' => $cost, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }


    private $imageManager;

    /**
     * Lazily create the image manager. Previously this — plus raised
     * execution-time/memory/upload ini limits — ran in the constructor,
     * meaning every single request to this controller (including plain
     * GET /products listing calls) paid the cost. Only the handful of
     * methods that actually touch images (store/update/gallery/bulkUpload)
     * need it now.
     */
    private function imageManager(): ImageManager
    {
        if (!$this->imageManager) {
            ini_set('max_execution_time', 300);
            ini_set('memory_limit', '256M');
            ini_set('upload_max_filesize', '20M');
            ini_set('post_max_size', '20M');
            $this->imageManager = new ImageManager(new Driver());
        }

        return $this->imageManager;
    }

    public function index(Request $request)
    {
        // Note: rating and review_count are denormalized onto the products
        // table already, so there's no need to eager-load every Review row
        // for every product just to render a listing page.
        $query = Product::with(['category:id,name,slug', 'vendor:id,name'])
            ->where('is_active', true);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Price range filter
        if ($request->filled('min_price')) {
            $minPrice = floatval($request->min_price);
            if ($minPrice >= 0) {
                $query->where('price', '>=', $minPrice);
            }
        }
        
        if ($request->filled('max_price')) {
            $maxPrice = floatval($request->max_price);
            if ($maxPrice >= 0) {
                $query->where('price', '<=', $maxPrice);
            }
        }

        // In stock filter
        if ($request->has('in_stock') && $request->boolean('in_stock')) {
            $query->where('stock_quantity', '>', 0);
        }

        // Featured filter
        if ($request->has('featured') && $request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        // Sort
        $sort = $request->get('sort', 'created_at');
        $order = $request->get('order', 'desc');
        
        if ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } else {
            $allowedSorts = ['price', 'rating', 'created_at', 'sold_count'];
            if (in_array($sort, $allowedSorts)) {
                $query->orderBy($sort, $order);
            }
        }

        // Pagination
        $perPage = $request->get('per_page', 20);
        $products = $query->paginate($perPage);

        return response()->json($products);
    }

    /**
     * Return active products with a real sale price for the homepage deals rail.
     */
    public function discounted(Request $request)
    {
        $perPage = min(max((int) $request->get('per_page', 20), 1), 100);

        $products = Product::with(['category:id,name,slug', 'vendor:id,name'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereNotNull('discounted_price')
            ->whereColumn('discounted_price', '<', 'price')
            ->orderByRaw('(price - discounted_price) / NULLIF(price, 0) DESC')
            ->paginate($perPage);

        return response()->json($products);
    }

    public function getTopReview($id)
    {
        $review = Review::with('user')
            ->where('product_id', $id)
            ->where('is_approved', true)
            ->orderBy('upvotes', 'desc')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$review) {
            return response()->json(['message' => 'No reviews found'], 404);
        }

        if ($review->user) {
            $review->user->makeHidden(['email', 'phone', 'address']);
        }

        return response()->json($review);
    }

  public function reviewStats($id)
{
    // Single pass over the approved reviews for this product instead of
    // 6 separate COUNT/AVG queries.
    $approved = Review::where('product_id', $id)
        ->where('is_approved', true)
        ->get(['rating', 'images', 'order_id']);

    $distribution = ['5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0];
    foreach ($approved as $review) {
        $key = (string) $review->rating;
        if (isset($distribution[$key])) {
            $distribution[$key]++;
        }
    }

    $stats = [
        'average_rating' => $approved->count() ? round($approved->avg('rating'), 2) : null,
        'total_reviews' => $approved->count(),
        'rating_distribution' => $distribution,
        'with_images' => $approved->filter(function ($r) { return !empty($r->images); })->count(),
        'verified_purchases' => $approved->filter(function ($r) { return $r->order_id !== null; })->count(),
    ];

    return response()->json($stats);
}

    public function show($id)
    {
        $product = Product::with([
                'category:id,name,slug',
                'vendor:id,name',
                'reviews' => function ($q) {
                    $q->where('is_approved', true)
                      ->with('user:id,name')
                      ->latest()
                      ->limit(10);
                },
            ])
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json($product);
    }

    public function byCategory($categorySlug)
    {
        $category = Category::where('slug', $categorySlug)
            ->where('is_active', true)
            ->firstOrFail();

        $products = Product::with(['category:id,name,slug', 'vendor:id,name'])
            ->where('category_id', $category->id)
            ->where('is_active', true)
            ->paginate(20);

        return response()->json([
            'category' => $category,
            'products' => $products
        ]);
    }

    public function featured()
    {
        // Hit on every homepage load and changes rarely — cache briefly
        // rather than re-querying + re-serializing on every request.
        $products = Cache::remember('products:featured', 300, function () {
            return Product::with(['category:id,name,slug', 'vendor:id,name'])
                ->where('is_featured', true)
                ->where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->take(10)
                ->get();
        });

        return response()->json($products);
    }

    public function related($id)
    {
        $product = Product::findOrFail($id);
        
        $related = Product::with(['category:id,name,slug', 'vendor:id,name'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->take(8)
            ->get();

        return response()->json($related);
    }

    public function searchAutocomplete(Request $request)
    {
        try {
            $request->validate([
                'query' => 'required|string|min:2'
            ]);

            $searchTerm = $request->input('query');
            
            \Log::info('Searching for: ' . $searchTerm);
            
            $products = Product::where('name', 'like', "%{$searchTerm}%")
                ->where('is_active', true)
                ->select('id', 'name', 'sku', 'price', 'thumbnail')
                ->take(10)
                ->get();

            \Log::info('Found ' . $products->count() . ' products');
            
            return response()->json($products);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation failed: ' . json_encode($e->errors()));
            return response()->json(['error' => 'Validation failed'], 422);
            
        } catch (\Exception $e) {
            \Log::error('Search error: ' . $e->getMessage());
            return response()->json(['error' => 'Search failed'], 500);
        }
    }

    /**
     * Optimize image size and quality
     */
    private function optimizeImage($imageFile, $maxWidth = 1200, $maxHeight = 1200, $quality = 80)
    {
        try {
            $image = $this->imageManager()->read($imageFile->getPathname());
            
            // Resize if image is larger than max dimensions
            if ($image->width() > $maxWidth || $image->height() > $maxHeight) {
                $image->scaleDown($maxWidth, $maxHeight);
            }
            
            // Create temporary file
            $extension = strtolower($imageFile->getClientOriginalExtension());
            $tempPath = tempnam(sys_get_temp_dir(), 'optimized_') . '.' . $extension;
            
            // Simple save with quality parameter
            $image->save($tempPath, $quality);
            
            // Create new UploadedFile instance
            return new \Illuminate\Http\UploadedFile(
                $tempPath,
                $imageFile->getClientOriginalName(),
                $imageFile->getClientMimeType(),
                null,
                true
            );
            
        } catch (\Exception $e) {
            \Log::error('Image optimization failed: ' . $e->getMessage());
            return $imageFile;
        }
    }

    /**
     * Remove the source background before saving any newly uploaded product image.
     */
    private function storeBackgroundRemovedImage(UploadedFile $file, string $directory, string $prefix): string
    {
        $png = app(BackgroundRemovalService::class)->remove(
            file_get_contents($file->getPathname()),
            $file->getClientOriginalName()
        );
        $path = $directory . '/' . $prefix . '-' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $png);
        return $path;
    }

    /**
     * Handle gallery image updates
     */
    private function updateGallery(Request $request, Product $product, array &$data)
    {
        $currentGallery = $product->gallery ?? [];
        $newGallery = [];
        
        // If keep_gallery_images is provided, filter current gallery
        if ($request->has('keep_gallery_images') && is_array($request->keep_gallery_images)) {
            // Extract just filenames for comparison
            $keepFilenames = array_map(function($item) {
                // If it's a URL, extract filename
                if (filter_var($item, FILTER_VALIDATE_URL)) {
                    $path = parse_url($item, PHP_URL_PATH);
                    return basename($path);
                }
                // If it's a full path, extract filename
                if (strpos($item, '/') !== false) {
                    return basename($item);
                }
                return $item;
            }, $request->keep_gallery_images);
            
            // Filter current gallery based on filenames
            foreach ($currentGallery as $imagePath) {
                $filename = basename($imagePath);
                if (in_array($filename, $keepFilenames)) {
                    $newGallery[] = $imagePath;
                } else {
                    // Delete image from storage if not being kept
                    if (Storage::disk('public')->exists($imagePath)) {
                        Storage::disk('public')->delete($imagePath);
                    }
                }
            }
        } else {
            // If no keep_gallery_images provided, keep all existing
            $newGallery = $currentGallery;
        }
        
        // Handle new gallery images if provided
        if ($request->hasFile('gallery')) {
            \Log::info('Processing new gallery images', [
                'current_count' => count($newGallery),
                'new_count' => count($request->file('gallery'))
            ]);
            
            // Limit total gallery images to 10
            $availableSlots = 10 - count($newGallery);
            
            if ($availableSlots > 0) {
                $newGalleryFiles = array_slice($request->file('gallery'), 0, $availableSlots);
                
                foreach ($newGalleryFiles as $index => $image) {
                    try {
                        \Log::info("Uploading new gallery image {$index}");
                        
                        if (!$image->isValid()) {
                            throw new \Exception("Invalid file: " . $image->getErrorMessage());
                        }
                        
                        $galleryPath = $this->storeBackgroundRemovedImage($image, 'products/gallery', 'gallery');
                        
                        $newGallery[] = $galleryPath;
                        
                        \Log::info("New gallery image added", [
                            'path' => $galleryPath,
                            'total_gallery_count' => count($newGallery)
                        ]);
                        
                    } catch (\Exception $e) {
                        \Log::error("Failed to upload new gallery image {$index}: " . $e->getMessage());
                        continue;
                    }
                }
            }
        }
        
        $data['gallery'] = array_values($newGallery);
    }

    // Admin methods
    public function store(Request $request)
    {
        // Increase PHP limits at runtime
        @ini_set('upload_max_filesize', '50M');
        @ini_set('post_max_size', '50M');
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '256M');
        
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Check if user is admin or vendor
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isVendor() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // If user is vendor, automatically set vendor_id
        if ($user->isVendor()) {
            $request->merge(['vendor_id' => $user->id]);
        }

        // Add debugging
        \Log::info('Product creation request received', [
            'has_thumbnail' => $request->hasFile('thumbnail'),
            'has_gallery' => $request->hasFile('gallery'),
            'gallery_count' => $request->hasFile('gallery') ? count($request->file('gallery')) : 0,
        ]);

        // VALIDATION RULES
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'vendor_id' => 'nullable|exists:users,id',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'discounted_price' => 'nullable|numeric|min:0|lt:price',
            'stock_quantity' => 'required|integer|min:0',
            'min_stock_threshold' => 'nullable|integer|min:0',
            'sku' => 'required|string|unique:products',
            'barcode' => 'nullable|string|unique:products',
            
            // Thumbnail
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            
            // Gallery images
            'gallery' => 'nullable|array|max:5',
            'gallery.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            
            'attributes' => 'nullable|json',
            'weight' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'is_featured' => 'boolean',
            'is_active' => 'boolean'
        ], [
            'thumbnail.required' => 'The main product image is required.',
            'thumbnail.image' => 'The main image must be an image file.',
            'thumbnail.mimes' => 'The main image must be a file of type: jpeg, png, jpg, gif, webp.',
            'thumbnail.max' => 'The main image may not be greater than 2MB.',
            'gallery.max' => 'Maximum 5 gallery images allowed.',
            'gallery.*.image' => 'Gallery images must be image files.',
            'gallery.*.mimes' => 'Gallery images must be a file of type: jpeg, png, jpg, gif, webp.',
            'gallery.*.max' => 'Gallery images may not be greater than 2MB.',
        ]);

        if ($validator->fails()) {
            \Log::error('Product validation failed', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->all();
        
        // Auto-generate slug if not provided
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']) . '-' . uniqid();
        }
        
        // Handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            try {
                $thumbnail = $request->file('thumbnail');
                
                \Log::info('Uploading thumbnail', [
                    'name' => $thumbnail->getClientOriginalName(),
                    'original_size' => $thumbnail->getSize(),
                    'type' => $thumbnail->getMimeType()
                ]);
                
                $thumbnailPath = $this->storeBackgroundRemovedImage($thumbnail, 'products/thumbnails', 'thumbnail');
                
                $data['thumbnail'] = $thumbnailPath;
                
                \Log::info('Thumbnail uploaded successfully', [
                    'path' => $thumbnailPath,
                    'final_size' => Storage::disk('public')->size($thumbnailPath)
                ]);
                
            } catch (\Exception $e) {
                \Log::error('Failed to upload thumbnail: ' . $e->getMessage());
                return response()->json([
                    'errors' => [
                        'thumbnail' => ['Failed to upload main image: ' . $e->getMessage()]
                    ]
                ], 422);
            }
        }
        
        // Handle gallery images upload
        $galleryPaths = [];
        if ($request->hasFile('gallery')) {
            \Log::info('Processing gallery images', ['count' => count($request->file('gallery'))]);
            
            // Limit to 5 gallery images
            $galleryFiles = array_slice($request->file('gallery'), 0, 5);
            
            foreach ($galleryFiles as $index => $image) {
                try {
                    \Log::info("Uploading gallery image {$index}", [
                        'name' => $image->getClientOriginalName(),
                        'original_size' => $image->getSize()
                    ]);
                    
                    if (!$image->isValid()) {
                        throw new \Exception("Invalid file: " . $image->getErrorMessage());
                    }
                    
                    $galleryPath = $this->storeBackgroundRemovedImage($image, 'products/gallery', 'gallery');
                    
                    $galleryPaths[] = $galleryPath;
                    
                    \Log::info("Gallery image {$index} uploaded", [
                        'path' => $galleryPath,
                        'final_size' => Storage::disk('public')->size($galleryPath)
                    ]);
                    
                } catch (\Exception $e) {
                    \Log::error("Failed to upload gallery image {$index}: " . $e->getMessage());
                    return response()->json([
                        'errors' => [
                            "gallery.{$index}" => ['Failed to upload: ' . $e->getMessage()]
                        ]
                    ], 422);
                }
            }
            $data['gallery'] = $galleryPaths;
        } else {
            $data['gallery'] = [];
        }
        
        // Set default values
        $data['is_featured'] = $data['is_featured'] ?? false;
        $data['is_active'] = $data['is_active'] ?? true;
        $data['rating'] = 0;
        $data['review_count'] = 0;
        $data['sold_count'] = 0;
        $data['views'] = 0;

        try {
            \Log::info('Creating product with data', array_merge($data, [
                'thumbnail' => isset($data['thumbnail']) ? 'set' : 'not set',
                'gallery_count' => count($data['gallery'] ?? [])
            ]));
            
            $product = Product::create($data);
            $this->syncSupermarketInventory($product, (int) $product->stock_quantity);
            
            // Log inventory
            $product->inventoryLogs()->create([
                'type' => 'purchase',
                'quantity_change' => $product->stock_quantity,
                'new_quantity' => $product->stock_quantity,
                'reason' => 'Initial stock',
                'user_id' => $user->id
            ]);

            \Log::info('Product created successfully', ['product_id' => $product->id]);
            
            return response()->json([
                'message' => 'Product created successfully',
                'product' => $product->load('category', 'vendor')
            ], 201);
            
        } catch (\Exception $e) {
            \Log::error('Failed to create product: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to create product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update product with new image and gallery support
     */
    public function update(Request $request, $id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);

        // Check authorization
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Vendors cannot change certain fields
        if ($user->isVendor()) {
            $request->merge([
                'vendor_id' => $user->id,
                'is_featured' => $product->is_featured,
                'is_active' => $product->is_active
            ]);
        }

        \Log::info('Product update request', [
            'product_id' => $id,
            'has_thumbnail' => $request->hasFile('thumbnail'),
            'has_gallery' => $request->hasFile('gallery'),
            'has_keep_gallery' => $request->has('keep_gallery_images'),
        ]);

        // VALIDATION RULES FOR UPDATE
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|exists:categories,id',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'discounted_price' => 'nullable|numeric|min:0|lt:price',
            'stock_quantity' => 'sometimes|integer|min:0',
            'min_stock_threshold' => 'nullable|integer|min:0',
            'sku' => 'sometimes|string|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|unique:products,barcode,' . $product->id,
            
            // Thumbnail - optional for update
            'thumbnail' => 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            
            // Gallery - can be array of images
            'gallery' => 'sometimes|array|max:10',
            'gallery.*' => 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            
            // For gallery update - you might also accept JSON array of image URLs to keep
            'keep_gallery_images' => 'nullable|array',
            'keep_gallery_images.*' => 'string',
            
            'attributes' => 'nullable|json',
            'weight' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string',
            'is_featured' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean'
        ], [
            'thumbnail.image' => 'The main image must be an image file.',
            'thumbnail.mimes' => 'The main image must be a file of type: jpeg, png, jpg, gif, webp.',
            'thumbnail.max' => 'The main image may not be greater than 2MB.',
            'gallery.max' => 'Maximum 10 gallery images allowed.',
            'gallery.*.image' => 'Gallery images must be image files.',
            'gallery.*.mimes' => 'Gallery images must be a file of type: jpeg, png, jpg, gif, webp.',
            'gallery.*.max' => 'Gallery images may not be greater than 2MB.',
        ]);

        if ($validator->fails()) {
            \Log::error('Product update validation failed', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except(['thumbnail', 'gallery', 'keep_gallery_images']);
        
        // Handle thumbnail upload if provided
        if ($request->hasFile('thumbnail')) {
            try {
                $thumbnail = $request->file('thumbnail');
                
                \Log::info('Updating thumbnail', [
                    'name' => $thumbnail->getClientOriginalName(),
                    'size' => $thumbnail->getSize()
                ]);
                
                // Process first; keep the previous image if the provider fails.
                $thumbnailPath = $this->storeBackgroundRemovedImage($thumbnail, 'products/thumbnails', 'thumbnail');
                if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
                    Storage::disk('public')->delete($product->thumbnail);
                }
                $data['thumbnail'] = $thumbnailPath;
                
                \Log::info('Thumbnail updated successfully', [
                    'path' => $thumbnailPath,
                    'size' => Storage::disk('public')->size($thumbnailPath)
                ]);
                
            } catch (\Exception $e) {
                \Log::error('Failed to update thumbnail: ' . $e->getMessage());
                return response()->json([
                    'errors' => [
                        'thumbnail' => ['Failed to update main image: ' . $e->getMessage()]
                    ]
                ], 422);
            }
        }
        
        // Handle gallery images update
        $this->updateGallery($request, $product, $data);
        
        // Log inventory change if stock changed
        if ($request->has('stock_quantity') && $request->stock_quantity != $product->stock_quantity) {
            $oldQuantity = $product->stock_quantity;
            $newQuantity = $request->stock_quantity;
            
            $product->inventoryLogs()->create([
                'type' => 'adjustment',
                'quantity_change' => $newQuantity - $oldQuantity,
                'new_quantity' => $newQuantity,
                'reason' => 'Manual stock adjustment',
                'user_id' => $user->id
            ]);
        }

        try {
            \Log::info('Updating product', ['product_id' => $product->id]);
            $product->update($data);
            if ($request->has('stock_quantity') || $request->has('attributes') || $request->has('min_stock_threshold')) {
                $this->syncSupermarketInventory($product->fresh(), $request->has('stock_quantity') ? (int) $product->stock_quantity : null);
            }

            return response()->json([
                'message' => 'Product updated successfully',
                'product' => $product->fresh()->load('category', 'vendor')
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to update product: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete specific gallery image from product
     */
    public function deleteGalleryImage($id, $imageIndex)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);
        
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $gallery = $product->gallery ?? [];
        
        if (isset($gallery[$imageIndex])) {
            $imagePath = $gallery[$imageIndex];
            
            // Delete file from storage
            if (Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            
            // Remove from array
            unset($gallery[$imageIndex]);
            
            // Update product
            $product->gallery = array_values($gallery);
            $product->save();

            return response()->json([
                'message' => 'Gallery image deleted successfully',
                'gallery' => $product->gallery
            ]);
        }

        return response()->json(['message' => 'Image not found'], 404);
    }
    
    /**
     * Export products to CSV
     */
    public function exportProducts(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        if (!$user->isAdmin() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $products = Product::with(['category', 'vendor'])->get();
        
        $csv = \League\Csv\Writer::createFromString('');
        $csv->insertOne(['ID', 'Name', 'SKU', 'Category', 'Price', 'Stock', 'Status']);
        
        foreach ($products as $product) {
            $csv->insertOne([
                $product->id,
                $product->name,
                $product->sku,
                $product->category->name ?? 'N/A',
                $product->price,
                $product->stock_quantity,
                $product->is_active ? 'Active' : 'Inactive'
            ]);
        }
        
        return response($csv->getContent(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_' . date('Y-m-d') . '.csv"',
        ]);
    }

    /**
     * Update product status (active/inactive)
     */
    public function updateStatus(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);
        
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'is_active' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $product->update(['is_active' => $request->is_active]);

        return response()->json([
            'message' => $request->is_active ? 'Product activated successfully' : 'Product deactivated successfully',
            'product' => $product->fresh()
        ]);
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);

        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Instead of deleting, mark as inactive
        $product->update(['is_active' => false]);

        return response()->json(['message' => 'Product deactivated successfully']);
    }

    public function bulkUpload(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Check if user is admin or vendor
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isVendor() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Implement CSV parsing and bulk insert
        $file = $request->file('file');
        $csvData = array_map('str_getcsv', file($file->getPathname()));
        
        $headers = array_shift($csvData);
        
        $products = [];
        $errors = [];
        
        foreach ($csvData as $row => $data) {
            try {
                $productData = array_combine($headers, $data);
                
                // Set vendor_id for vendor uploads
                if ($user->isVendor()) {
                    $productData['vendor_id'] = $user->id;
                }
                
                // Validate each row
                $validator = Validator::make($productData, [
                    'name' => 'required|string',
                    'category_id' => 'required|exists:categories,id',
                    'sku' => 'required|unique:products',
                    'price' => 'required|numeric|min:0',
                    'stock_quantity' => 'required|integer|min:0',
                    'vendor_id' => 'nullable|exists:users,id'
                ]);
                
                if ($validator->fails()) {
                    $errors[] = "Row {$row}: " . implode(', ', $validator->errors()->all());
                    continue;
                }
                
                // Set default values
                $productData['is_active'] = $productData['is_active'] ?? true;
                $productData['is_featured'] = $productData['is_featured'] ?? false;
                $productData['thumbnail'] = null;
                $productData['gallery'] = [];
                
                $products[] = $productData;
            } catch (\Exception $e) {
                $errors[] = "Row {$row}: {$e->getMessage()}";
            }
        }
        
        if (!empty($errors)) {
            return response()->json([
                'message' => 'Some rows had errors',
                'errors' => $errors,
                'successful_rows' => count($products)
            ], 422);
        }
        
        // Insert products
        foreach ($products as $productData) {
            $created = Product::create($productData);
            $this->syncSupermarketInventory($created, (int) $created->stock_quantity);
        }
        
        return response()->json([
            'message' => 'Products uploaded successfully',
            'count' => count($products)
        ]);
    }

    // Admin listing (includes inactive products)
    public function adminIndex(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Check if user is admin
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = Product::with(['category', 'vendor']);

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter by vendor
        if ($request->has('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by status using is_active column
        if ($request->has('status')) {
            if ($request->status == 'active') {
                $query->where('is_active', true);
            } elseif ($request->status == 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filter by stock status
        if ($request->has('stock_status')) {
            if ($request->stock_status == 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            } elseif ($request->stock_status == 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }

        // Handle stock quantity range filters
        if ($request->has('min_stock')) {
            $query->where('stock_quantity', '>=', $request->min_stock);
        }
        
        if ($request->has('max_stock')) {
            $query->where('stock_quantity', '<=', $request->max_stock);
        }

        // Price filters
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        
        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Sort
        $sort = $request->get('sort', 'created_at');
        $order = $request->get('order', 'desc');
        
        $allowedSorts = ['name', 'price', 'stock_quantity', 'sold_count', 'created_at'];
        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $order);
        }

        // Pagination
        $perPage = $request->get('per_page', 20);
        $products = $query->paginate($perPage);

        return response()->json($products);
    }
    
    // Vendor products
    public function vendorProducts()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        if (!$user->isVendor()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $products = Product::with(['category'])
            ->where('vendor_id', $user->id)
            ->paginate(20);

        return response()->json($products);
    }

    /**
     * Get product images for debugging
     */
    public function debugProductImages($id)
    {
        $product = Product::findOrFail($id);
        
        $thumbnailInfo = null;
        if ($product->thumbnail) {
            $thumbnailInfo = [
                'path' => $product->thumbnail,
                'storage_exists' => Storage::disk('public')->exists($product->thumbnail),
                'url' => $product->main_image,
                'size' => Storage::disk('public')->exists($product->thumbnail) ? Storage::disk('public')->size($product->thumbnail) : 0
            ];
        }
        
        $galleryInfo = [];
        if ($product->gallery && is_array($product->gallery)) {
            foreach ($product->gallery as $index => $image) {
                $galleryInfo[] = [
                    'index' => $index,
                    'path' => $image,
                    'storage_exists' => Storage::disk('public')->exists($image),
                    'url' => $product->gallery_urls[$index] ?? null,
                    'size' => Storage::disk('public')->exists($image) ? Storage::disk('public')->size($image) : 0
                ];
            }
        }
        
        return response()->json([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'thumbnail' => $thumbnailInfo,
            'gallery' => $galleryInfo,
            'total_gallery_images' => count($product->gallery ?? []),
            'is_active' => $product->is_active
        ]);
    }

    /**
     * Clear all gallery images from product
     */
    public function clearGallery($id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);
        
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete all gallery images from storage
        if ($product->gallery && is_array($product->gallery)) {
            foreach ($product->gallery as $image) {
                if (Storage::disk('public')->exists($image)) {
                    Storage::disk('public')->delete($image);
                }
            }
        }

        // Clear gallery array
        $product->gallery = [];
        $product->save();

        return response()->json([
            'message' => 'Gallery cleared successfully',
            'gallery' => $product->gallery
        ]);
    }

    /**
     * Replace entire gallery with new images
     */
    public function replaceGallery(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $product = Product::findOrFail($id);
        
        $user = Auth::user();
        if (!$user->isAdmin() && ($user->isVendor() && $product->vendor_id != $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'gallery' => 'required|array|max:10',
            'gallery.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Delete old gallery images
        if ($product->gallery && is_array($product->gallery)) {
            foreach ($product->gallery as $image) {
                if (Storage::disk('public')->exists($image)) {
                    Storage::disk('public')->delete($image);
                }
            }
        }

        // Upload new gallery images
        $galleryPaths = [];
        foreach ($request->file('gallery') as $index => $image) {
            try {
                $galleryPath = $this->storeBackgroundRemovedImage($image, 'products/gallery', 'gallery');
                
                $galleryPaths[] = $galleryPath;
                
            } catch (\Exception $e) {
                \Log::error("Failed to upload gallery image {$index}: " . $e->getMessage());
                continue;
            }
        }

        // Update product
        $product->gallery = $galleryPaths;
        $product->save();

        return response()->json([
            'message' => 'Gallery replaced successfully',
            'gallery' => $product->gallery,
            'gallery_urls' => $product->gallery_urls
        ]);
    }

    /**
     * Get products low in stock (below threshold)
     */
    public function lowStock(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isVendor() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = Product::with(['category', 'vendor'])
            ->where('stock_quantity', '>', 0);

        // For vendors, only show their products
        if ($user->isVendor()) {
            $query->where('vendor_id', $user->id);
        }

        // Filter products where stock is below threshold
        $query->where(function($q) {
            $q->whereColumn('stock_quantity', '<=', 'min_stock_threshold')
              ->orWhere(function($q2) {
                  $q2->whereNull('min_stock_threshold')
                     ->where('stock_quantity', '<=', 5); // Default threshold
              });
        });

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 20);
        $products = $query->paginate($perPage);

        return response()->json([
            'products' => $products,
            'total_low_stock' => $products->total()
        ]);
    }

    /**
     * Update stock for multiple products
     */
    public function bulkUpdateStock(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isVendor() && !$user->hasAdminPermission('products.manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'products' => 'required|array',
            'products.*.id' => 'required|exists:products,id',
            'products.*.stock_quantity' => 'required|integer|min:0',
            'products.*.reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updated = 0;
        $errors = [];

        foreach ($request->products as $productData) {
            try {
                $product = Product::find($productData['id']);
                
                // Check authorization for vendors
                if ($user->isVendor() && $product->vendor_id != $user->id) {
                    $errors[] = "Product ID {$productData['id']}: Unauthorized";
                    continue;
                }

                $oldQuantity = $product->stock_quantity;
                $newQuantity = $productData['stock_quantity'];
                
                // Update product
                $product->stock_quantity = $newQuantity;
                $product->save();

                // Log inventory change
                $product->inventoryLogs()->create([
                    'type' => 'adjustment',
                    'quantity_change' => $newQuantity - $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'reason' => $productData['reason'] ?? 'Bulk stock update',
                    'user_id' => $user->id
                ]);

                $updated++;
                
            } catch (\Exception $e) {
                $errors[] = "Product ID {$productData['id']}: {$e->getMessage()}";
            }
        }

        return response()->json([
            'message' => "Stock updated for {$updated} products",
            'updated' => $updated,
            'errors' => $errors,
            'has_errors' => !empty($errors)
        ]);
    }

    /**
     * ================================
     * RECOMMENDATION METHODS
     * ================================
     */

    /**
     * Track product view for personalized recommendations (works for both authenticated and guest users)
     */
    public function trackView(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $sessionId = $this->getSessionId($request);
        
        if (Auth::check()) {
            // For authenticated users, store in database
            $user = Auth::user();
            
            UserProductView::create([
                'user_id' => $user->id,
                'product_id' => $id,
                'viewed_at' => now(),
                'session_id' => $sessionId,
                'device_type' => $request->header('User-Agent'),
                'view_duration' => $request->get('duration', 0)
            ]);

            // Update user preferences based on this view
            $this->updateUserPreferencesFromView($user->id, $product);
        } else {
            // For guest users, store in cache
            $recentlyViewed = Cache::get("session_views_{$sessionId}", []);
            
            // Add current product to beginning of array
            array_unshift($recentlyViewed, $id);
            
            // Remove duplicates
            $recentlyViewed = array_unique($recentlyViewed);
            
            // Keep only last 20 items
            $recentlyViewed = array_slice($recentlyViewed, 0, 20);
            
            // Store back in cache (expires after 7 days)
            Cache::put("session_views_{$sessionId}", $recentlyViewed, now()->addDays(7));
            
            \Log::info('Guest view tracked', [
                'session_id' => $sessionId,
                'product_id' => $id,
                'view_count' => count($recentlyViewed)
            ]);
        }

        // Increment product view count
        $product->increment('views');

        return response()->json([
            'success' => true,
            'message' => 'Product view tracked successfully'
        ]);
    }

    /**
     * Get personalized product recommendations for both authenticated and guest users
     */
    public function personalizedRecommendations(Request $request)
    {
        \Log::info('=== PERSONALIZED RECOMMENDATIONS STARTED ===');
        
        $limit = $request->get('limit', 12);
        $strategy = $request->get('strategy', 'hybrid');
        
        \Log::info('Recommendation request details:', [
            'is_authenticated' => Auth::check(),
            'limit' => $limit,
            'strategy' => $strategy,
            'request_params' => $request->all(),
            'ip' => $request->ip()
        ]);
        
        try {
            // First, check if we have any products at all
            $totalProducts = Product::where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->count();
            
            \Log::info('Total active products available: ' . $totalProducts);
            
            if ($totalProducts === 0) {
                return response()->json([
                    'success' => true,
                    'recommendations' => [],
                    'message' => 'No products available',
                    'total' => 0
                ]);
            }
            
            // Generate recommendations (works for both authenticated and guest users)
            $recommendations = $this->generateRecommendationsForUser($request, $limit, $strategy);
            
            \Log::info('Recommendations generated:', [
                'count' => $recommendations->count(),
                'product_ids' => $recommendations->pluck('id')->toArray()
            ]);
            
            // Transform the recommendations for frontend
            $formattedRecommendations = $recommendations->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'description' => $product->description,
                    'price' => floatval($product->price),
                    'discounted_price' => $product->discounted_price ? floatval($product->discounted_price) : null,
                    'thumbnail' => $product->thumbnail,
                    'main_image' => $product->thumbnail,
                    'category' => $product->category ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name,
                        'slug' => $product->category->slug,
                    ] : null,
                    'vendor' => $product->vendor ? [
                        'id' => $product->vendor->id,
                        'name' => $product->vendor->name,
                    ] : null,
                    'rating' => floatval($product->rating),
                    'review_count' => intval($product->review_count),
                    'stock_quantity' => intval($product->stock_quantity),
                    'is_active' => boolval($product->is_active),
                    'is_featured' => boolval($product->is_featured),
                    'relevance_score' => $product->relevance_score ?? 0,
                    'recommendation_type' => $product->recommendation_type ?? 'popular',
                    'views' => intval($product->views),
                    'sold_count' => intval($product->sold_count),
                    'created_at' => $product->created_at,
                    'updated_at' => $product->updated_at,
                ];
            });

            \Log::info('=== PERSONALIZED RECOMMENDATIONS COMPLETED ===');
            
            return response()->json([
                'success' => true,
                'recommendations' => $formattedRecommendations,
                'strategy_used' => $strategy,
                'total' => $formattedRecommendations->count(),
                'is_authenticated' => Auth::check(),
                'user_id' => Auth::check() ? Auth::id() : null
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to generate recommendations: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            // Fallback to popular products
            $popularProducts = $this->getPopularProducts($limit);
            
            $formattedFallback = $popularProducts->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'description' => $product->description,
                    'price' => floatval($product->price),
                    'discounted_price' => $product->discounted_price ? floatval($product->discounted_price) : null,
                    'thumbnail' => $product->thumbnail,
                    'main_image' => $product->thumbnail,
                    'category' => $product->category ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name,
                        'slug' => $product->category->slug,
                    ] : null,
                    'vendor' => $product->vendor ? [
                        'id' => $product->vendor->id,
                        'name' => $product->vendor->name,
                    ] : null,
                    'rating' => floatval($product->rating),
                    'review_count' => intval($product->review_count),
                    'stock_quantity' => intval($product->stock_quantity),
                    'is_active' => boolval($product->is_active),
                    'is_featured' => boolval($product->is_featured),
                    'relevance_score' => 50,
                    'recommendation_type' => 'popular_fallback',
                    'views' => intval($product->views),
                    'sold_count' => intval($product->sold_count),
                    'created_at' => $product->created_at,
                    'updated_at' => $product->updated_at,
                ];
            });

            return response()->json([
                'success' => true,
                'recommendations' => $formattedFallback,
                'strategy_used' => 'fallback',
                'total' => $formattedFallback->count(),
                'is_authenticated' => Auth::check(),
                'message' => Auth::check() ? 'Showing popular products instead' : 'Showing popular products'
            ]);
        }
    }

    /**
     * Generate recommendations for user (works for both authenticated and guest)
     */
    private function generateRecommendationsForUser($request, $limit, $strategy)
    {
        $allRecommendations = collect();
        
        if (Auth::check()) {
            $user = Auth::user();
            
            // For authenticated users, use personalized strategies
            try {
                // Strategy 1: Based on user preferences
                $preferenceBased = $this->getPreferenceBasedRecommendations($user, $limit);
                foreach ($preferenceBased as $product) {
                    $product->recommendation_type = 'preference_based';
                    $product->relevance_score = $this->calculatePreferenceScore($user, $product);
                    $allRecommendations->put($product->id, $product);
                }
                \Log::info('Preference-based recommendations found: ' . count($preferenceBased));
            } catch (\Exception $e) {
                \Log::error('Error in preference-based recommendations: ' . $e->getMessage());
            }
            
            try {
                // Strategy 2: Based on purchase history
                $purchaseBased = $this->getPurchaseBasedRecommendations($user, ceil($limit/2));
                foreach ($purchaseBased as $product) {
                    if (!$allRecommendations->has($product->id)) {
                        $product->recommendation_type = 'purchase_based';
                        $product->relevance_score = $this->calculatePurchaseScore($user, $product);
                        $allRecommendations->put($product->id, $product);
                    }
                }
                \Log::info('Purchase-based recommendations found: ' . count($purchaseBased));
            } catch (\Exception $e) {
                \Log::error('Error in purchase-based recommendations: ' . $e->getMessage());
            }
            
            try {
                // Strategy 3: Based on recently viewed products
                $viewBased = $this->getViewBasedRecommendations($user, ceil($limit/3));
                foreach ($viewBased as $product) {
                    if (!$allRecommendations->has($product->id)) {
                        $product->recommendation_type = 'view_based';
                        $product->relevance_score = $this->calculateViewScore($user, $product);
                        $allRecommendations->put($product->id, $product);
                    }
                }
                \Log::info('View-based recommendations found: ' . count($viewBased));
            } catch (\Exception $e) {
                \Log::error('Error in view-based recommendations: ' . $e->getMessage());
            }
        } else {
            // For guest users, use session-based recommendations
            try {
                $sessionId = $this->getSessionId($request);
                $sessionBased = $this->getSessionBasedRecommendations($sessionId, ceil($limit/2));
                foreach ($sessionBased as $product) {
                    $product->recommendation_type = 'session_based';
                    $product->relevance_score = 60;
                    $allRecommendations->put($product->id, $product);
                }
                \Log::info('Session-based recommendations found: ' . count($sessionBased));
            } catch (\Exception $e) {
                \Log::error('Error in session-based recommendations: ' . $e->getMessage());
            }
        }
        
        // Strategy 4: Popular products (fallback)
        if ($allRecommendations->count() < $limit) {
            try {
                $popularProducts = $this->getPopularProducts($limit - $allRecommendations->count());
                foreach ($popularProducts as $product) {
                    if (!$allRecommendations->has($product->id)) {
                        $product->recommendation_type = 'popular';
                        $product->relevance_score = $this->calculatePopularityScore($product);
                        $allRecommendations->put($product->id, $product);
                    }
                }
                \Log::info('Popular products added: ' . count($popularProducts));
            } catch (\Exception $e) {
                \Log::error('Error getting popular products: ' . $e->getMessage());
            }
        }
        
        // Sort by relevance score and take limit
        $sortedRecommendations = $allRecommendations->sortByDesc('relevance_score')->take($limit);
        
        \Log::info('Total unique recommendations: ' . $sortedRecommendations->count());
        
        return $sortedRecommendations->values();
    }

    /**
     * Get session ID for guest users
     */
    private function getSessionId($request)
    {
        if (Auth::check()) {
            return 'user_' . Auth::id();
        }
        
        // Use a combination of IP and User Agent for guest sessions
        $sessionKey = $request->ip() . '|' . $request->userAgent();
        return 'guest_' . md5($sessionKey);
    }

    /**
     * Get recommendations based on session activity for guest users
     */
    private function getSessionBasedRecommendations($sessionId, $limit)
    {
        // Get recently viewed products from session
        $recentlyViewed = Cache::get("session_views_{$sessionId}", []);
        
        if (empty($recentlyViewed)) {
            return collect();
        }
        
        // Get categories of viewed products
        $viewedCategories = Product::whereIn('id', $recentlyViewed)
            ->where('is_active', true)
            ->pluck('category_id')
            ->unique()
            ->toArray();
        
        if (empty($viewedCategories)) {
            return collect();
        }
        
        // Get similar products in same categories
        $query = Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereIn('category_id', $viewedCategories)
            ->whereNotIn('id', $recentlyViewed);
        
        // Order by popularity
        $query->orderBy('rating', 'desc')
              ->orderBy('views', 'desc')
              ->orderBy('sold_count', 'desc');
        
        return $query->limit($limit)->get();
    }

    /**
     * Get recommendations based on user preferences
     */
    private function getPreferenceBasedRecommendations($user, $limit)
    {
        $preferences = UserPreference::where('user_id', $user->id)->first();
        
        if (!$preferences) {
            return collect();
        }
        
        $query = Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0);
        
        // Apply price preferences
        if ($preferences->preferred_price_min) {
            $query->where('price', '>=', $preferences->preferred_price_min);
        }
        if ($preferences->preferred_price_max) {
            $query->where('price', '<=', $preferences->preferred_price_max);
        }
        
        // Apply category preferences
        if ($preferences->preferred_categories && is_array($preferences->preferred_categories)) {
            $query->whereIn('category_id', $preferences->preferred_categories);
        }
        
        // Apply brand preferences if available
        if ($preferences->preferred_brands && is_array($preferences->preferred_brands)) {
            $query->whereIn('brand', $preferences->preferred_brands);
        }
        
        // Get user's recently viewed to exclude
        $recentlyViewed = UserProductView::where('user_id', $user->id)
            ->where('viewed_at', '>=', Carbon::now()->subDays(7))
            ->pluck('product_id')
            ->toArray();
        
        if (!empty($recentlyViewed)) {
            $query->whereNotIn('id', $recentlyViewed);
        }
        
        // Order by rating and popularity
        $query->orderBy('rating', 'desc')
              ->orderBy('sold_count', 'desc')
              ->orderBy('views', 'desc');
        
        return $query->limit($limit)->get();
    }

    /**
     * Get recommendations based on purchase history
     */
    private function getPurchaseBasedRecommendations($user, $limit)
    {
        // Get user's purchased products
        $purchasedProducts = OrderItem::whereHas('order', function($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->where('status', 'completed');
        })->pluck('product_id')->toArray();
        
        if (empty($purchasedProducts)) {
            return collect();
        }
        
        // Get categories of purchased products
        $purchasedCategories = Product::whereIn('id', $purchasedProducts)
            ->pluck('category_id')
            ->unique()
            ->toArray();
        
        // Get similar products in same categories
        $query = Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereIn('category_id', $purchasedCategories)
            ->whereNotIn('id', $purchasedProducts);
        
        // Order by similarity to purchased products
        $query->orderBy('rating', 'desc')
              ->orderBy('sold_count', 'desc');
        
        return $query->limit($limit)->get();
    }

    /**
     * Get recommendations based on viewed products
     */
    private function getViewBasedRecommendations($user, $limit)
    {
        // Get recently viewed products
        $recentlyViewed = UserProductView::where('user_id', $user->id)
            ->where('viewed_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('viewed_at', 'desc')
            ->pluck('product_id')
            ->unique()
            ->take(10)
            ->toArray();
        
        if (empty($recentlyViewed)) {
            return collect();
        }
        
        // Get categories of viewed products
        $viewedCategories = Product::whereIn('id', $recentlyViewed)
            ->pluck('category_id')
            ->unique()
            ->toArray();
        
        // Get similar products
        $query = Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->whereIn('category_id', $viewedCategories)
            ->whereNotIn('id', $recentlyViewed);
        
        // Order by popularity
        $query->orderBy('rating', 'desc')
              ->orderBy('views', 'desc')
              ->orderBy('sold_count', 'desc');
        
        return $query->limit($limit)->get();
    }

    /**
     * Get popular products as fallback
     */
    private function getPopularProducts($limit)
    {
        return Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('sold_count', 'desc')
            ->orderBy('rating', 'desc')
            ->orderBy('views', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Calculate preference score for a product
     */
    private function calculatePreferenceScore($user, $product)
    {
        $score = 50; // Base score
        
        $preferences = UserPreference::where('user_id', $user->id)->first();
        
        if ($preferences) {
            // Price preference match
            if ($preferences->preferred_price_min && $preferences->preferred_price_max) {
                $priceRange = $preferences->preferred_price_max - $preferences->preferred_price_min;
                if ($priceRange > 0) {
                    $pricePosition = ($product->price - $preferences->preferred_price_min) / $priceRange;
                    $priceScore = 100 * (1 - abs($pricePosition - 0.5) * 2);
                    $score += $priceScore * 0.3;
                }
            }
            
            // Category preference match
            if ($preferences->preferred_categories && in_array($product->category_id, $preferences->preferred_categories)) {
                $score += 30;
            }
        }
        
        // Product popularity boost
        $score += min($product->rating * 5, 10);
        $score += min($product->sold_count / 100, 10);
        
        return min($score, 100);
    }

    /**
     * Calculate purchase-based score
     */
    private function calculatePurchaseScore($user, $product)
    {
        $score = 40; // Base score
        
        // Check if user has purchased similar products
        $similarPurchaseCount = OrderItem::whereHas('order', function($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->where('status', 'completed');
        })->whereHas('product', function($query) use ($product) {
            $query->where('category_id', $product->category_id);
        })->count();
        
        $score += min($similarPurchaseCount * 10, 30);
        
        // Product quality boost
        $score += min($product->rating * 5, 20);
        
        return min($score, 100);
    }

    /**
     * Calculate view-based score
     */
    private function calculateViewScore($user, $product)
    {
        $score = 30; // Base score
        
        // Check recent views of similar products
        $recentViews = UserProductView::where('user_id', $user->id)
            ->where('viewed_at', '>=', Carbon::now()->subDays(3))
            ->whereHas('product', function($query) use ($product) {
                $query->where('category_id', $product->category_id);
            })->count();
        
        $score += min($recentViews * 15, 40);
        
        // Product engagement boost
        $score += min($product->views / 100, 20);
        $score += min($product->rating * 4, 10);
        
        return min($score, 100);
    }

    /**
     * Calculate popularity score
     */
    private function calculatePopularityScore($product)
    {
        $score = 20; // Base score
        
        // Sales popularity
        $score += min($product->sold_count / 50, 40);
        
        // Rating popularity
        $score += $product->rating * 6;
        
        // View popularity
        $score += min($product->views / 200, 10);
        
        return min($score, 100);
    }

    /**
     * Update user preferences based on product view (for authenticated users only)
     */
    private function updateUserPreferencesFromView($userId, $product)
    {
        $preferences = UserPreference::firstOrCreate(
            ['user_id' => $userId],
            [
                'preferred_categories' => [],
                'preferred_brands' => [],
                'viewed_categories' => [],
                'interacted_categories' => [],
                'interaction_count' => 0
            ]
        );
        
        // Update categories
        $viewedCategories = $preferences->viewed_categories ?? [];
        if (!in_array($product->category_id, $viewedCategories)) {
            $viewedCategories[] = $product->category_id;
            $preferences->viewed_categories = array_slice($viewedCategories, -20);
        }
        
        // Update interaction count
        $preferences->interaction_count = ($preferences->interaction_count ?? 0) + 1;
        $preferences->last_interaction_at = now();
        $preferences->last_interaction_type = 'view';
        
        // Auto-detect preferences after enough interactions
        if ($preferences->interaction_count >= 10) {
            $this->autoDetectPreferences($preferences);
        }
        
        $preferences->save();
    }

    /**
     * Auto-detect user preferences based on interactions
     */
    private function autoDetectPreferences($preferences)
    {
        $userId = $preferences->user_id;
        
        // Analyze viewed products to detect price range
        $viewedProducts = UserProductView::where('user_id', $userId)
            ->with('product')
            ->where('viewed_at', '>=', Carbon::now()->subDays(30))
            ->get()
            ->pluck('product')
            ->filter();
        
        if ($viewedProducts->count() >= 5) {
            $prices = $viewedProducts->pluck('price')->filter()->toArray();
            if (count($prices) >= 3) {
                sort($prices);
                $midIndex = floor(count($prices) * 0.3);
                $preferences->preferred_price_min = $prices[$midIndex] * 0.8;
                
                $midIndex = floor(count($prices) * 0.7);
                $preferences->preferred_price_max = $prices[$midIndex] * 1.2;
            }
        }
        
        // Detect preferred categories
        $categoryCounts = [];
        foreach ($viewedProducts as $product) {
            if ($product->category_id) {
                $categoryCounts[$product->category_id] = ($categoryCounts[$product->category_id] ?? 0) + 1;
            }
        }
        
        arsort($categoryCounts);
        $topCategories = array_slice(array_keys($categoryCounts), 0, 5);
        $preferences->preferred_categories = $topCategories;
        
        $preferences->preferences_updated_at = now();
    }

    /**
     * Get personalized offers for the user
     */
    public function getPersonalizedOffers(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        $limit = $request->get('limit', 10);
        
        $offers = PersonalizedOffer::with('product.category')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('valid_until', '>', now())
            ->orderBy('discount_value', 'desc')
            ->orderBy('valid_until', 'asc')
            ->paginate($limit);

        return response()->json([
            'success' => true,
            'offers' => $offers
        ]);
    }

    /**
     * Get real-time offers based on current context
     */
    public function getRealTimeOffers(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        $productId = $request->get('product_id');
        $categoryId = $request->get('category_id');
        
        $offers = [];
        
        // Check for personalized offers
        $personalizedOffers = PersonalizedOffer::with('product')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('valid_until', '>', now())
            ->get();
        
        foreach ($personalizedOffers as $offer) {
            // Check if offer is relevant to current context
            if ($productId && $offer->product_id == $productId) {
                $offer->context_match = 'exact_product';
                $offers[] = $offer;
            } elseif ($categoryId && $offer->product && $offer->product->category_id == $categoryId) {
                $offer->context_match = 'same_category';
                $offers[] = $offer;
            }
        }
        
        // Generate contextual offers if none found
        if (empty($offers) && $productId) {
            $contextualOffer = $this->generateContextualOffer($user, $productId);
            if ($contextualOffer) {
                $offers[] = $contextualOffer;
            }
        }
        
        return response()->json([
            'success' => true,
            'offers' => $offers,
            'context' => [
                'product_id' => $productId,
                'category_id' => $categoryId
            ]
        ]);
    }

    /**
     * Generate contextual offer based on user and product
     */
    private function generateContextualOffer($user, $productId)
    {
        $product = Product::find($productId);
        if (!$product) {
            return null;
        }
        
        // Check user's interaction with this product/category
        $viewCount = UserProductView::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->count();
        
        $categoryViewCount = UserProductView::where('user_id', $user->id)
            ->whereHas('product', function($query) use ($product) {
                $query->where('category_id', $product->category_id);
            })->count();
        
        // Generate offer based on interest level
        if ($viewCount >= 3 || $categoryViewCount >= 5) {
            $discount = $viewCount >= 3 ? 15 : 10;
            
            $offer = PersonalizedOffer::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'offer_name' => 'Special Interest Discount',
                'original_price' => $product->price,
                'discount_type' => 'percentage',
                'discount_value' => $discount,
                'discounted_price' => $product->price * (1 - ($discount / 100)),
                'status' => 'active',
                'valid_until' => now()->addHours(24),
                'applied_rules' => [
                    'high_interest' => true,
                    'view_count' => $viewCount,
                    'category_views' => $categoryViewCount
                ],
                'metadata' => [
                    'generated_at' => now(),
                    'context' => 'real_time'
                ]
            ]);
            
            $offer->load('product');
            return $offer;
        }
        
        return null;
    }

    /**
     * Track offer interaction
     */
    public function trackOfferInteraction(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'offer_id' => 'required',
            'offer_type' => 'required|in:personalized_offer,contextual_offer',
            'interaction_type' => 'required|in:view,click,apply,use'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();
        
        // Log the interaction
        Log::info('Offer interaction tracked', [
            'user_id' => $user->id,
            'offer_id' => $request->offer_id,
            'offer_type' => $request->offer_type,
            'interaction_type' => $request->interaction_type,
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent')
        ]);

        // Update offer metadata if it's a personalized offer
        if ($request->offer_type === 'personalized_offer') {
            $offer = PersonalizedOffer::find($request->offer_id);
            if ($offer && $offer->user_id == $user->id) {
                $metadata = $offer->metadata ?? [];
                $interactions = $metadata['interactions'] ?? [];
                $interactions[] = [
                    'type' => $request->interaction_type,
                    'timestamp' => now(),
                    'ip' => $request->ip()
                ];
                $metadata['interactions'] = $interactions;
                $metadata['last_interaction'] = now();
                $offer->metadata = $metadata;
                $offer->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Offer interaction tracked successfully'
        ]);
    }

    /**
     * Get user preferences
     */
    public function getPreferences(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        $preferences = UserPreference::where('user_id', $user->id)->first();

        if (!$preferences) {
            $preferences = UserPreference::create([
                'user_id' => $user->id,
                'preferred_categories' => [],
                'preferred_brands' => [],
                'viewed_categories' => [],
                'interacted_categories' => [],
                'interaction_count' => 0
            ]);
        }

        return response()->json([
            'success' => true,
            'preferences' => $preferences
        ]);
    }

    /**
     * Update user preferences
     */
    public function updatePreferences(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'preferred_price_min' => 'nullable|numeric|min:0',
            'preferred_price_max' => 'nullable|numeric|min:0|gte:preferred_price_min',
            'preferred_categories' => 'nullable|array',
            'preferred_categories.*' => 'exists:categories,id',
            'preferred_brands' => 'nullable|array',
            'preferred_brands.*' => 'string',
            'notification_preferences' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();
        $preferences = UserPreference::where('user_id', $user->id)->first();

        if (!$preferences) {
            $preferences = new UserPreference();
            $preferences->user_id = $user->id;
        }

        $preferences->fill($request->only([
            'preferred_price_min',
            'preferred_price_max',
            'preferred_categories',
            'preferred_brands',
            'notification_preferences'
        ]));
        
        $preferences->preferences_updated_at = now();
        $preferences->save();

        return response()->json([
            'success' => true,
            'message' => 'Preferences updated successfully',
            'preferences' => $preferences
        ]);
    }

    /**
     * Get shopping analytics for the user
     */
    public function getShoppingAnalytics(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        
        // Get purchase history
        $purchases = Order::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('items.product')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
        
        // Get viewing history
        $views = UserProductView::where('user_id', $user->id)
            ->with('product.category')
            ->orderBy('viewed_at', 'desc')
            ->limit(50)
            ->get();
        
        // Get wishlist items
        $wishlist = Wishlist::where('user_id', $user->id)
            ->with('product')
            ->get();
        
        // Calculate statistics
        $totalSpent = Order::where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('total_amount');
        
        $totalOrders = Order::where('user_id', $user->id)->count();
        $completedOrders = Order::where('user_id', $user->id)->where('status', 'completed')->count();
        
        // Get category preferences
        $preferences = UserPreference::where('user_id', $user->id)->first();
        
        // Get recent offers
        $offers = PersonalizedOffer::where('user_id', $user->id)
            ->where('valid_until', '>', now())
            ->with('product')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        
        return response()->json([
            'success' => true,
            'analytics' => [
                'purchase_history' => $purchases,
                'viewing_history' => $views,
                'wishlist' => $wishlist,
                'statistics' => [
                    'total_spent' => $totalSpent,
                    'total_orders' => $totalOrders,
                    'completed_orders' => $completedOrders,
                    'order_completion_rate' => $totalOrders > 0 ? ($completedOrders / $totalOrders * 100) : 0,
                    'average_order_value' => $completedOrders > 0 ? ($totalSpent / $completedOrders) : 0
                ],
                'preferences' => $preferences,
                'active_offers' => $offers,
                'interaction_count' => $preferences->interaction_count ?? 0
            ]
        ]);
    }
}