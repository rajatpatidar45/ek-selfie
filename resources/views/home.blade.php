<!DOCTYPE html>
@php($gtmKey = $is_kiosk_enabled
    ? config('services.gtm_kiosk.key')
    : config('services.gtm_app.key'))
<html lang="en">

    <head>
        @if($gtmKey)
        <script nonce="{{ $nonce }}">
            (function(w, d, s, l, i) {
                w[l] = w[l] || [];
                w[l].push({
                    'gtm.start': new Date().getTime(),
                    event: 'gtm.js'
                });
                var f = d.getElementsByTagName(s)[0],
                    j = d.createElement(s),
                    dl = l != 'dataLayer' ? '&l=' + l : '';
                j.async = true;
                j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;

                var n = d.querySelector('[nonce]');
                if (n) j.setAttribute('nonce', n.nonce || n.getAttribute('nonce'));

                f.parentNode.insertBefore(j, f);
            })(window, document, 'script', 'dataLayer', '{{ $gtmKey }}');
        </script>
        <script nonce="{{ $nonce }}">
            window.dataLayer = window.dataLayer || [];
            function gtag(){ dataLayer.push(arguments); }
            gtag('js', new Date());

            gtag('config', '{{ $gtmKey }}', {
                page_path: window.location.pathname + window.location.search
            });
        </script>
        @endif

        <meta charset="utf-8" />
        <link rel="icon" type="image/png" href="/favicon/favicon-96x96.png" sizes="96x96" />
        <link rel="icon" type="image/svg+xml" href="/favicon/favicon.svg" />
        <link rel="shortcut icon" href="/favicon/favicon.ico" />
        <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png" />
        <meta name="apple-mobile-web-app-title" content="Selfie-App" />
        <link rel="manifest" href="/favicon/site.webmanifest" />
        <!-- <link rel="icon" href="/favicon.ico?version=1.0.1" /> -->
        <!-- <link rel="apple-touch-icon" sizes="120x120" href="/apple-touch-icon.png?version=1.0.1"> -->
        <!-- <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?version=1.0.1"> -->
        <!-- <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?version=1.0.1"> -->

        <link rel="mask-icon" href="/safari-pinned-tab.svg?version=1.0.1" color="#5bbad5">
        <meta name="msapplication-TileColor" content="#da532c">
        <meta name="theme-color" content="#ffffff">
        <meta http-equiv="ScreenOrientation" content="autoRotate:disabled">

        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
        <meta name="theme-color" content="#000000" />
        <!-- <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests"> -->
        <link rel="apple-touch-icon" href="/logo192.png" />
        
        <title>Selfie-App</title>
        <meta name="description" content="Photo-experience for Redfans" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" />

        <!--- Facebook Meta tags for seo -->
        <meta property="og:title" content="Selfie-App" />
        <meta property="og:description" content="Photo-experience for Redfans">
        <meta property="og:url" content="{{ Request::url() }}" />
        <meta property="og:image" content="{{url('/images/logo-mivb.png')}}">

        <meta http-equiv="ScreenOrientation" content="autoRotate:disabled">

        <link href="https://cdn.jsdelivr.net/npm/remixicon@2.2.0/fonts/remixicon.css" rel="stylesheet" />
        {{-- <link  rel="stylesheet"  href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" /> --}}
        <link rel="stylesheet" href="{{ asset('front/assets/css/font-awesome.min.css') }}" />

        <script src="{{ asset('front/assets/js/jquery.min.js') }}"></script>
        <script src="{{ asset('front/assets/js/jquery.validate.min.js') }}"></script>
        {{-- <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script> --}}
        {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.20.0/jquery.validate.min.js"></script> --}}

        <link rel="stylesheet" href="{{ asset('front/assets/css/bootstrap.min.css') }}" />
        <link rel="stylesheet" href="{{ asset('front/assets/css/front.css?v='.date('YmdHi')) }}" />
        <link rel="stylesheet" href="{{ asset('front/assets/css/style.css?v='.date('YmdHi')) }}" />
        @vite(['resources/js/app.js'])

    </head>

    <body class="welcome-screen layout-screen ">
        @if($gtmKey)
        <!-- Google Tag Manager (noscript) -->
        <noscript>
            <iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmKey }}"
                    height="0" width="0" style="display:none;visibility:hidden">
            </iframe>
        </noscript>
        <!-- End Google Tag Manager (noscript) -->
        @endif
        <noscript>You need to enable JavaScript to run this app.</noscript>
       
        @if(($is_staging_enabled &&  !$is_passcode_validated && !$is_kiosk_enabled) || ($is_kiosk_enabled && $is_kiosk_protection_enabled && !$is_passcode_validated) )
            @include('components.passcode_page')
        @else
           <div id="root" class="{{ $is_kiosk_enabled ? 'kiosk-class' : '' }}"></div>
        @endif
    </body> 

    {{-- <script src="{{ asset('front/assets/js/front.main.js') }}"></script> --}}
    <script nonce="{{ $nonce}}">
        const _PROFILE = '{{ env('VITE_APP_PROFILE') }}' ?? 'mock'
        const _APP_IMAGE_PATH = '{{ env('VITE_APP_IMAGE_PATH') }}' ?? 'http://127.0.0.1:8000'
        const appSettings = {!! json_encode($app_settings) !!};
        const fields = {!! json_encode($fields) !!}
        localStorage.setItem('local_fields', JSON.stringify(fields));
        if (_PROFILE !== 'mock') {
            if (appSettings?.background_gradient_color) {
                document.documentElement.style.setProperty(
                    '--purple-color',
                    appSettings?.background_gradient_color,
                )
            }

            if (appSettings?.app_primary_color) {
                document.documentElement.style.setProperty('--light-color', appSettings?.app_primary_color)
                document.documentElement.style.setProperty('--color-white', appSettings?.app_primary_color)
            }

            if (appSettings?.app_secondary_color) {
                document.documentElement.style.setProperty('--color-black', appSettings?.app_secondary_color)
            }

            if (appSettings?.button_text_color) {
                document.documentElement.style.setProperty('--color-primary', appSettings?.button_text_color)
            }

            if (appSettings?.button_background_color) {
                document.documentElement.style.setProperty('--color-gray', appSettings?.button_background_color)
            }

            if (appSettings?.app_background_image) {
                const url = `url(${appSettings?.app_background_image})`
                document.documentElement.style.setProperty('--background-image', url)
            }

            if (appSettings?.app_welcome_background_image) {
                const url = `url(${appSettings?.app_welcome_background_image}), linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75))`
                document.documentElement.style.setProperty('--welcome-background-image', url)
            }

        } else {
            document.documentElement.style.setProperty('--background-image',
                'url(/images/background_image.jpeg)')
        }
    </script>

    {{-- Custom script to handle passcode form submission --}}
    <script nonce="{{ $nonce}}">
    $(document).ready(function() {
        var passcodeForm = $('#passcodeForm');
        if (passcodeForm.length) {
            var submitBtn = $('#submitBtn');
            var btnText = submitBtn.find('.btn-text');
            var passcodeInput = $('#staging_passcode');
            var passcodeError = $('#passcodeError');
            var isNavigatingAway = false;
            var submitFormNormally = function() {
                isNavigatingAway = true;
                passcodeForm.removeData('isSubmitting');
                passcodeForm[0].submit();
            };
            var resetSubmitState = function() {
                if (isNavigatingAway) {
                    return;
                }

                btnText.text('Submit');
                submitBtn.removeClass('loading');
                submitBtn.prop('disabled', false);
                passcodeForm.removeData('isSubmitting');
            };
            var showError = function(message) {
                if (!passcodeError.length) {
                    return;
                }

                passcodeError.text(message).show();
            };
            var clearError = function() {
                if (!passcodeError.length) {
                    return;
                }

                passcodeError.text('').hide();
            };

            passcodeForm.on('submit', function(event) {
                event.preventDefault();

                if (this.checkValidity && !this.checkValidity()) {
                    this.reportValidity();
                    resetSubmitState();
                    return;
                }

                if (passcodeForm.data('isSubmitting')) {
                    return;
                }

                passcodeForm.data('isSubmitting', true);
                clearError();

                btnText.text('Submitting...');
                submitBtn.addClass('loading');
                submitBtn.prop('disabled', true);

                $.ajax({
                    url: passcodeForm.attr('action'),
                    method: 'POST',
                    data: passcodeForm.serialize(),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).done(function() {
                    window.location.reload();
                }).fail(function(xhr) {
                    if (xhr.status === 419) {
                        submitFormNormally();
                        return;
                    }

                    var message = 'Unable to verify passcode. Please try again.';

                    if (xhr.responseJSON) {
                        if (xhr.responseJSON.errors) {
                            var firstErrorKey = Object.keys(xhr.responseJSON.errors)[0];
                            var firstError = xhr.responseJSON.errors[firstErrorKey];
                            if (Array.isArray(firstError) && firstError.length) {
                                message = firstError[0];
                            }
                        } else if (xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                    }

                    showError(message);
                    resetSubmitState();
                }).always(function() {
                    if (passcodeForm.data('isSubmitting')) {
                        return;
                    }

                    resetSubmitState();
                });
            });

            passcodeInput.on('input', function() {
                isNavigatingAway = false;
                clearError();
                resetSubmitState();
            });

            $(window).on('pageshow', function() {
                isNavigatingAway = false;
                clearError();
                resetSubmitState();
            });
        } else {
            // console.log('passcodeForm not found'); // Debug log
        }
    });
    </script>

    <script src="{{ asset('front/assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('front/assets/js/font-awesome.min.js') }}"></script>
    {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/regular.min.js"></script> --}}
</html>
