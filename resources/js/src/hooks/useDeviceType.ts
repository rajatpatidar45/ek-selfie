// export function deviceType() {
//   const PRO = import.meta.env.VITE_APP_PROFILE
//   return {
//     isMobile: PRO == 'mock' ? true : navigator.userAgent.match(/(iPad)|(iPhone)|(iPod)|(android)|(webOS)/i),
//   }
// }

// export function deviceOsType() {
//   return {
//     isIOS: navigator.userAgent.match(/(iPad)|(iPhone)|(iPod)/i) ? true : false,
//   }
// }

import Bowser from "bowser";

const browser = Bowser.getParser(window.navigator.userAgent);
const isMobile = browser.getPlatform().type === "mobile";

// Check Tablet (iPad falls here)
const isTablet = browser.getPlatform().type === "tablet";

// Specific check for iPad (handles iPadOS Safari also reporting as macOS)
const isIpad = browser.getPlatform().type === "tablet" &&
               (navigator.userAgent.includes("iPad") ||
                navigator.maxTouchPoints > 1);

export function deviceType() {

    const PRO = import.meta.env.VITE_APP_PROFILE;
    return {
      isMobile: PRO == 'mock' ? true : isIpad || isMobile || isTablet,
    };
  }

export function deviceOsType() {
  const ua = navigator.userAgent || "";
  const isIOS =
    /(iPad|iPhone|iPod)/i.test(ua) ||
    (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);

  return { isIOS };
}

// export function isStableMobile(): boolean {
//   const ua = navigator.userAgent || "";

//   // iOS check - iOS 18+
//   const isIOS = /iPhone|iPad|iPod/.test(ua);
//   if (isIOS) {
//     const match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
//     if (match) {
//       return parseInt(match[1], 10) >= 18;
//     }
//     return false;
//   }

//   // Android check - Android 10+
//   const isAndroid = /Android/.test(ua);
//   if (isAndroid) {
//     const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
//     if (match) {
//       return parseInt(match[1], 10) >= 10;
//     }
//   }

//   return false;
// }