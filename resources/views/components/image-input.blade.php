{{-- image input component --}}
<div class="d-flex flex-column align-items-center">
    
    <input onchange="previewImage('{{ $name }}', '{{ $preview }}')" type="file"
        class="thumbnail-file img-fluid" name="{{ $name }}" accept="image/*" id="{{ $name }}">
    <label class="edit-thumbnail-wrapper" for="{{ $name }}">
        <img id="{{ $preview }}" src="{{ $src }}" onerror="this.src='/assets/images/image_placeholder.png'" class="thumbnail-img img-fluid">
        <div style="position: relative; top: 100px; right: 95px;">
            <i class="fa fa-edit"></i>
        </div>
    </label>
    @error($name)
        <span class="text-danger">{{ $message }}</span>
    @enderror
</div>
