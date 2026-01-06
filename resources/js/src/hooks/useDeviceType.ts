import Bowser from "bowser";

const browser = Bowser.getParser(window.navigator.userAgent);
const isMobile = browser.getPlatform().type === "mobile";
const isTablet = browser.getPlatform().type === "tablet";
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

// iOS Version Detection
export function getIOSVersion() {
  const ua = navigator.userAgent || "";
  
  // iOS/iPadOS version regex
  const match = ua.match(/OS\s(\d+)_(\d+)/i) || 
                ua.match(/iPhone OS\s(\d+)_(\d+)/i);
  
  if (match) {
    const majorVersion = parseInt(match[1], 10);
    const minorVersion = parseInt(match[2], 10);
    return {
      major: majorVersion,
      minor: minorVersion,
      full: `${majorVersion}.${minorVersion}`
    };
  }
  
  return null;
}

// Check if iOS version is 18 or above
export function isIOSVersionSupported() {
  const { isIOS } = deviceOsType();
  
  if (!isIOS) {
    return true; // Non-iOS devices ko kuch farq nahin
  }
  
  const iosVersion = getIOSVersion();
  
  if (!iosVersion) {
    return false; // Version detect nahin ho saka
  }
  
  return iosVersion.major >= 18;
}

// Show warning message for unsupported iOS versions
export function getIOSVersionWarning() {
  const { isIOS } = deviceOsType();
  
  if (!isIOS) {
    return null;
  }
  
  const iosVersion = getIOSVersion();
  
  if (!iosVersion) {
    return "Please update your iOS to use this website.";
  }
  
  if (iosVersion.major < 18) {
    return `Your iOS ${iosVersion.full} is not supported. Please update to iOS 18 or later to use this website.`;
  }
  
  return null;
}

// Component use ke liye
export function checkAndDisplayIOSWarning() {
  const warning = getIOSVersionWarning();
  
  if (warning) {
    console.warn("iOS Version Warning:", warning);
    return {
      shouldBlock: true,
      message: warning,
      currentVersion: getIOSVersion()
    };
  }
  
  return {
    shouldBlock: false,
    message: null,
    currentVersion: getIOSVersion()
  };
}