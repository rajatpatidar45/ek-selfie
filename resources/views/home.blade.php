<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="utf-8" />
        <link rel="icon" href="/favicon.ico?version=1.0.1" />
        <link rel="apple-touch-icon" sizes="120x120" href="/apple-touch-icon.png?version=1.0.1">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?version=1.0.1">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?version=1.0.1">

        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests" />

        <link rel="mask-icon" href="/safari-pinned-tab.svg?version=1.0.1" color="#5bbad5">
        <meta name="msapplication-TileColor" content="#da532c">
        <meta name="theme-color" content="#ffffff">
        <meta http-equiv="ScreenOrientation" content="autoRotate:disabled">

        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="theme-color" content="#000000" />
        <!-- <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests"> -->
        <link rel="apple-touch-icon" href="/logo192.png" />
        
        <title>Selfie 2.0 - EK 2024</title>
        <meta name="description" content="Take a Selfie with the Santa Claus" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" />

        <!--- Facebook Meta tags for seo -->
        <meta property="og:title" content="Selfie 2.0 - EK 2024" />
        <meta property="og:description" content="Take a Selfie with the Santa Claus">
        <meta property="og:url" content="{{ Request::url() }}" />
        <meta property="og:image" content="{{url('/images/logo-mivb.png')}}">

        <!-- Twitter tags ----->
        <meta name="twitter:title" content="Selfie 2.0 - EK 2024">
        <meta name="twitter:description" content="Take a Selfie with the Santa Claus">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{url('/images/logo-mivb.png')}}">

        <meta http-equiv="ScreenOrientation" content="autoRotate:disabled">

        <link
        href="https://cdn.jsdelivr.net/npm/remixicon@2.2.0/fonts/remixicon.css"
        rel="stylesheet"
        />
        <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        />

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.20.0/jquery.validate.min.js"></script>

        <link rel="stylesheet" href="{{ asset('front/assets/css/bootstrap.min.css') }}" />
        <link rel="stylesheet" href="{{ asset('front/assets/css/front.css?v='.date('YmdHi')) }}" />
        <link rel="stylesheet" href="{{ asset('front/assets/css/style.css?v='.date('YmdHi')) }}" />
        @vite(['resources/js/app.js'])
        
    </head>

    <body class="welcome-screen layout-screen">
        <noscript>You need to enable JavaScript to run this app.</noscript>
        <div id="root"></div>
        <div id="landscape-screen">
            <h3>Please rotate your device</h3>
            <p>We don't support landscape mode yet. Please go back to portrait mode for the best experience.</p>
        </div>
        
    </body>

    <script>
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
                document.documentElement.style.setProperty('--color-primary', appSettings?.app_primary_color)
            }

            if (appSettings?.app_secondary_color) {
                document.documentElement.style.setProperty('--light-color', appSettings?.app_secondary_color)
            }

            if (appSettings?.button_text_color) {
                document.documentElement.style.setProperty('--btn-text-color', appSettings?.button_text_color)
            }

            if (appSettings?.button_background_color) {
                document.documentElement.style.setProperty('--btn-background-color', appSettings?.button_background_color)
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

    <script src="{{ asset('front/assets/js/bootstrap.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/regular.min.js"></script>
</html>
