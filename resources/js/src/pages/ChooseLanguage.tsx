import React, { useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import LogoHeader from '../components/common/LogoHeader'
import { PageRoutes } from '../models/RootEnum'
import { Locals } from '../helpers/Storage';

const ChooseLanguage = () => {
    
    const navigate = useNavigate()
    const { t, i18n } = useTranslation();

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
                    <h3 className="heading after-line">
                        {t('language.title', {lng: 'nl' })}
                    </h3>
                    <h3 className="heading text-align-center">
                        {t('language.title', {lng: 'fr' })}
                    </h3>
                </div>
                <div className="proximus-btn-section">
                    <button type="button"
                        onClick={() => HandlePressOnLanguage('nl')}
                        className="main-btn width-btn secondary-btn"
                    >
                        {t('language.lang_nl')}
                    </button>

                    <button type="button"
                        onClick={() => HandlePressOnLanguage('fr')}
                        className="main-btn width-btn secondary-btn"
                    >
                         {t('language.lang_fr')}
                    </button>
                </div>
            </div>
        </section>
    )
}

export default ChooseLanguage;
