import React from 'react'

import BackArrow from '../components/common/BackArrow'
import { CameraTypes, PageRoutes } from '../models/RootEnum'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Locals } from '../helpers/Storage'

const LeftRightSelfie = () => {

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

                <div className="choose-div">
                    <a className="camera-link my-3" onClick={() => handleCameraType(CameraTypes.SELFIE)}>
                        <img src="/front/assets/img/left-hand.png" />
                    </a>
                    <button type="button" style={{ width: '200px', margin: '0 auto'}}
                        onClick={() => handleCameraType(CameraTypes.SELFIE)}
                        className="main-btn"
                    >
                        Selfie
                    </button>
                </div>

                <div className="choose-div">
                    <a className="camera-link my-3" onClick={() => handleCameraType(CameraTypes.PORTRAIT)}>
                        <img src="/front/assets/img/left-right.png" />
                    </a>
                    <button type="button" onClick={() => handleCameraType(CameraTypes.PORTRAIT)} className="main-btn"
                        style={{ width: '200px', margin: '0 auto'}}
                    >Portrait</button>
                </div>
            </div>
        </section>
    )
}
export default LeftRightSelfie
