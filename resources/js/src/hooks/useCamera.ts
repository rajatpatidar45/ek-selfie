import _ from 'lodash'
import { useEffect, useState } from 'react'

export enum CameraStatus {
  CHECKING,
  HAS_CAMERA,
  HAS_NO_CAMERA,
  EXCEPTION,
}
export enum CameraState {
  CHECKING,
  ACTIVE,
  INACTIVE,
  EXCEPTION
}

export function canAccessCamera(cameraStatus?: CameraStatus | null) {
  if (cameraStatus == null) {
    return CameraStatus.CHECKING
  }
  return _.includes([CameraStatus.HAS_NO_CAMERA, CameraStatus.CHECKING], cameraStatus)
}
export interface CameraProps {
  cameraStatus?: CameraStatus | CameraStatus.CHECKING
  cameraState?: CameraState | CameraState.INACTIVE
}
export function useCamera(): CameraProps {
  const [cameraStatus, setCameraStatus] = useState<CameraStatus>(CameraStatus.CHECKING)
  const [cameraState, setCameraState] = useState<CameraState>(CameraState.CHECKING)

  useEffect(() => {
    const timeoutId = window.setTimeout(async () => {
      try {
        const devices = _.flatten(await navigator.mediaDevices.enumerateDevices())
        const hasCam = _.chain(devices)
          .reduce(
            (prev: boolean, current: MediaDeviceInfo) => prev || current.kind == 'videoinput',
            false,
          )
          .value()
        const hasCameraPermission = _.chain(devices)
          .filter((device) => device.kind == 'videoinput')
          .reduce((prev: boolean, current: MediaDeviceInfo) => prev || current.label != '', false)
          .value()
        setCameraStatus(hasCam ? CameraStatus.HAS_CAMERA : CameraStatus.HAS_NO_CAMERA)
        setCameraState(hasCameraPermission ? CameraState.ACTIVE : CameraState.INACTIVE)
      } catch (error) {
        setCameraStatus(CameraStatus.EXCEPTION)
        setCameraState(CameraState.EXCEPTION)
      }
    }, 1000)

    return () => {
      window.clearTimeout(timeoutId)
    }
  }, [])
  return { cameraStatus, cameraState }
}
