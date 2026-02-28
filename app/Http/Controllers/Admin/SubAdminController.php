<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class SubAdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $subAdmins = User::where(['type' => 'sub-admin'])->with('permissions')->orderBy('created_at','desc')->get();
            return DataTables::of($subAdmins)
                ->addIndexColumn()
                // ->addColumn('profile_image', function($row) {
                //     return get_fancy_box_html($row->profile_image);
                // })
                ->addColumn('status', content: function($row) {
                    return get_generate_switch($row->status, $row->id, route('admin.sub-admin.update-status', $row->id));

                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.sub-admin.edit', $row->id),
                            // 'view' => route('admin.sub-admin.show', $row->id),
                            'delete' => route('admin.sub-admin.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'sub-admin');
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('admin.subadmin.index', [
            'title' => "Sub Admin",
            'breadcrumbs' => [
                'Sub-Admin' => route('admin.sub-admin.index'),
            ]
        ]);
    }

    public function create()
    {
        $permissions = Permission::all();

        $grouped = $permissions->groupBy(function ($perm) {
            return explode('.', $perm->name)[0]; // Module name
        });
        $userPermissions = [];

        return view('admin.subadmin.create', [
            'title' => "Sub Admin",
            'grouped' => $grouped,
            'userPermissions' => $userPermissions,
            'breadcrumbs' => [
                'Sub Admin' => route('admin.sub-admin.index'),
                'Create' => route('admin.sub-admin.create'),
            ]
        ]);
    }

    // Create Sub-Admin API
    public function store(Request $request)
    {
        $request->validate([
            'first_name'    => 'required|string|max:100',
            'last_name'     => 'required|string|max:100',
            'email'         => 'required|email|unique:users,email',
            'password'      => 'required|min:6',
            'permissions'   => 'required|array',
            'plan'          => 'required',
        ]);

        $user = new User();
        $user->first_name = $request->first_name;
        $user->last_name = $request->last_name;
        $user->email = $request->email;
        $user->password = $request->password;
        $user->type = 'sub-admin';
        $user->status = 'active';
        $user->user_type = $request->plan;
        $user->save();

        // Direct permission assignment (no role)
        $user->givePermissionTo($request->permissions ?? []);

        flash_session('success', 'Sub-Admin created successfully.');
        return redirect()->route('admin.sub-admin.index');
    }

    // public function show(User $user)
    // {
    //     return view('admin.subadmin.show',  [
    //         'title' => "Sub Admin",
    //         'data' => $user,
    //         'breadcrumbs' => [
    //             'Sub Admin' => route('admin.sub-admin.index'),
    //             'View' => route('admin.sub-admin.show', $user->id),
    //         ]
    //     ]);
    // }

    public function updateStatus($id)
    {
        $user = User::find($id);
        if ($user) {
            $user->update(['status' => ($user->status == "inactive") ? "active" : "inactive"]);
            $user->save();
            return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'User not found.']);
    }

    public function edit($userId, User $user)
    {
        $permissions = \Spatie\Permission\Models\Permission::all();

        $grouped = $permissions->groupBy(function ($perm) {
            return explode('.', $perm->name)[0];
        });

        $userData = User::where('id',$userId)->first();
        $userPermissions = $userData->permissions->pluck('name')->toArray();

        return view('admin.subadmin.edit', [
            'title' => "Sub Admin",
            'user' => $user,
            'grouped' => $grouped,
            'userId' => $userId,
            'data' => $userData,
            'userPermissions' => $userPermissions,
            'breadcrumbs' => [
                'Sub Admin' => route('admin.sub-admin.index'),
                'edit' => route('admin.sub-admin.edit', $userId),
            ]
        ]);
    }

    // Update SubAdmin & it's Permissions
    public function update(Request $request, $id)
    {
        $request->validate([
            'permissions' => 'required|array',
        ]);

        // dd($request->all());

        $user = User::findOrFail($id);
        if(!empty($request->first_name))
        {
            $user->first_name = $request->first_name;
        }
        if(!empty($request->last_name))
        {
            $user->last_name = $request->last_name;
        }
        if(!empty($request->email))
        {
            $user->email = $request->email;
        }
        if(!empty($request->password))
        {
            $user->password = $request->password;
        }
        if(!empty($request->plan))
        {
            $user->user_type = $request->plan;
        }
        $user->save();

        // Sync permissions (remove old, assign new)
        $user->syncPermissions($request->permissions ?? []);

        flash_session('success', 'Sub-Admin updated successfully.');
        return redirect()->route('admin.sub-admin.index');
    }

    // Delete SubAdmin
    public function destroy($id)
    {
        try {
            $subAdmin = User::where('id',$id)->first();
            $subAdmin->delete();
            return response()->json([
                'success' => true,
                'message' => __('Sub-admin has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete sub-admin : ') . $e->getMessage(),
            ], 500);
        }
    }
}
