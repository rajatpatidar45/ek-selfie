/* eslint-disable */
export const BASE_URL = import.meta.env.VITE_APP_BASE_API
// Auth end point for api requests
export const UPLOAD_END_POINT = 'upload'
export const GET_END_POINT = 'artists'
export const IMAGE_STORAGE_PATH = import.meta.env.VITE_APP_IMAGE_PATH

export const PROFILE = import.meta.env.VITE_APP_PROFILE
export const GET_REGISTER_END_POINT = 'register'
export const IS_MOCK = PROFILE === 'mock'

export const MEDIA_OBJECT_END_POINT = 'media-objects';
export const MAIL_RECIPIENT_END_POINT = 'mail-recipient';

export const GUESTCAM_BASE_URL = import.meta.env.VITE_GUESTCAM_BASE_URL
export const GUESTCAM_API_TOKEN = import.meta.env.VITE_GUESTCAM_API_TOKEN
export const DEEPAR_LICENCE_KEY = import.meta.env.VITE_DEEPAR_LICENCE_KEY