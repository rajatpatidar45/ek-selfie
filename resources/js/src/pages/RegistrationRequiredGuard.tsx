import React from 'react'
import { Navigate, Outlet, useOutletContext } from 'react-router-dom'
import { useAppSettings } from '../hooks/useAppSettings'
import { IS_KIOSK_MODE } from '../helpers/constants'
import { PageRoutes } from '../models/RootEnum'
import { Locals } from '../helpers/Storage'

export default function RegistrationRequiredGuard() {
  const appSettings = useAppSettings().appSettings;
  const isKioskMode = IS_KIOSK_MODE;
  const outletContext = useOutletContext();

  const registrationData = localStorage.getItem(Locals.REGISTRATION_DATA);
  const registrationDataExpireAt = localStorage.getItem(Locals.REGISTRATION_DATA_EXPIRE_AT);

  const setting = isKioskMode ? appSettings?.kiosk_registration_required : appSettings?.app_registration_required

  const isRegistrationValid = Boolean(registrationData && registrationDataExpireAt && new Date().getTime() < Number(registrationDataExpireAt));

  if (setting === '1') {
    if (!isRegistrationValid) {
      return <Navigate to={PageRoutes.Registration} replace />
    } else {
      return <Outlet context={outletContext} />
    }
  } else {
    return <Outlet context={outletContext} />
  }

}
