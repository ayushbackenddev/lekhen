<?php

namespace App\Http\Controllers\Admin;

use App\Models\
{
    Order,
    User,
    UserSubscription,
    Wallet,
    Review
};

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\DataTables;

class UserController extends Controller
{
    // public function __construct()
    // {
    //     $this->middleware('permission:user_management.view')->only(['index', 'show']);
    //     $this->middleware('permission:user_management.create')->only(['create', 'store']);
    //     $this->middleware('permission:user_management.edit')->only(['edit']);
    //     $this->middleware('permission:user_management.update')->only(['update']);
    //     $this->middleware('permission:user_management.destroy')->only(['destroy']);
    // }

    public function index()
    {
        if (request()->ajax()) {
            if(auth()->user()->type=='sub-admin') {
                $user_type = auth()->user()->user_type;
                $users = User::where(['type' => 'user'])->where('user_type',$user_type)->orderBy('created_at','desc')->get();
            } else {
                $users = User::where(['type' => 'user'])->orderBy('created_at','desc')->get();
            }

            return DataTables::of($users)
                ->addIndexColumn()
                ->addColumn('profile_image', function($row) {
                    return get_fancy_box_html($row->profile_image);
                })
                ->addColumn('full_name', function($row) {
                    return $row->first_name .' '. $row->last_name;
                })

                ->addColumn('add_bid_product_switch', content: function($row) {
                    if($row->user_type == "2"){
                        return get_generate_bid_switch($row->is_add_bid_product, $row->id, route('admin.users.update-bid-status', $row->id));
                    }
                    return "";
                })
                // ->addColumn('mobile', function($row) {
                //     return $row->country_code.' '.$row->mobile;
                // })
                ->addColumn('status', content: function($row) {
                    return get_generate_switch($row->status, $row->id, route('admin.users.update-status', $row->id));

                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            // 'edit' => route('admin.users.edit', $row->id),
                            'view' => route('admin.users.show', $row->id),
                            'delete' => route('admin.users.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'users');
                })
                ->rawColumns(['profile_image', 'status', 'action','add_bid_product_switch'])
                ->make(true);
        }

        return view('admin.users.index', [
            'title' => "Users",
            'breadcrumbs' => [
                'Users' => route('admin.users.index'),
            ]
        ]);
    }

    public function create()
    {
        return view('admin.users.create', [
            'title' => "User",
            'breadcrumbs' => [
                'User' => route('admin.users.index'),
                'Create' => route('admin.users.create'),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->whereNull('deleted_at')],
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
        ]);
        flash_session('success', 'User created successfully.');
        return redirect()->route('admin.users.index');
    }

    public function show(User $user)
    {
        return view('admin.users.show',  [
            'title' => "User",
            'data' => $user,
            'breadcrumbs' => [
                'User' => route('admin.users.index'),
                'View' => route('admin.users.show', $user->id),
            ]
        ]);
    }

    public function updateStatus($id)
    {
        $user = User::find($id);
        if ($user) {
            $user->update(['status' => ($user->status == "inactive") ? "active" : "inactive"]);
            $user->save();
            return response()->json(['success' => true, 'message' => 'User status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'User not found.']);
    }
    public function updateBidStatus($id)
    {
        $user = User::find($id);
        if ($user) {
            $user->update(['is_add_bid_product' => ($user->is_add_bid_product == "no") ? "yes" : "no"]);
            $user->save();
            return response()->json(['success' => true, 'message' => 'User bid product status updated successfully.']);
        }
        return response()->json(['success' => false, 'message' => 'User not found.']);
    }


    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'title' => "User",
            'data' => $user,
            'breadcrumbs' => [
                'User' => route('admin.users.index'),
                'edit' => route('admin.users.edit', $user->id),
            ]
        ]);
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();
        flash_session('success', 'User updated successfully.');
        return redirect()->route('admin.users.index');
    }

    public function destroy(User $user)
    {
        try {
            // 1️⃣ Rename the email before deleting (to allow reuse)
            if ($user->email) {
                $suffix = '+deleted_' . time() . '_' . $user->id;
                $user->email = $user->email . $suffix;
                $user->save();
            }

            // 2️⃣ Soft delete the user
            $user->delete();

            return response()->json([
                'success' => true,
                'message' => __('User has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete user: ') . $e->getMessage(),
            ], 500);
        }
    }

    public function subscriptions($id)
    {
        $data = UserSubscription::where('user_id', $id);

        return DataTables::of($data)
            ->addIndexColumn()
            ->editColumn('status', fn($row) => get_badge_html($row->status))
            ->make(true);
    }

    public function wallet($id)
    {
        $data = Wallet::where('user_id', $id);

        return DataTables::of($data)
            ->addIndexColumn()
            ->make(true);
    }

    public function orders($id)
    {
        $data = Order::where('user_id', $id);

        return DataTables::of($data)
            ->addIndexColumn()
            ->make(true);
    }

    public function ratingReview($id)
    {
        $data = Review::with('user')->where('review_to', $id)->whereNull('deleted_at');

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('name', function ($row) {
                return ($row->user->first_name.' '.$row->user->last_name) ?? '-';
            })
            ->editColumn('rating', function ($row) {
                return number_format($row->rating, 1);
            })
            ->make(true);
    }
}
