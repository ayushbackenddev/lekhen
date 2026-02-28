<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderCancelReason;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $orderCancelReason = OrderCancelReason::select(['id', 'reason']);
            return DataTables::of($orderCancelReason)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.order-cancel-reason.edit', $row->id),
                            'delete' => route('admin.order-cancel-reason.destroy', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'banners');
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.orderCancelReason.index', [
            'title' => "Order Cancel Reason List",
            'breadcrumbs' => [
                'Order Cancel Reason' => route('admin.order-cancel-reason.index'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.orderCancelReason.create', [
            'title' => "Order Cancel Reason",
            'breadcrumbs' => [
                'Order Cancel Reason Add' => route('admin.order-cancel-reason.index'),
                'Create' => route('admin.order-cancel-reason.create'),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $cancelReason = new OrderCancelReason();
        $cancelReason->reason = $request->reason;
        $cancelReason->save();

        flash_session('success', 'Reason added successfully.');
        return redirect()->route('admin.order-cancel-reason.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(OrderCancelReason $orderCancelReason)
    {
        return view('admin.orderCancelReason.show',  [
            'title' => "Order Cancel Reason",
            'data' => $orderCancelReason,
            'breadcrumbs' => [
                'Order Cancel Reason Show' => route('admin.order-cancel-reason.index'),
                'View' => route('admin.order-cancel-reason.show', $orderCancelReason->id),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request,$id)
    {
        $data = OrderCancelReason::find($id);
        return view('admin.orderCancelReason.edit', [
            'title' => "Order Cancel Reason",
            'data' => $data,
            'breadcrumbs' => [
                'Order Cancel Reason Edit' => route('admin.order-cancel-reason.index'),
                'edit' => route('admin.order-cancel-reason.edit', $data->id),
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $data = OrderCancelReason::find($id);

        $data->reason = $request->reason;
        $data->save();

        flash_session('success', 'Order cancel reason updated successfully.');
        return redirect()->route('admin.order-cancel-reason.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request,$id)
    {
         $data = OrderCancelReason::find($id);
        try {
            $data->delete();
            return response()->json([
                'success' => true,
                'message' => __('Cancel Reason has been successfully deleted.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to delete Cancel Reason: ') . $e->getMessage(),
            ], 500);
        }
    }
}
