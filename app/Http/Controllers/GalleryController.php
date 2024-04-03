<?php

namespace App\Http\Controllers;

use App\Jobs\CreateZipJob;
use App\Models\UserMedia;
use Illuminate\Http\Request;
use App\Utils\Constants;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;

class GalleryController extends Controller
{
    /**
     * Show the application gallery.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {   
        $user_id = request()->input(Constants::SEARCH_USER_ID); 
        $start_date = request()->input(Constants::START_DATE); 
        $end_date = request()->input(Constants::END_DATE); 
        $zip = request()->zip_make;
           
        $images= $this->filter($user_id, $start_date, $end_date);
       
        if($zip){
            if(count($images)>0){
                CreateZipJob::dispatch($start_date, $end_date, $user_id, $images);
                $returnMessage = 'Zip is processing you can download it from image zip page';
                Session::flash('success',$returnMessage);
            }else{
                $returnMessage = 'Images not found';
                Session::flash('success',$returnMessage);
            }            
        }
       
        return view('gallery.index',['images'=>$images,'user_id'=>$user_id]);
    }

    public function filter($user_id, $start_date, $end_date)
    {
        $query = UserMedia::query();

        if ($user_id) {
            $query->where('user_id', $user_id);
        }

        if (!empty($start_date) && !empty($end_date)) {
            $startDateTime = Carbon::parse($start_date)->startOfDay();
            $endDateTime = Carbon::parse($end_date)->endOfDay();
            $query->whereBetween('created_at', [$startDateTime, $endDateTime]);
        } elseif (!empty($start_date)) {
            $startDateTime = Carbon::parse($start_date)->startOfDay();
            $query->where('created_at', '>=', $startDateTime);
        } elseif (!empty($end_date)) {
            $endDateTime = Carbon::parse($end_date)->endOfDay();
            $query->where('created_at', '<=', $endDateTime);
        }

        $images = $query->latest()->paginate(12);

        return $images;
    }

    public function imageDelete(UserMedia $id){
        $id->delete();
        return redirect()->back()->with('success','Image deleted successfully');
    }
}