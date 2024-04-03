<div class="color-paletee">
    <span>{{ $slot }}</span>
    <div class="input-color-wrapper">
        <input type="color" class="rounded" value="{{ $value }}" name="{{ $name }}" />
    </div>
</div>

@error($name)
    <div> <span class="error">*{{ $message }}</span></div>
@enderror