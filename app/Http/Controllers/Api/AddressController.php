<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($addresses);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'label' => 'required|string|max:50',
            'contact_name' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:20',
            'address_line_1' => 'required|string|max:500',
            'address_line_2' => 'nullable|string|max:500',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'postal_code' => 'required|string|max:20',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->all();
        $data['user_id'] = $request->user()->id;

        // If setting as default, unset other defaults
        if ($request->is_default) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address = Address::create($data);

        return response()->json([
            'message' => 'Address added successfully',
            'address' => $address
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $address = $request->user()->addresses()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'label' => 'sometimes|string|max:50',
            'contact_name' => 'sometimes|string|max:255',
            'contact_phone' => 'sometimes|string|max:20',
            'address_line_1' => 'sometimes|string|max:500',
            'address_line_2' => 'nullable|string|max:500',
            'city' => 'sometimes|string|max:100',
            'state' => 'sometimes|string|max:100',
            'country' => 'sometimes|string|max:100',
            'postal_code' => 'sometimes|string|max:20',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_default' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // If setting as default, unset other defaults
        if ($request->is_default && !$address->is_default) {
            $request->user()->addresses()->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $address->update($request->all());

        return response()->json([
            'message' => 'Address updated successfully',
            'address' => $address->fresh()
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $address = $request->user()->addresses()->findOrFail($id);

        // Check if address is used in any orders
        if ($address->orders()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete address that is used in orders'
            ], 400);
        }

        $address->delete();

        return response()->json(['message' => 'Address deleted successfully']);
    }

    public function setDefault(Request $request, $id)
    {
        $address = $request->user()->addresses()->findOrFail($id);

        // Unset other defaults
        $request->user()->addresses()->where('id', '!=', $id)->update(['is_default' => false]);

        $address->is_default = true;
        $address->save();

        return response()->json([
            'message' => 'Default address updated',
            'address' => $address
        ]);
    }

    public function validateAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address_line_1' => 'required|string',
            'city' => 'required|string',
            'postal_code' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Here you would typically call a geocoding service (like Google Maps)
        // to validate the address and get coordinates
        // For now, return a mock response

        return response()->json([
            'valid' => true,
            'normalized_address' => "{$request->address_line_1}, {$request->city}, {$request->postal_code}",
            'coordinates' => [
                'latitude' => 40.7128, // Mock coordinates
                'longitude' => -74.0060
            ]
        ]);
    }
}