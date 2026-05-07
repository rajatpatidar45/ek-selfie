import React, { useEffect, useState } from 'react'

import BackArrow from '../components/common/BackArrow'
import { CameraTypes, PageRoutes } from '../models/RootEnum'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Locals } from '../helpers/Storage'
import { useWindowSize } from '../hooks/useWidnowSize'
import PortraitIcon from '../components/icons/PortraitIcon'
import SelfieIcon from '../components/icons/SelfieIcon'
import TagManager from 'react-gtm-module';
import { IS_KIOSK_MODE } from '../helpers/constants'
import { use } from 'i18next'
import SEOTitle from '../components/SEOTitle'

const ChooseCameraType = () => {

    const navigate = useNavigate()
    const { t } = useTranslation();

    const windowSizes = useWindowSize()

    const [maxListheight, setMaxListHeight] = useState('68vh')
    const teamName = localStorage.getItem(Locals.TEAM_NAME);

    const isKioskMode = IS_KIOSK_MODE;
    // const isKioskMode = true;
    useEffect(() => {
        if (!isKioskMode && teamName === null) {
            navigate(PageRoutes.TEAM, { replace: true });
        }
    }, [navigate, teamName]);

    useEffect(() => {
        if (isKioskMode) {
            localStorage.setItem(Locals.CAMERA_TYPE, CameraTypes.PORTRAIT);
            navigate(PageRoutes.Artists, { replace: true });
        }
    }, [isKioskMode, navigate]);

    if (isKioskMode) {
        return null;
    }

    const handleCameraType = (cameraType: string) => {
        localStorage.setItem(Locals.CAMERA_TYPE, cameraType);
        TagManager.dataLayer({
            dataLayer: {
                event: cameraType,
                label: 'User selected camera type ' + cameraType ,
            }
        });
        if(cameraType === CameraTypes.SELFIE){
            navigate(PageRoutes.HandType);
        }else{
            navigate(PageRoutes.Artists);
        }
    }

    useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.main-header')?.clientHeight ?? 60;
            const HeadingHeight = document.querySelector('.heading-div')?.clientHeight ?? 72;
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight) + 'px');
        }, 1000)
    }, [windowSizes])

    return (
        <section className="proximus-form-section choose-section camera-page">
            <SEOTitle title="Camera Type" />
            <div className="arrow">
                <BackArrow onClick={() => navigate(PageRoutes.TEAM)} />
            </div>

            <div className="container text-center">
                <div className="heading-div">
                    <h3 className="heading head-color">{t('camera_type.title')}</h3>
                </div>

                <div className="category-section" style={{maxHeight: maxListheight}}>
                    <div className="cate-div">
                        <a className="camera-link mb-3" onClick={() => handleCameraType(CameraTypes.SELFIE)}>
                        <SelfieIcon />
                        </a>
                        <button type="button" className="main-btn"
                            onClick={() => handleCameraType(CameraTypes.SELFIE)}
                        >
                            {t('camera_type.selfie')}
                        </button>
                    </div>

                    <div className="cate-div">
                        <a className="camera-link mb-3" onClick={() => handleCameraType(CameraTypes.PORTRAIT)}>
                            <PortraitIcon />
                        </a>
                        <button type="button" className="main-btn"
                            onClick={() => handleCameraType(CameraTypes.PORTRAIT)}
                        >
                            {t('camera_type.portrait')}
                        </button>
                    </div>
                </div>
            </div>
        </section>
    )
}
export default ChooseCameraType
