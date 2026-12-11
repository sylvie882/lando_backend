<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class Banner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'image',
        'mobile_image',
        'button_text',
        'button_link',
        'order',
        'is_active',
        'start_date',
        'end_date',
        'type',
        'category_slug',
        'target_audience',
        'attributes',
        'clicks',
        'impressions',
        'conversions'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'target_audience' => 'array',
        'attributes' => 'array',
        'clicks' => 'integer',
        'impressions' => 'integer',
        'conversions' => 'integer'
    ];

    protected $appends = ['image_url', 'mobile_image_url', 'status', 'ctr', 'conversion_rate'];

    /**
     * Get image URL attribute
     */
    public function getImageUrlAttribute()
    {
        // Check if image path exists
        if (!$this->image || empty(trim($this->image))) {
            // Return external placeholder
            return $this->generatePlaceholder('Desktop Banner', '1200x400');
        }
        
        try {
            $imagePath = ltrim($this->image, '/');
            
            if (Storage::disk('public')->exists($imagePath)) {
                return Storage::url($imagePath);
            } else {
                // Log that file doesn't exist in storage
                Log::warning('Image file not found in storage: ' . $imagePath . ' for banner ID: ' . $this->id);
                return $this->generatePlaceholder('Desktop Banner', '1200x400');
            }
        } catch (\Exception $e) {
            Log::error('Error getting image URL for banner ID ' . $this->id . ': ' . $e->getMessage());
            return $this->generatePlaceholder('Desktop Banner', '1200x400');
        }
    }

    /**
     * Get mobile image URL attribute
     */
    public function getMobileImageUrlAttribute()
    {
        // Check if mobile image exists
        if ($this->mobile_image && !empty(trim($this->mobile_image))) {
            try {
                $mobileImagePath = ltrim($this->mobile_image, '/');
                
                if (Storage::disk('public')->exists($mobileImagePath)) {
                    return Storage::url($mobileImagePath);
                } else {
                    // Log that mobile file doesn't exist
                    Log::warning('Mobile image file not found in storage: ' . $mobileImagePath . ' for banner ID: ' . $this->id);
                    // Fall through to use desktop image or placeholder
                }
            } catch (\Exception $e) {
                Log::error('Error getting mobile image URL for banner ID ' . $this->id . ': ' . $e->getMessage());
                // Fall through to use desktop image or placeholder
            }
        }
        
        // Fallback to desktop image if available
        if ($this->image && !empty(trim($this->image))) {
            return $this->getImageUrlAttribute(); // Call the method directly, not the attribute
        }
        
        // Return external placeholder
        return $this->generatePlaceholder('Mobile Banner', '768x1024');
    }

    /**
     * Generate placeholder image URL
     */
    private function generatePlaceholder($text, $size)
    {
        list($width, $height) = explode('x', $size);
        $backgroundColor = 'f0f0f0';
        $textColor = '666666';
        
        // Use external placeholder service
        return "https://via.placeholder.com/{$width}x{$height}/{$backgroundColor}/{$textColor}?text=" . urlencode($text);
    }

    /**
     * Scope for active banners
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')
                  ->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Scope for homepage banners
     */
    public function scopeHomepage($query)
    {
        return $query->where('type', 'homepage');
    }

    /**
     * Increment click count
     */
    public function incrementClick()
    {
        $this->clicks++;
        $this->save();
    }

    /**
     * Increment impression count
     */
    public function incrementImpression()
    {
        $this->impressions++;
        $this->save();
    }

    /**
     * Increment conversion count
     */
    public function incrementConversion()
    {
        $this->conversions++;
        $this->save();
    }

    /**
     * Check if banner is currently active
     */
    public function isCurrentlyActive()
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->start_date && now()->lt($this->start_date)) {
            return false;
        }

        if ($this->end_date && now()->gt($this->end_date)) {
            return false;
        }

        return true;
    }

    /**
     * Get CTR (Click-Through Rate)
     */
    public function getCtrAttribute()
    {
        if ($this->impressions === 0) {
            return 0;
        }
        
        return round(($this->clicks / $this->impressions) * 100, 2);
    }

    /**
     * Get conversion rate
     */
    public function getConversionRateAttribute()
    {
        if ($this->clicks === 0) {
            return 0;
        }
        
        return round(($this->conversions / $this->clicks) * 100, 2);
    }

    /**
     * Get banner status
     */
    public function getStatusAttribute()
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->start_date && now()->lt($this->start_date)) {
            return 'scheduled';
        }

        if ($this->end_date && now()->gt($this->end_date)) {
            return 'expired';
        }

        return 'active';
    }

    /**
     * Check if banner has image
     */
    public function hasImage()
    {
        return !empty($this->image) && Storage::disk('public')->exists(ltrim($this->image, '/'));
    }

    /**
     * Check if banner has mobile image
     */
    public function hasMobileImage()
    {
        return !empty($this->mobile_image) && Storage::disk('public')->exists(ltrim($this->mobile_image, '/'));
    }
}