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
                                        {{-- <div class="col-3 text-center">
                                            <x-select-image-component name="second_logo" url="{{ $settings['second_logo'] ?? ''}}">
                                                Second logo
                                            </x-select-image-component>
                                        </div> --}}
                                        <div class="col-4 text-center">
                                            <x-select-image-component name="funfactor_with_photo_image" url="{{ $settings['funfactor_with_photo_image'] ?? '/front/assets/img/with_photo.png' }}">
                                                Fun factor photo logo
                                            </x-select-image-component>
                                        </div>
                                        <div class="col-4 text-center">
                                            <x-select-image-component name="funfactor_with_filter_image" url="{{ $settings['funfactor_with_filter_image'] ?? '/front/assets/img/with_filter.png' }}">
                                                Fun factor filter logo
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
                                                          <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6 text-center">
                                                            <x-color-component name="settings[button_text_color]" value="{{ $settings['button_text_color'] ?? null }}">
                                                            </x-color-component>
                                                            <span class="text-size">Primary Color</span>
                                                        </div>
                                                         <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6 text-center">
                                                            <x-color-component name="settings[button_background_color]" value="{{ $settings['button_background_color'] ?? null }}">
                                                            </x-color-component>                                                    
                                                            <span class="text-size">Primary Button Text</span>
                                                        </div>
                                                        <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6 text-center">
                                                            <x-color-component name="settings[app_primary_color]" value="{{ $settings['app_primary_color'] ?? null }}">
                                                            </x-color-component>
                                                            <span class="text-size">Secondary Color</span>
                                                        </div>
                                                        <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6 text-center">
                                                            <x-color-component name="settings[app_secondary_color]" value="{{ $settings['app_secondary_color'] ?? null }}">
                                                            </x-color-component>
                                                            <span class="text-size">Secondary Button Text</span>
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
                                                    <div class="d-flex align-items-center gap-3 flex-wrap">
                                                        @foreach (\App\Utils\Constants::LANGUAGES as $key=>$language )
                                                            <label class="custom-checkbox">
                                                                <input type="checkbox"
                                                                    {{ in_array($key, $selected_lang) ? 'checked' : ''}}
                                                                    value="{{ $key }}"
                                                                    name="app_locale[]">

                                                                <span class="checkmark"></span>
                                                                <span class="label-text">{{ $language['name'] }}</span>
                                                            </label>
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
                                                                <div class="custom-control custom-switch mt-3">
                                                                    <input type="hidden" class="custom-control-input" name="settings[is_protected]" id="is_protected_hidden" value="0">
                                                                    <input name="settings[is_protected]" value="1" type="checkbox" id="is_protected_checkbox" class="custom-control-input m-1" {{ isset($settings['is_protected']) && $settings['is_protected'] == '1' ? 'checked' : '' }}>
                                                                    <label class="custom-control-label" for="is_protected_checkbox"></label>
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
                                                                 <div class="custom-control custom-switch mt-3">
                                                                    <input type="hidden" name="settings[is_kiosk_protected]" id="is_kiosk_protected_hidden" value="0">
                                                                    <input name="settings[is_kiosk_protected]" value="1" type="checkbox" id="is_kiosk_protected_checkbox" class="custom-control-input m-1" {{ isset($settings['is_kiosk_protected']) && $settings['is_kiosk_protected'] == '1' ? 'checked' : '' }}>
                                                                    <label class="custom-control-label" for="is_kiosk_protected_checkbox"></label>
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
                                            <div class="border rounded h-100">
                                                 <span class="d-flex border-bottom mb-2 py-2 px-3 justify-content-between">
                                                    <p class="mb-1 d-flex align-items-center gap-1">
                                                        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="15" height="15" x="0" y="0" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M256 0C153.755 0 70.573 83.182 70.573 185.426c0 126.888 165.939 313.167 173.004 321.035 6.636 7.391 18.222 7.378 24.846 0 7.065-7.868 173.004-194.147 173.004-321.035C441.425 83.182 358.244 0 256 0zm0 278.719c-51.442 0-93.292-41.851-93.292-93.293S204.559 92.134 256 92.134s93.291 41.851 93.291 93.293-41.85 93.292-93.291 93.292z" fill="#40c1e1" opacity="1" data-original="#000000" class=""></path></g></svg>
                                                        <b>No background</b>
                                                    </p>
                                                    <div class="custom-control custom-switch p-0 m-0 ml-2 pr-8">
                                                        <input disabled type="hidden" name="settings[is_no_background]" id="is_no_background_hidden" value="0">
                                                        <input disabled name="settings[is_no_background]" value="1" type="checkbox" id="is_no_background_checkbox" class="custom-control-input m-1" {{ isset($settings['is_no_background']) && $settings['is_no_background'] == '1' ? 'checked' : '' }}>
                                                        <label class="custom-control-label" for="is_no_background_checkbox"></label>
                                                    </div>
                                                </span>
                                                 <div class="p-3">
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
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-12">
                                            <div class="border rounded h-100">
                                                <span class="d-flex border-bottom mb-2 py-2 px-3 justify-content-between">
                                                    <p class="mb-1 d-flex align-items-center gap-1">
                                                        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" x="0" y="0" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path fill="#40c1e1" fill-rule="evenodd" d="M10.985 7c0 1.1-.9 2-2 2s-2-.9-2-2 .9-2 2-2 2 .9 2 2zm.6 7.05 3.49-5.59c.41-.65 1.36-.62 1.73.05l4.88 9.01c.36.67-.12 1.48-.88 1.48H3.195a.99.99 0 0 1-.86-1.49l3.08-5.48a1 1 0 0 1 1.5-.29l3.2 2.56c.46.37 1.15.26 1.47-.25z" clip-rule="evenodd" opacity="1" data-original="#000000" class=""></path></g></svg>
                                                        <b>Generate background</b>
                                                    </p>
                                                    <div class="custom-control custom-switch p-0 m-0 ml-2 pr-8">
                                                        <input type="hidden" name="settings[is_generate_background]" id="is_generate_background_hidden" value="0">
                                                        <input name="settings[is_generate_background]" value="1" type="checkbox" id="is_generate_background_checkbox" class="custom-control-input m-1" {{ isset($settings['is_generate_background']) && $settings['is_generate_background'] == '1' ? 'checked' : '' }}>
                                                        <label class="custom-control-label" for="is_generate_background_checkbox"></label>
                                                    </div>
                                                </span>
                                                <div class="p-3">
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
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-12">
                                            <div class="border rounded h-100">
                                               <span class="d-flex border-bottom mb-2 py-2 px-3 justify-content-between">
                                                    <p class="mb-1 d-flex align-items-center gap-2">
                                                        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="20" height="20" x="0" y="0" viewBox="0 0 467.968 467.968" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M264.704 96.512H51.2c-28.16 0-51.2 23.04-51.2 51.2v172.544c0 28.16 23.04 51.2 51.2 51.2h213.504c28.16 0 51.2-23.04 51.2-51.2V147.712c0-28.672-23.04-51.2-51.2-51.2zM430.08 124.672c-3.072.512-6.144 2.048-8.704 3.584l-79.872 46.08V293.12l80.384 46.08c14.848 8.704 33.28 3.584 41.984-11.264 2.56-4.608 4.096-9.728 4.096-15.36V154.368c0-18.944-17.92-34.304-37.888-29.696z" fill="#40c1e1" opacity="1" data-original="#000000" class=""></path></g></svg>
                                                        <b>Video Reel Shot</b>
                                                    </p>
                                                    <span class="badge badge-light text-muted px-3 py-2">App + Kiosk</span>
                                                </span>
                                                <div class="p-3">
                                                    <div class="d-flex justify-content-center mb-3 video-bg-icon">
                                                        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="80" height="80" x="0" y="0" viewBox="0 0 332.804 332.804" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M330.804 171.002c-3.6-6.4-12-8.8-18.8-4.8l-45.6 26.4-11.6 6.8v63.2l10.8 6.4c.4 0 .4.4.8.4l44.8 26c2 1.6 4.8 2.4 7.6 2.4 7.6 0 13.6-6 13.6-13.6v-53.6l.4-52.8c0-2.4-.4-4.8-2-6.8zM64.404 150.602c35.6 0 64.4-28.8 64.4-64.4 0-35.6-28.8-64.4-64.4-64.4s-64.4 28.8-64.4 64.4c-.4 35.6 28.8 64.4 64.4 64.4zm0-90.8c14.8 0 26.4 12 26.4 26.4 0 14.8-12 26.4-26.4 26.4-14.4 0-26.4-12-26.4-26.4-.4-14.8 11.6-26.4 26.4-26.4zM227.604 154.202c-10.4 5.2-22 8.4-34.4 8.4-15.2 0-29.6-4.4-41.6-12.4h-45.6c-12 8-26.4 12.4-41.6 12.4-12.4 0-24-2.8-34.4-8.4-9.2 5.2-15.6 15.6-15.6 26.8v97.6c0 18 14.8 32.4 32.4 32.4h164.4c18 0 32.4-14.8 32.4-32.4v-97.6c-.4-11.2-6.8-21.6-16-26.8zM193.204 150.602c35.6 0 64.4-28.8 64.4-64.4 0-35.6-28.8-64.4-64.4-64.4-35.6 0-64.4 28.8-64.4 64.4 0 35.6 28.8 64.4 64.4 64.4zm0-90.8c14.8 0 26.4 12 26.4 26.4 0 14.8-12 26.4-26.4 26.4-14.4 0-26.4-12-26.4-26.4 0-14.8 11.6-26.4 26.4-26.4z" fill="#40c1e1" opacity="1" data-original="#000000" class=""></path></g></svg>
                                                    </div>
                                                    {{-- <p class="text-muted small text-center mb-3">Control reel mode separately for the main app flow and kiosk flow using the same settings card design.</p> --}}
                                                    <div class="border rounded px-3 py-2 mb-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <p class="mb-0 font-weight-bold">App Mode</p>
                                                                <small class="text-muted">Enable reel capture for the regular app experience.</small>
                                                            </div>
                                                            <div class="custom-control custom-switch p-0 m-0 ml-2 pr-8">
                                                                <input type="hidden" name="settings[is_video_reel_app]" value="0">
                                                                <input name="settings[is_video_reel_app]" value="1" type="checkbox" id="is_video_reel_app_checkbox" class="custom-control-input m-1" {{ isset($settings['is_video_reel_app']) && (string) $settings['is_video_reel_app'] == '1' ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="is_video_reel_app_checkbox"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="border rounded px-3 py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <p class="mb-0 font-weight-bold">Kiosk Mode</p>
                                                                <small class="text-muted">Enable reel capture only when the kiosk domain is active.</small>
                                                            </div>
                                                            <div class="custom-control custom-switch p-0 m-0 ml-2 pr-8">
                                                                <input type="hidden" name="settings[is_video_reel_kiosk]" value="0">
                                                                <input name="settings[is_video_reel_kiosk]" value="1" type="checkbox" id="is_video_reel_kiosk_checkbox" class="custom-control-input m-1" {{ isset($settings['is_video_reel_kiosk']) && (string) $settings['is_video_reel_kiosk'] == '1' ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="is_video_reel_kiosk_checkbox"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    {{-- <div class="text-center no-background-div">
                                                        <x-select-image-component name="video_reel_image" url="{{ $settings['video_reel_image'] ?? ''}}">
                                                            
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
                                                    @endforeach --}}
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
                                                            @if ($locale == 'de')
                                                                @continue
                                                            @endif
                                                            <div class="col-lg-4 col-md-6 col-sm-6 col-6 text-center">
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
                                                            @if ($locale == 'de')
                                                                @continue
                                                            @endif
                                                            <div class="col-lg-4 col-md-6 col-sm-6 col-6 text-center">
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
                        <div class="col-6">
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
                                                        @if ($locale == 'de')
                                                            @continue
                                                        @endif
                                                            <div class="col-lg-4 col-md-6 col-sm-6 col-6 text-center">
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
                                                            @if ($locale == 'de')
                                                                @continue
                                                            @endif
                                                            <div class="col-lg-4 col-md-6 col-sm-6 col-6 text-center">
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
                                                            <span class="input-group-text w-130">iOS version</span>
                                                            <input class="form-control" type="number" name="settings[ios_version]" id="ios_version" step="1" min="0" inputmode="numeric" value="{{ $settings['ios_version'] ?? '' }}" placeholder="" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-130">iPadOS version</span>
                                                            <input class="form-control" type="number" name="settings[ipad_version]" id="ipad_version" step="1" min="0" inputmode="numeric" value="{{ $settings['ipad_version'] ?? '' }}" placeholder="" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-130">Android version</span>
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
                                                            <span class="input-group-text w-160">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_1]" id="message_1" value="{{ $settings['video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_2]" id="message_2" value="{{ $settings['video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_3]" id="message_3" value="{{ $settings['video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_1_plural]" id="message_1_plural" value="{{ $settings['video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[video_notification_message_2_plural]" id="message_2_plural" value="{{ $settings['video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Plural)</span>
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
                                                            <span class="input-group-text w-160">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_1]" id="fr_message_1" value="{{ $settings['fr_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_2]" id="fr_message_2" value="{{ $settings['fr_video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_3]" id="fr_message_3" value="{{ $settings['fr_video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_1_plural]" id="fr_message_1_plural" value="{{ $settings['fr_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[fr_video_notification_message_2_plural]" id="fr_message_2_plural" value="{{ $settings['fr_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Plural)</span>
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
                                                            <span class="input-group-text w-160">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_1]" id="nl_message_1" value="{{ $settings['nl_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Singular)</span>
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
                                                            <span class="input-group-text w-160">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_1_plural]" id="nl_message_1_plural" value="{{ $settings['nl_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[nl_video_notification_message_2_plural]" id="nl_message_2_plural" value="{{ $settings['nl_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Plural)</span>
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
                                                            <span class="input-group-text w-160">Message 1 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_1]" id="de_message_1" value="{{ $settings['de_video_notification_message_1'] ?? '' }}" placeholder="Enter message 1" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_2]" id="de_message_2" value="{{ $settings['de_video_notification_message_2'] ?? '' }}" placeholder="Enter message 2" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Singular)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_3]" id="de_message_3" value="{{ $settings['de_video_notification_message_3'] ?? '' }}" placeholder="Enter message 3" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 1 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_1_plural]" id="de_message_1_plural" value="{{ $settings['de_video_notification_message_1_plural'] ?? '' }}" placeholder="Enter message 1 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 2 (Plural)</span>
                                                            <input class="form-control" type="text" name="settings[de_video_notification_message_2_plural]" id="de_message_2_plural" value="{{ $settings['de_video_notification_message_2_plural'] ?? '' }}" placeholder="Enter message 2 plural" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-group video-message-group mb-0">
                                                        <div class="input-group">
                                                            <span class="input-group-text w-160">Message 3 (Plural)</span>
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
                            {{-- <div class="card card-secondary printer-ip-card">
                                <div class="card-body p-0">
                                    <div class="printer-ip-card__hero">
                                        <div>
                                            <p class="mb-2"><b>Printer Access Control </b></p>
                                            <p class="text-muted mb-0">Choose which printer device IP addresses are allowed to connect to this system.</p>
                                        </div>
                                        <div class="printer-ip-card__status {{ $printerMiddlewareEnabled ? 'is-enabled' : 'is-disabled' }}" id="printer-ip-status-badge">
                                            {{ $printerMiddlewareEnabled ? 'Enabled' : 'Disabled' }}
                                        </div>
                                    </div>

                                    <div class="printer-ip-card__content">
                                        <div class="printer-ip-toggle-row form-check form-switch">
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
                                                    class="form-check-input m-1"
                                                    {{ $printerMiddlewareEnabled ? 'checked' : '' }}>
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
                            </div> --}}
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
