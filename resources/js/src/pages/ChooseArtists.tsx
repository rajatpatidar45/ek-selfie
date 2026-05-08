import React, { useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
// import { useTranslation } from '../hooks/useTranslation'
import { CameraTypes, FunFactors, PageRoutes, HandTypes } from '../models/RootEnum'
import type { ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import BackArrow from '../components/common/BackArrow'
import CheckPlayer from '../components/common/CheckPlayer'
import { Artist } from '../models/Artist'
import { Locals } from '../helpers/Storage'
import { BackgroundApi, MediaApi } from '../Apis/PROXClient'
import { Media } from '../models/Media'
import { useWindowSize } from '../hooks/useWidnowSize'
import { LazyLoadImage } from 'react-lazy-load-image-component';
import TagManager from 'react-gtm-module';
import ImageLoader from '../components/common/ImageLoader'
import { IS_KIOSK_MODE } from '../helpers/constants'
import { Spinner } from '../components/common/Spinner'
import { useAppSelector } from '../redux/store'
import SEOTitle from '../components/SEOTitle'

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
	const [selectedPlayersInfo, setSelectedPlayersInfo] = useState<{id: number, name: string}[]>([])
	const { appSettings } = useAppSelector((state) => state.appSettingsReducer);

	// const [medias, setMedias] = useState<Media[]>([])
	// const [selectedMedia, setSelectedMedia] = useState<Media | null>()

	const [maxListheight, setMaxListHeight] = useState('0px')

	const cameraType = localStorage.getItem(Locals.CAMERA_TYPE);
	const [selectedCameraType, setCameraType] = useState(cameraType ?? 'portrait');

	const handType = localStorage.getItem(Locals.HAND_TYPE);
	const [selectedHandType, setHandType] = useState(handType ?? 'left');

	const teamName = localStorage.getItem(Locals.TEAM_NAME);
	const [selectedTeamName, setTeamname] = useState(teamName ? teamName.replace(" ", "_").toLowerCase() : 'red_devils');
	const isKioskMode = IS_KIOSK_MODE;
	const [imageLoaded, setImageLoaded] = useState<{ [key: number]: boolean }>({});
	const userCameraType = localStorage.getItem(Locals.CAMERA_TYPE);
	const selectedArtistRef = useRef<HTMLDivElement | null>(null);
	const prevSelectedIdsRef = useRef<number[]>([]);
	const listWrapperRef = useRef<HTMLDivElement | null>(null);
	const [isSubmitting, setSubmitting] = useState(false);
	const [backgrounds, setBackgrounds] = useState<{id: number, url: string}[]>([]);
	const [error, setError] = useState<string | null>(null);
	const backgroundOptionCount =
		(appSettings?.is_no_background === '1' ? 1 : 0) +
		(appSettings?.is_generate_background === '1' ? 1 : 0) +
		backgrounds.length;
	const isBackgroundNotAvailable = backgroundOptionCount === 1;
	const shouldPromptForGeneratedBackground = appSettings?.is_generate_background === '1' && backgroundOptionCount === 1;
	const [showPrompt, setShowPrompt] = useState(false);
	const [promptValue, setPromptValue] = useState('');
	localStorage.setItem(Locals.IS_BACKGROUND_NOT_AVAILABLE, isBackgroundNotAvailable ? 'true' : 'false');

	const hasVideoForPosition = (artist: Artist, position: number) => {
		const videos = artist.videos ?? [];
		return videos.some((video) => String(video.position) === String(position));
	};

	useEffect(() => {
		if (isKioskMode && teamName === null) {
			navigate(PageRoutes.TEAM);
		}
		if (!isKioskMode) {
			if (!cameraType || cameraType.trim() === '') {
				navigate(PageRoutes.CameraType);
				return;
			}
			if (cameraType === CameraTypes.SELFIE && (!handType || handType.trim() === '')) {
				navigate(PageRoutes.HandType);
			}
		}
	}, [navigate, isKioskMode, cameraType, teamName, handType])

	useEffect(() => {
		setLoading(artistState?.loading ?? false)
	}, [artistState])

	// useEffect(() => {
	// 	setLoadingMedia(true)
	// 	const query = 'camera_type='+selectedCameraType + '&locale='+i18n.language;
	// 	MediaApi.getMedias(query).then((m) => {
	// 		const resMedias: Array<Media> = m.data ?? [];
	// 		//console.log("resMedias", resMedias);
	// 		const availablemediaItemsAfterFilter = resMedias.filter((c) => {
	// 			if(selectedCameraType === CameraTypes.SELFIE){
	// 				return selectedCameraType === c.camera_type && selectedHandType === c.hand_type;
	// 			}

	// 			return selectedCameraType === c.camera_type;
	// 		})

	// 		//console.log("availablemediaItemsAfterFilter", availablemediaItemsAfterFilter);
	// 		setMedias(resMedias ?? [])
	// 		setLoadingMedia(false)
	// 	}).catch((err)=>{
	// 		console.log(err)
	// 		setLoadingMedia(false)
	// 	})
	// }, [])

	useEffect(() => {
		const allArtists = artistState?.artists ?? [];
		const nextPosition = selectedCameraType === CameraTypes.SELFIE
			? (selectedHandType === HandTypes.LEFT ? 6 : 5 )
			: Math.min(selectedArtists.length + 1, 4);

		if (selectedCameraType !== CameraTypes.SELFIE && selectedArtists.length >= 4) {
			setCanBeSelect([]);
			return;
		}

		const eligibleIds = allArtists
			.filter((artist) => hasVideoForPosition(artist, nextPosition))
			.map((artist) => artist.id)
			.filter((id): id is number => typeof id === 'number');

		setCanBeSelect(eligibleIds);
	}, [artistState?.artists, selectedArtists, selectedCameraType, selectedHandType])

	const visibleArtists = useMemo(() => {
		const allArtists = artistState?.artists ?? [];
		const eligibleArtists = allArtists.filter((artist) =>
			canBeSelect.includes((artist.id ?? -1) as number)
		);

		const sortBySelectedCount = (artists: Artist[]) => {
			return [...artists].sort((a, b) => {
				const countDiff = (b.selected_count ?? 0) - (a.selected_count ?? 0);
				if (countDiff !== 0) return countDiff;
				const nameA = (a.name ?? '').toLowerCase();
				const nameB = (b.name ?? '').toLowerCase();
				if (nameA < nameB) return -1;
				if (nameA > nameB) return 1;
				return (a.id ?? 0) - (b.id ?? 0);
			});
		};

		if (selectedCameraType === CameraTypes.SELFIE) {
			if (selectedArtists.length > 0) {
				return selectedArtists;
			}
			return sortBySelectedCount(eligibleArtists);
		}

		const nextPosition = Math.min(selectedArtists.length + 1, 4);
		const getSelectedCountForPosition = (artist: Artist, position: number) => {
			switch (position) {
				case 1:
					return artist.selected_count_1 ?? 0;
				case 2:
					return artist.selected_count_2 ?? 0;
				case 3:
					return artist.selected_count_3 ?? 0;
				case 4:
					return artist.selected_count_4 ?? 0;
				default:
					return 0;
			}
		};

		const sortedEligibleArtists = [...eligibleArtists].sort((a, b) => {
			const countDiff =
				getSelectedCountForPosition(b, nextPosition) -
				getSelectedCountForPosition(a, nextPosition);
			if (countDiff !== 0) return countDiff;
			const nameA = (a.name ?? '').toLowerCase();
			const nameB = (b.name ?? '').toLowerCase();
			if (nameA < nameB) return -1;
			if (nameA > nameB) return 1;
			return (a.id ?? 0) - (b.id ?? 0);
		});

		const selectedIds = new Set(selectedArtists.map((artist) => artist.id));
		return [
			...selectedArtists,
			...sortedEligibleArtists.filter((artist) => !selectedIds.has(artist.id)),
		];
	}, [artistState?.artists, selectedArtists, canBeSelect, selectedCameraType])

	const Loading = <Loader text={t('choose_artist.loading')} />

	// useEffect(() => {

	// 	/** Getting ids of selected artists */
	// 	const seletedArtistsIds = selectedArtists.map(sa => sa.id);

	// 	/** Filtering all those medias where all seletedArtistsIds are available. */
	// 	const availablemediaItemsAfterFilter  = medias.filter((c) => {
	// 		if(selectedCameraType === CameraTypes.SELFIE){
	// 			return selectedCameraType === c.camera_type && selectedHandType === c.hand_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
	// 		}

	// 		return selectedCameraType === c.camera_type && seletedArtistsIds?.every(item => c?.players_ids?.includes(item));
	// 	});

	// 	/** Finding first media where criteria met. */
	// 	const findFirstMediaOfSelectedPlayers = availablemediaItemsAfterFilter.find(av => {
	// 		return av.players_ids?.sort().join(',') === seletedArtistsIds?.sort()?.join(',');
	// 	});

	// 	if(findFirstMediaOfSelectedPlayers){
	// 		setSelectedMedia(findFirstMediaOfSelectedPlayers);
	// 	}else{
	// 		setSelectedMedia(null);
	// 	}
	// }, [selectedArtists])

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

	const fetchPlayerVideo = async (payload: Record<string, unknown>) => {
		const response = await fetch('/api/get-videos', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(payload),
		});
		const data = await response.json();
		const status = data?.data?.status;
		if (status === 'processing_running' || status === 'processing_started') {
			return { status: 'processing', data };
		}
		if (status === false) {
			return { status: 'error', data };
		}
		return { status: 'ready', data };
	};

	const storeBackgroundSelection = () => {
		localStorage.removeItem('backgroundImage');
		localStorage.setItem('video_reel', 'false');

		if (appSettings?.is_no_background === '1') {
			localStorage.setItem('standard_background', 'true');
			localStorage.setItem('ai_background', 'false');
			return;
		}

		if (backgrounds.length > 0) {
			localStorage.setItem('backgroundImage', JSON.stringify(backgrounds[0]));
			localStorage.setItem('standard_background', 'false');
			localStorage.setItem('ai_background', 'false');
			return;
		}

		if (appSettings?.is_generate_background === '1') {
			localStorage.setItem('standard_background', 'false');
			localStorage.setItem('ai_background', 'true');
			return;
		}

		localStorage.setItem('standard_background', 'false');
		localStorage.setItem('ai_background', 'false');
	};

	const takePhotoWithStoredPayload = async () => {
		const rawPayload = localStorage.getItem(Locals.PLAYER_PAYLOAD);
		if (!rawPayload) {
			alert({ show: true, message: 'Please select your artists again.' });
			return;
		}

		setSubmitting(true);
		try {
			const payload = JSON.parse(rawPayload);
			const result = await fetchPlayerVideo(payload);
			localStorage.setItem('player_video', JSON.stringify(result.data));
			storeBackgroundSelection();
			if (shouldPromptForGeneratedBackground) {
				localStorage.setItem('prompt', JSON.stringify(promptValue));
			}
			if (selectedCameraType === CameraTypes.SELFIE) {
				navigate(PageRoutes.SelfieCamera);
			} else {
				navigate(PageRoutes.Liveview);
			}
		} catch (error) {
			alert({ show: true, message: 'Unable to process your request at this time.' });
		} finally {
			setSubmitting(false);
		}
	};

	// const handleChooseArtist = (artist: Artist) => {
	// 	setSelectedArtists(prev => {
	// 		// If already selected, remove
	// 		if (prev.includes(artist)) {
	// 			return prev.filter(a => a !== artist);
	// 		}
	// 		if (selectedCameraType === CameraTypes.SELFIE) {
	// 			if (prev.length > 0) {
	// 				return prev;
	// 			}
	// 			if (!hasVideoForPosition(artist, 1)) {
	// 				return prev;
	// 			}
	// 			return [artist];
	// 		}
	// 		if (prev.length < 4) {
	// 			const requiredPosition = prev.length + 1;
	// 			if (!hasVideoForPosition(artist, requiredPosition)) {
	// 				return prev;
	// 			}
	// 			return [...prev, artist];
	// 		}
	// 		// Otherwise, do nothing
	// 		return prev;
	// 	});
	// }
	const handleChooseArtist = (artist: Artist) => {
		let tmpSelectedArtists = [...selectedArtists];
		const foundedIndex = tmpSelectedArtists.findIndex((ar) => ar === artist);

		if (foundedIndex === -1) {
			if (tmpSelectedArtists.length > 0 && !canBeSelect.includes(artist.id ?? -1)) {
				return;
			}

			if (selectedCameraType === CameraTypes.SELFIE) {
				tmpSelectedArtists = [artist];
			} else if (selectedCameraType === CameraTypes.PORTRAIT) {
				if (tmpSelectedArtists.length < 4) {
					tmpSelectedArtists.push(artist);
				}
			}
		} else {
			if (selectedCameraType === CameraTypes.SELFIE) {
				tmpSelectedArtists = [];
			} else {
				tmpSelectedArtists.splice(foundedIndex);
			}
		}

		setSelectedArtists(tmpSelectedArtists);
	}
	useEffect(() => {
		// console.log("Selected Artists:", selectedArtists);
		localStorage.setItem('selected_player_count', selectedArtists.length.toString());
	}, [selectedArtists]);

	useEffect(() => {
		if (selectedCameraType === CameraTypes.SELFIE) {
			return;
		}
		const currentIds = selectedArtists.map((artist) => artist.id).filter(Boolean) as number[];
		const prevIds = prevSelectedIdsRef.current;
		const added = currentIds.length > prevIds.length;

		prevSelectedIdsRef.current = currentIds;

		if (!added || !selectedArtistRef.current) {
			return;
		}

		requestAnimationFrame(() => {
			if (listWrapperRef.current) {
				listWrapperRef.current.scrollTo({ top: 0 });
				return;
			}
			selectedArtistRef.current?.scrollIntoView({ block: 'start', inline: 'nearest' });
		});
	}, [selectedArtists]);

	useEffect(() => {
		setLoading(true)
		const camera_type = localStorage.getItem("CameraType") || "";
		BackgroundApi.getBackgrounds(camera_type, IS_KIOSK_MODE)
			.then((res) => {
				setBackgrounds(res.data.data);
				setLoading(false);
			})
			.catch((err) => {
				console.error(err);
				setError('Failed to fetch backgrounds');
				setLoading(false);
			});
	}, []);

	// const handleTakePhoto2 = () => {
	// 	selectedArtists.forEach(player => {
	// 		TagManager.dataLayer({
	// 		dataLayer: {
	// 			event: 'player_selected',
	// 			player_name: player.name,
	// 11 sept
	// 07 Oct
	// 19 nov
	// 		},
	// 		});
	// 	});
	// 	// localStorage.setItem(Locals.SELECTED_MEDIA, JSON.stringify(selectedMedia));
	// 	navigate(PageRoutes.Background);
	// }

	const updateSelectedPlayersInfo = () => {
		const playersInfo: {id: number, name: string}[] = [];
		const isSelfie = selectedCameraType === CameraTypes.SELFIE;
		selectedArtists.forEach((player, idx) => {
			if (isSelfie && idx > 0) {
				return;
			}
			// Store player info for other purposes
			playersInfo.push({
				id: player.id || 0,
				name: player.name || ''
			});
		});
		// Update the state with selected players info
		setSelectedPlayersInfo(playersInfo);
		// Return the data for immediate use
		return playersInfo;
	};

	const handleChooseLocation = async () => {
		const payload: any = {};
		const isSelfie = selectedCameraType === CameraTypes.SELFIE;
		const selfiePosition =
		selectedHandType === 'left' ? 6 : selectedHandType === 'right' ? 5 : 1;
		// Update selected players info first and get the data
		const playersData = updateSelectedPlayersInfo();
		// console.log('selectedPlayersInfo', playersData);
		selectedArtists.forEach((player, idx) => {
			if (isSelfie && idx > 0) {
				return;
			}
			payload[`player${idx + 1}`] = player.id;
			payload[`position${idx + 1}`] = isSelfie ? selfiePosition : idx + 1;
			TagManager.dataLayer({
				dataLayer: {
					event: 'player_selected',
					player_name: player.name,
				},
			});
		});

		if (!isSelfie) {
			// Optionally fill missing players/positions with empty values
			for (let i = selectedArtists.length + 1; i <= 4; i++) {
				payload[`player${i}`] = '';
				payload[`position${i}`] = i;
			}
		}
		payload['camera_type'] = localStorage.getItem(Locals.CAMERA_TYPE) ?? 'portrait';
		payload['hand_type'] = localStorage.getItem(Locals.HAND_TYPE) ?? 'left';
		localStorage.setItem(Locals.PLAYER_PAYLOAD, JSON.stringify(payload));

		if (isBackgroundNotAvailable && shouldPromptForGeneratedBackground) {
			setShowPrompt(true);
			return;
		}

		if (isBackgroundNotAvailable) {
			await takePhotoWithStoredPayload();
			return;
		}
	
		setSubmitting(true);
		try {
			const result = await fetchPlayerVideo(payload);
			if (result.status === 'error') {
				console.error(result.data);
				return;
			}
		} catch (error) {
			console.error(error);
		} finally {
			setSubmitting(false);
		}
		navigate(PageRoutes.Background);
	}

	useEffect(() => {
        setTimeout(() => {
			const HeaderHeight = document.querySelector('.arrow')?.clientHeight ?? 48;
            const HeadingHeight = document.querySelector('.question-section')?.clientHeight ?? 72;
            const FixedBottomContainer = document.querySelector('.fixed-bottom-container')?.clientHeight ?? 150;
            setMaxListHeight((windowSizes.height - HeaderHeight - HeadingHeight - FixedBottomContainer) + 'px');
        }, 300)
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
	const handleBack = () => {
		if (!isKioskMode) {
			if(userCameraType === CameraTypes.SELFIE){
				navigate(PageRoutes.HandType);
			} else {
				navigate(PageRoutes.CameraType);
			}
		} else {
			navigate(PageRoutes.TEAM);
		}
	};

	const formatArtistName = (name: string | null) => {
		if (!name) return '';
		return name
			.replace(/_/g, ' ')
			.split(/\s+/)
			.filter(Boolean)
			.map((part) =>
				part.charAt(0).toUpperCase() + part.slice(1).toLowerCase()
			)
			.join(' ');
	};
	
	return (
		<section className="proximus-form-section artist-screen">
			<SEOTitle title="Artists" />
			<div className="arrow">
				<BackArrow onClick={handleBack} />
			</div>
			<div className="container">
				<div className="question-section">
					{selectedCameraType === 'selfie' ? 
					<h3 className="question">{t('choose_artist.selfie_title')}</h3>
					:
					<h3 className="question">{t('choose_artist.portrait_title')}</h3>
					}
				</div>
				<div
					className={`players-section-wrapper  ${selectedCameraType} ${selectedCameraType === 'portrait' ? 'pb-170' : ''} ${selectedCameraType === 'selfie' ? 'pb-15' : ''}`}
					style={{ maxHeight: maxListheight }}
					ref={listWrapperRef}
				>
					{/* {!(isLoading || isLoadingMedia ) && canBeSelect.length === 0 && */}
					{!(isLoading || isLoadingMedia ) && visibleArtists.length === 0 &&
						<div className="text-center">
							{t('choose_artist.not_available')}
						</div>
					}					

					{(isLoading || isLoadingMedia || (maxListheight === '0px') ) ? Loading
					:
						<div className="players-section">

							{visibleArtists.map((a) => {
								const artistId = a.id ?? -1;
								const fallbackSrc = `/front/assets/img/${selectedTeamName}_placeholder.png`;
								const rawSrc =
									selectedArtists.includes(a) && a.background_thumbnail
										? a.background_thumbnail
										: a.thumbnail;
								const imgSrc = rawSrc || fallbackSrc;
								return (
								<div className={`players-div text-center ${selectedArtists.includes(a) ? 'selected' : ''} ${!canBeSelect.includes(a?.id)  ? '' : ''}`}
								// <div className={`players-div text-center ${selectedArtists.includes(a) ? 'selected' : ''}`}
									key={`artist_${artistId}`}
									ref={selectedArtists[0]?.id === a.id ? selectedArtistRef : null}
									onClick={() => handleChooseArtist(a)}
								>
									<div>
										<div className="text-center players-div player-img mx-auto">
												<LazyLoadImage 
													src={imgSrc}
													// placeholderSrc={'/images/user_placeholder.png'}
													className="player-img selected"
													effect="blur"
													afterLoad={() => setImageLoaded(prev => ({ ...prev, [artistId]: true }))}
													onError={(e) => {
														const target = e.currentTarget as HTMLImageElement;
														if (target.src !== fallbackSrc) {
															target.src = fallbackSrc;
														}
														setImageLoaded(prev => ({ ...prev, [artistId]: true }));
													}}
												/>

												{/* <img
													src={selectedArtists.includes(a) ? a.background_thumbnail : a.thumbnail}
													onError={(e) => {
														e.target.src = '/images/user_placeholder.png'
													}}
													alt=""
													className="player-img selected"
												/> */}
												{!imageLoaded[artistId] && (
													<div className="image-loader-wrapper">
														<ImageLoader />
													</div>
												)}
												<CheckPlayer /> 
										</div>
										{/* <CheckPlayer /> */}
										<div className="head-div">
											<p className="player-head">{formatArtistName(a.name)}</p>
										</div>
									</div>
								</div>
								);
							})}
						</div>
					}
				</div>
				
			</div>

			<div className="fixed-bottom-container">
				{(visibleArtists.length > 0) && selectedArtists.length > 0 && (
					<div className="player-btn text-center">
						<button type="button" onClick={() => handleChooseLocation()} className="main-btn">
							{isBackgroundNotAvailable ?  t('choose_artist.confirm') : t('choose_artist.choose_bg')}
						</button>
					</div>
				)}
				{/* {((artistState?.artists?.length ?? 0) > 0 && selectedMedia === null && selectedArtists.length > 0) && (
					<div className="player-btn text-center">
						<p>{t('choose_artist.no_combination')}</p>
					</div>
				)} */}

				{selectedCameraType === 'portrait' && (visibleArtists.length > 0) &&
					<div className="player-tshirt">
						{renderShirts}
					</div>
				}
			</div>

				{isSubmitting && (
					<div className="modal-overlay-artist-page">
						<div className="">
							<Spinner animating={true} color="white" height="2rem" />
						</div>
					</div>
				)}
				{showPrompt && (
					<div className="prompt-overlay">
						<div className="prompt-modal">
							<button
								className="close-btn"
								onClick={() => setShowPrompt(false)}
							>
								x
							</button>

							<h4 className="prompt-title">
								{t('choose_bg.prompt_heading')}
							</h4>

							<input
								type="text"
								className="prompt-input mb-1"
								value={promptValue}
								onChange={e => setPromptValue(e.target.value)}
								placeholder={t('choose_bg.prompt_placeholder')}
								onKeyDown={e => {
									if (e.key === ',') {
										e.preventDefault();
									}
								}}
								autoFocus
							/>
							<p className='mb-4 text-note text-muted'>{t('choose_bg.prompt_warning')}</p>

							<div className="prompt-btn-wrapper mt-2">
								<button
									className="main-btn confirm-btn"
									onClick={async () => {
										setShowPrompt(false);
										await takePhotoWithStoredPayload();
									}}
								>
									Confirm
								</button>
							</div>
						</div>
					</div>
				)}
	</section>
		)
	}

export default withArtists(Page)





