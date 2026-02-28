<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class BannerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $banners = Banner::get();
            return DataTables::of($banners)
                ->addIndexColumn()
                ->addColumn('banner_image', function($row) {
                    return get_fancy_box_html($row->banner_image);
                })
                ->addColumn('status', content: function($row) {
                    return get_check_status($row->status, $row->id, route('admin.banners.update-status', $row->id));
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.banners.edit', $row->id),
                            'delete' => route('admin.banners.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'banners');
                })
                ->rawColumns(['banner_image', 'status', 'action'])
                ->make(true);
        }

        return view('admin.banners.index', [
            'title' => "Banners",
            'breadcrumbs' => [
                'Banners' => route('admin.banners.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.banners.create', [
            'title' => "Banners",
            'breadcrumbs' => [
                'Banner' => route('admin.banners.index'),
                'Create' => route('admin.banners.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'url' => ['required', 'url', 'max:255'],
            'banner_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('banner_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('banner_image')) {
            $image = $request->file('banner_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/banner_images'), $imageName);
            $imgPath = 'uploads/banner_images/' . $imageName;
        }

        $banner = new Banner();
        $banner->url = $request->url;
        $banner->banner_image = $imgPath;
        $banner->save();

        flash_session('success', 'Banner created successfully.');
        return redirect()->route('admin.banners.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Banner $banner)
    {
        return view('admin.banners.show',  [
            'title' => "Banners",
            'data' => $banner,
            'breadcrumbs' => [
                'Banner' => route('admin.banners.index'),
                'View' => route('admin.banners.show', $banner->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Banner $banner)
    {
        return view('admin.banners.edit', [
            'title' => "Banner",
            'data' => $banner,
            'breadcrumbs' => [
                'Banner' => route('admin.banners.index'),
                'edit' => route('admin.banners.edit', $banner->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Banner $banner)
    {
        $request->validate([
            'url' => ['required', 'string', 'max:255'],
            'banner_image' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('banner_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        $banner->url = $request->url;

        if ($request->hasFile('banner_image')) {
            $image = $request->file('banner_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/banner_images'), $imageName);
            $imgPath = 'uploads/banner_images/' . $imageName;

            $banner->banner_image = $imgPath;
        }
        $banner->save();

        flash_session('success', 'Banner updated successfully.');
        return redirect()->route('admin.banners.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Banner $banner)
    {
        try {
            $banner->delete();
            return response()->json([
                'success' => true,
                'message' => __('Banner has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete banner: ') . $e->getMessage(),
            ], 500);
        }
    }

    // Update status
    public function updateStatus($id)
    {
        $banner = Banner::find($id);
        if ($banner) {
            $banner->update(['status' => (($banner->status == 0) ? 1 : 0)]);
            $banner->save();
            return response()->json(['success' => true, 'message' => 'Banner status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'Banner not found.']);
    }
}
