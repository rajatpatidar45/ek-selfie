import type { AppSettings } from '../models/AppSettings'
import { Locals } from './Storage'

export function isRegistrationRequired(appSettings?: AppSettings | null, isKioskMode = false): boolean {
  const setting = isKioskMode
    ? appSettings?.kiosk_registration_required
    : appSettings?.app_registration_required

  return setting === '1'
}

export function hasValidRegistration(): boolean {
  const registrationData = localStorage.getItem(Locals.REGISTRATION_DATA)
  const registrationDataExpireAt = localStorage.getItem(Locals.REGISTRATION_DATA_EXPIRE_AT)

  return Boolean(
    registrationData &&
      registrationDataExpireAt &&
      new Date().getTime() < Number(registrationDataExpireAt),
  )
}
