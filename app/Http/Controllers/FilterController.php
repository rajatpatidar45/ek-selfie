<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterFormRequest;
use App\Http\Requests\FilterUpdateFormRequest;
use App\Models\Filter;
use App\Services\ImageUploadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FilterController extends Controller
{
    protected $_imageUploadService ;
    public function __construct(ImageUploadService $imageUploadService){
        $this->_imageUploadService = $imageUploadService;
    }

    public function indexAction(){
        $response['filters'] = Filter::paginate();
        return view('filter.index', $response);
    }

    public function createAction(){        
        return view('filter.create');
    }

    public function storeAction(FilterFormRequest $request){
        $validated = $request->validated();
        
        $thumbnail = null;
        $background_thumbnail = null;
        
        $deepar_file = $this->_imageUploadService->uploadFile($request->file('deepar_file'), 'public/filters/deepar_file')->getPath();

        if($request->hasFile('thumbnail')){
            $thumbnail = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/filters/thumbnail')->getPath();
        }

        if($request->hasFile('background_thumbnail')){
            $background_thumbnail = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/filters/background_thumbnail')->getPath();
        }

        try{
            $filter = Filter::create([
                'name' => $validated['name'],
                'thumbnail' => $thumbnail,
                'background_thumbnail' => $background_thumbnail,
                'deepar_file' => $deepar_file,
                'active' => $request->active ?? false,
            ]);

            return redirect()->route('filters.index')->with('success', 'Filter has been created successfully');
        }catch(Exception $e){
            
            Log::error($e);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    public function editAction(Filter $filter){
        $response['filter'] = $filter;
        return view('filter.edit', $response);
    }

    public function updateAction(FilterUpdateFormRequest $request, Filter $filter){
        $validated = $request->validated();
        
        $thumbnail = $filter->thumbnail;
        $background_thumbnail = $filter->background_thumbnail;
        $deepar_file = $filter->deepar_file;

        if($request->hasFile('deepar_file')){
            $deepar_file = $this->_imageUploadService->uploadFile($request->file('deepar_file'), 'public/filters/deepar_file')->getPath();
        }

        if($request->hasFile('thumbnail')){
            $thumbnail = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/filters/thumbnail')->getPath();
        }

        if($request->hasFile('background_thumbnail')){
            $background_thumbnail = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/filters/background_thumbnail')->getPath();
        }

        try{
            $filter = $filter->update([
                'name'                  => $validated['name'],
                'thumbnail'             => $thumbnail,
                'deepar_file'           => $deepar_file,
                'active'                => $validated['active'],
                'background_thumbnail'  => $background_thumbnail,
            ]);

            return redirect()->route('filters.index')->with('success', 'Filter has been updated successfully');
        }catch(Exception $e){
            
            Log::error($e);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    public function deleteAction(Filter $filter){
        try{
            if(!empty($filter->thumbnail)){
                $this->_imageUploadService->removeFile($filter->thumbnail);
            }
    
            if(!empty($filter->background_thumbnail)){
                $this->_imageUploadService->removeFile($filter->background_thumbnail);
            }

            $filter->delete();
            return response()->json(['message' => 'Filter has been deleted successfully']);
        }catch(Exception $e){
            Log::error($e);
            throw $e;
        }
    }

    public function getApiFilters(Request $request){
        $filters = Filter::where('active', 1)->get();
        return response()->json($filters);
    }
}
