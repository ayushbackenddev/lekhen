<?php

namespace App\Http\Controllers\Admin;

use App\Models\Content;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;

class ContentController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $users = Content::where('slug','=','privacy-policy')->where('type','normal')->get();
            return DataTables::of($users)
                ->addIndexColumn()
                ->addColumn('content', function($row) {
                    // Remove HTML tags and limit the content to 100 characters
                    return Str::limit(strip_tags($row->content), 100);
                })
                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'edit' => route('admin.contents.edit', $row->id),
                            'view' => route('admin.contents.show', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'contents');
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.contents.index', [
            'title' => "Contents",
            'breadcrumbs' => [
                'Contents' => route('admin.contents.index'),
            ]
        ]);
    }

    public function show(Content $content)
    {
        return view('admin.contents.show',  [
            'title' => "Content",
            'data' => $content,
            'breadcrumbs' => [
                'Content' => route('admin.contents.index'),
                'View' => route('admin.contents.show', $content->id),
            ]
        ]);
    }

    public function edit(Content $content)
    {
        return view('admin.contents.edit', [
            'title' => "Content",
            'data' => $content,
            'breadcrumbs' => [
                'Content' => route('admin.contents.index'),
                'edit' => route('admin.contents.edit', $content->id),
            ]
        ]);
    }

    public function update(Request $request, Content $content)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'required',
        ]);

        $content->title = $request->title;
        $content->content = $request->details;
        $content->save();
        flash_session('success', 'Content updated successfully.');
        if($content->id==2){
            return redirect()->back();
        }else{

            return redirect()->route('admin.contents.index');
        }
    }
}
