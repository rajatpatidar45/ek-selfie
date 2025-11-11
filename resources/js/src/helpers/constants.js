export const CLOUDINARY_URL = import.meta.env.VITE_APP_CLOUDINARY_URL;
export const CLOUDINARY_PRESET = import.meta.env.VITE_APP_CLOUDINARY_UPLOAD_PRESET;
export const CLOUDINARY_NAME =  import.meta.env.VITE_APP_CLOUDINARY_NAME;
export const VITE_APP_CLOUDINARY_NAME =  import.meta.env.VITE_APP_CLOUDINARY_NAME;
export const VITE_GUESTCAM_EVENT_NAME = import.meta.env.VITE_GUESTCAM_EVENT_NAME;

export const IS_KIOSK_MODE = window.location.hostname.toLowerCase().includes('kiosk');