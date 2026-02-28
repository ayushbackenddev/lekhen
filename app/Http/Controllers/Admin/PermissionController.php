<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        if (request()->ajax()) {
            $permissions = Permission::get();
            return DataTables::of($permissions)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            // 'edit' => route('admin.permission.edit', $row->id),
                            // 'delete' => route('admin.permission.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'permission');
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.permissions.index', [
            'title' => "Permissions",
            'breadcrumbs' => [
                'Permission' => route('admin.permission.index'),
            ]
        ]);
    }

    public function create()
    {
        return view('admin.permissions.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'permission_name' => 'required|unique:permissions,name'
        ]);

        $permission = new Permission();
        $permission->name = $request->permission_name;
        $permission->guard_name = 'web';
        $permission->save();

        flash_session('success', 'Permission created successfully.');
        return redirect()->route('admin.permission.index');
    }

    public function edit($id)
    {
        $permission = Permission::findOrFail($id);
        return view('admin.permissions.edit', compact('permission'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name,' . $id
        ]);

        $permission = Permission::findOrFail($id);
        $permission->name = $request->name;
        $permission->save();

        return redirect()->route('admin.permission.index')->with('success', 'Permission updated successfully.');
    }

    public function destroy($id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();

        return redirect()->route('admin.permission.index')->with('success', 'Permission deleted successfully.');
    }
}
