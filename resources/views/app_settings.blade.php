@extends('layouts.app')

@section('content')
    @php
        $linear_object = isset($settings['background_gradient_color']) ? $settings['background_gradient_color'] : ' ';
        $result = str_replace(['(', ')', 'linear-gradient'], '', $linear_object);
        $values = explode(',', $result);
        if (count($values) > 0) {
            $position = $values[0];
            array_shift($values);
            $colorsArray = str_replace(' ', '', $values);
        }
        $position_array = ['Left to Right' => 'to right', 'Top to Bottom' => 'to bottom', 'Right to Left' => 'to left', 'Bottom to Top' => 'to top'];
        
    @endphp
    
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">App settings</div>
            </div>
            <div class="card-body">
                <form method="post" action="{{ route('app_settings.update') }}" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card card-primary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-4 text-center">
                                            <x-select-image-component name="main_logo" url="{{ $settings['main_logo'] ?? ''}}">
                                                Main logo
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-4 text-center">
                                            <x-select-image-component name="second_logo" url="{{ $settings['second_logo'] ?? ''}}">
                                                Second logo
                                            </x-select-image-component>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                            <!-- /.card -->
                            
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6 text-center">
                                            <x-nine-by-sixteen-image name="app_background_image" url="{{ $settings['app_background_image'] ?? ''}}">
                                                App background
                                            </x-nine-by-sixteen-image>
                                        </div>
                                        <div class="col-6 text-center">
                                            <x-nine-by-sixteen-image name="app_welcome_background_image" url="{{ $settings['app_welcome_background_image'] ?? ''}}">
                                                App welcome background
                                            </x-nine-by-sixteen-image>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                        </div>
                        <div class="col-6">
                            {{-- <div class="card card-primary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <div id="gradient-preview">
                                                <img src="/images/artist-transparent.png" class="transprarent-lg">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div id="gradient-container">
                                                <div id="color-inputs-container" class="">
                                                    @if ($colorsArray)
                                                        @foreach ($colorsArray as $key => $color)
                                                            @if ($key < 1)
                                                                <div class="not-remove">
                                                                    <input type="color" class="color-input" value="{{ $color }}" />
                                                                </div>
                                                            @else
                                                                <div class="position-relative">
                                                                    <span class="remove-color">
                                                                        <i class="fa fa-close" style="font-size:18px;"></i>
                                                                    </span>
                                                                    <input type="color" class="color-input" value="{{ $color }}" />
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    @else
                                                        <div class="">
                                                            <input type="color" class="color-input" value="#ff0000">
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="color-button justify-content-center align-items-center">
                                                    <button id="add-color-input" type="button" class="theme-color btn mt-3 mb-2">
                                                        Add Color
                                                    </button>
                                                </div>
                                                <div id="gradient-position-container" class="d-flex mt-3 mb-3">
                                                    <label for="gradient-position">Gradient Position:</label>
                                                    <select id="gradient-position" class="form-control">
                                                        @foreach ($position_array as $key => $value)
                                                            <option value="{{ $value }}"
                                                                @if ($position) {{ $value == $position ? 'selected' : '' }} @endif>
                                                                {{ $key }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div> --}}
                            <div class="row">
                                <div class="col-12">
                                    <div class="card card-secondary">
                                        <div class="card-body">
                                            <div class="row gap-3" >
                                                <div class="col-lg-12 col-md-12">
                                                    <div class="row">
                                                        <div class="col-3">
                                                            <x-color-component name="settings[app_primary_color]" value="{{ $settings['app_primary_color'] ?? null }}">
                                                            <span class="mb-3">Text color</span>
                                                            </x-color-component>
                                                        </div>
                                                        <div class="col-3">
                                                            <x-color-component name="settings[app_secondary_color]" value="{{ $settings['app_secondary_color'] ?? null }}">
                                                                <span>Secondary color</span>
                                                            </x-color-component>
                                                        </div>
                                                        <div class="col-3">
                                                            <x-color-component name="settings[button_text_color]" value="{{ $settings['button_text_color'] ?? null }}">
                                                                Button text color
                                                            </x-color-component>
                                                        </div>
                                                        <div class="col-3">
                                                            <x-color-component name="settings[button_background_color]" value="{{ $settings['button_background_color'] ?? null }}">
                                                                Button background
                                                            </x-color-component>                                                    
                                                        </div>
                                                    </div>
                                                    <hr>
                                                    <input type="hidden" id="hidden-background-color" name="settings[background_gradient_color]"/>
                                                </div>
                                                <div class="col-lg-12 ">
                                                    <div class="row">
                                                        <div class="col-lg-6">
                                                            {{-- App registraion start --}}
                                                                <x-checkbox-component name="settings[app_registration_required]" checked="{{ isset($settings['app_registration_required']) && $settings['app_registration_required'] == 1 ? true : false }}">
                                                                    App Registration
                                                                </x-checkbox-component>
                                                            {{-- App registration end --}}
                                                        </div>
                                                        <div class="col-lg-6">
                                                            {{-- Kiosk registraion start --}}
                                                                <x-checkbox-component name="settings[kiosk_registration_required]" checked="{{ isset($settings['kiosk_registration_required']) && $settings['kiosk_registration_required'] == 1 ? true : false }}">
                                                                Kiosk Registration
                                                                </x-checkbox-component>
                                                            {{-- Kiosk registration end --}}
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Registration data will expire after (In hours)</label>
                                                        <input class="form-control" type="number" name="settings[registration_expire_after]" value="{{ $settings['registration_expire_after'] ?? ""}}" placeholder="Enter value in hours"  />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- /.card-body -->
                                    </div>
                                    <div class="card card-secondary">
                                        <div class="card-body">
                                            <div class="row form-group">
                                                <div class="col-lg-12 col-md-12">
                                                    <p><b> Select app languages</b></p>
                                                    @php $selected_lang = explode(",", $settings['app_locale'] ?? '') @endphp
                                                    <div class="d-flex align-items-center gap-3">
                                                    @foreach (\App\Utils\Constants::LANGUAGES as $key=>$language )
                                                        <input type="checkbox" {{ in_array($key, $selected_lang) ? 'checked' : ''}} value="{{ $key }}" name="app_locale[]" id="lang_{{$key}}">
                                                        <label class="form-label mb-0" for="lang_{{$key}}">{{ $language['name'] }}</label> |
                                                    @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- /.card-body -->
                                    </div>
                                    <div class="card card-secondary">
                                        <div class="card-body p-4">
                                            <div class="row form-group">
                                                <div class="col-lg-12 col-md-12 d-flex justify-content-between">
                                                    <div class="row w-100 gap-3">
                                                        <div class="col-6">
                                                            <label for="staging_passcode" class="form-label">Enter Staging Passcode</label>
                                                            <input type="text" name="settings[staging_passcode]" id="staging_passcode" class="form-control"
                                                                value="{{ $settings['staging_passcode'] ?? '' }}" placeholder="Enter passcode">
                                                        </div>
                                                        <div class="col-5 ">
                                                            <span>
                                                                <p class="mb-1"><b>Staging Passcode Protected</b></p>
                                                                <div class="form-check form-switch p-0 m-0 mt-3">
                                                                    <input type="hidden" name="settings[is_protected]" value="0">
                                                                    <input name="settings[is_protected]" value="1" type="checkbox" class="form-check-input m-1" {{ isset($settings['is_protected']) && $settings['is_protected'] == '1' ? 'checked' : '' }}>
                                                                </div>
                                                            </span>
                                                    </div>
                                                    </div>
                                                    {{-- <div class="row"> --}}
                                                        {{-- <div class="col-6">
                                                            <label for="ip_address" class="form-label">Enter IP Address</label>
                                                            <input type="text" name="settings[ip_address]" id="ip_address" class="form-control"
                                                                value="{{ $settings['ip_address'] ?? '' }}" placeholder="Enter IP Address">
                                                        </div> --}}
                                                    {{-- </div> --}}
                                                </div>
                                            </div>
                                            <div class="row form-group">
                                                <div class="col-lg-12 col-md-12 d-flex justify-content-between">
                                                    <div class="row w-100 gap-3">
                                                        <div class="col-6">
                                                            <label for="kiosk_passcode" class="form-label">Enter Kiosk Passcode</label>
                                                            <input type="text" name="settings[kiosk_passcode]" id="kiosk_passcode" class="form-control "
                                                                value="{{ $settings['kiosk_passcode'] ?? '' }}" placeholder="Enter passcode">
                                                        </div>
                                                        <div class="col-5">
                                                            <span>
                                                                <p class="mb-1"><b>Kiosk Passcode Protected</b></p>
                                                                <div class="form-check form-switch p-0 mt-3">
                                                                    <input type="hidden" name="settings[is_kiosk_protected]" value="0">
                                                                    <input name="settings[is_kiosk_protected]" value="1" type="checkbox" class="form-check-input m-1" {{ isset($settings['is_kiosk_protected']) && $settings['is_kiosk_protected'] == '1' ? 'checked' : '' }}>
                                                                </div>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    {{-- <div class="row"> --}}
                                                        {{-- <div class="col-6">
                                                            <label for="ip_address" class="form-label">Enter IP Address</label>
                                                            <input type="text" name="settings[ip_address]" id="ip_address" class="form-control"
                                                                value="{{ $settings['ip_address'] ?? '' }}" placeholder="Enter IP Address">
                                                        </div> --}}
                                                    {{-- </div> --}}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            @php
                                $bgLanguages = [
                                    'en' => 'English',
                                    'fr' => 'Français',
                                    'nl' => 'Nederlands',
                                    'de' => 'German',
                                ];
                            @endphp
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <ul class="nav nav-pills selfie-tabs gap-2 mb-3" id="bg-lang-tabs" role="tablist">
                                        @foreach ($bgLanguages as $langKey => $langLabel)
                                            <li class="nav-item" role="presentation">
                                                <button
                                                    class="nav-link bg-lang-btn {{ $langKey === 'en' ? 'active' : '' }}"
                                                    id="bg-lang-tab-{{ $langKey }}"
                                                    data-bg-lang="{{ $langKey }}"
                                                    type="button"
                                                    role="tab"
                                                    aria-selected="{{ $langKey === 'en' ? 'true' : 'false' }}">
                                                    {{ $langLabel }}
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <div class="row form-group mb-0">
                                        <div class="col-lg-4 col-md-4 col-12">
                                            <div class="border rounded p-3 h-100">
                                                <span class="d-flex mb-2">
                                                    <p class="mb-1"><b>No background</b></p>
                                                    <div class="form-check form-switch p-0 m-0 ml-2">
                                                        <input type="hidden" name="settings[is_no_background]" value="0">
                                                        <input name="settings[is_no_background]" value="1" type="checkbox" class="form-check-input m-1" {{ isset($settings['is_no_background']) && $settings['is_no_background'] == '1' ? 'checked' : '' }}>
                                                    </div>
                                                </span>
                                                <div class="text-center no-background-div">
                                                    <x-select-image-component name="no_background_image" url="{{ $settings['no_background_image'] ?? ''}}">
                                                        {{-- No background image --}}
                                                    </x-select-image-component>
                                                </div>
                                                @foreach ($bgLanguages as $langKey => $langLabel)
                                                    @php
                                                        $langShort = strtoupper($langKey);
                                                        $nameKey = $langKey === 'en' ? 'no_background_name' : $langKey . '_no_background_name';
                                                        $messageKey = $langKey === 'en' ? 'no_background_message' : $langKey . '_no_background_message';
                                                    @endphp
                                                    <div class="bg-lang-fields {{ $langKey === 'en' ? '' : 'd-none' }}" data-bg-lang="{{ $langKey }}">
                                                        <div class="mt-3 text-center d-flex align-items-center gap-3">
                                                            <label for="{{ $nameKey }}" class="form-label small text-muted mb-1 d-block">Name ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $nameKey }}]" id="{{ $nameKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$nameKey] ?? '' }}" placeholder="Enter name">
                                                        </div>
                                                        <div class="mt-3 text-center d-flex align-items-center">
                                                            <label for="{{ $messageKey }}" class="form-label small text-muted mb-1 d-block">Message ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $messageKey }}]" id="{{ $messageKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$messageKey] ?? '' }}" placeholder="Enter message">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-12">
                                            <div class="border rounded p-3 h-100">
                                                <span class="d-flex mb-2">
                                                    <p class="mb-1"><b>Generate background</b></p>
                                                    <div class="form-check form-switch p-0 m-0 ml-2">
                                                        <input type="hidden" name="settings[is_generate_background]" value="0">
                                                        <input name="settings[is_generate_background]" value="1" type="checkbox" class="form-check-input m-1" {{ isset($settings['is_generate_background']) && $settings['is_generate_background'] == '1' ? 'checked' : '' }}>
                                                    </div>
                                                </span>
                                                <div class="text-center no-background-div">
                                                    <x-select-image-component name="generate_background_image" url="{{ $settings['generate_background_image'] ?? ''}}">
                                                        {{-- Generate background image --}}
                                                    </x-select-image-component>
                                                </div>
                                                @foreach ($bgLanguages as $langKey => $langLabel)
                                                    @php
                                                        $langShort = strtoupper($langKey);
                                                        $nameKey = $langKey === 'en' ? 'generate_background_name' : $langKey . '_generate_background_name';
                                                        $messageKey = $langKey === 'en' ? 'generate_background_message' : $langKey . '_generate_background_message';
                                                    @endphp
                                                    <div class="bg-lang-fields {{ $langKey === 'en' ? '' : 'd-none' }}" data-bg-lang="{{ $langKey }}">
                                                        <div class="mt-3 text-center d-flex align-items-center gap-3">
                                                            <label for="{{ $nameKey }}" class="form-label small text-muted mb-1 d-block">Name ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $nameKey }}]" id="{{ $nameKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$nameKey] ?? '' }}" placeholder="Enter name">
                                                        </div>
                                                        <div class="mt-3 text-center d-flex align-items-center">
                                                            <label for="{{ $messageKey }}" class="form-label small text-muted mb-1 d-block">Message ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $messageKey }}]" id="{{ $messageKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$messageKey] ?? '' }}" placeholder="Enter message">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-12">
                                            <div class="border rounded p-3 h-100">
                                                <span class="d-flex mb-2">
                                                    <p class="mb-1"><b>Video Reel</b></p>
                                                    <div class="form-check form-switch p-0 m-0 ml-2">
                                                        <input type="hidden" name="settings[is_video_reel]" value="0">
                                                        <input name="settings[is_video_reel]" value="1" type="checkbox" class="form-check-input m-1" {{ isset($settings['is_video_reel']) && $settings['is_video_reel'] == '1' ? 'checked' : '' }}>
                                                    </div>
                                                </span>
                                                <div class="text-center no-background-div">
                                                    <x-select-image-component name="video_reel_image" url="{{ $settings['video_reel_image'] ?? ''}}">
                                                        {{-- Video reel image --}}
                                                    </x-select-image-component>
                                                </div>
                                                @foreach ($bgLanguages as $langKey => $langLabel)
                                                    @php
                                                        $langShort = strtoupper($langKey);
                                                        $nameKey = $langKey === 'en' ? 'video_reel_name' : $langKey . '_video_reel_name';
                                                        $messageKey = $langKey === 'en' ? 'video_reel_message' : $langKey . '_video_reel_message';
                                                    @endphp
                                                    <div class="bg-lang-fields {{ $langKey === 'en' ? '' : 'd-none' }}" data-bg-lang="{{ $langKey }}">
                                                        <div class="mt-3 text-center d-flex align-items-center gap-3">
                                                            <label for="{{ $nameKey }}" class="form-label small text-muted mb-1 d-block">Name ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $nameKey }}]" id="{{ $nameKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$nameKey] ?? '' }}" placeholder="Enter name">
                                                        </div>
                                                        <div class="mt-3 text-center d-flex align-items-center">
                                                            <label for="{{ $messageKey }}" class="form-label small text-muted mb-1 d-block">Message ({{ $langShort }})</label>
                                                            <input type="text" name="settings[{{ $messageKey }}]" id="{{ $messageKey }}" class="form-control form-control-sm w-75 mx-auto"
                                                                value="{{ $settings[$messageKey] ?? '' }}" placeholder="Enter message">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        @php $portraitLocales = \App\Utils\Constants::SELFIE_GIF_LOCALES; @endphp
                                        <div class="col-12">
                                            <ul class="nav nav-pills selfie-tabs gap-2" role="tablist">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link active" id="portrait-right-tab" data-bs-toggle="tab" data-bs-target="#portrait-right-pane" type="button" role="tab" aria-controls="portrait-right-pane" aria-selected="true">
                                                        portrait_right_gif
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link" id="portrait-middle-tab" data-bs-toggle="tab" data-bs-target="#portrait-middle-pane" type="button" role="tab" aria-controls="portrait-middle-pane" aria-selected="false">
                                                        portrait_middle_gif
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-12">
                                            <div class="tab-content pt-3">
                                                <div class="tab-pane fade show active" id="portrait-right-pane" role="tabpanel" aria-labelledby="portrait-right-tab">
                                                    <div class="row">
                                                        @foreach ($portraitLocales as $locale)
                                                            <div class="col-3 text-center">
                                                                <x-select-image-component name="portrait_right_gif_{{ $locale }}" url="{{ $settings['portrait_right_gif_' . $locale] ?? '/images/placeholder-2-3.svg'}}">
                                                                    Portrait right gif - {{ $locale }}
                                                                </x-select-image-component>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="tab-pane fade" id="portrait-middle-pane" role="tabpanel" aria-labelledby="portrait-middle-tab">
                                                    <div class="row">
                                                        @foreach ($portraitLocales as $locale)
                                                            <div class="col-3 text-center">
                                                                <x-select-image-component name="portrait_middle_gif_{{ $locale }}" url="{{ $settings['portrait_middle_gif_' . $locale] ?? '/images/placeholder-2-3.svg'}}">
                                                                    Portrait middle gif - {{ $locale }}
                                                                </x-select-image-component>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        @php $selfieLocales = \App\Utils\Constants::SELFIE_GIF_LOCALES; @endphp
                                        <div class="col-12">
                                            <ul class="nav nav-pills selfie-tabs gap-2" role="tablist">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link active" id="selfie-right-tab" data-bs-toggle="tab" data-bs-target="#selfie-right-pane" type="button" role="tab" aria-controls="selfie-right-pane" aria-selected="true">
                                                        selfie_right_gif
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link" id="selfie-left-tab" data-bs-toggle="tab" data-bs-target="#selfie-left-pane" type="button" role="tab" aria-controls="selfie-left-pane" aria-selected="false">
                                                        selfie_left_gif
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-12">
                                            <div class="tab-content pt-3">
                                                <div class="tab-pane fade show active" id="selfie-right-pane" role="tabpanel" aria-labelledby="selfie-right-tab">
                                                    <div class="row">
                                                        @foreach ($selfieLocales as $locale)
                                                            <div class="col-3 text-center">
                                                                <x-select-image-component name="selfie_right_gif_{{ $locale }}" url="{{ $settings['selfie_right_gif_' . $locale] ?? '/images/placeholder-3-2.svg'}}">
                                                                    Selfie right gif - {{ $locale }}
                                                                </x-select-image-component>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="tab-pane fade" id="selfie-left-pane" role="tabpanel" aria-labelledby="selfie-left-tab">
                                                    <div class="row">
                                                        @foreach ($selfieLocales as $locale)
                                                            <div class="col-3 text-center">
                                                                <x-select-image-component name="selfie_left_gif_{{ $locale }}" url="{{ $settings['selfie_left_gif_' . $locale] ?? '/images/placeholder-3-2.svg'}}">
                                                                    Selfie left gif - {{ $locale }}
                                                                </x-select-image-component>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                            <!-- /.card -->
                        </div>
                        <div class="col-12">
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-12">
                                            <p class="mb-3"><b>Overlays</b></p>
                                        </div>
                                        <div class="col-3 text-center mb-3">
                                            <x-select-image-component name="portrait_flames_overlay_image" url="{{ $settings['portrait_flames_overlay_image'] ?? '/images/placeholder-2-3.svg'}}">
                                                Portrait flames overlay
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-3 text-center mb-3">
                                            <x-select-image-component name="portrait_devils_overlay_image" url="{{ $settings['portrait_devils_overlay_image'] ?? '/images/placeholder-2-3.svg'}}">
                                                Portrait devils overlay
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-3 text-center">
                                            <x-select-image-component name="selfie_flames_overlay_image" url="{{ $settings['selfie_flames_overlay_image'] ?? '/images/placeholder-3-2.svg'}}">
                                                Selfie flames overlay
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-3 text-center">
                                            <x-select-image-component name="selfie_devils_overlay_image" url="{{ $settings['selfie_devils_overlay_image'] ?? '/images/placeholder-3-2.svg'}}">
                                                Selfie devils overlay
                                            </x-select-image-component>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-12">
                                            <p class="mb-3"><b>Device Restriction Info</b></p>
                                        </div>
                                        <div class="col-lg-8 col-md-7">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">iOS version</span>
                                                            <input class="form-control" type="number" name="settings[ios_version]" id="ios_version" step="1" min="0" inputmode="numeric" value="{{ $settings['ios_version'] ?? '' }}" placeholder="" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">iPadOS version</span>
                                                            <input class="form-control" type="number" name="settings[ipad_version]" id="ipad_version" step="1" min="0" inputmode="numeric" value="{{ $settings['ipad_version'] ?? '' }}" placeholder="" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Android version</span>
                                                            <input class="form-control" type="number" name="settings[android_version]" id="android_version" step="1" min="0" inputmode="numeric" value="{{ $settings['android_version'] ?? '' }}" placeholder="" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-4 col-md-5 text-center">
                                            <x-select-image-component name="device_restriction_logo" url="{{ $settings['device_restriction_logo'] ?? ''}}">
                                                Logo
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-12">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="device_restriction_heading">Heading</label>
                                                        <input class="form-control" type="text" name="settings[device_restriction_heading]" id="device_restriction_heading" value="{{ $settings['device_restriction_heading'] ?? '' }}" placeholder="Enter heading" />
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="device_restriction_sub_heading">Sub heading</label>
                                                        <input class="form-control" type="text" name="settings[device_restriction_sub_heading]" id="device_restriction_sub_heading" value="{{ $settings['device_restriction_sub_heading'] ?? '' }}" placeholder="Enter sub heading" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                             <div class="card card-secondary">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-12 pb-3">
                                            <p class="mb-3"><b>Splash Screen Assets & Timing</b></p>
                                        </div>
                                        <div class="col-6 text-center mb-3">
                                            <x-select-image-component name="splash_screen_gif_image" url="{{ $settings['splash_screen_gif_image'] ?? ''}}">
                                                GIF
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="splash_default_time">Default time (seconds)</label>
                                                <input class="form-control" type="number" name="settings[splash_default_time]" id="splash_default_time" min="0" step="1" inputmode="numeric" value="{{ $settings['splash_default_time'] ?? '' }}" placeholder="Enter default time" />
                                            </div>
                                            <div class="form-group mb-0">
                                                <label for="thankyou_page_time">Thankyou page time (seconds)</label>
                                                <input class="form-control" type="number" name="settings[splash_thankyou_page_time]" id="thankyou_page_time" min="0" step="1" inputmode="numeric" value="{{ $settings['splash_thankyou_page_time'] ?? '' }}" placeholder="Enter thankyou time" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="card card-secondary">
                                <div class="card-body">
                                    <p class="mb-4"><b>Notification Messages</b></p>
                                    
                                    <!-- Tabs Navigation -->
                                    <ul class="nav nav-pills selfie-tabs gap-2" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active" id="english-tab" data-bs-toggle="tab" data-bs-target="#english" type="button" role="tab" aria-controls="english" aria-selected="true">English</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="french-tab" data-bs-toggle="tab" data-bs-target="#french" type="button" role="tab" aria-controls="french" aria-selected="false">Français</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="dutch-tab" data-bs-toggle="tab" data-bs-target="#dutch" type="button" role="tab" aria-controls="dutch" aria-selected="false">Nederlands</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="german-tab" data-bs-toggle="tab" data-bs-target="#german" type="button" role="tab" aria-controls="german" aria-selected="false">German</button>
                                        </li>
                                    </ul>
                                    
                                    <!-- Tabs Content -->
                                    <div class="tab-content pt-3">
                                        <!-- English Tab -->
                                        <div class="tab-pane fade show active" id="english" role="tabpanel" aria-labelledby="english-tab">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_1]" id="message_1" value="{{ $settings['video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_2]" id="message_2" value="{{ $settings['video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_3]" id="message_3" value="{{ $settings['video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_1_plural]" id="message_1_plural" value="{{ $settings['video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_2_plural]" id="message_2_plural" value="{{ $settings['video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_3_plural]" id="message_3_plural" value="{{ $settings['video_notification_message_3_plural'] ?? '' }}" placeholder="Enter message 3 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- French Tab -->
                                        <div class="tab-pane fade" id="french" role="tabpanel" aria-labelledby="french-tab">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_1]" id="fr_message_1" value="{{ $settings['fr_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_2]" id="fr_message_2" value="{{ $settings['fr_video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_3]" id="fr_message_3" value="{{ $settings['fr_video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_1_plural]" id="fr_message_1_plural" value="{{ $settings['fr_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_2_plural]" id="fr_message_2_plural" value="{{ $settings['fr_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_3_plural]" id="fr_message_3_plural" value="{{ $settings['fr_video_notification_message_3_plural'] ?? '' }}" placeholder="Enter message 3 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Dutch Tab -->
                                        <div class="tab-pane fade" id="dutch" role="tabpanel" aria-labelledby="dutch-tab">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_1]" id="nl_message_1" value="{{ $settings['nl_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_2]" id="nl_message_2" value="{{ $settings['nl_video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_3]" id="nl_message_3" value="{{ $settings['nl_video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_1_plural]" id="nl_message_1_plural" value="{{ $settings['nl_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_2_plural]" id="nl_message_2_plural" value="{{ $settings['nl_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_3_plural]" id="nl_message_3_plural" value="{{ $settings['nl_video_notification_message_3_plural'] ?? '' }}" placeholder="Enter message 3 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- German Tab -->
                                        <div class="tab-pane fade" id="german" role="tabpanel" aria-labelledby="german-tab">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_1]" id="de_message_1" value="{{ $settings['de_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_2]" id="de_message_2" value="{{ $settings['de_video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_3]" id="de_message_3" value="{{ $settings['de_video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_1_plural]" id="de_message_1_plural" value="{{ $settings['de_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_2_plural]" id="de_message_2_plural" value="{{ $settings['de_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text">Message 3 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_3_plural]" id="de_message_3_plural" value="{{ $settings['de_video_notification_message_3_plural'] ?? '' }}" placeholder="Enter message 3 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <p class="note mt-3"><b>Note:</b> If you want to display the selected players name in the message, you need to use the <b>{player}</b> placeholder. Similarly, to show the selected location, you must use the <b>{location}</b> placeholder in the message.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            @php
                                $printerMiddlewareEnabled = isset($settings['printer_ip_middleware_enabled'])
                                    ? (string) $settings['printer_ip_middleware_enabled'] === '1'
                                    : true;
                            @endphp
                            <div class="card card-secondary printer-ip-card">
                                <div class="card-body p-0">
                                    <div class="printer-ip-card__hero">
                                        <div>
                                            <h5 class="mb-2 text-dark">Printer Access Control</h5>
                                            <p class="text-muted mb-0">Choose which printer device IP addresses are allowed to connect to this system.</p>
                                        </div>
                                        <div class="printer-ip-card__status {{ $printerMiddlewareEnabled ? 'is-enabled' : 'is-disabled' }}" id="printer-ip-status-badge">
                                            {{ $printerMiddlewareEnabled ? 'Enabled' : 'Disabled' }}
                                        </div>
                                    </div>

                                    <div class="printer-ip-card__content">
                                        <div class="printer-ip-toggle-row">
                                            <div>
                                                <p class="mb-1 font-weight-bold">Protection status</p>
                                                <p class="text-muted mb-0" id="printer-ip-status-text">
                                                    {{ $printerMiddlewareEnabled ? 'Only the IP addresses listed below can connect to the printer service.' : 'All printer service requests are currently allowed, even if the IP address is not listed below.' }}
                                                </p>
                                            </div>
                                            <label class="printer-ip-switch mb-0" for="printer_ip_middleware_enabled">
                                                <input type="hidden" name="settings[printer_ip_middleware_enabled]" value="0">
                                                <input
                                                    name="settings[printer_ip_middleware_enabled]"
                                                    value="1"
                                                    type="checkbox"
                                                    id="printer_ip_middleware_enabled"
                                                    class="printer-ip-switch__input"
                                                    {{ $printerMiddlewareEnabled ? 'checked' : '' }}>
                                                <span class="printer-ip-switch__track">
                                                    <span class="printer-ip-switch__thumb"></span>
                                                </span>
                                            </label>
                                        </div>

                                        <div class="printer-ip-editor">
                                            <div class="printer-ip-editor__header">
                                                <div>
                                                    <label for="printer_allowed_ips" class="form-label mb-1 font-weight-bold">Approved Printer IP Addresses</label>
                                                    <p class="text-muted mb-0">Enter the printer device IP addresses you want to allow, separated by commas.</p>
                                                </div>
                                                <div class="printer-ip-editor__count">
                                                    <span class="badge badge-light" id="printer-ip-count-badge">
                                                        {{ count($printerAllowedIps ?? []) }} configured
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text printer-ip-input-icon">
                                                        <i class="fas fa-network-wired"></i>
                                                    </span>
                                                </div>
                                                <textarea
                                                    class="form-control printer-ip-textarea @error('printer_allowed_ips') is-invalid @enderror"
                                                    name="printer_allowed_ips"
                                                    id="printer_allowed_ips"
                                                    rows="5"
                                                    placeholder="122.179.88.187, 192.168.1.24, 10.0.0.15">{{ old('printer_allowed_ips', implode(', ', $printerAllowedIps ?? [])) }}</textarea>
                                                @error('printer_allowed_ips')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-center">
                        <button class="main-btn d-inline-flex align-items-center justify-content-center" type="submit" style="min-width: 140px;">
                            <span class="save-text">Update</span>
                            <span class="save-spinner spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true" style="display:none;"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('page_scripts')
    <style>
        .printer-ip-card {
            border: 1px solid rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .printer-ip-card__hero {
            background: #fff;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .printer-ip-card__eyebrow {
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 0.72rem;
            font-weight: 700;
            color: #6c757d;
        }

        .printer-ip-card__status {
            border-radius: 999px;
            padding: 0.45rem 0.9rem;
            font-size: 0.85rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .printer-ip-card__status.is-enabled {
            background: #d9f8e5;
            color: #146c43;
        }

        .printer-ip-card__status.is-disabled {
            background: #fde2e1;
            color: #b42318;
        }

        .printer-ip-card__content {
            padding: 1.5rem;
        }

        .printer-ip-toggle-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: #fbfcfe;
            border: 1px solid #e6ebf1;
            border-radius: 1rem;
            margin-bottom: 1.25rem;
        }

        .printer-ip-switch {
            cursor: pointer;
        }

        .printer-ip-switch__input {
            display: none;
        }

        .printer-ip-switch__track {
            width: 64px;
            height: 34px;
            border-radius: 999px;
            background: #c8d1dc;
            display: inline-flex;
            align-items: center;
            padding: 4px;
            transition: background 0.2s ease;
        }

        .printer-ip-switch__thumb {
            width: 26px;
            height: 26px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 2px 6px rgba(16, 24, 40, 0.18);
            transition: transform 0.2s ease;
        }

        .printer-ip-switch__input:checked + .printer-ip-switch__track {
            background: #198754;
        }

        .printer-ip-switch__input:checked + .printer-ip-switch__track .printer-ip-switch__thumb {
            transform: translateX(30px);
        }

        .printer-ip-editor {
            border: 1px solid #e6ebf1;
            border-radius: 1rem;
            padding: 1.25rem;
            background: #fff;
        }

        .printer-ip-editor__header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .printer-ip-input-icon {
            background: #f4f6f9;
            color: #425466;
            border-right: 0;
            align-items: flex-start;
            padding-top: 0.9rem;
        }

        .printer-ip-textarea {
            border-left: 0;
            min-height: 180px;
            font-family: Consolas, Monaco, monospace;
            line-height: 1.6;
        }

        .printer-ip-helper-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .printer-ip-helper-card {
            border-radius: 0.85rem;
            background: #f8fafc;
            border: 1px solid #e9eef5;
            padding: 0.85rem 1rem;
        }

        .printer-ip-helper-card__label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        @media (max-width: 767.98px) {
            .printer-ip-card__hero,
            .printer-ip-toggle-row,
            .printer-ip-editor__header {
                flex-direction: column;
                align-items: stretch;
            }

            .printer-ip-helper-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
        $('#add-color-input').on('click', function() {
            var $colorInput = $(
                '<div class="position-relative"><span class="remove-color"><i class="fa fa-close" style = "font-size:18px; color:red;" > </i></span> <input type = "color" class = "color-input"> </div>'
            );
            setTimeout(() => {
                updateGradientPreview();
            }, 500);


            $('#color-inputs-container').append($colorInput);
            $colorInput.on('change', function() {
                updateGradientPreview();
            });
        });

        $('.color-input').on('change', function() {
            updateGradientPreview();
        });

        $('#gradient-position').on('change', function() {
            updateGradientPreview();
        })

        function updateGradientPreview() {
            var colors = [];

            $('.color-input').each(function() {
                colors.push($(this).val());
            });

            if (colors.length === 1) {
                colors.push(colors[0])
            }

            var gradientPosition = $('#gradient-position').val();
            var gradientValue = 'linear-gradient(' + gradientPosition + ', ' + colors.join(', ') + ')';
            // console.log(colors.toString());


            $('#hidden-background-color').val(gradientValue);
            $('#gradient-preview').css('background', gradientValue);
        }
        $(document).ready(function() {
            updateGradientPreview();

            $('body').on('click', '.remove-color', function() {

                $(this).parent().remove();
                updateGradientPreview();
            });

            $('body').on('click', '.bg-lang-btn', function() {
                var selectedLang = $(this).data('bg-lang');

                $('.bg-lang-btn').removeClass('active').attr('aria-selected', 'false');
                $(this).addClass('active').attr('aria-selected', 'true');

                $('.bg-lang-fields').addClass('d-none');
                $('.bg-lang-fields[data-bg-lang="' + selectedLang + '"]').removeClass('d-none');
            });

            $('form[action="{{ route('app_settings.update') }}"]').on('submit', function() {
                var $button = $(this).find('button[type="submit"]');
                $button.prop('disabled', true);
                $button.find('.save-text').text('Updating...');
                $button.find('.save-spinner').show();
            });

            function updatePrinterIpUi() {
                var isEnabled = $('#printer_ip_middleware_enabled').is(':checked');
                var rawValue = $('#printer_allowed_ips').val() || '';
                var count = rawValue
                    .split(/[\n,]+/)
                    .map(function(item) {
                        return item.trim();
                    })
                    .filter(function(item) {
                        return item.length > 0;
                    }).length;

                $('#printer-ip-status-badge')
                    .toggleClass('is-enabled', isEnabled)
                    .toggleClass('is-disabled', !isEnabled)
                    .text(isEnabled ? 'Enabled' : 'Disabled');

                $('#printer-ip-status-text').text(
                    isEnabled
                        ? 'Only the IP addresses listed below can connect to the printer service.'
                        : 'All printer service requests are currently allowed, even if the IP address is not listed below.'
                );

                $('#printer-ip-count-badge').text(count + ' saved');
            }

            $('#printer_ip_middleware_enabled, #printer_allowed_ips').on('change keyup', updatePrinterIpUi);
            updatePrinterIpUi();
        })
    </script>
@endpush
