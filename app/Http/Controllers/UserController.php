<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserMedia;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    /**
     * Show the application users.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::select('id','name','email')->where('role', Constants::ROLE_USER)->get();

            return Datatables::of($users)->addIndexColumn()
                ->addColumn('action', function($row){
                    $btn = '<a href="'.route('users.destroy', ["user" => $row['id']]).'" onclick="return ConfirmForDeleteUser()" class="btn btn-sm theme-color  delete-data"><i class="fa fa-trash"></i></a>'; 
                    
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('user.index');
    }

    public function searchImageByUser(){
        $user_id = request()->user_id;
        if($user_id){
            $userAsset = UserMedia::where('user_id',$user_id)->paginate(10);
        }else{
            $userAsset = UserMedia::paginate(10);
        }

        return  $userAsset;
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->back()->with('success', 'User has been deleted');
    }
}