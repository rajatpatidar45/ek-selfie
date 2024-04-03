<?php

namespace App\Jobs;

use App\Http\Controllers\ZipController;
use App\Models\ArtistAsset;
use App\Models\ImageZip;
use App\Models\UserMedia;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Session;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use ZipArchive;

class CreateZipJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $folderName;
    protected $zipPath;
    protected $start_date;
    protected $end_date;
    protected $user_id;
    protected $images;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($start_date,$end_date, $user_id,$images)
    {  
       if($start_date && $end_date){
        $name = 'images_'.$start_date . '_to_'.$end_date;
       }else{
        $name = 'images_'.now()->timestamp;
       }

        $this->folderName =$name  ; 
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->user_id = $user_id;
        $this->images = $images;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Log::info('[IMAGE ZIP] ZIP making process start');
       try{  
        $images = $this->images;
        
        /**folder creeating for images */
        $tempPath = storage_path('app/public/temp/' . $this->folderName);
        if (!file_exists($tempPath)) {
            mkdir($tempPath, 0777, true);
        }
        Log::info('[IMAGE ZIP] Images fetched');

        /**all images fethed by the link */
       
                foreach ($images as $image) {
                    $imageUrl = $image->source_url;
                    $fileName = basename($imageUrl);
                    $filePath = $tempPath . '/' . $fileName;
                    file_put_contents($filePath, file_get_contents($imageUrl));
                }
            

            Log::info('[IMAGE ZIP] Generated a temp folder to hold all zips');
            $zipPath = storage_path('app/public/temp/' . $this->folderName . '.zip');
            
            /**Zip created same as image folder name */
            $zip = new ZipArchive();
        
            if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
                $files = Storage::files('public/temp/' . $this->folderName);
                
                #all images put to zip file
                if($files){
                    foreach ($files as $file) {
                        $localPath = storage_path('app/' . $file);
                        $zip->addFile($localPath, basename($file));
                    }
                } 
                Log::info('[IMAGE ZIP] ZIP file generated: ' . $this->folderName);
                $zip->close();

                // Delete the temporary directory
                Storage::deleteDirectory('public/temp/' . $this->folderName);
            }
            Log::info($this->folderName); 

            /** storing zip entry to database */
            $status = 1;
            $this->zipStatusStore($this->folderName,$this->user_id,$this->start_date,$this->end_date,$status);
            Log::info('[IMAGE ZIP] ZIP file generating process complete'); 
       
       }catch(Exception $e){
            $status = 0;
            $this->zipStatusStore($this->folderName,$this->user_id,$this->start_date,$this->end_date,$status);
            Log::info('[IMAGE ZIP] error catch');
            Log::error($e);
       }
        
        
    } 
    public function zipStatusStore($folderName, $user_id, $start_date ,$end_date ,$status){
        ImageZip::updateOrCreate(
            [
                'zip_url'=>$folderName,
                'user_id'=>$user_id,
                'start_date'=>$start_date,
                'end_date'=>$end_date,
                'job_id'=>$this->job->getJobId(),
                'status'=> $status
                ]
        );
    }

    /**
     * Get the download URL for the generated ZIP file.
     *
     * @return string
     */
    public function getDownloadUrl()
    {    
        return $this->zipPath;
        // return route('download-zip', ['folderName' => $this->folderName]);
    }
}