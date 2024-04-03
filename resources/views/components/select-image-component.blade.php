<div class="select-image-wrapper @error($name) is-invalid @enderror">
    <img src="{{ $url }}" onerror="this.src='/images/placeholder-1-1.jpg'" class="thumbnail-img img-fluid" />
    <input type="file" class="thumbnail-file img-fluid" name="{{ $name }}" accept="{{ $accept }}" id="{{$name}}" />
    <label class="edit-thumbnail-wrapper m-0" for="{{$name}}">
        <i class="fa fa-edit"></i>
    </label>
    <h6 class="mt-3">{{$slot}}</h6>

    @error($name)
        <div><span class="error">*{{ $message }}</span></div>
    @enderror
</div>