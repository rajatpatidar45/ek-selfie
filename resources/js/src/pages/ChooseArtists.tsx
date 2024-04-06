import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
// import { useTranslation } from '../hooks/useTranslation'
import { PageRoutes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { Artist } from '../models/Artist'
import { Locals } from '../helpers/Storage'
import { ArtistApi, CombinationApi } from '../Apis/PROXClient'
import { Combination } from '../models/Combination'

const Page = ({
	artistState,
}: { artistState?: ArtistState }) => {
	// const { translation } = useTranslation()
	const navigate = useNavigate()
	const { t } = useTranslation();

	const [isLoading, setLoading] = useState(false)
	const [selectedArtists, setSelectedArtists] = useState<Artist[]>([])
	const [canBeSelect, setCanBeSelect] = useState<number[]>([])

	const [combinations, setCombinations] = useState<Combination[]>([])
	const [selectedCombination, setSelectedCombination] = useState<Combination | null>()

	const [maxListheight, setMaxListHeight] = useState('68vh')

	const cameraType = localStorage.getItem(Locals.CAMERA_TYPE);
	const [selectedCameraType, setCameraType] = useState(cameraType ?? 'portrait');

	useEffect(() => {
		setLoading(artistState?.loading ?? false)
	}, [artistState])

	useEffect(() => {
		CombinationApi.getCombinations().then((cmbs) => {
			setCombinations(cmbs.data ?? [])
		})
	}, [])

	const Loading = <Loader text={t('choose_artist.loading')} />

	useEffect(() => {

		/** Getting ids of selected artists */
		const seletedArtistsIds = selectedArtists.map(sa => sa.id);

		/** Filtering all those combinations where all seletedArtistsIds are available. */
		const availableCombinationsAfterFilter  = combinations.filter((c) => {
			return seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
		});

		/** Storing in the state all players ids which is making combinations to selectedArtists */
		const canBeSelectIds = availableCombinationsAfterFilter.map(ac => ac.players_ids).flat(1);
		setCanBeSelect(canBeSelectIds ?? []);

		/** Finding first combination where criteria met. */
		const findFirstCombinationOfSelectedPlayers = availableCombinationsAfterFilter.find(av => {
			return av.players_ids?.sort().join(',') === seletedArtistsIds?.sort()?.join(',');
		});

		if(findFirstCombinationOfSelectedPlayers){
			setSelectedCombination(findFirstCombinationOfSelectedPlayers);
		}else{
			setSelectedCombination(null);
		}
	}, [selectedArtists])

	const handleChooseArtist = (artist: Artist) => {
		let tmpSelectedArtists = [...selectedArtists];
		const foundedIndex = tmpSelectedArtists.findIndex((ar) => ar === artist);

		if(foundedIndex === -1){ /** Clicked artist is not available in selectedArtists array */
			
			/** If the clicked artist is not available in canBeSelect array then we will not add it.
			 *  because it is not making any combination with selectedArtists
			 */			
			if(tmpSelectedArtists.length > 0 && !canBeSelect.includes(artist.id)){
				return;
			}
			
			if(cameraType === 'selfie'){ 
				tmpSelectedArtists = [artist] /** For selfie we will select only one artist */
			}else if(cameraType === 'portrait'){
				if(tmpSelectedArtists.length < 4){ /** For portrait we will select at most 4 artists */
					tmpSelectedArtists.push(artist);
				}
			}
		}else{
			/** Clicked artist is available in selectedArtists array so removing it */
			tmpSelectedArtists.splice(foundedIndex, 1)
		}

		setSelectedArtists(tmpSelectedArtists);
	}

	const handleTakePhoto = () => {
		localStorage.setItem(Locals.SELECTED_COMBINATION, JSON.stringify(selectedCombination));
		navigate(PageRoutes.Liveview);
	}

	useEffect(() => {
        setTimeout(() => {
            const HeaderHeight = document.querySelector('.main-header')?.clientHeight ?? 60;
            const HeadingHeight = document.querySelector('.question-section')?.clientHeight ?? 72;
            const FixedBottomContainer = document.querySelector('.fixed-bottom-container')?.clientHeight ?? 150;
			
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight - FixedBottomContainer) + 'px');
        }, 1000)
    }, [])


	const renderShirts = [0, 1, 2, 3].map((number) => {
		return (
			<span className="tshirt" key={`tshirt_${number}`}>
				{selectedArtists[number] ? 
					<img src={selectedArtists[number].tshirt_thumbnail ?? '/front/assets/img/shirt_placeholder.png'}
						alt=""
						onError={(e) => {
							e.target.src = "/front/assets/img/shirt_placeholder.png"
						}}
					/>
						:
					<img src="/front/assets/img/shirt_placeholder.png" alt="" />
				}
			</span>
		)
	})

	return (
		<section className="proximus-form-section">
			<div className="arrow">
				<BackArrow onClick={() => navigate(-1)} />
			</div>
			<div className="container">
				<div className="question-section">
					{selectedCameraType === 'selfie' ? 
					<h3 className="question">{t('choose_artist.selfie_title')}</h3>
					:
					<h3 className="question">{t('choose_artist.portrait_title')}</h3>
					}
				</div>
				<div className={`players-section-wrapper ${selectedCameraType}`} style={{maxHeight: maxListheight}}>
					{isLoading ? Loading
					:
						<div className="players-section" >
							
							{artistState?.artists?.map((a, i) => (
								<div className={`players-div text-center ${selectedArtists.includes(a) ? 'selected' : ''} ${(selectedArtists.length > 0 && !canBeSelect.includes(a?.id))  ? 'disabled' : ''}`}
									key={`artist_${i}`}
									onClick={() => handleChooseArtist(a)}
								>
									<div className="select">
										<img
											src={a.thumbnail}
											onError={(e) => {
												e.target.src = '/images/user_placeholder.png'
											}}
											alt=""
											className="player-img selected"
										/>
									</div>
									<CheckPlayer />
									<div className="head-div">
										<p className="player-head">{a.name}</p>
									</div>
								</div>
							))}
						</div>
					}
				</div>
				
			</div>

			<div className="fixed-bottom-container">
				{(artistState?.artists?.length ?? 0) > 0 &&
					<div className="player-btn text-center">
						<button type="button" onClick={() => handleTakePhoto()} disabled={!selectedCombination} className="main-btn" style={{ width: '180px', margin: '0 auto' }}>
							{!selectedCombination ? t('choose_artist.confirm') : t('choose_artist.take_photo') }
						</button>
					</div>
				}

				{selectedCameraType === 'portrait' && (artistState?.artists?.length ?? 0) > 0 &&
					<div className="player-tshirt">
						{renderShirts}
					</div>
				}
			</div>
		</section>
	)
}

export default withArtists(Page)
