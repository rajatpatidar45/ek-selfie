import React from 'react'
import BackArrow from './BackArrow';
import { useNavigate, useLocation, useNavigationType } from 'react-router-dom';
import { PageRoutes } from '../../models/RootEnum';
import BackArrowLight from './BackArrowLight';
import { IS_KIOSK_MODE } from '../../helpers/constants';
import { useAppSettings } from '../../hooks/useAppSettings';
import { Locals } from '../../helpers/Storage';


const LogoHeader = ({showBackIcon = false}) => {
    const navigationType = useNavigationType();
    const navigate = useNavigate();
    const location = useLocation();
    const isKioskMode = IS_KIOSK_MODE;
    const appSettings = useAppSettings().appSettings;
    const isBackgroundNotAvailable = localStorage.getItem(Locals.IS_BACKGROUND_NOT_AVAILABLE) === 'true' ? true : false;

    const handleGoBack = () => {
        if (location.pathname === PageRoutes.FILTERS_CAMERA) {
            navigate(-1); 
            return;
        } else if (location.pathname === PageRoutes.Liveview) {
            if (isBackgroundNotAvailable) {
                navigate(PageRoutes.Artists);
                return;
            } else {
                navigate(PageRoutes.Background);
                return;
            }
        } else if (location.pathname === PageRoutes.WebcamRecorder) {
            if (isBackgroundNotAvailable) {
                navigate(PageRoutes.Artists);
                return;
            } else {
                navigate(PageRoutes.Background);
                return;
            }
        } else if (location.pathname === PageRoutes.FILTERS) {
            navigate(PageRoutes.FILTERS);
            return;
        } else {
            navigate(PageRoutes.FunFactor);
        }
    };
    const shouldShowBackArrow = () => {
        const isTeamPage = location.pathname === PageRoutes.TEAM;
        if (isKioskMode && isTeamPage) {
            return false;
        }
        return showBackIcon;
    };

    return (
        <>
          <div className="main-header">
              {shouldShowBackArrow() && 
                  <div className="position-absolute">
                      <BackArrowLight onClick={handleGoBack} />
                  </div>
              }
              <div className="logo-div">
                  <img src={appSettings?.main_logo || `/front/assets/img/logo.svg`} alt="" className="logo" />
              </div>
          </div>
        </>
    )
}

export default LogoHeader