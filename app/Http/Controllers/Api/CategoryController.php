<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    // Public methods - no authentication required
    public function index()
    {
        $categories = Category::with(['children' => function($query) {
            $query->where('is_active', true)->withCount('activeProducts');
        }])
        ->whereNull('parent_id')
        ->where('is_active', true)
        ->withCount('activeProducts')
        ->orderBy('order')
        ->get();

        return response()->json($categories);
    }

    // Admin index - shows all categories (active and inactive)
    public function adminIndex()
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Manually check authorization using isAdmin() method
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $categories = Category::with(['children.children'])
            ->whereNull('parent_id')
            ->orderBy('order')
            ->get();

        return response()->json($categories);
    }

    public function show($id)
    {
        // NOTE: paginate() inside a with() eager-load closure does not
        // paginate — Eloquent ignores the limit/offset there, so this was
        // silently loading every active product in the category on every
        // request. Query products as a real, separately paginated query.
        $category = Category::with(['parent', 'children'])
            ->where('is_active', true)
            ->findOrFail($id);

        $products = Product::where('category_id', $category->id)
            ->where('is_active', true)
            ->paginate(20);

        return response()->json([
            'category' => $category,
            'products' => $products,
        ]);
    }

    public function bySlug($slug)
    {
        // Same fix as show(): paginate() inside the eager-load closure was
        // a no-op, so this loaded every active product in the category
        // unbounded. Query products separately with real pagination.
        $category = Category::with(['parent', 'children'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $products = Product::where('category_id', $category->id)
            ->where('is_active', true)
            ->paginate(20);

        return response()->json([
            'category' => $category,
            'products' => $products,
        ]);
    }

    public function tree()
    {
        $categories = Category::with(['children.children'])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return response()->json($categories);
    }

    // Admin tree view (includes inactive categories)
    public function adminTree()
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Manually check authorization using isAdmin() method
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $categories = Category::with(['children.children'])
            ->whereNull('parent_id')
            ->orderBy('order')
            ->get();

        return response()->json($categories);
    }

    // Admin methods - protected by middleware
    public function store(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Manually check authorization using isAdmin() method
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // DEBUG: Log what's coming in
        \Log::info('Category store request received:', [
            'all_input' => $request->all(),
            'has_file' => $request->hasFile('image'),
            'file_info' => $request->file('image') ? [
                'original_name' => $request->file('image')->getClientOriginalName(),
                'extension' => $request->file('image')->getClientOriginalExtension(),
                'size' => $request->file('image')->getSize(),
                'mime_type' => $request->file('image')->getMimeType(),
            ] : 'No file',
            'headers' => $request->headers->all(),
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            \Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->all();
            
            // Convert is_active to proper boolean if it's a string
            if (isset($data['is_active']) && is_string($data['is_active'])) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }
            
            // Generate slug if not provided
            if (empty($data['slug']) && !empty($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
                
                // Make slug unique
                $count = 1;
                $originalSlug = $data['slug'];
                while (Category::where('slug', $data['slug'])->exists()) {
                    $data['slug'] = $originalSlug . '-' . $count++;
                }
            }
            
            // Handle image upload
            if ($request->hasFile('image')) {
                \Log::info('Attempting to store image...');
                
                // Ensure the categories directory exists
                if (!Storage::disk('public')->exists('categories')) {
                    Storage::disk('public')->makeDirectory('categories');
                }
                
                // Generate unique filename
                $filename = time() . '_' . Str::random(10) . '.' . $request->file('image')->getClientOriginalExtension();
                
                // Store the image
                $path = $request->file('image')->storeAs('categories', $filename, 'public');
                
                if ($path) {
                    $data['image'] = $path;
                    \Log::info('Image stored at:', ['path' => $data['image']]);
                } else {
                    \Log::error('Failed to store image');
                    $data['image'] = null;
                }
            } else {
                \Log::info('No image file found in request');
                $data['image'] = null;
            }

            // Set default values
            $data['order'] = $data['order'] ?? 0;
            $data['is_active'] = $data['is_active'] ?? true;

            // Log data before creation
            \Log::info('Creating category with data:', $data);
            
            // Create category
            $category = Category::create($data);

            \Log::info('Category created successfully:', [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug
            ]);

            return response()->json([
                'message' => 'Category created successfully',
                'category' => $category
            ], 201);
            
        } catch (\Exception $e) {
            \Log::error('Category creation failed:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data ?? [],
                'request_data' => $request->all()
            ]);
            
            return response()->json([
                'message' => 'Failed to create category: ' . $e->getMessage(),
                'debug' => config('app.debug') ? [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ] : null
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $category = Category::findOrFail($id);

        // Manually check authorization using isAdmin() method
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // DEBUG: Log what's coming in
        \Log::info('========== CATEGORY UPDATE DEBUG ==========');
        \Log::info('Category ID: ' . $id);
        \Log::info('Has file image? ' . ($request->hasFile('image') ? 'YES' : 'NO'));
        
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            \Log::info('Image file details:', [
                'original_name' => $file->getClientOriginalName(),
                'extension' => $file->getClientOriginalExtension(),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'is_valid' => $file->isValid() ? 'YES' : 'NO',
                'error' => $file->getError(),
                'error_message' => $file->getErrorMessage(),
            ]);
        }
        
        \Log::info('All request data:', $request->all());
        \Log::info('========== END DEBUG ==========');

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'image' => 'nullable',
            'remove_image' => 'sometimes|boolean',
            'order' => 'sometimes|integer',
            'is_active' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            \Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->all();
            
            // Log the incoming data for debugging
            \Log::info('Update request data for category ' . $id . ':', $data);
            
            // Convert boolean strings to actual booleans
            if (isset($data['is_active']) && is_string($data['is_active'])) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }
            
            if (isset($data['remove_image']) && is_string($data['remove_image'])) {
                $data['remove_image'] = filter_var($data['remove_image'], FILTER_VALIDATE_BOOLEAN);
            }
            
            // Generate slug if name changed but slug not provided
            if ($request->has('name') && !$request->has('slug')) {
                $data['slug'] = Str::slug($data['name']);
                
                // Make slug unique
                $count = 1;
                $originalSlug = $data['slug'];
                while (Category::where('slug', $data['slug'])->where('id', '!=', $id)->exists()) {
                    $data['slug'] = $originalSlug . '-' . $count++;
                }
            }
            
            // Handle image removal
            if ($request->has('remove_image') && $data['remove_image']) {
                \Log::info('Removing image for category ' . $id);
                // Delete old image if exists
                if ($category->image && Storage::disk('public')->exists($category->image)) {
                    Storage::disk('public')->delete($category->image);
                }
                $data['image'] = null;
            }
            // Handle new image upload
            elseif ($request->hasFile('image')) {
                \Log::info('Uploading new image for category ' . $id);
                
                // Check if file is valid
                if (!$request->file('image')->isValid()) {
                    \Log::error('Invalid image file uploaded:', [
                        'error' => $request->file('image')->getError(),
                        'error_message' => $request->file('image')->getErrorMessage()
                    ]);
                    return response()->json([
                        'errors' => ['image' => ['The uploaded file is not valid. Error: ' . $request->file('image')->getErrorMessage()]]
                    ], 422);
                }
                
                // Delete old image if exists
                if ($category->image && Storage::disk('public')->exists($category->image)) {
                    Storage::disk('public')->delete($category->image);
                }
                
                // Ensure the categories directory exists
                if (!Storage::disk('public')->exists('categories')) {
                    Storage::disk('public')->makeDirectory('categories');
                }
                
                // Store the image with a unique name
                $fileName = time() . '_' . Str::random(10) . '.' . $request->file('image')->getClientOriginalExtension();
                $path = $request->file('image')->storeAs('categories', $fileName, 'public');
                
                \Log::info('Image stored at path: ' . $path);
                
                // Verify storage
                if (Storage::disk('public')->exists($path)) {
                    $data['image'] = $path;
                    \Log::info('Image successfully stored and verified. Size: ' . Storage::disk('public')->size($path) . ' bytes');
                } else {
                    \Log::error('Image was not stored successfully');
                    return response()->json([
                        'errors' => ['image' => ['Failed to store image']]
                    ], 422);
                }
            }
            // If not removing image and not uploading new image, preserve existing image
            else {
                \Log::info('Preserving existing image for category ' . $id);
                // Explicitly remove image from data array to prevent overwriting
                unset($data['image']);
            }

            \Log::info('Final data for updating category ' . $id . ':', $data);

            $category->update($data);

            \Log::info('Category ' . $id . ' updated successfully. New image:', ['image' => $category->fresh()->image]);

            return response()->json([
                'message' => 'Category updated successfully',
                'category' => $category->fresh()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Category update failed:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'category_id' => $id,
                'data' => $data ?? []
            ]);
            
            return response()->json([
                'message' => 'Failed to update category: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $category = Category::findOrFail($id);

        // Manually check authorization using isAdmin() method
        $user = Auth::user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            \Log::info('Attempting to delete category ID: ' . $id);
            \Log::info('Category name: ' . $category->name);
            \Log::info('Number of products: ' . $category->products()->count());
            \Log::info('Number of subcategories: ' . $category->children()->count());

            // Move products to a default/uncategorized category or leave them orphaned
            $defaultCategoryId = 1; // Change this to your default category ID
            $defaultCategory = Category::find($defaultCategoryId);
            
            if ($category->products()->count() > 0 && $defaultCategory) {
                \Log::info('Moving ' . $category->products()->count() . ' products to default category...');
                
                // Update all products to belong to default category
                $category->products()->update(['category_id' => $defaultCategoryId]);
                \Log::info('Products moved successfully');
            } elseif ($category->products()->count() > 0 && !$defaultCategory) {
                \Log::warning('Category has ' . $category->products()->count() . ' products but no default category found. Products will be orphaned.');
                // Products will be left with category_id pointing to non-existent category
            }

            // Handle subcategories - move them to parent category or make them root categories
            if ($category->children()->count() > 0) {
                \Log::info('Category has ' . $category->children()->count() . ' subcategories');
                
                if ($category->parent_id) {
                    // If category has a parent, move subcategories to that parent
                    \Log::info('Moving subcategories to parent category ID: ' . $category->parent_id);
                    $category->children()->update(['parent_id' => $category->parent_id]);
                } else {
                    // If category is a root category, make subcategories root categories
                    \Log::info('Making subcategories root categories');
                    $category->children()->update(['parent_id' => null]);
                }
            }

            // Delete image if exists
            if ($category->image && Storage::disk('public')->exists($category->image)) {
                \Log::info('Deleting category image...');
                Storage::disk('public')->delete($category->image);
            }

            // Delete the category itself
            $category->delete();
            \Log::info('Category deleted successfully');

            return response()->json([
                'message' => 'Category deleted successfully',
                'moved_products_count' => $category->products()->count(),
                'moved_subcategories_count' => $category->children()->count()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Category deletion failed:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'category_id' => $id
            ]);
            
            return response()->json([
                'message' => 'Failed to delete category: ' . $e->getMessage()
            ], 500);
        }
    }
}