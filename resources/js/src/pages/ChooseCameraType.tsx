import React from 'react'

import BackArrow from '../components/common/BackArrow'
import { CameraTypes, PageRoutes } from '../models/RootEnum'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Locals } from '../helpers/Storage'

const ChooseCameraType = () => {

    const navigate = useNavigate()
    const { t } = useTranslation();

    const handleCameraType = (cameraType: string) => {
        localStorage.setItem(Locals.CAMERA_TYPE, cameraType);
        navigate(PageRoutes.Artists);
    }

    return (
        <section className="proximus-form-section choose-section">
            <div className="arrow">
                <BackArrow onClick={() => navigate(-1)} />
            </div>

            <div className="container text-center">
                <div className="heading-div">
                    <h3 className="heading head-color">{t('camera_type.title')}</h3>
                </div>

                <div className="cate-div">
                    <a className="camera-link mb-3" onClick={() => handleCameraType(CameraTypes.SELFIE)}>
                        <img src="/front/assets/img/selfie.png" />
                    </a>
                    <button type="button" className="main-btn"
                        onClick={() => handleCameraType(CameraTypes.SELFIE)}
                    >
                        Selfie
                    </button>
                </div>

                <div className="cate-div">
                    <a className="camera-link mb-3" onClick={() => handleCameraType(CameraTypes.PORTRAIT)}>
                        <img src="/front/assets/img/portrait.png" />
                    </a>
                    <button type="button" className="main-btn"
                        onClick={() => handleCameraType(CameraTypes.PORTRAIT)}
                    >
                        Portrait
                    </button>
                </div>
            </div>
        </section>
    )
}
export default ChooseCameraType
