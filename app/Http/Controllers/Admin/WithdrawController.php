<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class WithdrawController extends Controller
{
    public $main_object_obj;
    public $main_obj_name;
    public $main_obj_title;

    public function __construct()
    {
        $this->main_object_obj = new Wallet();
        $this->main_obj_name = "withdraws";
        $this->main_obj_title = "Withdraws";
    }

    public function index()
    {
        if (request()->ajax()) {
            $cars =$this->main_object_obj->whereIn("is_withdraw", ['yes'])->where(['admin_status' => 'in_review'])->get();

            return DataTables::of($cars)
                ->addIndexColumn()
                ->addColumn('user_details', function ($row) {
                    $user = $row->user;
                    if(!empty($user)){
                        return '<div style="display: flex; align-items: center;">
                            <img  src="'.$user->profile_image .'" alt="Profile" style="border-radius: 50%; margin-right: 10px;width:40px;">
                            <div>
                                <strong>'. $user->name .'</strong><br>
                                <small style="color: gray;">'. $user->email .'</small>
                            </div>
                        </div>';
                    }
                    return "Deleted";
                })
                // ->addColumn('status', content: function ($row) {
                //     return get_generate_switch($row->status, $row->id, route('admin.users.update-status', $row->id));
                // })


                ->addColumn('action', function ($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            //'view' => route('admin.' . $this->main_obj_name . '.show', $row->id),

                        ]
                    ];
                    $extra = [];
                    if ($row->admin_status == "in_review" || $row->admin_status == "rejected") {
                        $extra[] = [
                            "url" => route('admin.' . $this->main_obj_name . '.edit', [$row->id]),
                            "btn_icon" => '<i class="fas fa-check-circle"></i>',
                            'title' => '',
                            "btn_class" => "btn btn-sm btn-outline-success waves-effect waves-light btnView mx-1",
                            "modal_id" => $row->id,
                            "btn_name" => '<i class="fas fa-check-circle"></i>',
                            "onclick" => 'changeHoststatus(this,"accepted");',
                            "data_id" => $row->id
                        ];
                    }
                    if ($row->admin_status == "in_review") {
                        $extra[] =
                            [
                                "url" => route('admin.' . $this->main_obj_name . '.edit', [$row->id]),
                                "btn_icon" => '<i class="fas fa-check-circle"></i>',
                                'title' => "",
                                "btn_class" => "btn btn-sm btn-outline-danger waves-effect waves-light btnView",
                                "modal_id" => $row->id,
                                "btn_name" => '<i class="fas fa-times-circle"></i>',
                                "onclick" => 'changeHoststatus(this,"rejected");',
                                "data_id" => $row->id
                            ];
                    }
                    return generate_actions_buttons($params,'withdraws', $extra);
                })

                ->rawColumns(['user_details', 'mobile', 'action'])
                ->make(true);
        }
        return view('admin.' . $this->main_obj_name . '.index', [
            'title' => $this->main_obj_title,
            'main_obj_name' => $this->main_obj_name,
            'breadcrumbs' => [
                $this->main_obj_title => route('admin.' . $this->main_obj_name . '.index'),
            ]
        ]);
    }
    public function show($id)
    {
        $data = $this->main_object_obj->where(['id' => $id])->first();
        if ($data) {
            return view('admin.' . $this->main_obj_name . '.view', [
                'title' => 'View ' . $this->main_obj_title,
                'data' => $data,
                  'breadcrumb' => [
                        $this->main_obj_title => route('admin.'.$this->main_obj_name.'.index'),
                         'View' => route('admin.' . $this->main_obj_name . '.show', $id)
                ],
                
            ]);
        }
        flash_session("error",$this->main_obj_title . '  not found');
        return redirect()->route('admin.' . $this->main_obj_name . '.index');
    }

    public function edit(Request $request, $id)
    {
        //$data = $this->category_obj->find($id);
        $data = $this->main_object_obj->find($id);

        return view('admin.' . $this->main_obj_name . '.edit', [
            'title' => "Edit Pending",
            'data' => $data,
            'breadcrumb' => [
                'Professionals' => route('admin.' . $this->main_obj_name . '.index')
            ],
        ])->with(compact('request'));
    }
    public function update(Request $request, $id)
    {
        $stories = null;
        $user_data = $request->user();
        $data = $this->main_object_obj->find($id);
        $request_data = $request->all();

        if ($request->action_type == "accepted") {
            $request_data['admin_status'] = "accpeted";
            
            

        } else {
            $request_data['admin_status'] = "rejected";
            
            if($data->user_id){
                $user = User::find($data->user_id);
                if(!empty($user)){
                    $user->wallet = $user->wallet + $data->amount;
                    $user->save();
                }
            }
        }
        unset($request_data['action_type']);
        unset($request_data['reject_reason']);

        $data->fill($request_data);
        $data->save();
        return redirect()->back();
    }
}
