import React from 'react'
import { useLocation } from 'react-router-dom'
import { AppContainer } from '../helpers/inversify.config'
import { TYPES } from '../helpers/types'
import { type Artist } from '../models/Artist'
import { type ArtistModel } from './withArtists'
export interface URLType {
  url?: string
  name?: string
}
export interface PreviewModel {
  clearSelectedArtist?(): void
  selectedArtist?: Artist
}

/**
 * HOC that adds an `isVisible` prop that stops a component from rendering if
 * `isVisible===false`
 * @param WrappedComponent component to be selectively hidden
 * @returns null if `isVisible` is false
 */
export function withPreview<P>(WrappedComponent: React.ComponentType<P>) {
  const AppServiceControlled = (props: P & PreviewModel & URLType) => {
    const { state } = useLocation()
    const artistModel = AppContainer.get<ArtistModel>(TYPES.ArtistStorage)
    const selectedArtist = artistModel.getSelectedArtist && artistModel.getSelectedArtist()
    return (
      <WrappedComponent
        {...props}
        url={state?.url}
        clearSelectedArtist={artistModel.clearSelectedArtist}
        selectedArtist={selectedArtist}
      />
    )
  }

  return AppServiceControlled
}
