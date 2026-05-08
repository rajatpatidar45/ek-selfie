import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next';

import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { type ArtistModel } from '../HOC/withArtists'
import { withFilters } from '../HOC/withFilters'
import { Loader } from '../components/common/Loader'
import { useAppSettings } from '../hooks/useAppSettings'
import { PageRoutes } from '../models/RootEnum'
import { Artist } from '../models/Artist'
import { FilterState } from '../redux/slices/FilterSlice';
import { Filter } from '../interface/FilterServiceInterface';
import { Utils } from '../utils/Utils';
import { useWindowSize } from '../hooks/useWidnowSize';
import { LazyLoadImage } from 'react-lazy-load-image-component';
import ImageLoader from '../components/common/ImageLoader';
import SEOTitle from '../components/SEOTitle';

const ChooseFilter = ({
	filterState,
	saveSelectedArtist,
}: { filterState?: FilterState } & ArtistModel) => {
	// const { translation } = useTranslation()
	const navigate = useNavigate()
	const { appSettings } = useAppSettings()
	const { t, i18n } = useTranslation();

	const windowSizes = useWindowSize()

	const [isLoading, setLoading] = useState(false)
	const [selectedFilter, setSelectedFilter] = useState<Filter>()
	const [maxListheight, setMaxListHeight] = useState('68vh')
	const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});

	useEffect(() => {
		setLoading(filterState?.loading ?? false)
	}, [filterState])

	const Loading = <Loader text={t('choose_filter.loading')} />
	// const hasOneFilter = !isLoading && filterState?.filters?.length === 1;

	// useEffect(() => {
	// 	// If there is only one artist, automatically redirect to live view
	// 	if (hasOneFilter) {
	// 		const singleFilter = filterState?.filters[0];
	// 		// saveSelectedArtist && saveSelectedArtist(singleFilter);
	// 		if (appSettings?.app_registration_required === '1') {
	// 			navigate(PageRoutes.Registration.replace(':locale', i18n.resolvedLanguage))
	// 		} else {
	// 			navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage));
	// 		}
	// 	}
	// }, [hasOneFilter, filterState, appSettings, navigate, saveSelectedArtist]);

	const handleGoToNext = () => {
		localStorage.setItem('selectedFilter', JSON.stringify(selectedFilter));
		navigate(PageRoutes.FILTERS_CAMERA);
	}

	useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.arrow')?.clientHeight ?? 48;
            const HeadingHeight = document.querySelector('.question-section')?.clientHeight ?? 72;
            
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight) + 'px');
        }, 1000)
    }, [windowSizes])

	return (
		<section className="proximus-form-section filters-page">
			<SEOTitle title="Filter" />
			<div className="arrow">
				<BackArrow onClick={() => navigate(PageRoutes.FunFactor)} />
			</div>
			<div className="container">
				<div className="question-section">
					<h3 className="question">{t('choose_filter.title')}</h3>
				</div>
				{isLoading ? Loading :
				<div className='players-section-wrapper selfie pb-15' style={{ maxHeight: maxListheight }}>
					<div className="players-section">
						{ filterState?.filters?.map((a, i) => (
							<div key={`filter_${a.id}`}
								className={`text-center players-div  mx-auto ${selectedFilter?.id == a?.id ? 'selected player-img' : ''}`}
								onClick={() => {
									if(selectedFilter?.id == a?.id){
										setSelectedFilter(null)
									}else{
										setSelectedFilter(a)
									}
								}}
							>
								<LazyLoadImage
									src={Utils.getImagePath(selectedFilter?.id == a?.id ? (a.background_thumbnail ?? a.thumbnail) : a.thumbnail)}
									// placeholderSrc={'/images/user_placeholder.png'}
									className="player-img"
									effect="blur"
									alt=""
									afterLoad={() => setImageLoaded(prev => ({ ...prev, [a.id]: true }))}								
								/>
								{!imageLoaded[a.id] && (
									<div className="image-loader-wrapper">
										<ImageLoader />
									</div>
								)}
								{imageLoaded[a.id] && (
									<CheckPlayer /> 
								)}
								{/* <CheckPlayer /> */}
								<div className="head-div">
									<p className="player-head">{ a.name }</p>
								</div>
							</div>
						))}
					</div>
				</div>
				}				
			</div>
			<div className="fixed-bottom-container">
				{(selectedFilter?.id ?? 0) > 0 &&
					<div className="player-btn text-center">
						<button type="button" onClick={() => handleGoToNext()}
							className="main-btn"
						>
							{t('choose_filter.take_photo')}
						</button>
					</div>
				}
			</div>
		</section>
	)
}

export default withFilters(ChooseFilter)
