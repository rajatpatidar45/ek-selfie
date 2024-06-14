import React from 'react'
import BackArrow from './BackArrow';
import { useNavigate, useNavigationType } from 'react-router-dom';
import { PageRoutes } from '../../models/RootEnum';
import BackArrowLight from './BackArrowLight';

const LogoHeader = ({showBackIcon = false}) => {
    const navigate = useNavigate()
    const type = useNavigationType();

    const handleGoBack = () => {
        if(type === 'PUSH'){
            navigate(-1);
        }else{
            navigate(PageRoutes.Root)
        }
    }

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