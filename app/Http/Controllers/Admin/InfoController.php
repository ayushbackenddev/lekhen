<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\InfoSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class InfoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $banners = InfoSetting::select([
                'id',
                'info_icon',
                'title',
                'type',
                'description',
                'status'
            ]);

            return DataTables::of($banners)
                ->addIndexColumn()

                ->addColumn('info_icon', function ($row) {
                    return get_fancy_box_html($row->info_icon);
                })

                ->addColumn('description', function ($row) {
                    if (!$row->description) {
                        return '-';
                    }

                    return Str::limit(strip_tags($row->description), 200);
                })

                ->addColumn('status', function ($row) {
                    return get_generate_switch(
                        $row->status,
                        $row->id,
                        route('admin.info-settings.update-status', $row->id)
                    );
                })

                ->addColumn('action', function ($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.info-settings.edit', $row->id),
                            'delete' => route('admin.info-settings.destroy', $row->id),
                        ]
                    ];

                    return generate_actions_buttons($params, 'banners');
                })

                ->rawColumns(['info_icon', 'status', 'action'])
                ->make(true);
        }

        return view('admin.info-settings.index', [
            'title' => "Info Settings",
            'breadcrumbs' => [
                'Banners' => route('admin.info-settings.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.info-settings.create', [
            'title' => "Info Settings",
            'breadcrumbs' => [
                'Info Settings' => route('admin.info-settings.index'),
                'Create' => route('admin.info-settings.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if ($request->hasFile('info_icon')) {
            $imgPath = upload_file('info_icon', 'info_settings');
        }

        $info = new InfoSetting();
        $info->title = $request->title;
        $info->description = $request->description;
        $info->type = $request->type ?? "chat";
        $info->info_icon = $imgPath ?? null;
        $info->save();

        flash_session('success', 'Info created successfully.');
        return redirect()->route('admin.info-settings.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Banner $banner)
    {
        return view('admin.info-settings.show',  [
            'title' => "Banners",
            'data' => $banner,
            'breadcrumbs' => [
                'Banner' => route('admin.info-settings.index'),
                'View' => route('admin.info-settings.show', $banner->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request,$id)
    {
        $data = InfoSetting::find($id);
        return view('admin.info-settings.edit', [
            'title' => "Banner",
            'data' => $data,
            'breadcrumbs' => [
                'Info Setting' => route('admin.info-settings.index'),
                'edit' => route('admin.info-settings.edit', $data->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $data = InfoSetting::find($id);

        $data->title = $request->title;
        $data->description = $request->description;
        $data->type = $request->type;

        if ($request->hasFile('info_icon')) {
            $data->info_icon = upload_file('info_icon', 'info_settings');
        }

        $data->save();

        flash_session('success', 'Info Setting updated successfully.');
        return redirect()->route('admin.info-settings.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request,$id)
    {
         $data = InfoSetting::find($id);
        try {
            $data->delete();
            return response()->json([
                'success' => true,
                'message' => __('Info Setting has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete Info Setting: ') . $e->getMessage(),
            ], 500);
        }
    }

    // Update status
    public function updateStatus($id)
    {
        $data = InfoSetting::find($id);
        if ($data) {
            $data->update(['status' => (($data->status == 0) ? 1 : 0)]);
            $data->save();
            return response()->json(['success' => true, 'message' => 'Info Setting status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'Info Setting not found.']);
    }
}
