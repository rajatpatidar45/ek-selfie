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
import i18next from "i18next";

const LanguageSelectPage = ({artistState, saveSelectedArtist} : { artistState?: ArtistState } & AppServiceState & ArtistModel & TranslationState) => {
    // const { translation } = useTranslation()
    const { appSettings } = useAppSettings()

    const navigate = useNavigate()
    const [isLoading, setLoading] = useState(false)

    const { t, i18n } = useTranslation();

    const HandlePressOnLanguage = (lng: string) => {
        i18n.changeLanguage(lng)
        let hasOneArtist = artistState?.artists?.length === 1;
        // If there is only one artist, automatically redirect to live view
        if (hasOneArtist) {
            const singleArtist = artistState?.artists[0];
            saveSelectedArtist && saveSelectedArtist(singleArtist);
            if (appSettings?.app_registration_required === '1') {
                navigate(PageRoutes.Registration.replace(':locale', i18n.resolvedLanguage))
            } else {
                navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage));
            }
        }else{
            navigate(PageRoutes.Artists.replace(':locale', lng))
        }
    }

    const style: React.CSSProperties = {

    }
    const Content = (
        <div className='main-wrapper padding_36'>
            <div className='team_box'>
                <div className='team_inner'>
                    <h2 className='team_title title-background'>
                        Sélectionnez votre langue /<em>Kies je taal</em> / Choose your language
                    </h2>
                    <div className="team_inner_box artist_list_container grid mt-25 d-flex justify-content-center">
                        <div className='button-container'>
                            <div className='btn_one'>
                                <button type='submit' onClick={() => HandlePressOnLanguage('fr')}
                                    className='btn_submit form_submit'
                                >
                                    {t('language.lang_fr')}
                                </button>
                            </div>

                            <div className='btn_one'>
                                <button type='submit' onClick={(e) => HandlePressOnLanguage('nl')} className='btn_submit form_submit'>
                                    <em>{t('language.lang_nl')}</em>
                                </button>
                            </div>
                            
                            <div className='btn_one'>
                                <button
                                    type='submit'
                                    onClick={() => HandlePressOnLanguage('en')}
                                    className='btn_submit form_submit'
                                >
                                    {t('language.lang_en')}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    )
    return Content
}

export default withArtists(LanguageSelectPage);
