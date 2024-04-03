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

    });
</script>
