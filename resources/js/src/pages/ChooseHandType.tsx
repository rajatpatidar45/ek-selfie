import React, { useEffect, useState } from 'react'

import BackArrow from '../components/common/BackArrow'
import { CameraTypes, HandTypes, PageRoutes } from '../models/RootEnum'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Locals } from '../helpers/Storage'
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import TagManager from 'react-gtm-module';
import SEOTitle from '../components/SEOTitle'

const ChooseHandType = () => {

    const navigate = useNavigate()
    const { t } = useTranslation();
    const windowSizes = useWindowSize()

    const [maxListheight, setMaxListHeight] = useState('68vh')

    const handleHandType = (handType: string) => {
        TagManager.dataLayer({
            dataLayer: {
                event: 'hand_type_' + handType,
                label: 'User selected hand type ' + handType,
            }
        });
        localStorage.setItem(Locals.HAND_TYPE, handType);
        navigate(PageRoutes.Artists);
    }

    useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.main-header')?.clientHeight ?? 60;
            const HeadingHeight = document.querySelector('.heading-div')?.clientHeight ?? 72;
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight) + 'px');
        }, 1000)
    }, [windowSizes])

    return (
        <section className="proximus-form-section choose-section">
            <SEOTitle title="Hand Type" />
            <div className="arrow">
                <BackArrow onClick={() => navigate(PageRoutes.CameraType)} />
            </div>

            <div className="container text-center">
                <div className="heading-div">
                    <h3 className="heading head-color">{t('hand_type.title')}</h3>
                </div>

                <div className="category-section" style={{maxHeight: maxListheight}}>

                    <div className="cate-div">
                        <a className="camera-link my-3" onClick={() => handleHandType(HandTypes.LEFT)}>
                            <LazyLoadImage 
                                src={'/front/assets/img/left-hand.svg'}
                                alt={'Left'}
                                effect={'blur'}
                                style={{ marginLeft: -20 }}
                            />
                        </a>
                        <button type="button"
                            onClick={() => handleHandType(HandTypes.LEFT)}
                            className="main-btn"
                        >
                            {t('hand_type.left')}
                        </button>
                    </div>

                    <div className="cate-div">
                        <a className="camera-link my-3" onClick={() => handleHandType(HandTypes.RIGHT)}>
                            <LazyLoadImage 
                                src={'/front/assets/img/right-hand.svg'}
                                alt={'Right'}
                                effect={'blur'}
                                style={{ marginRight: -20 }}
                            />
                        </a>
                        <button type="button"
                            onClick={() => handleHandType(HandTypes.RIGHT)}
                            className="main-btn"
                        >
                            {t('hand_type.right')}
                        </button>
                    </div>
                </div>
            </div>
        </section>
    )
}
export default ChooseHandType
