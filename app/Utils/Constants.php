<?php


namespace App\Utils;


class Constants
{
    const APP_SETTINGS_CSS = "app_css";
    const APP_SETTINGS_TRANSLATION_URL = "translation_url";
    const APP_SETTINGS_MAIN_LOGO = "main_logo";
    const APP_SETTINGS_SECOND_LOGO = "second_logo";
    const APP_SETTINGS_APP_BACKGROUND_COLOR = "app_background_color";
    const APP_SETTINGS_APP_BACKGROUND_IMAGE = "app_background_image";
    const APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE = "app_welcome_background_image";
    const APP_SETTINGS_FUNFACTOR_WITH_PHOTO_IMAGE = "funfactor_with_photo_image";
    const APP_SETTINGS_FUNFACTOR_WITH_FILTER_IMAGE = "funfactor_with_filter_image";
    const APP_SETTINGS_PRIMARY_COLOR = "app_primary_color";
    const APP_SETTINGS_SECONDARY_COLOR = "app_secondary_color";
    const APP_SETTINGS_REGISTRATION_REQUIRED = "app_registration_required";
    const APP_SETTINGS_BACKGROUND_GREDIENT_COLOR = 'background_gradient_color';
    const APP_SETTINGS_BUTTON_TEXT_COLOR = 'button_text_color';
    const APP_SETTINGS_BUTTON_BACKGROUND_COLOR = 'button_background_color';
    const APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE = "portrait_overlay_image";
    const APP_SETTINGS_SELFIE_OVERLAY_IMAGE = "selfie_overlay_image";
    const APP_SETTINGS_PORTRAIT_FLAMES_OVERLAY_IMAGE = "portrait_flames_overlay_image";
    const APP_SETTINGS_PORTRAIT_DEVILS_OVERLAY_IMAGE = "portrait_devils_overlay_image";
    const APP_SETTINGS_SELFIE_FLAMES_OVERLAY_IMAGE = "selfie_flames_overlay_image";
    const APP_SETTINGS_SELFIE_DEVILS_OVERLAY_IMAGE = "selfie_devils_overlay_image";
    const APP_SETTINGS_SPLASH_SCREEN_GIF_IMAGE = "splash_screen_gif_image";
    const APP_SETTINGS_SPLASH_DEFAULT_TIME = "splash_default_time";
    const APP_SETTINGS_SPLASH_THANKYOU_PAGE_TIME = "splash_thankyou_page_time";
    const APP_SETTINGS_VIDEO_NOTIFICATION_MESSAGE_1 = "video_notification_message_1";
    const APP_SETTINGS_VIDEO_NOTIFICATION_MESSAGE_2 = "video_notification_message_2";
    const APP_SETTINGS_VIDEO_NOTIFICATION_MESSAGE_3 = "video_notification_message_3";
    const APP_SETTINGS_PORTRAIT_RIGHT_GIF = "portrait_right_gif";
    const APP_SETTINGS_PORTRAIT_MIDDLE_GIF = "portrait_middle_gif";
    const APP_SETTINGS_SELFIE_LEFT_GIF = "selfie_left_gif";
    const APP_SETTINGS_SELFIE_RIGHT_GIF = "selfie_right_gif";
    const SELFIE_GIF_LOCALES = ['en', 'nl', 'fr', 'de'];
    Const APP_SETTINGS_IS_PROTECTED = "settings.is_protected";
    Const APP_SETTINGS_STAGING_PASSCODE = "settings.staging_passcode";   
    Const APP_SETTINGS_IS_KIOSK_PROTECTED = "settings.is_kiosk_protected";
    Const APP_SETTINGS_KIOSK_PASSCODE = "settings.kiosk_passcode";

    /**Artist */
    const ARTIST_IMAGES = "artist_images";
    const ARTIST_THUMBNAIL = "artist_thumbnail";
    const ARTIST_FULL_IMAGE = "artist_thumbnail";
    const ARTIST_NAME = "artist_name";
    const ARTIST_ACTIVE = "artist_is_active";
    const ARTIST_FACINGMODE = "facingmode";

    /**Admin */
    const USER_NAME = "name";
    const USER_FIRST_NAME = "first_name";
    const USER_OPT_IN = "opt_in";
    const USER_EMAIL = "email";
    const USER_PASSWORD = "password";
    const USER_REPEAT_PASSWORD = "password_confirmation";
    const START_DATE = "start_date";
    const END_DATE = "end_date";
    const SEARCH_USER_ID = "user_name";

    const ROLE_USER = "user";
    const ROLE_GUEST = "guest";
    const ROLE_ADMIN = "admin";
    const ROLE_PRINTER = "printer";
    const ROLES = [Constants::ROLE_USER, Constants::ROLE_GUEST, Constants::ROLE_ADMIN, Constants::ROLE_PRINTER];
    const LANGUAGES = [
        'fr'=> ['name' => 'Français', 'locale' => 'fr'],
        'nl'=> ['name' => 'Nederlands', 'locale' => 'nl'],
        'en'=> ['name' => 'English', 'locale' => 'en'],
        'de'=> ['name' => 'German', 'locale' => 'de']
    ];
    const LANGUAGES_SELECT = "locale";

   
}
