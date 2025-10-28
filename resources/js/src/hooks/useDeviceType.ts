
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

export function deviceType() {
    const PRO = import.meta.env.VITE_APP_PROFILE;
    return {
      isMobile: PRO == 'mock' ? true : /(iPad|iPhone|iPod|android|webOS)/i.test(navigator.userAgent),
    };
  }

export function deviceOsType() {
  const ua = navigator.userAgent || "";
  const isIOS =
    /(iPad|iPhone|iPod)/i.test(ua) ||
    (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);

  return { isIOS };
}