import React, { useEffect, useState } from 'react'
import { useLocation, useNavigate, useParams } from 'react-router-dom'
import { type TranslationState } from '../HOC/withAppSettings'
import { type ArtistModel, withArtists } from '../HOC/withArtists'
import { ArtistRow } from '../components/artist/ArtistRow'
import { Loader } from '../components/common/Loader'
import { useAppSettings } from '../hooks/useAppSettings'
// import { useTranslation } from '../hooks/useTranslation'
import { PageRoutes } from '../models/RootEnum'
import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';

const Page = ({
  artistState,
  saveSelectedArtist,
}: { artistState?: ArtistState } & AppServiceState & ArtistModel & TranslationState) => {
  // const { translation } = useTranslation()
  const { appSettings } = useAppSettings()
  
  const locale = useParams().locale; 
 
  const navigate = useNavigate()
  const [isLoading, setLoading] = useState(false)
  useEffect(() => {
    setLoading(artistState?.loading ?? false)
  }, [artistState])
  const { t, i18n } = useTranslation();
 
  const style: React.CSSProperties = {
    
  }
  const Loading = <Loader text={t('launch.desktop_not_support_msg')} />
  const hasOneArtist = !isLoading && artistState?.artists?.length === 1;
  useEffect(() => {
    // If there is only one artist, automatically redirect to live view
    if (hasOneArtist) {
      const singleArtist = artistState?.artists[0];
      saveSelectedArtist && saveSelectedArtist(singleArtist);
      if (appSettings?.app_registration_required === '1') {
        navigate(PageRoutes.Registration.replace(':locale', i18n.resolvedLanguage))
      } else {
        navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage));
      }
    }
  }, [hasOneArtist, artistState, appSettings, navigate, saveSelectedArtist]);
  const Content = (
    <div className='meet_team_wrapper main-wrapper padding_36'>
      <div className='team_box'>
        <div className='team_inner'>
          <h1 className='team_title title-background'> {t('choose_artist.title')} </h1>
          <div
            className={
              isLoading
                ? ''
                : 'team_inner_box artist_list_container grid mt-25 grid-template-columns-2'
            }
          >
            {isLoading
              ? Loading
              : artistState?.artists?.map((a, i) => (
                  <ArtistRow
                    key={i}
                    {...a}
                    onClick={() => {
                      saveSelectedArtist && saveSelectedArtist(a)
                      if (appSettings?.app_registration_required == '1') {
                        navigate(PageRoutes.Registration.replace(':locale', i18n.resolvedLanguage));
                      } else {
                        navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage));
                      }
                    }}
                  />
                ))}
          </div>
        </div>
      </div>
    </div>
  )
  return Content
}

export default withArtists(Page)
