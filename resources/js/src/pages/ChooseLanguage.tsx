import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import LogoHeader from '../components/common/LogoHeader'
import { FunFactors, PageRoutes } from '../models/RootEnum'
import { Locals } from '../helpers/Storage';
import { useAppSelector } from '../redux/store';
import { useWindowSize } from '../hooks/useWidnowSize';
import { IS_KIOSK_MODE } from '../helpers/constants';
import { useSplashUi } from '../context/SplashUiContext';
import SEOTitle from '../components/SEOTitle';

const ChooseLanguage = () => {
    
    const navigate = useNavigate()
    const { t, i18n } = useTranslation();
    const windowSizes = useWindowSize()
    const isKioskMode = IS_KIOSK_MODE 
    const { splashVisible } = useSplashUi();

    const { appSettings } = useAppSelector((state) => state.appSettingsReducer)
    const [disableButtons, setDisableButtons] = useState(false);

    useEffect(() => {
        if (!splashVisible) {
            setDisableButtons(true);
            const timer = setTimeout(() => {
                setDisableButtons(false);
            }, 1000);
            return () => clearTimeout(timer);
        }
    }, [splashVisible]);

    const HandlePressOnLanguage = (lng: string) => {
        localStorage.setItem(Locals.SELECTED_LOCALE, lng);
        i18n.changeLanguage(lng)
       if(isKioskMode){
            navigate(PageRoutes.TEAM, {replace: true})
        }else{
            navigate(PageRoutes.FunFactor.replace(':locale', lng))
        }
    }

    useEffect(() => {
        const selectedLocale = localStorage.getItem(Locals.SELECTED_LOCALE);
        if(selectedLocale){
            if(isKioskMode){
                navigate(PageRoutes.TEAM, {replace: true})
            }else{
                navigate(PageRoutes.FunFactor, {replace: true})
            }
        }
    },[])

    return (
        <section className="proximus-section language-page">
            <SEOTitle title="Language" />
            <div className="container">
                <LogoHeader />
                <div className="content-div text-center" style={{ maxHeight: (windowSizes.height - 110)+'px' }}>
                    {appSettings?.languages?.map((language, index) => {
                        return <h3 key={'title_'+language?.locale} className={`heading ${appSettings?.languages?.length !== (index + 1) ? 'after-line': ''}`}>
                            {t('language.title', {lng: language?.locale ?? 'en' })}
                        </h3>
                    })}

                    <div className="proximus-btn-section"
                        style={{display: `${splashVisible ? 'none' : ''}`}}
                    >
                        {appSettings?.languages?.map(language => {
                            return <button type="button"
                                key={language?.locale}
                                onClick={() => HandlePressOnLanguage(language?.locale ?? 'en')}
                                className="main-btn width-btn secondary-btn"
                                disabled={disableButtons}
                            >
                                {language?.name}
                            </button>
                        })}
                    </div>
                </div>
            </div>
        </section>
    )
}

export default ChooseLanguage;
