import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import { PageRoutes } from '../models/RootEnum'
import LogoHeader from '../components/common/LogoHeader'
import { TeamState } from '../redux/slices/TeamSlice';
import { Utils } from '../utils/Utils';
import { useAppSettings } from '../hooks/useAppSettings';
import { Locals } from '../helpers/Storage';
import { Loader } from '../components/common/Loader';
import { withTeams } from '../HOC/withTeams';
import { useWindowSize } from '../hooks/useWidnowSize';
import { LazyLoadImage } from 'react-lazy-load-image-component';
import ImageLoader from '../components/common/ImageLoader';

const ChooseTeam = ({ teamState }: {teamState : TeamState}) => {
    const navigate = useNavigate()
    const { t } = useTranslation();
    const { appSettings } = useAppSettings();

    const windowSizes = useWindowSize()

    const [isLoading, setLoading] = useState(false)
    const [maxListheight, setMaxListHeight] = useState('68vh')
    const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});
    const locale = localStorage.getItem(Locals.SELECTED_LOCALE);
    const funfactor = localStorage.getItem(Locals.FUN_FACTOR);

    useEffect(() => {
        if (locale === null) {
            navigate(PageRoutes.Root, { replace: true });
        }else if (funfactor === null) {
            navigate(PageRoutes.FunFactor, { replace: true });
        }
    }, [navigate, locale, funfactor]);


    useEffect(() => {
		setLoading(teamState?.loading ?? false)
	}, [teamState])

    const handleSelection = (team_id: string, replace: boolean = false) => {
        if (!team_id) {
            return;
        }
        localStorage.setItem(Locals.TEAM_ID, team_id);
        navigate(PageRoutes.Registration, {replace: true})
    }

    useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.main-header')?.clientHeight ?? 130;
            const HeadingHeight = document.querySelector('.heading-div')?.clientHeight ?? 72;
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight) + 'px');
        }, 1000)
    }, [windowSizes])

    const Loading = <Loader text={t('choose_team.loading')} />

    // useEffect(() => {
    //     if(teamState?.teams?.length === 0){
    //         handleSelection("", true)
    //     }else if(teamState?.teams?.length === 1){
    //         handleSelection(teamState?.teams[0]?.id, true)
    //         localStorage.setItem(Locals.TEAM_NAME, teamState?.teams[0]?.name)
    //     }
    // }, [teamState.teams])

    useEffect(() => {
        if (teamState?.loading !== false) return;
        if (teamState?.teams?.length === 1) {
            const teamId = teamState?.teams[0]?.id?.toString() ?? "";
            if (teamId) {
                handleSelection(teamId, true)
            }
            localStorage.setItem(Locals.TEAM_NAME, teamState?.teams[0]?.name)
        }
    }, [teamState.teams, teamState.loading])

    const renderTeams = teamState.teams?.map((team) => {
        const teamKey = `team_${team.id}`;
        return (
            <div className="cate-div" key={teamKey}>
                <div className="player-image-wrapper" style={{ position: 'relative' }}>
                    {!imageLoaded[teamKey] && (
                        <div className="image-loader-wrapper">
                            <ImageLoader />
                        </div>
                    )}

                    <a
                        onClick={() => {
                            handleSelection(team?.id?.toString() ?? '');
                            localStorage.setItem(Locals.TEAM_NAME, team?.name);
                        }}
                        className="cate-img"
                    >
                        <LazyLoadImage
                            src={team.thumbnail ? Utils.getImagePath(team.thumbnail) : '/images/user_placeholder.png'}
                            alt={team.name ?? ''}
                            className="img-fluid category-img"
                            effect="blur"
                            afterLoad={() => setImageLoaded((prev) => ({ ...prev, [teamKey]: true }))}
                        />
                    </a>
                </div>

                <button
                    type="button"
                    onClick={() => {
                        handleSelection(team?.id?.toString() ?? '');
                        localStorage.setItem(Locals.TEAM_NAME, team?.name);
                    }}
                    className="main-btn secondary-btn"
                >
                    {team.name === 'Red Devils' ? t('team.devils.name') : t('team.flames.name')}
                </button>
            </div>
        );
    });

    return (
        <section className="proximus-section bg-overlay team-page">
            <LogoHeader showBackIcon />
            <div className="container">
                <div className="heading-div">
                    <h3 className="heading text-center p-0">{t('team.title')}</h3>
                </div>
                <div className="category-section" style={{maxHeight: maxListheight}}>
                    {isLoading ?
                        Loading
                        :
                        renderTeams
                    }
                </div>
            </div>
        </section>
    )
}

export default withTeams(ChooseTeam);
