import { useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import type { ArtistModel } from '../HOC/withArtists'
import { useTranslation } from 'react-i18next';

export function handleRoute({ getSelectedArtist }: ArtistModel) {
  const navigate = useNavigate()
    const { t, i18n } = useTranslation();
  useEffect(() => {
    const artist = getSelectedArtist && getSelectedArtist()
    if (!artist?.id) {
        navigate(PageRoutes.Root.replace(':locale', i18n.resolvedLanguage))

    }
  })
}
