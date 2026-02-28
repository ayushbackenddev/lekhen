<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SubCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $subcategory = SubCategory::whereNull('deleted_at')->with('category')->orderBy('position', 'asc')->get();
            return DataTables::of($subcategory)
                ->addIndexColumn()
                ->setRowId(function ($row) {
                    return 'row_' . $row->id;
                })
                ->addColumn('subcategory_image', function($row) {
                    return get_fancy_box_html($row->subcategory_image);
                })
                ->addColumn('category_name', function ($row) {
                    return $row->category->category_name ?? '-';
                })
                ->addColumn('drag', function () {
                    return '<i class="bx bx-menu drag-handle" style="cursor: move;"></i>';
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.subcategory.edit', $row->id),
                            'delete' => route('admin.subcategory.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'subcategory');
                })
                ->rawColumns(['subcategory_image', 'drag', 'action'])
                ->make(true);
        }

        return view('admin.subcategory.index', [
            'title' => "Sub Category",
            'breadcrumbs' => [
                'Sub Category' => route('admin.subcategory.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Category::where('deleted_at', null)->get();

        return view('admin.subcategory.create', [
            'title' => "Sub Category",
            'breadcrumbs' => [
                'Sub Category' => route('admin.subcategory.index'),
                'Create' => route('admin.subcategory.create'),
            ],
            'categories' => $categories,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'subcategory_name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $exists = SubCategory::where('subcategory_name', $value)
                        ->where('category_id', $request->category_id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($exists) {
                        $fail('A subcategory with this name already exists in the selected category.');
                    }
                },
            ],
            'subcategory_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('subcategory_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('subcategory_image')) {
            $image = $request->file('subcategory_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/subcategory_image'), $imageName);
            $imgPath = 'uploads/subcategory_image/' . $imageName;
        }

        $subcategory = new SubCategory();
        $subcategory->category_id = $request->category_id;
        $subcategory->subcategory_name = $request->subcategory_name;
        $subcategory->subcategory_image = $imgPath;
        $subcategory->save();

        flash_session('success', 'SubCategory created successfully.');
        return redirect()->route('admin.subcategory.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(SubCategory $subcategory)
    {
        $categories = Category::where('deleted_at', null)->get();

        return view('admin.subcategory.show',  [
            'title' => "SubCategory",
            'data' => $subcategory,
            'categories' => $categories,
            'breadcrumbs' => [
                'SubCategory' => route('admin.subcategory.index'),
                'View' => route('admin.subcategory.show', $subcategory->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SubCategory $subcategory)
    {
        $categories = Category::where('deleted_at', null)->get();

        return view('admin.subcategory.edit', [
            'title' => "SubCaterory",
            'data' => $subcategory,
            'categories' => $categories,
            'breadcrumbs' => [
                'SubCaterory' => route('admin.subcategory.index'),
                'edit' => route('admin.subcategory.edit', $subcategory->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SubCategory $subcategory)
    {
        $request->validate([
            'category_id' => ['required'],
            'subcategory_name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($request, $subcategory) {
                    $exists = \App\Models\SubCategory::where('subcategory_name', $value)
                        ->where('category_id', $request->category_id)
                        ->where('id', '!=', $subcategory->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($exists) {
                        $fail('A subcategory with this name already exists under the selected category.');
                    }
                },
            ],
            'subcategory_image' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('subcategory_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('subcategory_image')) {
            $image = $request->file('subcategory_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/subcategory_image'), $imageName);
            $imgPath = 'uploads/subcategory_image/' . $imageName;

            $subcategory->subcategory_image = $imgPath;
        }

        if(!empty($request->subcategory_name)) {
            $subcategory->subcategory_name = $request->subcategory_name;
        }

        if(!empty($request->category_id)) {
            $subcategory->category_id = $request->category_id;
        }
        $subcategory->save();

        flash_session('success', 'Sub-Category updated successfully.');
        return redirect()->route('admin.subcategory.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SubCategory $subcategory)
    {
        try {
            $subcategory->delete();
            return response()->json([
                'success' => true,
                'message' => __('Sub-Category has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete interest: ') . $e->getMessage(),
            ], 500);
        }
    }

    public function reOrder(Request $request)
    {
        foreach ($request->order as $index => $id) {
            SubCategory::where('id', $id)->update([
                'position' => $index + 1
            ]);
        }

        return response()->json(['message' => 'Sub-Category order updated successfully.']);
    }
}
