<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LostAndFound;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LostAndFoundController extends Controller
{
    /**
     * Create a new lost and found item
     */
    public function create(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'location' => 'nullable|string|max:255',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'lat' => 'nullable|string',
                'lng' => 'nullable|string',
                'type' => 'required|in:lost,found',
                'reason' => 'nullable|string|max:255',
            ]);

            $validated['from_user_id'] = Auth::id();

            // Handle image upload
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('lost-and-found', 'public');
                $validated['image'] = $imagePath;
            }

            $lostAndFound = LostAndFound::create($validated);

            return response()->json([
                'status' => true,
                'message' => 'Lost and found item created successfully',
                'data' => $lostAndFound,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create lost and found item',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of lost and found items with pagination
     */
    public function listItems(Request $request)
    {
        try {
            $limit = (int) $request->get('limit', 15);
            $offset = (int) $request->get('offset', 0);
            $search = $request->get('search', '');

            $query = LostAndFound::query();

            if (!empty($search)) {
                $query->where('item_name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%');
            }

            $items = $query->with('user')
                ->orderBy('created_at', 'desc')
                ->skip($offset)
                ->take($limit)
                ->get();

            return response()->json([
                'status' => true,
                'message' => 'Lost and found items fetched successfully',
                'data' => $items,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch lost and found items',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get detail of a specific lost and found item
     */
    public function detail(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|exists:lost_and_founds,id',
            ]);

            $item = LostAndFound::with('user')->find($request->id);

            return response()->json([
                'status' => true,
                'message' => 'Lost and found item details fetched successfully',
                'data' => $item,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch lost and found item details',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a lost and found item
     */
    public function edit(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|exists:lost_and_founds,id',
                'item_name' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'location' => 'nullable|string|max:255',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'lat' => 'nullable|string',
                'lng' => 'nullable|string',
                'type' => 'required|in:lost,found',
                'reason' => 'nullable|string|max:255',
            ]);

            $lostAndFound = LostAndFound::find($request->id);

            // Check if user is the owner
            if ($lostAndFound->from_user_id !== Auth::id()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthorized to update this item',
                ], 403);
            }

            $updateData = $request->only([
                'item_name',
                'description',
                'location',
                'lat',
                'lng',
                'type',
                'reason',
            ]);

            // Handle image upload
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($lostAndFound->image && Storage::disk('public')->exists($lostAndFound->image)) {
                    Storage::disk('public')->delete($lostAndFound->image);
                }

                $imagePath = $request->file('image')->store('lost-and-found', 'public');
                $updateData['image'] = $imagePath;
            }

            $lostAndFound->update($updateData);

            return response()->json([
                'status' => true,
                'message' => 'Lost and found item updated successfully',
                'data' => $lostAndFound,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update lost and found item',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a lost and found item
     */
    public function delete(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|exists:lost_and_founds,id',
            ]);

            $lostAndFound = LostAndFound::find($request->id);

            // Check if user is the owner
            if ($lostAndFound->from_user_id !== Auth::id()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthorized to delete this item',
                ], 403);
            }

            // Delete image if exists
            if ($lostAndFound->image && Storage::disk('public')->exists($lostAndFound->image)) {
                Storage::disk('public')->delete($lostAndFound->image);
            }

            $lostAndFound->delete();

            return response()->json([
                'status' => true,
                'message' => 'Lost and found item deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete lost and found item',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's own lost and found items
     */
    public function myItems(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);

            $items = LostAndFound::where('from_user_id', Auth::id())
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'status' => true,
                'message' => 'Your lost and found items fetched successfully',
                'data' => $items,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch your lost and found items',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
