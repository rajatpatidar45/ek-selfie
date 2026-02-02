import React, { useEffect } from 'react'
import { AppContainer } from '../helpers/inversify.config'
import { TYPES } from '../helpers/types'
import { type ArtistState, getArtists } from '../redux/slices/ArtistSlice'
import { useAppDispatch, useAppSelector } from '../redux/store'
import type { TranslationState } from './withAppSettings'
import type { Artist } from '../models/Artist'
import type { Register } from '../models/Register'
import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import type { UserService } from '../services/UserService'
import { TeamState } from '../redux/slices/TeamSlice'
import { FieldState, getFields } from '../redux/slices/FieldSlice'
import { Locals } from '../helpers/Storage'
import { CameraTypes, HandTypes } from '../models/RootEnum'
import { IS_KIOSK_MODE } from '../helpers/constants'

export interface ArtistModel {
  saveSelectedArtist?(artist: Artist): void
  getSelectedArtist?(): Artist | null
  clearSelectedArtist?(): void
  register?(user: Register): Promise<Register>
  app_registration_required?: string | null
  kiosk_registration_required?: string | null
}

/**
 * HOC that adds an `isVisible` prop that stops a component from rendering if
 * `isVisible===false`
 * @param WrappedComponent component to be selectively hidden
 * @returns null if `isVisible` is false
 */
export function withArtists<P>(WrappedComponent: React.ComponentType<P>) {

  const AppServiceControlled = (
    props: P & ArtistState & TeamState & ArtistModel & TranslationState & AppServiceState,
  ) => {
    
    const dispatch = useAppDispatch()
    const { loading, artists, error } = useAppSelector((state) => state.artistsReducer)
    const { teams } = useAppSelector((state) => state.teamReducer)
    const appSettingState = useAppSelector((state) => state.appSettingsReducer)
    const artistModel = AppContainer.get<ArtistModel>(TYPES.ArtistStorage)
    const registerService = AppContainer.get<UserService>(TYPES.UserService)

    useEffect(() => {
      const selectedTeamId = localStorage.getItem(Locals.TEAM_ID) ?? "";
      const selectedCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? "";
      const selectedHandType = localStorage.getItem(Locals.HAND_TYPE) ?? "";
      const isKioskMode = IS_KIOSK_MODE
      const playerType =
        selectedCameraType === CameraTypes.PORTRAIT
          ? CameraTypes.PORTRAIT
          : selectedCameraType === CameraTypes.SELFIE && selectedHandType === HandTypes.RIGHT
            ? HandTypes.RIGHT
            : selectedCameraType === CameraTypes.SELFIE && selectedHandType === HandTypes.LEFT
              ? HandTypes.LEFT
              : ''
      const query = `team_id=${selectedTeamId}&camera_type=${selectedCameraType}&hand_type=${selectedHandType}&is_kiosk_mode=${isKioskMode ? 1 : 0}&type=${playerType}`
        
      dispatch(getArtists(query))
    }, [])

    return (
      <WrappedComponent
        {...props}
        artistState={{ loading, artists, error } as ArtistState}
        teamState={{ teams } as TeamState}
        saveSelectedArtist={artistModel.saveSelectedArtist}
        getSelectedArtist={artistModel.getSelectedArtist}
        register={registerService.register}
        app_registration_required={appSettingState?.appSettings?.app_registration_required}
        kiosk_registration_required={appSettingState?.appSettings?.kiosk_registration_required}
      />
    )
  }

  return AppServiceControlled
}
