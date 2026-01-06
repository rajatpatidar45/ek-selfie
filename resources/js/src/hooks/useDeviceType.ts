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

export function getIOSVersion() {
  const ua = navigator.userAgent || "";
  const isIOS =
    /(iPad|iPhone|iPod)/i.test(ua) ||
    (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);
  
  if (!isIOS) return null;
  
  // iOS version extract karna
  const match = ua.match(/OS (\d+)_?(\d+)?_?(\d+)?/i);
  
  if (match) {
    const major = parseInt(match[1], 10);
    const minor = match[2] ? parseInt(match[2], 10) : 0;
    const patch = match[3] ? parseInt(match[3], 10) : 0;
    
    return {
      major,
      minor,
      patch,
      version: `${major}.${minor}.${patch}`,
      isBelow18: major < 18
    };
  }
  
  return null;
}

export function checkIOSVersionAndAlert() {
  const iosInfo = getIOSVersion();
  
  if (iosInfo && iosInfo.isBelow18) {
    alert(`Your iOS version is ${iosInfo.version}. Please use iOS 18 or above.`);
    return true;
  }
  
  return false; 
}