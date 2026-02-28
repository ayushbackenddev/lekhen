<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Interest;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class InterestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $interests = Interest::get();
            return DataTables::of($interests)
                ->addIndexColumn()
                ->addColumn('image', function($row) {
                    return get_fancy_box_html($row->image);
                })
                ->addColumn('status', content: function($row) {
                    return get_check_status($row->status, $row->id, route('admin.interests.update-status', $row->id));
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.interests.edit', $row->id),
                            'delete' => route('admin.interests.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'interests');
                })
                ->rawColumns(['image', 'status', 'action'])
                ->make(true);
        }

        return view('admin.interests.index', [
            'title' => "Interests",
            'breadcrumbs' => [
                'Interests' => route('admin.interests.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.interests.create', [
            'title' => "Interests",
            'breadcrumbs' => [
                'Interest' => route('admin.interests.index'),
                'Create' => route('admin.interests.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255',
                function ($attribute, $value, $fail) {
                    $exists = Interest::where('name', $value)->whereNull('deleted_at')->exists();
                    if ($exists) {
                        $fail('An interest with this name already exists.');
                    }
                },
            ],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/interest_images'), $imageName);
            $imgPath = 'uploads/interest_images/' . $imageName;
        }

        $interest = new Interest();
        $interest->name = $request->name;
        $interest->image = $imgPath;
        $interest->save();

        flash_session('success', 'Interest created successfully.');
        return redirect()->route('admin.interests.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Interest $interest)
    {
        return view('admin.interests.show',  [
            'title' => "Interests",
            'data' => $interest,
            'breadcrumbs' => [
                'User' => route('admin.interests.index'),
                'View' => route('admin.interests.show', $interest->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Interest $interest)
    {
        return view('admin.interests.edit', [
            'title' => "Interest",
            'data' => $interest,
            'breadcrumbs' => [
                'Interest' => route('admin.interests.index'),
                'edit' => route('admin.interests.edit', $interest->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Interest $interest)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($interest) {
                    $exists = Interest::where('name', $value)
                        ->where('id', '!=', $interest->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($exists) {
                        $fail('An interest with this name already exists.');
                    }
                },
            ],
            'image' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if(!empty($request->name)) {
            $interest->name = $request->name;
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/interest_images'), $imageName);
            $imgPath = 'uploads/interest_images/' . $imageName;
            $interest->image = $imgPath;
        }

        $interest->save();

        flash_session('success', 'Interest updated successfully.');
        return redirect()->route('admin.interests.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Interest $interest)
    {
        try {
            $interest->delete();
            return response()->json([
                'success' => true,
                'message' => __('Interest has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete interest: ') . $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus($id)
    {
        $interest = Interest::find($id);
        if ($interest) {
            $interest->update(['status' => ($interest->status == 0) ? 1 : 0]);
            $interest->save();
            return response()->json(['success' => true, 'message' => 'Interest status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'Interest not found.']);
    }
}
