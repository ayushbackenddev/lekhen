<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $subscription = Subscription::get();
            return DataTables::of($subscription)
                ->addIndexColumn()
                ->addColumn('image', function($row) {
                    return get_fancy_box_html($row->image);
                })
                ->addColumn('price', function($row) {
                    return '$' . $row->price;
                })
                ->addColumn('period_of_time', function($row) {
                    return $row->period_of_time . '/' . 'Months';
                })
                ->addColumn('plan_type', function($row) {
                    if($row->plan_type == 1) {
                        $plan_type = 'Free';
                    } elseif($row->plan_type == 2) {
                        $plan_type = 'Community';
                    } else {
                        $plan_type = 'Business';
                    }
                    return $plan_type;
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.subscription.edit', $row->id),
                            'delete' => route('admin.subscription.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'subscription');
                })
                ->rawColumns(['image', 'action'])
                ->make(true);
        }

        return view('admin.subscription.index', [
            'title' => "Subscription",
            'breadcrumbs' => [
                'Subscription' => route('admin.subscription.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.subscription.create', [
            'title' => "Subscription",
            'breadcrumbs' => [
                'Subscription' => route('admin.subscription.index'),
                'Create' => route('admin.subscription.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required'],
            'period_of_time' => ['required'],
            'detail' => ['required'],
            'plan_type' => ['required'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        $subscription = new Subscription();
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/subscription_image'), $imageName);
            $imgPath = 'uploads/subscription_image/' . $imageName;

            $subscription->image = $imgPath;
        }
        $subscription->name = $request->name;
        $subscription->price = $request->price;
        $subscription->period_of_time = $request->period_of_time; // numeric
        $subscription->details = $request->detail;
        $subscription->plan_type = $request->plan_type; // 1:free, 2:community, 3:business
        $subscription->save();

        flash_session('success', 'Subscription created successfully.');
        return redirect()->route('admin.subscription.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Subscription $subscription)
    {
        return view('admin.subscription.show',  [
            'title' => "Subscription",
            'data' => $subscription,
            'breadcrumbs' => [
                'Subscription' => route('admin.subscription.index'),
                'View' => route('admin.subscription.show', $subscription->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Subscription $subscription)
    {
        return view('admin.subscription.edit', [
            'title' => "Subscription",
            'data' => $subscription,
            'breadcrumbs' => [
                'Subscription' => route('admin.subscription.index'),
                'edit' => route('admin.subscription.edit', $subscription->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Subscription $subscription)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (is_array($request->file('image'))) {
            return ResponseHelper::send(400, 'Only one image can be allowed to upload.');
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/subscription_image'), $imageName);
            $imgPath = 'uploads/subscription_image/' . $imageName;
            $subscription->image = $imgPath;
        }

        if(!empty($request->name)) {
            $subscription->name = $request->name;
        }
        if(!empty($request->price)) {
            $subscription->price = $request->price;
        }
        if(!empty($request->period_of_time)) {
            $subscription->period_of_time = $request->period_of_time;
        }
        if(!empty($request->detail)) {
            $subscription->details = $request->detail;
        }
        if(!empty($request->plan_type)) {
            $subscription->plan_type = $request->plan_type;
        }
        $subscription->save();

        flash_session('success', 'Subscription updated successfully.');
        return redirect()->route('admin.subscription.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subscription $subscription)
    {
        try {
            $subscription->delete();
            return response()->json([
                'success' => true,
                'message' => __('Subscription has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete interest: ') . $e->getMessage(),
            ], 500);
        }
    }
}
