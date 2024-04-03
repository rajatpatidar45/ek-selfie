import React, { useEffect } from 'react'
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

const ChooseFunFactor = () => {
    
    const navigate = useNavigate()
    const { t } = useTranslation();
    const { appSettings } = useAppSettings();
    const dispatch = useAppDispatch()

    const handleFunFactor = (factor: string) => {
        localStorage.setItem(Locals.FUN_FACTOR, factor);
        if(factor === FunFactors.PHOTO && appSettings?.app_team_enabled == "1"){
            navigate(PageRoutes.TEAM)
        }else{
            navigate(PageRoutes.Registration)
        }
    }

    useEffect(() => {
        if(appSettings?.app_team_enabled == "1"){
            dispatch(getTeams()).catch((err) => {
                console.log(err);
            })
        }else{
            navigate(PageRoutes.Registration)
        }
    }, [appSettings?.app_team_enabled])

    return (
        <section className="proximus-section bg-overlay">
            <div className="container">
                <LogoHeader />
                <div className="heading-div">
                    <h3 className="heading text-center p-0">{t('funfactor.title')}</h3>
                </div>
                <div className="category-section">

                    <div className="cate-div">
                        <a onClick={() => handleFunFactor(FunFactors.PHOTO)} className="cate-img">
                            <img src="/front/assets/img/with_photo.png" alt="" className="img-fluid category-img" />
                        </a>
                        <button type='button' onClick={() => handleFunFactor(FunFactors.PHOTO)} className="main-btn secondary-btn" style={{ width: '215px' }}>
                            {t('funfactor.with_photo')}
                        </button>
                    </div>

                    <div className="cate-div">
                        <a onClick={() => handleFunFactor(FunFactors.FILTER)} className="cate-img">
                            <img
                                src="/front/assets/img/with_filter.png"
                                alt=""
                                className="img-fluid category-img"
                            />
                        </a>
                        <button type='button' onClick={() => handleFunFactor(FunFactors.FILTER)} className="main-btn secondary-btn" style={{ width: '215px' }}>
                            {t('funfactor.with_filter')}
                        </button>
                    </div>
                </div>
            </div>
        </section>
    )
}

export default withAppSettigs(ChooseFunFactor);
