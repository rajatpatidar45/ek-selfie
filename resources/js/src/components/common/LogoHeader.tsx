import React from 'react'
import BackArrow from './BackArrow';
import { useNavigate, useLocation, useNavigationType } from 'react-router-dom';
import { PageRoutes } from '../../models/RootEnum';
import BackArrowLight from './BackArrowLight';


const LogoHeader = ({showBackIcon = false}) => {
    const navigationType = useNavigationType();
    const navigate = useNavigate();
    const location = useLocation();

    const handleGoBack = () => {
        if (location.pathname === PageRoutes.FILTERS_CAMERA) {
            navigate(-1); 
            return;
        } else if (location.pathname === PageRoutes.Liveview) {
            navigate(PageRoutes.Background);
            return;
        } else if (location.pathname === PageRoutes.WebcamRecorder) {
            navigate(PageRoutes.Background);
            return;
        } else if (location.pathname === PageRoutes.FILTERS) {
            navigate(PageRoutes.FILTERS);
            return;
        } else {
            navigate(PageRoutes.FunFactor);
        }
    };

    return (
        <div>
            <div className="main-header">
            {showBackIcon && 
                <div className="position-absolute">
                    <BackArrowLight onClick={handleGoBack} />
                </div>
            }
            </div>
            <div className="logo-div logo-div-2">
                <img src={`/front/assets/img/logo.svg`} alt="" className="logo" />
            </div>
        </div>
    )
}

export default LogoHeader