import React from 'react'
import { Utils } from '../../utils/Utils'
import { useAppSettings } from '../../hooks/useAppSettings';
import BackArrow from './BackArrow';
import { useNavigate } from 'react-router-dom';

const LogoHeader = ({showBackIcon = false}) => {
    const { appSettings } = useAppSettings();
    const navigate = useNavigate()

    return (
        <div className="main-header">
            {showBackIcon && 
                <div className="position-absolute">
                    <BackArrow onClick={() => navigate(-1)} />
                </div>
            }

            <div className="logo-div">
                <img src={Utils.getImagePath(appSettings?.main_logo)} alt="" className="logo" />
            </div>
        </div>
    )
}

export default LogoHeader