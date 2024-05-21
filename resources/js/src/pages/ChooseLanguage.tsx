import React, { useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import LogoHeader from '../components/common/LogoHeader'
import { PageRoutes } from '../models/RootEnum'
import { Locals } from '../helpers/Storage';
import { useAppSelector } from '../redux/store';

const ChooseLanguage = () => {
    
    const navigate = useNavigate()
    const { t, i18n } = useTranslation();

    const { appSettings } = useAppSelector((state) => state.appSettingsReducer)

    const HandlePressOnLanguage = (lng: string) => {
        localStorage.setItem(Locals.SELECTED_LOCALE, lng);
        i18n.changeLanguage(lng)
        navigate(PageRoutes.FunFactor.replace(':locale', lng))
    }

    useEffect(() => {
        const selectedLocale = localStorage.getItem(Locals.SELECTED_LOCALE);
        if(selectedLocale){
            navigate(PageRoutes.FunFactor, {replace: true})
        }
    },[])

    return (
        <section className="proximus-section">
            <div className="container">
                <LogoHeader />
                <div className="content-div text-center">
                    {appSettings?.languages?.map((language, index) => {
                        return <h3 key={'title_'+language?.locale} className={`heading ${appSettings?.languages?.length !== (index + 1) ? 'after-line': ''}`}>
                            {t('language.title', {lng: language?.locale ?? 'en' })}
                        </h3>
                    })}
                </div>
                <div className="proximus-btn-section">
                    {appSettings?.languages?.map(language => {
                        return <button type="button"
                            key={language?.locale}
                            onClick={() => HandlePressOnLanguage(language?.locale ?? 'en')}
                            className="main-btn width-btn secondary-btn"
                        >
                            {language?.name}
                        </button>
                    })}
                </div>
            </div>
        </section>
    )
}

export default ChooseLanguage;
