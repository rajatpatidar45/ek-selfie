import React from 'react'
import { Navigate, Outlet } from 'react-router-dom'
import { useAppSettings } from '../hooks/useAppSettings'
import { IS_KIOSK_MODE } from '../helpers/constants'
import { hasValidRegistration, isRegistrationRequired } from '../helpers/registration'
import { PageRoutes } from '../models/RootEnum'

export default function RegistrationRequiredGuard() {
  const { appSettings } = useAppSettings()
  const isKioskMode = IS_KIOSK_MODE

  if (!isRegistrationRequired(appSettings, isKioskMode)) {
    return <Outlet />
  }

  if (!hasValidRegistration()) {
    return <Navigate to={PageRoutes.Registration} replace />
  }

  return <Outlet />
}
