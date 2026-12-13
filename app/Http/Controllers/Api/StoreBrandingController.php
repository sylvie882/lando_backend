<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;

class StoreBrandingController extends Controller
{
    public function show()
    {
        $path = null;
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $extension) {
            $candidate = 'store/logo.' . $extension;
            if (Storage::disk('public')->exists($candidate)) { $path = $candidate; break; }
        }
        return response()->json([
            'success' => true,
            'logo_url' => $path ? Storage::disk('public')->url($path) . '?v=' . Storage::disk('public')->lastModified($path) : null,
        ]);
    }

    public function upload(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Admin access required.'], 403);
        }

        $request->validate([
            'logo' => 'required|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $file = $request->file('logo');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'store/logo.' . $extension;

        foreach (['png', 'jpg', 'jpeg', 'webp'] as $oldExtension) {
            Storage::disk('public')->delete('store/logo.' . $oldExtension);
        }

        $stored = $file->storeAs('store', 'logo.' . $extension, 'public');

        return response()->json([
            'success' => true,
            'message' => 'Store logo updated successfully.',
            'logo_url' => Storage::disk('public')->url($stored) . '?v=' . now()->timestamp,
        ]);
    }

    public function destroy(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Admin access required.'], 403);
        }

        foreach (['png', 'jpg', 'jpeg', 'webp'] as $extension) {
            Storage::disk('public')->delete('store/logo.' . $extension);
        }

        return response()->json(['success' => true, 'message' => 'Store logo removed.']);
    }
}
