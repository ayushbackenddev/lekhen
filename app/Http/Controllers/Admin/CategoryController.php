<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            // $category = Category::get();
            $category = Category::whereNull('deleted_at')->orderBy('position', 'asc')->get();
            return DataTables::of($category)
                ->addIndexColumn()
                ->setRowId(function ($row) {
                    return 'row_' . $row->id;
                })
                ->addColumn('category_image', function($row) {
                    return get_fancy_box_html($row->category_image);
                })
                ->addColumn('drag', function () {
                    return '<i class="bx bx-menu drag-handle" style="cursor: move;"></i>';
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.category.edit', $row->id),
                            'delete' => route('admin.category.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'category');
                })
                ->rawColumns(['category_image', 'drag', 'action'])
                ->make(true);
        }

        return view('admin.category.index', [
            'title' => "Category",
            'breadcrumbs' => [
                'Category' => route('admin.category.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.category.create', [
            'title' => "Category",
            'breadcrumbs' => [
                'Category' => route('admin.category.index'),
                'Create' => route('admin.category.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category_name' => ['required', 'string', 'max:255',
                function ($attribute, $value, $fail) {
                    $exists = Category::where('category_name', $value)->whereNull('deleted_at')->exists();
                    if ($exists) {
                        $fail('An category with this name already exists.');
                    }
                },
            ],
            'category_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('category_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        $category = new Category();
        $category->category_name = $request->category_name;

        if ($request->hasFile('category_image')) {
            $image = $request->file('category_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/category_image'), $imageName);
            $imgPath = 'uploads/category_image/' . $imageName;

            $category->category_image = $imgPath;
        }
        $category->save();

        flash_session('success', 'Category created successfully.');
        return redirect()->route('admin.category.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        return view('admin.category.show',  [
            'title' => "Category",
            'data' => $category,
            'breadcrumbs' => [
                'Category' => route('admin.category.index'),
                'View' => route('admin.category.show', $category->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        return view('admin.category.edit', [
            'title' => "Caterory",
            'data' => $category,
            'breadcrumbs' => [
                'Caterory' => route('admin.category.index'),
                'edit' => route('admin.category.edit', $category->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'category_name' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($category) {
                    $exists = Category::where('category_name', $value)
                        ->where('id', '!=', $category->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($exists) {
                        $fail('A category with this name already exists.');
                    }
                },
            ],
            'category_image' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('category_image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('category_image')) {
            $image = $request->file('category_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/category_image'), $imageName);
            $imgPath = 'uploads/category_image/' . $imageName;
            $category->category_image = $imgPath;
        }

        if(!empty($request->category_name)) {
            $category->category_name = $request->category_name;
        }
        $category->save();

        flash_session('success', 'Category updated successfully.');
        return redirect()->route('admin.category.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        try {
            $category->delete();
            return response()->json([
                'success' => true,
                'message' => __('Category has been successfully deleted.'),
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
            Category::where('id', $id)->update([
                'position' => $index + 1
            ]);
        }

        return response()->json(['message' => 'Category order updated successfully.']);
    }
}
