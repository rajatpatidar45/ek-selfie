import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import { withAppSettigs, type TranslationState } from '../HOC/withAppSettings'
import { type ArtistModel, withArtists } from '../HOC/withArtists'
// import { useTranslation } from '../hooks/useTranslation'
import { FunFactors, PageRoutes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { TeamState, getTeams } from '../redux/slices/TeamSlice'
import LogoHeader from '../components/common/LogoHeader'
import { useAppSettings } from '../hooks/useAppSettings';
import { useAppDispatch } from '../redux/store';
import { Locals } from '../helpers/Storage';
import { useWindowSize } from '../hooks/useWidnowSize';
import { LazyLoadImage } from 'react-lazy-load-image-component';
import ImageLoader from '../components/common/ImageLoader';
import { IS_KIOSK_MODE } from '../helpers/constants';
import SEOTitle from '../components/SEOTitle';

const ChooseFunFactor = () => {
    
    const navigate = useNavigate()
    const { t } = useTranslation();
    const { appSettings } = useAppSettings();
    const dispatch = useAppDispatch()

    const windowSizes = useWindowSize()

    const [maxListheight, setMaxListHeight] = useState('68vh')
    const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});
    const withPhotoImage = appSettings?.funfactor_with_photo_image || '/front/assets/img/with_photo.png';
    const withFilterImage = appSettings?.funfactor_with_filter_image || '/front/assets/img/with_filter.png';

    const handleFunFactor = (factor: string) => {
        localStorage.setItem(Locals.FUN_FACTOR, factor);
        if(factor === FunFactors.PHOTO && appSettings?.app_team_enabled == "1"){
            navigate(PageRoutes.TEAM)
        }else{
            navigate(PageRoutes.Registration)
        }
    }

    useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.main-header')?.clientHeight ?? 130;
            const HeadingHeight = document.querySelector('.heading-div')?.clientHeight ?? 72;
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight) + 'px');
        }, 1000)
    }, [windowSizes])

    useEffect(() => {
        if(appSettings?.app_team_enabled == "1"){
            dispatch(getTeams()).catch((err) => {
                console.error(err);
            })
        }
    }, [appSettings?.app_team_enabled])

    useEffect(() => {
        if(IS_KIOSK_MODE){
            navigate(PageRoutes.TEAM)
        }
    }, [navigate])

    return (
        <section className="proximus-section bg-overlay">
            <SEOTitle title="Fun Factor" />
            <div className="container">
                <LogoHeader />
                <div className="heading-div">
                    <h3 className="heading text-center p-0">{t('funfactor.title')}</h3>
                </div>
                <div className="category-section" style={{maxHeight: maxListheight}}>

                    <div className="cate-div">
                        <a onClick={() => handleFunFactor(FunFactors.PHOTO)} className="cate-img">
                            <div style={{ position: 'relative' }}>
                                {!imageLoaded['with_photo'] && (
                                    <div className="image-loader-wrapper">
                                        <ImageLoader />
                                    </div>
                                )}
                                <LazyLoadImage
                                    src={withPhotoImage}
                                    alt="With Photo"
                                    className="img-fluid category-img"
                                    effect="blur"
                                    afterLoad={() => setImageLoaded(prev => ({ ...prev, with_photo: true }))}
                                />
                            </div>
                        </a>
                        <button type='button' onClick={() => handleFunFactor(FunFactors.PHOTO)} className="main-btn secondary-btn">
                            {t('funfactor.with_photo')}
                        </button>
                    </div>

                    <div className="cate-div">
                        <a onClick={() => handleFunFactor(FunFactors.FILTER)} className="cate-img">
                            <div style={{ position: 'relative' }}>
                                {!imageLoaded['with_filter'] && (
                                    <div className="image-loader-wrapper">
                                        <ImageLoader />
                                    </div>
                                )}
                                <LazyLoadImage
                                    src={withFilterImage}
                                    alt="With Filter"
                                    className="img-fluid category-img"
                                    effect="blur"
                                    afterLoad={() => setImageLoaded(prev => ({ ...prev, with_filter: true }))}
                                />
                            </div>
                        </a>
                        <button type='button' onClick={() => handleFunFactor(FunFactors.FILTER)} className="main-btn secondary-btn">
                            {t('funfactor.with_filter')}
                        </button>
                    </div>
                </div>
            </div>
        </section>
    )
}

export default withAppSettigs(ChooseFunFactor);
