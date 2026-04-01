export interface Language {
    id: number | null,
    flag: string | null,
    locale: string | null,
    slug: string | null,
    name: string | null,
    is_default: boolean | null
}
/*
 "id": 0,
      "image": "",
      "code": "+41",
      "slug": "NL",
      "name": "DUCH",
      "translation_url": "nl.json",
      "is_default": false,
      "flag": ""
 */

export interface AppSettings {
    [key: string]: string | number | boolean | null | Language[] | undefined
    /*
    css extensions
     */
    app_css?: string | undefined
    /*
    app languages
     */
    languages?:  Array<Language> | undefined
    /*
    All pages translations json file path
     */
    translation_url?: string | undefined

    main_logo?: string | undefined

    second_logo?: string | undefined

    app_background_color?: string | undefined

    app_background_image?: string | undefined
    funfactor_with_photo_image?: string | undefined
    funfactor_with_filter_image?: string | undefined

    app_primary_color?: string | undefined

    app_secondary_color?: string | undefined

    app_registration_required?: string | undefined

    kiosk_registration_required?: string | undefined

    /** Team feature is enabled or not  */
    app_team_enabled?: string | undefined

    /** Will be in hours */
    registration_expire_after?: string | undefined

    button_text_color?: string | undefined

    splash_default_time?: number | undefined
}
