import React, { useEffect, useState } from 'react'
import { FunFactors, PageRoutes } from "../models/RootEnum";
import { useLocation, useNavigate } from "react-router-dom";
import { deviceOsType } from '../hooks/useDeviceType';
import { useTranslation } from 'react-i18next';
import LogoHeader from '../components/common/LogoHeader';
import { Locals } from '../helpers/Storage';
import { useAppSettings } from '../hooks/useAppSettings';
import DownloadIcon from '../components/icons/DownloadIcon';
import ShareLinks from '../components/icons/ShareLinks';
import ShareIcon from '../components/icons/ShareIcon';
import * as ApiContants from './../Apis/ApiConstants'

export const ThankYouPage = () => {
    const navigate = useNavigate()
    const { state } = useLocation();

    const { t, i18n } = useTranslation();
    const { appSettings } = useAppSettings();

    const { isIOS } = deviceOsType()
    const [image, setImage] = useState<string>("/images/folder-ios.png")
    const [sharePageUrl, setSharePageUrl] = useState('')

    useEffect(() => {
        if(state.mediaObjectPayload?.name){
            const sharePageUrl = ApiContants.GUESTCAM_SHARE_PAGE_URL+'/share/'+state.mediaObjectPayload?.name;
            setSharePageUrl(sharePageUrl);
        }
    }, [state.mediaObjectPayload])
    

    useEffect(() => {
        setImage(isIOS ? '/front/assets/img/folder-ios.png' : '/front/assets/img/folder.png')
    }, [isIOS])

    const handleFunFactor = (factor: string) => {
        localStorage.setItem(Locals.FUN_FACTOR, factor);
        if(factor === FunFactors.PHOTO && appSettings?.app_team_enabled == "1"){
            navigate(PageRoutes.TEAM, { replace: true })
        }else{
            navigate(PageRoutes.Registration, { replace: true })
        }
    }

    return (
        <section className="proximus-section bg-overlay">
            <div className="container">
                <LogoHeader />
                <div className="upload-section">
                    <div className="upload-content-div">
                        <p className="upload-content text-center">
                            {t('thankyou.title')}
                        </p>
                    </div>
                    {/* <div className="folder-div">
                        <img src={image} alt="" className="img-fluid" />
                    </div>
                    <div className="upload-content-div">
                        <p className="upload-content text-center">{t('thankyou.share_it_online')}</p>
                    </div> */}
                    {sharePageUrl && <div className="share-icon-div">
                        <div className="icon-wrapper text-center">
                            <a href={state.mediaObjectPayload?.secure_url} download  target='_blank'>
                                <DownloadIcon />
                                <p className="share-text">{t('thankyou.download')}</p>
                            </a>
                        </div>
                        <div className="icon-wrapper text-center">
                            <a href={sharePageUrl} target='_blank'>
                                <ShareIcon />
                                <p className="share-text">{t('thankyou.share')}</p>
                            </a>
                        </div>
                    </div>}
                </div>
            </div>
            <div className="category-section mt-0 upload-category">
                <div className="cate-div" onClick={() => handleFunFactor(FunFactors.FILTER)}>
                    <a className="cate-img">
                        <img
                            src="/front/assets/img/with_filter.png"
                            alt=""
                            className="img-fluid category-img"
                        />
                    </a>
                    <a
                        className="main-btn secondary-btn up-btn"
                        style={{ minWidth: '150px'}}
                    >
                        {t('funfactor.with_filter')}
                    </a>
                </div>
                <div className="cate-div" onClick={() => handleFunFactor(FunFactors.PHOTO)}>
                    <a className="cate-img">
                        <img
                            src="/front/assets/img/with_photo.png"
                            alt=""
                            className="img-fluid category-img"
                        />
                    </a>

                    <a
                        className="main-btn secondary-btn up-btn"
                        style={{minWidth: '150px'}}
                    > {t('funfactor.with_photo')}</a>
                </div>
            </div>
        </section>
    )
}
