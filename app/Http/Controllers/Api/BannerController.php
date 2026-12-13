<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BannerController extends Controller
{
    /**
     * Get all active banners
     */
    public function index(Request $request)
    {
        try {
            $type = $request->get('type', 'homepage');
            $category = $request->get('category');
            $limit = $request->get('limit', 10);

            $query = Banner::active()->orderBy('order', 'asc');

            if ($type) {
                $query->where('type', $type);
            }

            if ($category) {
                $query->where('category_slug', $category);
            }

            $banners = $query->take($limit)->get();

            // Track impressions
            foreach ($banners as $banner) {
                try {
                    $banner->incrementImpression();
                } catch (\Exception $e) {
                    Log::error('Failed to increment impression for banner ID ' . $banner->id . ': ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => $banners
            ]);
        } catch (\Exception $e) {
            Log::error('Error in BannerController@index: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch banners',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Public: Get active interactive homepage tiles.
     */
    public function getInteractiveBanners(Request $request)
    {
        try {
            $limit = max(1, min((int) $request->get('limit', 12), 30));
            $banners = Banner::active()
                ->where(function ($query) {
                    // Older banners may have been created before the type field
                    // was reliably saved. Treat blank legacy types as interactive
                    // homepage tiles so they remain visible and editable.
                    $query->where('type', 'interactive')
                        ->orWhereNull('type')
                        ->orWhere('type', '');
                })
                ->orderBy('order', 'asc')
                ->take($limit)
                ->get();

            foreach ($banners as $banner) {
                try {
                    $banner->incrementImpression();
                } catch (\Exception $e) {
                    Log::warning('Could not track interactive banner impression: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => $banners,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch interactive banners: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch interactive banners',
            ], 500);
        }
    }

    /**
     * Get homepage banners - FIXED: Now returns ALL active homepage banners
     */
    public function getHomepageBanners(Request $request)
    {
        try {
            $query = Banner::active()
                ->homepage()
                ->orderBy('order', 'asc');
            
            // Optional limit - if not provided, get ALL banners
            if ($request->has('limit') && is_numeric($request->limit)) {
                $query->take($request->limit);
            }
            
            $banners = $query->get();

            // Track impressions
            foreach ($banners as $banner) {
                try {
                    $banner->incrementImpression();
                } catch (\Exception $e) {
                    Log::error('Failed to increment impression for banner ID ' . $banner->id . ': ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => $banners
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching homepage banners: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch homepage banners'
            ], 500);
        }
    }

    /**
     * Track banner click
     */
    public function trackClick($id)
    {
        try {
            $banner = Banner::find($id);
            
            if ($banner) {
                $banner->incrementClick();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Click tracked'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Banner not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error tracking click: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to track click'
            ], 500);
        }
    }
    
    
    /**
 * Track banner impression
 */
public function trackImpression($id)
{
    try {
        $banner = \App\Models\Banner::findOrFail($id);
        
        // Increment impression counter
        $banner->increment('impressions');
        
        return response()->json([
            'success' => true,
            'message' => 'Impression tracked successfully'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to track impression'
        ], 500);
    }
}

    /**
     * Get banner stats
     */
    public function getStats()
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        try {
            $stats = [
                'total' => Banner::count(),
                'active' => Banner::active()->count(),
                'total_clicks' => Banner::sum('clicks'),
                'total_impressions' => Banner::sum('impressions'),
                'by_type' => Banner::groupBy('type')
                    ->selectRaw('type, count(*) as count, sum(clicks) as clicks, sum(impressions) as impressions')
                    ->get()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching stats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch stats'
            ], 500);
        }
    }

    /**
     * Admin: Get all banners with filters
     */
    public function adminIndex(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        try {
            $query = Banner::query();

            // Search
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('subtitle', 'like', "%{$search}%");
                });
            }

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Filter by status
            if ($request->has('status')) {
                if ($request->status === 'active') {
                    $query->active();
                } elseif ($request->status === 'inactive') {
                    $query->where('is_active', false);
                } elseif ($request->status === 'expired') {
                    $query->where('end_date', '<', now());
                } elseif ($request->status === 'upcoming') {
                    $query->where('start_date', '>', now());
                }
            }

            // Sort
            $sort = $request->get('sort', 'order');
            $order = $request->get('order', 'asc');
            $query->orderBy($sort, $order);

            // Pagination
            $perPage = $request->get('per_page', 50);
            $banners = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $banners
            ]);
        } catch (\Exception $e) {
            Log::error('Error in BannerController@adminIndex: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch banners',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Admin: Create banner
     */
    public function store(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        Log::info('=== BANNER CREATE REQUEST START ===', [
            'has_image' => $request->hasFile('image'),
            'has_mobile_image' => $request->hasFile('mobile_image'),
            'all_files' => array_keys($request->allFiles()),
        ]);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg,avif|max:102400',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg,avif|max:102400',
            'button_text' => 'nullable|string|max:100',
            'button_link' => 'nullable|url|max:500',
            'order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'type' => 'required|in:homepage,category,promotional,sidebar,interactive',
            'category_slug' => 'nullable|string|max:100',
        ], [
            'image.required' => 'The banner image is required.',
            'image.max' => 'The banner image may not be greater than 100MB.',
            'mobile_image.max' => 'The mobile image may not be greater than 100MB.',
        ]);

        if ($validator->fails()) {
            Log::error('Banner validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except(['image', 'mobile_image']);
            
            // Handle image upload
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                
                Log::info('Processing banner image:', [
                    'original_name' => $image->getClientOriginalName(),
                    'size' => $image->getSize(),
                    'mime_type' => $image->getMimeType(),
                    'extension' => $image->getClientOriginalExtension(),
                    'is_valid' => $image->isValid(),
                    'error' => $image->getError()
                ]);
                
                if (!$image->isValid()) {
                    throw new \Exception('Invalid image file: ' . $image->getErrorMessage());
                }
                
                // Store the image
                $path = $image->store('banners', 'public');
                
                if ($path) {
                    $data['image'] = $path;
                    Log::info('Image uploaded successfully', [
                        'path' => $path,
                        'final_size' => Storage::disk('public')->size($path),
                        'full_path' => Storage::disk('public')->path($path)
                    ]);
                } else {
                    Log::error('Failed to store image - store() returned false');
                    throw new \Exception('Failed to store image');
                }
            } else {
                Log::error('No image file provided');
                throw new \Exception('Image file is required');
            }

            // Handle mobile image
            if ($request->hasFile('mobile_image')) {
                $mobileImage = $request->file('mobile_image');
                
                Log::info('Processing mobile image:', [
                    'original_name' => $mobileImage->getClientOriginalName(),
                    'size' => $mobileImage->getSize(),
                    'is_valid' => $mobileImage->isValid()
                ]);
                
                // Store the mobile image
                $mobilePath = $mobileImage->store('banners', 'public');
                
                if ($mobilePath) {
                    $data['mobile_image'] = $mobilePath;
                    Log::info('Mobile image uploaded', [
                        'path' => $mobilePath,
                        'final_size' => Storage::disk('public')->size($mobilePath)
                    ]);
                }
            } else {
                // If no mobile image provided, use desktop image
                $data['mobile_image'] = $data['image'] ?? null;
                Log::info('No mobile image provided, using desktop image: ' . ($data['image'] ?? 'null'));
            }

            // Set default values
            $data['clicks'] = 0;
            $data['impressions'] = 0;
            $data['conversions'] = 0;
            
            // Clean up empty fields
            $data['target_audience'] = $data['target_audience'] ?? [];
            $data['attributes'] = $data['attributes'] ?? [];
            
            // Handle empty dates
            if (empty($data['start_date'])) {
                $data['start_date'] = null;
            }
            if (empty($data['end_date'])) {
                $data['end_date'] = null;
            }

            $banner = Banner::create($data);
            
            Log::info('Banner created successfully:', [
                'id' => $banner->id,
                'title' => $banner->title,
                'image' => $banner->image,
                'mobile_image' => $banner->mobile_image,
                'image_url' => $banner->image_url,
                'mobile_image_url' => $banner->mobile_image_url
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Banner created successfully',
                'data' => $banner
            ], 201);
            
        } catch (\Exception $e) {
            Log::error('Banner creation failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create banner',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Admin: Update banner
     */
    public function update(Request $request, $id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        $banner = Banner::findOrFail($id);
        
        // Debug logging
        Log::info('=== BANNER UPDATE REQUEST START ===', [
            'banner_id' => $id,
            'method' => $request->method(),
            'content_type' => $request->header('Content-Type'),
            'has_files' => $request->hasFile('image') || $request->hasFile('mobile_image'),
            'all_input_keys' => array_keys($request->all()),
            'all_file_keys' => array_keys($request->allFiles()),
            '$_FILES' => $_FILES,
        ]);

        // Extract data excluding files and special fields
        $data = $request->except(['image', 'mobile_image']);
        
        // Handle remove_image flag
        $removeImage = $request->has('remove_image') && 
                       ($request->input('remove_image') === true || 
                        $request->input('remove_image') === 'true' || 
                        $request->input('remove_image') === '1');
        
        $removeMobileImage = $request->has('remove_mobile_image') && 
                             ($request->input('remove_mobile_image') === true || 
                              $request->input('remove_mobile_image') === 'true' || 
                              $request->input('remove_mobile_image') === '1');
        
        Log::info('Update flags:', [
            'remove_image' => $removeImage,
            'remove_mobile_image' => $removeMobileImage,
            'data_to_update' => $data,
        ]);

        try {
            // Handle image removal first
            if ($removeImage) {
                Log::info('Removing desktop image for banner ID: ' . $banner->id);
                if ($banner->image) {
                    try {
                        Storage::disk('public')->delete($banner->image);
                        Log::info('Deleted old desktop image: ' . $banner->image);
                    } catch (\Exception $e) {
                        Log::warning('Failed to delete old desktop image: ' . $e->getMessage());
                    }
                }
                $data['image'] = null;
                
                // If mobile image is the same as desktop image, also remove it
                if ($banner->mobile_image === $banner->image) {
                    $data['mobile_image'] = null;
                }
            }
            
            if ($removeMobileImage) {
                Log::info('Removing mobile image for banner ID: ' . $banner->id);
                if ($banner->mobile_image && $banner->mobile_image !== $banner->image) {
                    try {
                        Storage::disk('public')->delete($banner->mobile_image);
                        Log::info('Deleted old mobile image: ' . $banner->mobile_image);
                    } catch (\Exception $e) {
                        Log::warning('Failed to delete old mobile image: ' . $e->getMessage());
                    }
                }
                $data['mobile_image'] = null;
            }
            
            // Handle new image upload
            if ($request->hasFile('image')) {
                Log::info('Processing new desktop image');
                $image = $request->file('image');
                
                Log::info('Image file details:', [
                    'original_name' => $image->getClientOriginalName(),
                    'size' => $image->getSize(),
                    'mime_type' => $image->getMimeType(),
                    'is_valid' => $image->isValid(),
                    'error' => $image->getError(),
                ]);
                
                if ($image->isValid()) {
                    // Delete old image if it exists
                    if ($banner->image) {
                        try {
                            Storage::disk('public')->delete($banner->image);
                            Log::info('Deleted old desktop image: ' . $banner->image);
                        } catch (\Exception $e) {
                            Log::warning('Failed to delete old desktop image: ' . $e->getMessage());
                        }
                    }
                    
                    // Store the image
                    $filename = 'banner-' . time() . '-' . uniqid() . '.' . $image->getClientOriginalExtension();
                    $path = $image->storeAs('banners', $filename, 'public');
                    
                    if ($path) {
                        $data['image'] = $path;
                        Log::info('New desktop image stored:', ['path' => $path]);
                        
                        // If mobile image was the same as old desktop image, update it too
                        if ($banner->mobile_image === $banner->image) {
                            $data['mobile_image'] = $path;
                            Log::info('Updated mobile image to match new desktop image');
                        }
                    }
                }
            }
            
            // Handle new mobile image upload
            if ($request->hasFile('mobile_image')) {
                Log::info('Processing new mobile image');
                $mobileImage = $request->file('mobile_image');
                
                if ($mobileImage->isValid()) {
                    // Delete old mobile image if different from desktop
                    if ($banner->mobile_image && $banner->mobile_image !== $banner->image) {
                        try {
                            Storage::disk('public')->delete($banner->mobile_image);
                            Log::info('Deleted old mobile image: ' . $banner->mobile_image);
                        } catch (\Exception $e) {
                            Log::warning('Failed to delete old mobile image: ' . $e->getMessage());
                        }
                    }
                    
                    // Store the mobile image
                    $mobileFilename = 'banner-mobile-' . time() . '-' . uniqid() . '.' . $mobileImage->getClientOriginalExtension();
                    $mobilePath = $mobileImage->storeAs('banners', $mobileFilename, 'public');
                    
                    if ($mobilePath) {
                        $data['mobile_image'] = $mobilePath;
                        Log::info('New mobile image stored:', ['path' => $mobilePath]);
                    }
                }
            }
            
            // Handle empty dates
            if (isset($data['start_date']) && empty($data['start_date'])) {
                $data['start_date'] = null;
            }
            if (isset($data['end_date']) && empty($data['end_date'])) {
                $data['end_date'] = null;
            }
            
            // Handle boolean fields
            if (isset($data['is_active'])) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }
            
            // Handle order field
            if (isset($data['order'])) {
                $data['order'] = intval($data['order']);
            }
            
            Log::info('Final data to update:', $data);
            
            // Update the banner
            $banner->update($data);
            
            // Refresh to get updated relationships
            $banner->refresh();
            
            Log::info('=== BANNER UPDATE SUCCESS ===', [
                'id' => $banner->id,
                'title' => $banner->title,
                'image' => $banner->image,
                'mobile_image' => $banner->mobile_image,
                'is_active' => $banner->is_active,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Banner updated successfully',
                'data' => $banner
            ]);
            
        } catch (\Exception $e) {
            Log::error('=== BANNER UPDATE FAILED ===');
            Log::error('Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update banner',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    
    /**
     * Helper to get upload error constant name
     */
    private function getUploadErrorConstant($errorCode)
    {
        $constants = [
            UPLOAD_ERR_OK => 'UPLOAD_ERR_OK',
            UPLOAD_ERR_INI_SIZE => 'UPLOAD_ERR_INI_SIZE',
            UPLOAD_ERR_FORM_SIZE => 'UPLOAD_ERR_FORM_SIZE',
            UPLOAD_ERR_PARTIAL => 'UPLOAD_ERR_PARTIAL',
            UPLOAD_ERR_NO_FILE => 'UPLOAD_ERR_NO_FILE',
            UPLOAD_ERR_NO_TMP_DIR => 'UPLOAD_ERR_NO_TMP_DIR',
            UPLOAD_ERR_CANT_WRITE => 'UPLOAD_ERR_CANT_WRITE',
            UPLOAD_ERR_EXTENSION => 'UPLOAD_ERR_EXTENSION',
        ];
        
        return $constants[$errorCode] ?? 'UNKNOWN_ERROR';
    }

    /**
     * Admin: Get single banner
     */
    public function show($id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        try {
            $banner = Banner::find($id);
            
            if (!$banner) {
                return response()->json([
                    'success' => false,
                    'message' => 'Banner not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $banner
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching banner: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch banner'
            ], 500);
        }
    }

    /**
     * Get specific banner stats
     */
    public function getBannerStats($id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        try {
            $banner = Banner::find($id);
            
            if (!$banner) {
                return response()->json([
                    'success' => false,
                    'message' => 'Banner not found'
                ], 404);
            }

            $stats = [
                'id' => $banner->id,
                'title' => $banner->title,
                'clicks' => $banner->clicks,
                'impressions' => $banner->impressions,
                'ctr' => $banner->impressions > 0 
                    ? round(($banner->clicks / $banner->impressions) * 100, 2) 
                    : 0,
                'conversion_rate' => $banner->conversions > 0 
                    ? round(($banner->conversions / $banner->clicks) * 100, 2) 
                    : 0,
                'status' => $banner->isCurrentlyActive() ? 'Active' : 'Inactive',
                'created_at' => $banner->created_at,
                'updated_at' => $banner->updated_at,
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching banner stats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch banner stats'
            ], 500);
        }
    }

    /**
     * Admin: Delete banner
     */
    public function destroy($id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }
        
        // Check if user is admin
        $user = Auth::user();
        if (!$user || ($user->role !== 'admin' && $user->role !== 'super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Admin access required.'
            ], 403);
        }

        try {
            $banner = Banner::findOrFail($id);
            
            // Delete images
            if ($banner->image) {
                try {
                    Storage::disk('public')->delete($banner->image);
                    Log::info('Deleted desktop image: ' . $banner->image);
                } catch (\Exception $e) {
                    Log::warning('Failed to delete desktop image: ' . $e->getMessage());
                }
            }
            
            if ($banner->mobile_image && $banner->mobile_image !== $banner->image) {
                try {
                    Storage::disk('public')->delete($banner->mobile_image);
                    Log::info('Deleted mobile image: ' . $banner->mobile_image);
                } catch (\Exception $e) {
                    Log::warning('Failed to delete mobile image: ' . $e->getMessage());
                }
            }
            
            $banner->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Banner deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Banner deletion failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete banner',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    
    /**
     * Test endpoint to debug file uploads
     */
    public function testUpload(Request $request)
    {
        Log::info('=== TEST UPLOAD ENDPOINT ===', [
            '$_FILES' => $_FILES,
            '$_POST' => $_POST,
            'request_all' => $request->all(),
            'request_files' => $request->allFiles(),
            'php_ini_upload_max_filesize' => ini_get('upload_max_filesize'),
            'php_ini_post_max_size' => ini_get('post_max_size'),
        ]);
        
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            return response()->json([
                'success' => true,
                'message' => 'File received via Laravel',
                'data' => [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                    'valid' => $file->isValid(),
                    'error' => $file->getError(),
                ]
            ]);
        } else if (isset($_FILES['image'])) {
            return response()->json([
                'success' => true,
                'message' => 'File in $_FILES but not in Laravel request',
                'data' => $_FILES['image'],
                'upload_error_constant' => $this->getUploadErrorConstant($_FILES['image']['error']),
            ]);
        }
        
        return response()->json([
            'success' => false,
            'message' => 'No file received',
            'debug' => [
                'content_type' => $request->header('Content-Type'),
                'content_length' => $request->header('Content-Length'),
            ]
        ]);
    }
}