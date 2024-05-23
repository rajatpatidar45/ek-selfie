<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamFormRequest;
use App\Models\Team;
use App\Services\ImageUploadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TeamController extends Controller
{
    protected $_imageUploadService ;
    public function __construct(ImageUploadService $imageUploadService){
        $this->_imageUploadService = $imageUploadService;
    }

    public function indexAction(){
        $response['teams'] = Team::withCount('players')->paginate();
        return view('team.index', $response);
    }

    public function createAction(){
        return view('team.create');
    }

    public function storeAction(TeamFormRequest $request){
        $validated = $request->validated();
        
        if($request->hasFile('thumbnail')){
            $validated['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/teams/thumbnail')->getPath();
        }

        try{
            $team = Team::create($validated);

            return redirect()->route('teams.index')->with('success', 'Team has been created successfully');
        }catch(Exception $e){
            Log::error($e);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    public function editAction(Team $team){        
        return view('team.edit', ['team' => $team]);
    }

    public function updateAction(TeamFormRequest $request, Team $team){
        $validated = $request->validated();

        $validated['thumbnail'] = $team->thumbnail;
        if($request->hasFile('thumbnail')){
            $validated['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/teams/thumbnail')->getPath();
        }

        try{
            $old_thumbnail = $team->thumbnail;
            $team->update($validated);

            if($validated['thumbnail'] != $old_thumbnail){
                $this->_imageUploadService->removeFile($old_thumbnail);
            }

            return redirect()->route('teams.index')->with('success', 'Team has been updated successfully');
        }catch(Exception $e){
            Log::error($e);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    public function deleteAction(Team $team){
        try{
            if(!empty($team->thumbnail)){
                $this->_imageUploadService->removeFile($team->thumbnail);
            }
            $team->delete();
            return response()->json(['message' => 'Team has been deleted successfully']);
        }catch(Exception $e){
            Log::error($e);
            throw $e;
        }
    }

    public function getApiTeams(Request $request){
        $teams = Team::all();
        return response()->json($teams);
    }
}
