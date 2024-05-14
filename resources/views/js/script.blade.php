<script>
    /** All custom javascript & jquery **/

    /** App_seeting image drag and drop **/
    $(document).ready(function() {

        $('.select-image-wrapper .thumbnail-file').on('change', function() {
            const files = $(this)[0].files;
            const thumbnail_img_ele = $(this).prev('.thumbnail-img');

            if (files.length > 0 && thumbnail_img_ele.length > 0) {
                const fileReader = new FileReader();
                fileReader.readAsDataURL(files[0]);
                fileReader.addEventListener("load", function() {
                    $(thumbnail_img_ele[0]).attr('src', this.result);
                });
            }
        });

        $('.page-item  [rel=prev]').html('Previous');
        $('.page-item  [rel=next]').html('Next');


        //**************** SCRIPT TO UPLOAD MEDIA ASSET ON CLOUDINARY *********************/
        // console.log({{ env('VITE_CLOUDINARY_CLOUD_NAME') }});
        // console.log({{ env('VITE_CLOUDINARY_CLOUD_PRESET') }});
        
        var myWidgetWebM = cloudinary.createUploadWidget({
            cloudName: "{{ env('VITE_CLOUDINARY_CLOUD_NAME') }}", 
            uploadPreset: "{{ env('VITE_CLOUDINARY_CLOUD_PRESET') }}",
            folder : 'proximus/ek2024/static',
            maxFiles: 1,
            clientAllowedFormats: ["webm"]
        }, (error, result) => {
            if (!error && result && result.event === "success") {
                $(window.selectedElement).closest('.upload-widget-webm').children('.thumbnail-img').first().attr("src", result.info.thumbnail_url)
                $(window.selectedElement).closest('.upload-widget-webm').children('.thumbnail-file').val(result.info.secure_url)
                console.log('Done! Here is the image info: ', result.info);
            }
        })
        $('body').on('click', '.upload-widget-webm', function(e) {
            window.selectedElement = e.target
            myWidgetWebM.open();
        });

        var myWidgetMp4 = cloudinary.createUploadWidget({
            cloudName: "{{ env('VITE_CLOUDINARY_CLOUD_NAME') }}", 
            uploadPreset: "{{ env('VITE_CLOUDINARY_CLOUD_PRESET') }}",
            folder : 'proximus/ek2024/static',
            maxFiles: 1,
            clientAllowedFormats: ["mp4"]
        }, (error, result) => {
            if (!error && result && result.event === "success") {
                $(window.selectedElement).closest('.upload-widget-mp4').children('.thumbnail-img').attr("src", result.info.thumbnail_url)
                $(window.selectedElement).closest('.upload-widget-mp4').children('.thumbnail-file').val(result.info.secure_url)
                console.log('Done! Here is the image info: ', result.info);
            }
        })
        $('body').on('click', '.upload-widget-mp4', function(e) {
            window.selectedElement = e.target
            myWidgetMp4.open();
        });
        //**************** END SCRIPT TO UPLOAD MEDIA ASSET ON CLOUDINARY *********************/
    });
</script>
