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
        if (location.state?.from === PageRoutes.FILTERS) {
            navigate(PageRoutes.FILTERS);
            return;
        }

        navigate(PageRoutes.FunFactor);
        };
    return (
        <div className="main-header">
            {showBackIcon && 
                <div className="position-absolute">
                    <BackArrowLight onClick={handleGoBack} />
                </div>
            }

            <div className="logo-div">
                <img src={`/front/assets/img/logo.svg`} alt="" className="logo" />
            </div>
        </div>
    )
}

export default LogoHeader