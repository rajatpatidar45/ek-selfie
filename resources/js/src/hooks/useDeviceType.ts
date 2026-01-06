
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

// iOS Version detection
export function getIOSVersion(): number | null {
  const ua = navigator.userAgent || "";
  
  // iPhone/iPod version pattern
  const iPhoneMatch = ua.match(/OS (\d+)_(\d+)_?(\d+)?/);
  if (iPhoneMatch) {
    return parseInt(iPhoneMatch[1], 10);
  }
  
  // iPad version pattern (iPadOS)
  const iPadMatch = ua.match(/Version\/(\d+\.\d+)/);
  if (iPadMatch && isIPadOS()) {
    // For iPad, we need to check OS version differently
    const versionMatch = ua.match(/OS (\d+)_(\d+)_?(\d+)?/);
    if (versionMatch) {
      return parseInt(versionMatch[1], 10);
    }
  }
  
  return null;
}

// Helper function to check if it's iPadOS
function isIPadOS(): boolean {
  const ua = navigator.userAgent || "";
  return ua.includes("iPad") || 
         (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);
}

// Check if iOS version is 18 or above
export function isIOSVersion18OrAbove(): boolean {
  const version = getIOSVersion();
  return version !== null && version >= 18;
}

// Get complete iOS version as string (e.g., "18.1.2")
export function getIOSVersionString(): string | null {
  const ua = navigator.userAgent || "";
  const match = ua.match(/OS (\d+_\d+(?:_\d+)?)/);
  
  if (match) {
    return match[1].replace(/_/g, '.');
  }
  
  return null;
}

// Combined device and OS check
export function getDeviceInfo() {
  const ua = navigator.userAgent || "";
  const isIOS =
    /(iPad|iPhone|iPod)/i.test(ua) ||
    (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);
  
  const iosVersion = getIOSVersion();
  const isVersion18Plus = isIOSVersion18OrAbove();
  
  return {
    isIOS,
    iosVersion,
    isVersion18Plus,
    iosVersionString: getIOSVersionString(),
    isMobile: isMobile || isIpad,
  };
}

// Usage example:

const device = getDeviceInfo();

if (!device.isIOS || !device.isVersion18Plus) {
  // Show error or redirect
  console.log("iOS 18 or above required");
}

console.log(device);
// Output: {
//   isIOS: true,
//   iosVersion: 18,
//   isVersion18Plus: true,
//   iosVersionString: "18.1.2",
//   isMobile: true
// }
