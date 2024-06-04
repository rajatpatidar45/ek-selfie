<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtistStoreRequest;
use App\Http\Requests\ArtistUpdateRequest;
use App\Models\Artist;
use App\Models\ArtistAsset;
use App\Models\Team;
use App\Services\ImageUploadService;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ArtistController extends Controller
{
    protected $_imageUploadService ;
    public function __construct(ImageUploadService $imageUploadService){
        $this->_imageUploadService = $imageUploadService;
    }

    /**
     * Show the application artists.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Artist::latest()->select('id','name', 'thumbnail','team_id','background_thumbnail','tshirt_thumbnail', 'is_active')->get();
            
            return Datatables::of($data)->addIndexColumn()
                ->addColumn('action', function($row){
                 
                    $route = route("artist.edit",[$row->id]);
                    $route_delete = route("artist.delete",[$row->id]);
                    $btn = '<a href="'.$route.'" class="btn btn-primary btn-sm theme-color" data-bs-toggle="tooltip" title="Edit"><i class="fa fa-edit"></i></a>
                    <a href="'.$route_delete.'" class="btn btn-sm theme-color delete-data" data-bs-toggle="tooltip" title="Delete" onclick="return ConfirmForDeleteUser()"><i class="fa fa-trash"></i></a>';
                    return $btn;
                })
                ->addColumn('thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->thumbnail."'><img width='50' height='50' src='".$row->thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('background_thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->background_thumbnail."'><img width='50' height='50' src='".$row->background_thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('tshirt_thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->tshirt_thumbnail."'><img width='50' height='50' src='".$row->tshirt_thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('asset', function ($row){
                    return ArtistAsset::where('artist_id',$row->id)->count();
                })
                ->addColumn('team', function ($row){
                    return $row->team ? $row->team->name : '';
                })
                ->addColumn('is_active', function ($row){
                    return $row->is_active == true ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>';
                })
                
                ->rawColumns(['thumbnail','background_thumbnail','tshirt_thumbnail','team','action', 'assest', 'is_active'])
                ->make(true);
        }

        return view('artist.index');
    } 

    public function create(){
        $response['teams'] = Team::all();
        return view('artist.create', $response);
    }
   
    public function store(ArtistStoreRequest $request){

        $data = $request->validated();

        $artist_facing_mode = $request->input(Constants::ARTIST_FACINGMODE);
        $artist_langauge = $request->input(Constants::LANGUAGES_SELECT);
       
        if($request->hasFile('thumbnail')){
            $data['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/artists/thumbnail')->getPath();
        }else{
            $data['thumbnail'] = '/images/user_placeholder.png';
        }

        if($request->hasFile('background_thumbnail')){
            $data['background_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/artists/background_thumbnail')->getPath();
        }

        if($request->hasFile('tshirt_thumbnail')){
            $data['tshirt_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('tshirt_thumbnail'), 'public/artists/tshirt_thumbnail')->getPath();
        }
        
        $artist = Artist::create($data);
        
        $artist_images = $request->file(Constants::ARTIST_IMAGES) ?? [];

        foreach($artist_images as $key => $image){
            $artist_asset_image_path = $image->store('image', 'public');

            ArtistAsset::create([
                'thumbnail' =>  $artist_asset_image_path,
                'fullimage' =>  $artist_asset_image_path,
                'artist_id' =>  $artist->id,
                'facingmode'=>  $artist_facing_mode[$key],
                'locale'    =>  $artist_langauge[$key],
            ]);
        }
        
        return redirect()->route('artists.index')->with('success',"Artist saved successfully!");
    }

    public function view(Artist $artist){
       $images = ArtistAsset::where('artist_id',$artist->id)->get();
       return view('artist.view',['artist'=>$artist,'images'=>$images]);
    }

    public function edit(Artist $artist){
        $response['teams'] = Team::all();
        $response['artist'] = $artist;
        $response['images'] = ArtistAsset::where('artist_id', $artist->id)->get(); 
        return view('artist.edit', $response);
    }

    /**update artist */
    public function update(ArtistUpdateRequest $request, $artist_id){
        
        $artist = Artist::find($artist_id);
        $data = $request->validated();

        $data['thumbnail'] = $artist->thumbnail;
        $removable_photos = [];
        if($request->hasFile('thumbnail')){
            if(!empty($artist->thumbnail) && ($artist->thumbnail !== '/images/user_placeholder.png')){
                array_push($removable_photos, $artist->thumbnail);
            }
            $data['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/artists/thumbnail')->getPath();
        }

        $data['background_thumbnail'] = $artist->background_thumbnail;
        if($request->hasFile('background_thumbnail')){
            if(!empty($artist->background_thumbnail)){
                array_push($removable_photos, $artist->background_thumbnail);
            }
            $data['background_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/artists/background_thumbnail')->getPath();
        }

        $data['tshirt_thumbnail'] = $artist->tshirt_thumbnail;
        if($request->hasFile('tshirt_thumbnail')){
            if(!empty($artist->tshirt_thumbnail)){
                array_push($removable_photos, $artist->tshirt_thumbnail);
            }

            $data['tshirt_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('tshirt_thumbnail'), 'public/artists/tshirt_thumbnail')->getPath();
        }
       
        // $artist_assest = $request->file(Constants::ARTIST_IMAGES);
        // $artist_facing_mode = $request->input(Constants::ARTIST_FACINGMODE);
        // $artist_langauge = $request->input(Constants::LANGUAGES_SELECT);
        // $all_images_links = $request->image_link;

        /**update artist */
        $artist->update($data);
        
        if(count($removable_photos) > 0){
            foreach ($removable_photos as $key => $photo_path) {
                $this->_imageUploadService->removeFile($photo_path);
            }
        }
           
        // if($artist_assest){
        //     foreach($artist_assest as $key => $image){
        //         $artist_asset_image_path = $image->store('image', 'public'); 
        //         $all_images_links[] =  $artist_asset_image_path ;
        //     }
        // }
           
        // ArtistAsset::where('artist_id',$artist_id)->delete();
        // if($all_images_links){
        //     foreach($all_images_links as $key => $image_link){
        //         if (strpos($image_link, "http") === 0 || strpos($image_link, "https") === 0){
        //             $image_link = strstr($image_link, 'image');
        //         }

        //         ArtistAsset::create([                        
        //             'thumbnail' =>  $image_link,
        //             'fullimage' =>  $image_link,
        //             'artist_id' =>  $artist_id,
        //             'facingmode'=>  $artist_facing_mode[$key],
        //             'locale'    =>  $artist_langauge[$key]
        //         ]);
        //     }
        // }

        return redirect()->route('artists.index')->with('success',"Artist updated successfully!");
    }

    public function delete(Artist $artist){
        if(!empty($artist->thumbnail) && ($artist->thumbnail !== '/images/user_placeholder.png')){
            $this->_imageUploadService->removeFile($artist->thumbnail);
        }

        if(!empty($artist->background_thumbnail)){
            $this->_imageUploadService->removeFile($artist->background_thumbnail);
        }

        if(!empty($artist->tshirt_thumbnail)){
            $this->_imageUploadService->removeFile($artist->tshirt_thumbnail);
        }

        $artist->delete();
        
        return redirect()->back()->with('success',"Artist deleted successfully");
    }
}