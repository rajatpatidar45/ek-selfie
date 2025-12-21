import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
// import { useTranslation } from '../hooks/useTranslation'
import { CameraTypes, FunFactors, PageRoutes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { Artist } from '../models/Artist'
import { Locals } from '../helpers/Storage'
import { MediaApi } from '../Apis/PROXClient'
import { Media } from '../models/Media'
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import TagManager from 'react-gtm-module';
import ImageLoader from '../components/common/ImageLoader'
import { IS_KIOSK_MODE } from '../helpers/constants'

const Page = ({
	artistState,
}: { artistState?: ArtistState }) => {
	// const { translation } = useTranslation()
	const navigate = useNavigate()
	const { t, i18n } = useTranslation();

	const windowSizes = useWindowSize()

	const [isLoading, setLoading] = useState(false)
	const [isLoadingMedia, setLoadingMedia] = useState(false)
	const [selectedArtists, setSelectedArtists] = useState<Artist[]>([])
	const [canBeSelect, setCanBeSelect] = useState<number[]>([])

	const [medias, setMedias] = useState<Media[]>([])
	const [selectedMedia, setSelectedMedia] = useState<Media | null>()

	const [maxListheight, setMaxListHeight] = useState('0px')

	const cameraType = localStorage.getItem(Locals.CAMERA_TYPE);
	const [selectedCameraType, setCameraType] = useState(cameraType ?? 'portrait');

	const handType = localStorage.getItem(Locals.HAND_TYPE);
	const [selectedHandType, setHandType] = useState(handType ?? 'left');

	const teamName = localStorage.getItem(Locals.TEAM_NAME);
	const [selectedTeamName, setTeamname] = useState(teamName ? teamName.replace(" ", "_").toLowerCase() : 'red_devils');
	const isKioskMode = IS_KIOSK_MODE;
	const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});

	useEffect(() => {
		setLoading(artistState?.loading ?? false)
	}, [artistState])

	useEffect(() => {
		setLoadingMedia(true)
		const query = 'camera_type='+selectedCameraType + '&locale='+i18n.language;
		MediaApi.getMedias(query).then((m) => {
			const resMedias: Array<Media> = m.data ?? [];
			//console.log("resMedias", resMedias);
			const availablemediaItemsAfterFilter = resMedias.filter((c) => {
				if(selectedCameraType === CameraTypes.SELFIE){
					return selectedCameraType === c.camera_type && selectedHandType === c.hand_type;
				}

				return selectedCameraType === c.camera_type;
			})

			//console.log("availablemediaItemsAfterFilter", availablemediaItemsAfterFilter);
			// const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
			// const canBeSelectIds = availablemediaItemsAfterFilter.filter(c=> c.overlay_image != null && c.overlay_image !== '').map(ac => ac.players_ids).flat(1);
			const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
			//console.log("canBeSelectIds", canBeSelectIds);
			setCanBeSelect(canBeSelectIds ?? []);

			setMedias(resMedias ?? [])
			setLoadingMedia(false)
		}).catch((err)=>{
			console.log(err)
			setLoadingMedia(false)
		})
	}, [])

	const Loading = <Loader text={t('choose_artist.loading')} />

	useEffect(() => {

		/** Getting ids of selected artists */
		const seletedArtistsIds = selectedArtists.map(sa => sa.id);

		/** Filtering all those medias where all seletedArtistsIds are available. */
		const availablemediaItemsAfterFilter  = medias.filter((c) => {
			if(selectedCameraType === CameraTypes.SELFIE){
				return selectedCameraType === c.camera_type && selectedHandType === c.hand_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
			}

			return selectedCameraType === c.camera_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
		});

		/** Storing in the state all players ids which is making combinations to selectedArtists */
		// const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
		// const canBeSelectIds = availablemediaItemsAfterFilter.filter(c => c.overlay_image != null && c.overlay_image !== '').map(ac => ac.players_ids).flat(1);
		const canBeSelectIds = availablemediaItemsAfterFilter.map(ac => ac.players_ids).flat(1);
		setCanBeSelect(canBeSelectIds ?? []);

		/** Finding first media where criteria met. */
		const findFirstMediaOfSelectedPlayers = availablemediaItemsAfterFilter.find(av => {
			return av.players_ids?.sort().join(',') === seletedArtistsIds?.sort()?.join(',');
		});

		if(findFirstMediaOfSelectedPlayers){
			setSelectedMedia(findFirstMediaOfSelectedPlayers);
		}else{
			setSelectedMedia(null);
		}
	}, [selectedArtists])

	// const handleChooseArtist = (artist: Artist) => {
	// 	let tmpSelectedArtists = [...selectedArtists];
	// 	const foundedIndex = tmpSelectedArtists.findIndex((ar) => ar === artist);

	// 	if(foundedIndex === -1){ 
	// 		if(tmpSelectedArtists.length > 0 && !canBeSelect.includes(artist.id)){
	// 			return;
	// 		}
			
	// 		if(cameraType === 'selfie'){ 
	// 			tmpSelectedArtists = [artist] /** For selfie we will select only one artist */
	// 		}else if(cameraType === 'portrait'){
	// 			if(tmpSelectedArtists.length < 4){ /** For portrait we will select at most 4 artists */
	// 				tmpSelectedArtists.push(artist);
	// 			}
	// 		}
	// 	}else{
	// 		tmpSelectedArtists.splice(foundedIndex, 1)
	// 	}

	// 	setSelectedArtists(tmpSelectedArtists);
	// }
	
	const handleChooseArtist = (artist: Artist) => {
		let tmpSelectedArtists = [...selectedArtists];
		const foundedIndex = tmpSelectedArtists.findIndex((ar) => ar === artist);

		if (foundedIndex === -1) {
			if (tmpSelectedArtists.length < 4) {
				tmpSelectedArtists.push(artist);
			}
		} else {
			tmpSelectedArtists.splice(foundedIndex, 1);
		}

		setSelectedArtists(tmpSelectedArtists);
	}

	const handleTakePhoto2 = () => {
		selectedArtists.forEach(player => {
			TagManager.dataLayer({
			dataLayer: {
				event: 'player_selected',
				player_name: player.name,
			},
			});
		});
		localStorage.setItem(Locals.SELECTED_MEDIA, JSON.stringify(selectedMedia));
		navigate(PageRoutes.Background);
	}

	const handleTakePhoto3 = async () => {
		const payload: any = {};
		selectedArtists.forEach((player, idx) => {
			payload[`player${idx + 1}`] = player.name;
			payload[`position${idx + 1}`] = idx + 1;
		});

		// Optionally fill missing players/positions with empty values
		for (let i = selectedArtists.length + 1; i <= 4; i++) {
			payload[`player${i}`] = '';
			payload[`position${i}`] = i;
		}

		try {
			console.log("Payload to send:", payload);
			const response = await fetch('/api/get-videos', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(payload),
			});
			const data = await response.json();
			console.log("Response from server:", data);
			localStorage.setItem('player_video', JSON.stringify(data));
			localStorage.setItem(Locals.SELECTED_MEDIA, JSON.stringify(selectedMedia));
			navigate(PageRoutes.Background);
		} catch (error) {
			// handle error
		}
	}

	useEffect(() => {
        setTimeout(() => {
			const HeaderHeight = document.querySelector('.arrow')?.clientHeight ?? 48;
            const HeadingHeight = document.querySelector('.question-section')?.clientHeight ?? 72;
            const FixedBottomContainer = document.querySelector('.fixed-bottom-container')?.clientHeight ?? 150;
			
            setMaxListHeight((window.innerHeight - HeaderHeight - HeadingHeight - FixedBottomContainer) + 'px');
        }, 1000)
    }, [windowSizes])


	const renderShirts = [0, 1, 2, 3].map((number) => {
		return (
			<span className="tshirt" key={`tshirt_${number}`}>
				{selectedArtists[number] ? 
					<LazyLoadImage 
						src={selectedArtists[number].tshirt_thumbnail ?? '/front/assets/img/'+selectedTeamName+'_placeholder.png'}
						//className="player-img selected"
						effect="blur"
					/>
					:
					<img src={`/front/assets/img/${selectedTeamName}_placeholder.png`} alt="" />
				}
			</span>
		)
	})

	return (
		<section className="proximus-form-section artist-screen">
			<div className="arrow">
				{isKioskMode ? (
					<BackArrow onClick={() => navigate(PageRoutes.TEAM)} />
				) : (
					<BackArrow onClick={() => navigate(-1)} />
				)}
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

					{!(isLoading || isLoadingMedia ) && canBeSelect.length === 0 &&
						<div className="text-center">
							{t('choose_artist.not_available')}
						</div>
					}					

					{(isLoading || isLoadingMedia || (maxListheight === '0px') ) ? Loading
					:
						<div className="players-section">

							{artistState?.artists?.map((a, i) => (
								<div className={`players-div text-center ${selectedArtists.includes(a) ? 'selected' : ''} ${!canBeSelect.includes(a?.id)  ? 'disabled' : ''}`}
								// <div className={`players-div text-center ${selectedArtists.includes(a) ? 'selected' : ''}`}
									key={`artist_${i}`}
									onClick={() => handleChooseArtist(a)}
								>
									<div className="select">
										
										<LazyLoadImage 
											src={(selectedArtists.includes(a) && a.background_thumbnail) ? a.background_thumbnail : a.thumbnail}
											// placeholderSrc={'/images/user_placeholder.png'}
											className="player-img selected"
											effect="blur"
											afterLoad={() => setImageLoaded(prev => ({ ...prev, [a.id]: true }))}
										/>

										{/* <img
											src={selectedArtists.includes(a) ? a.background_thumbnail : a.thumbnail}
											onError={(e) => {
												e.target.src = '/images/user_placeholder.png'
											}}
											alt=""
											className="player-img selected"
										/> */}
										{!imageLoaded[a.id] && (
											<div className="image-loader-wrapper">
												<ImageLoader />
											</div>
										)}
										{imageLoaded[a.id] && (
											// <div className="image-loader-wrapper">
												<CheckPlayer /> 
											// </div>
										)}

									</div>
									{/* <CheckPlayer /> */}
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
				{((artistState?.artists?.length ?? 0) > 0 && selectedMedia) && (
					<div className="player-btn text-center">
						<button type="button" onClick={() => handleTakePhoto3()} disabled={!selectedMedia} className="main-btn">
							{!selectedMedia ? t('choose_artist.confirm') : 'select Background' }
						</button>
					</div>
				)}
				{/* {((artistState?.artists?.length ?? 0) > 0 && selectedMedia === null && selectedArtists.length > 0) && (
					<div className="player-btn text-center">
						<p>{t('choose_artist.no_combination')}</p>
					</div>
				)} */}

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
