<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Utils\Constants;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class AdminsController extends Controller
{
    /**
     * Show the application admins.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $current_user = Auth::user();
        if ($request->ajax()) {
            $data = User::select('id','name','email')
                ->where('role', Constants::ROLE_ADMIN)
                ->get();
            return Datatables::of($data)->addIndexColumn()
                ->addColumn('action', function($row) use ($current_user){
                    if($current_user->id !== $row['id']){
                        $btn = '<a href="'.route('users.destroy', ["user" => $row['id']]).'" onclick="return ConfirmForDeleteUser()" class="btn btn-sm theme-color  delete-data"><i class="fa fa-trash"></i></a>';
                        return $btn;
                    }
                    return null;                   
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('user.admins');
    }
    
    public function store(Request $request){
       $request->validate([
            'email'=>'required|email|unique:users',
            'password' => 'required|confirmed|min:6'
        ]);
        
        $admin_name = $request->input(Constants::USER_NAME);
        $admin_email = $request->input(Constants::USER_EMAIL);
        $admin_password = $request->input(Constants::USER_PASSWORD); 
        $admin_role = Constants::ROLE_ADMIN; 

        // Admin store 
        try{
            User::create([
                'name'=>$admin_name,
                'email'=> $admin_email,
                'password'=>bcrypt($admin_password),
                'role'=> $admin_role 
            ]);

        }catch(Exception $e){
            return redirect()->back()->with('error',$e->getMessage());
        }

        return redirect()->back()->with('success','Admin saved successfully!'); 
    }
}