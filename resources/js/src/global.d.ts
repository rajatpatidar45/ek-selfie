export {};

declare global {
  interface Window {
    APP_CONFIG?: {
      isKioskMode: boolean;
    };
  }
}
