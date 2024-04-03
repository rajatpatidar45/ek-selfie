import React, { useEffect } from 'react'
import { useAppDispatch, useAppSelector } from '../redux/store'
import type { TranslationState } from './withAppSettings'
import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { TeamState, getTeams } from '../redux/slices/TeamSlice'

/**
 * HOC that adds an `isVisible` prop that stops a component from rendering if
 * `isVisible===false`
 * @param WrappedComponent component to be selectively hidden
 * @returns null if `isVisible` is false
 */
export function withTeams<P>(WrappedComponent: React.ComponentType<P>) {

  const AppServiceControlled = (
    props: P & TeamState & TranslationState & AppServiceState,
  ) => {
    
    const dispatch = useAppDispatch()
    const { teams, loading, error } = useAppSelector((state) => state.teamReducer)
    const appSettingState = useAppSelector((state) => state.appSettingsReducer)
    
    useEffect(() => {
      if ( teams?.length === 0 && loading == null ) {
        dispatch(getTeams())
      }
    }, [dispatch, appSettingState, teams, loading])

    return (
        <WrappedComponent
            {...props}
            teamState={{ teams, loading, error } as TeamState}
        />
    )
  }

  return AppServiceControlled
}
