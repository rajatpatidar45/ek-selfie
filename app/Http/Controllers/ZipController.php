<?php

namespace App\Http\Controllers;

use App\Jobs\CreateZipJob;
use App\Models\ImageZip;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Yajra\DataTables\Facades\DataTables;

class ZipController extends Controller
{
    public function dispatchZipCreation()
    {       
       $start_date = request()->input(Constants::START_DATE);
       $end_date = request()->input(Constants::END_DATE);
       $user_id = request()->input(Constants::SEARCH_USER_ID);
       CreateZipJob::dispatch($start_date, $end_date,$user_id);
       return redirect()->back()->with('success',"Zip is preparing you can download it from the Images Zip page");
    }

    public function downloadZip($zipPath)
    {
       if (Storage::exists($zipPath)) {
       
            $response = Response::download($zipPath);        
            // Optionally, you can delete the zip file after download
            // Storage::delete($zipPath);
        
            return $response;
        }
        abort(404, 'ZIP file not found.');
    }

    /** zip show */
    public function zipShow(Request $request){
        
        if ($request->ajax()) {
            $data = ImageZip::latest()->select('id','zip_url', 'status','start_date','end_date','user_id')
                ->get();
                 
            return Datatables::of($data)->addIndexColumn()
                ->addColumn('Url', function($row){
                    if($row->status == 1){
                        $print = " ";
                    }    else{
                        $print = 'disable';
                    } 
                    $url =URL::to('/');
                    $btn = '<a href="/storage/temp/'.$row->zip_url.'.zip" class="'.$print.'">'.$url.'/storage/temp/'.$row->zip_url.'</a>';
                    return $btn;
                })
                ->addColumn('Download', function ($row){         
                    if($row->status == 1){
                        $print = "Ready";
                    }    else{
                        $print = 'Fail';
                    }       
                    return '<p>'.$print.'</p>';
                })->addColumn('Date', function ($row){ 
                    $print = 'All';
                    if($row->start_date && $row->end_date){
                        $print = '<p>'.$row->start_date. ' to '. $row->end_date.'</p>';
                    }
                    if($row->start_date || $row->end_date){
                        $start_date = $row->start_date ? $row->start_date:"2023-01-01";
                        $end_date = $row->end_date ? $row->end_date: "Now";
                        $print = '<p>'.$start_date.' to '. $end_date.'</p>';
                    }
                    return $print;
                    
                 })
                 ->addColumn('User', function ($row){ 
                    $user = User::where('id',$row->user_id)->first() ;
                
                    if($user){
             
                        $print = $user->name;
                    }else{
                        $print ="All User";
                    }
                       
                    return '<p>'.$print.'</p>';
                    
                 })
                
                ->addColumn('Action', function ($row){
                    if($row->status == 1){
                        $print = " ";
                    }    else{
                        $print = 'disable';
                    } 
                    
                   return '<a href="/storage/temp/'.$row->zip_url.'.zip" class="btn theme-color '.$print.'" style="color:white; ">Download</a>';
                   
                })
                
                ->rawColumns(['Url', 'Download','Date','User','Action'])
                ->make(true);
        }
        return view('zip');
    }

    public function zipDownload($id){ 
        $zip = ImageZip::find($id);
        ImageZip::find($id)->update(['is_download'=>1]);
        return URL::to('/storage/temp/').$zip->zip_url.'.zip';
    }
}