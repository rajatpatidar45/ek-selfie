export const CLOUDINARY_URL = import.meta.env.VITE_APP_CLOUDINARY_URL;
export const APP_ENVIRONMENT = import.meta.env.VITE_APP_ENV;
export const IS_KIOSK_MODE_ON = import.meta.env.VITE_IS_KIOSK_MODE_ON  === 'true' ?  true : false;
export const CLOUDINARY_PRESET = import.meta.env.VITE_APP_CLOUDINARY_UPLOAD_PRESET;
export const CLOUDINARY_NAME =  import.meta.env.VITE_APP_CLOUDINARY_NAME;
export const VITE_APP_CLOUDINARY_NAME =  import.meta.env.VITE_APP_CLOUDINARY_NAME;
export const VITE_GUESTCAM_EVENT_NAME = import.meta.env.VITE_GUESTCAM_EVENT_NAME;

export const IS_KIOSK_MODE = APP_ENVIRONMENT !== 'local' ? window.location.hostname.toLowerCase().includes('kiosk') : IS_KIOSK_MODE_ON;
export const APP_BASE_URL = import.meta.env.VITE_APP_BASE_URL ?? window.location.origin;

export const ENABLE_FLASH_EFFECT = import.meta.env.VITE_FLASH_EFFECT === 'true' ? true : false;   
export const PRINTER_PASSCODE = import.meta.env.VITE_PRINTER_SETTING_PASSCODE;   
export const PRINTER_NOT_AVAILABLE_SCREEN = import.meta.env.VITE_PRINTER_NOT_AVAILABLE_SCREEN === 'true' ? true : false;