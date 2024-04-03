<div class="select-image-wrapper nine-by-sixteen @error($name) is-invalid @enderror">
    <img src="{{ $url }}" class="app_bg thumbnail-img img-fluid" onerror="this.src='/images/placeholder-portrait-9-16.jpeg';" />
    
    <input type="file" class="thumbnail-file" id="{{ $name }}" accept="image/*" name="{{ $name }}">
    <label class="edit-thumbnail-wrapper m-0" for="{{$name}}">
        <i class="fa fa-edit"></i>
    </label>

    <h6 class="mt-3">{{ $slot }}</h6>
</div>
@error(\App\Utils\Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE)
    <div><span class="error">*{{ $message }}</span></div>
@enderror