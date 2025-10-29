// utils/domainUtils.ts
export const isBoothDomain = (): boolean => {
  const host = window.location.hostname; // e.g. booth.selfie-app.be
//   const parts = host.split('.');
// return parts[0] === 'booth';
const parts = host.split('?');
return parts[1] === 'kiosk';
};
