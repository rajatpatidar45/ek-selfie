<div class="form-group d-flex align-items-center gap-20">
    <p class="mb-0">{{ $slot }}</p>
    <input type="hidden" name="{{ $name }}" value="0" />
    <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" {{ $checked ? 'checked' : '' }} />
        <label class="custom-control-label" for="{{ $name }}"></label>
    </div>
</div>