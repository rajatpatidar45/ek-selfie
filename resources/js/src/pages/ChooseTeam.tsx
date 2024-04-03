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

const ChooseTeam = ({ teamState }: {teamState : TeamState}) => {
    const navigate = useNavigate()
    const { t } = useTranslation();
    const { appSettings } = useAppSettings();

    const [isLoading, setLoading] = useState(false)

    useEffect(() => {
		setLoading(teamState?.loading ?? false)
	}, [teamState])

    const handleSelection = (team_id: (string)) => {
        localStorage.setItem(Locals.TEAM_ID, team_id);
        navigate(PageRoutes.Registration)
    }

    const Loading = <Loader text={t('choose_team.loading')} />

    useEffect(() => {
        if(appSettings?.app_team_enabled != "1"){
            navigate(PageRoutes.Registration, { replace : true })
        }
    }, [appSettings?.app_team_enabled])

    const renderTeams = teamState.teams?.map((team, team_index) => {
        return (
            <div className="cate-div" key={`team_${team.id}`}>
                <a onClick={() => handleSelection(team?.id?.toString() ?? '')} className="cate-img">
                    <img src={Utils.getImagePath(team.thumbnail)} alt={team.name ?? ''} className="img-fluid category-img" />
                </a>
                <button type='button' onClick={() => handleSelection(team?.id?.toString() ?? '')} className="main-btn secondary-btn" style={{ width: '215px' }}>
                    {team.name}
                </button>
            </div>
        )
    })

    return (
        <section className="proximus-section bg-overlay">
            <div className="container">
                <LogoHeader />
                <div className="heading-div">
                    <h3 className="heading text-center p-0">{t('team.title')}</h3>
                </div>
                <div className="category-section">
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
