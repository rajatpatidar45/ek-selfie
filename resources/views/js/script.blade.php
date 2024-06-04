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
        $(".fa-upload").off('click');
        $('body').on('click', 'div.upload-widget', function(e) {
            e.preventDefault();
            var target = $(e.target);
            const videoType = target.data('video-type');
            var cloudinaryWidget = cloudinary.createUploadWidget({
                cloudName: "{{ env('VITE_CLOUDINARY_CLOUD_NAME') }}", 
                uploadPreset: "{{ env('VITE_CLOUDINARY_CLOUD_PRESET') }}",
                folder : 'proximus/ek2024/static',
                maxFiles: 1,
                maxVideoFileSize: 200000000,
                clientAllowedFormats: [videoType]
            }, (error, result) => {
                if (!error && result && result.event === "success") {
                    const input = target.siblings("input");
                    const url = result.info.secure_url;
                    $(input).val(result.info.secure_url);
                    $(input).parent().append('<span class="file_name">' + url.replace(/^.*[\\/]/, '') +'</span>')
                console.log('target element', target);
                console.log("vodeo tag", $(input));
            }
            });
            cloudinaryWidget.open();
        });

        //**************** END SCRIPT TO UPLOAD MEDIA ASSET ON CLOUDINARY *********************/
    });
</script>
