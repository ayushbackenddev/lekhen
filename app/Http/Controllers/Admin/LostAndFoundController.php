<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\LostAndFound;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

class LostAndFoundController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $items = LostAndFound::with('user')->orderBy('created_at', 'desc')->get();

            return DataTables::of($items)
                ->addIndexColumn()
                ->addColumn('image', function ($row) {
                    return get_fancy_box_html($row->image);
                })
                ->addColumn('description', function ($row) {
                    return $row->description ? Str::limit($row->description, 80) : '-';
                })
                ->addColumn('lat', function ($row) {
                    return $row->lat ?? '-';
                })
                ->addColumn('lng', function ($row) {
                    return $row->lng ?? '-';
                })
                ->addColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('user', function ($row) {
                    return $row->user ? ($row->user->first_name . ' ' . $row->user->last_name) : '-';
                })
                ->addColumn('action', function ($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'view' => route('admin.lost-and-found.show', $row->id),
                            'delete' => route('admin.lost-and-found.destroy', $row->id),
                        ]
                    ];

                    return generate_actions_buttons($params, 'lost-and-found');
                })
                ->rawColumns(['image', 'action'])
                ->make(true);
        }

        return view('admin.lost-and-found.index', [
            'title' => "Lost And Found",
            'breadcrumbs' => [
                'Lost And Found' => route('admin.lost-and-found.index'),
            ]
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(LostAndFound $lostAndFound)
    {
        return view('admin.lost-and-found.show', [
            'title' => "Lost And Found",
            'data' => $lostAndFound,
            'breadcrumbs' => [
                'Lost And Found' => route('admin.lost-and-found.index'),
                'View' => route('admin.lost-and-found.show', $lostAndFound->id),
            ]
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LostAndFound $lostAndFound)
    {
        try {
            // delete image file if exists
            if ($lostAndFound->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($lostAndFound->getRawOriginal('image'))) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($lostAndFound->getRawOriginal('image'));
            }

            $lostAndFound->delete();

            return response()->json([
                'success' => true,
                'message' => __('Lost and found item has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete item: ') . $e->getMessage(),
            ], 500);
        }
    }
}
