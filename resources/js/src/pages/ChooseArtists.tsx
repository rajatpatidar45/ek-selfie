import React, { useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { withArtists } from '../HOC/withArtists'
import { Loader } from '../components/common/Loader'
import { Spinner } from '../components/common/Spinner'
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
	const [isSubmitting, setSubmitting] = useState(false)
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
	const userCameraType = localStorage.getItem(Locals.CAMERA_TYPE);
	const [modal, setModal] = useState<{ show: boolean, message: string }>({ show: false, message: '' });
	const selectedArtistRef = useRef<HTMLDivElement | null>(null);
	const prevSelectedIdsRef = useRef<number[]>([]);
	const listWrapperRef = useRef<HTMLDivElement | null>(null);
	const lastPayloadRef = useRef<Record<string, unknown> | null>(null);
	const [isChecking, setChecking] = useState(false);

	const hasVideoForPosition = (artist: Artist, position: number) => {
		const videos = artist.videos ?? [];
		return videos.some((video) => String(video.position) === String(position));
	};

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
			setMedias(resMedias ?? [])
			setLoadingMedia(false)
		}).catch((err)=>{
			console.log(err)
			setLoadingMedia(false)
		})
	}, [])

	useEffect(() => {
		const allArtists = artistState?.artists ?? [];
		const nextPosition = selectedCameraType === CameraTypes.SELFIE
			? 1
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
	}, [artistState?.artists, selectedArtists, selectedCameraType])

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
		setSelectedArtists(prev => {
			// If already selected, remove
			if (prev.includes(artist)) {
				return prev.filter(a => a !== artist);
			}
			if (selectedCameraType === CameraTypes.SELFIE) {
				if (prev.length > 0) {
					return prev;
				}
				if (!hasVideoForPosition(artist, 1)) {
					return prev;
				}
				return [artist];
			}
			if (prev.length < 4) {
				const requiredPosition = prev.length + 1;
				if (!hasVideoForPosition(artist, requiredPosition)) {
					return prev;
				}
				return [...prev, artist];
			}
			// Otherwise, do nothing
			return prev;
		});
	}
	useEffect(() => {
		console.log("Selected Artists:", selectedArtists);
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
		if (isSubmitting) {
			return;
		}
		setSubmitting(true);
		const payload: any = {};
		const isSelfie = selectedCameraType === CameraTypes.SELFIE;
		const selfiePosition =
			selectedHandType === 'left' ? 6 : selectedHandType === 'right' ? 5 : 1;

		selectedArtists.forEach((player, idx) => {
			if (isSelfie && idx > 0) {
				return;
			}
			payload[`player${idx + 1}`] = player.id;
			payload[`position${idx + 1}`] = isSelfie ? selfiePosition : idx + 1;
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
		lastPayloadRef.current = payload;

		try {
			console.log("Payload to send:", payload);
			const response = await fetch('/api/get-videos', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(payload),
			});
			const data = await response.json();
			console.log("Response from server:", data);
			if(data?.data?.status == 'processing_running') {
				setModal({ show: true, message: 'Processing time may vary depending on demand. We\'ll check automatically for you.' });
				return;
			} else if(data?.data?.status == 'processing_started') {
				setModal({ show: true, message: 'Processing time may vary depending on demand. We\'ll check automatically for you.' });
				return;
			} else if(data?.data?.status == false) {
				setModal({ show: true, message: data?.data?.message || 'Unable to process your request at this time.' });
				return;
			}
			localStorage.setItem('player_video', JSON.stringify(data));
			// localStorage.setItem(Locals.SELECTED_MEDIA, JSON.stringify(selectedMedia));
			navigate(PageRoutes.Background);
		} catch (error) {
			// handle error
		} finally {
			setSubmitting(false);
		}
	}

	const handleCheckAgain = async () => {
		if (isChecking) {
			return;
		}
		const payload = lastPayloadRef.current;
		if (!payload) {
			setModal({ show: true, message: 'Please select your artists again.' });
			return;
		}
		setChecking(true);
		try {
			const response = await fetch('/api/get-videos', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(payload),
			});
			const data = await response.json();
			const status = data?.data?.status;
			if (status === 'processing_running' || status === 'processing_started') {
				setModal({ show: true, message: 'Still processing. Please check again in a moment.' });
				return;
			}
			if (status === false) {
				setModal({ show: true, message: data?.data?.message || 'Unable to process your request at this time.' });
				return;
			}
			localStorage.setItem('player_video', JSON.stringify(data));
			setModal({ show: false, message: '' });
			navigate(PageRoutes.Background);
		} catch (error) {
			setModal({ show: true, message: 'Unable to check status right now. Please try again.' });
		} finally {
			setChecking(false);
		}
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
			.split('_')
			.map((part) =>
				part ? part.charAt(0).toUpperCase() + part.slice(1).toLowerCase() : ''
			)
			.join(' ');
	};
	 const handleOverlayClick = (e) => {
		if (e.target.id === 'modal-overlay-artist-page') {
		setModal({ show: false, message: '' });
		}
	};
	
	return (
		<section className="proximus-form-section artist-screen">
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
									<div className="select">
										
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
								);
							})}
						</div>
					}
				</div>
				
			</div>

			<div className="fixed-bottom-container">
				{(visibleArtists.length > 0) && selectedArtists.length > 0 && (
					<div className="player-btn text-center">
						<button type="button" onClick={() => handleTakePhoto3()} className="main-btn" disabled={isSubmitting}>
							{'select Background'}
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

			{modal.show && (
				<>
				<div className='modal-overlay-artist-page' id='modal-overlay-artist-page' onClick={handleOverlayClick}>
					<div
						className="modal-container "
						id="modal"
						role="dialog"
						aria-modal="true"
						tabIndex={-1}
						onClick={(e) => e.stopPropagation()}
					>
						<div className='model-header'>
							<header className="title">
								<span className="emoji">
									 <svg
										xmlns="http://www.w3.org/2000/svg"
										width={24}
										height={24}
										viewBox="0 0 100 100"
										style={{ enableBackground: "new 0 0 512 512" }}
										xmlSpace="preserve"
										>
										<g>
											<g style={{ fill: "#f9c442", opacity: 1 }}>
											<path d="M36.98 37.41s20.28 20.36 20.4 28.92-20.71 28.76-20.71 28.76 20.2-20.82 28.76-20.7 28.92 20.4 28.92 20.4-20.28-20.36-20.4-28.92 20.71-28.76 20.71-28.76-20.2 20.82-28.76 20.7-28.92-20.4-28.92-20.4z" />
											<path d="M9.57 11s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73C14.22 15.63 9.57 11 9.57 11z" />
											<path d="M79.39 29.04s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73-6.61-4.66-6.61-4.66z" />
											<path d="M4.74 49.11s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47c1.43.02 4.84 3.41 4.84 3.41s-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
											<path d="M86 68.88s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47 4.84 3.41 4.84 3.41-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
											<path d="M31.26 10.52S44.3 23.61 44.38 29.11 31.06 47.6 31.06 47.6s12.99-13.39 18.49-13.31 18.59 13.12 18.59 13.12S55.1 34.32 55.02 28.82s13.32-18.49 13.32-18.49-12.99 13.39-18.49 13.31-18.59-13.12-18.59-13.12z" />
											<path d="M20.04 66.23s8.7 8.73 8.75 12.41-8.89 12.34-8.89 12.34 8.67-8.93 12.34-8.88 12.41 8.75 12.41 8.75-8.7-8.73-8.75-12.41 8.89-12.34 8.89-12.34-8.67 8.93-12.34 8.88-12.41-8.75-12.41-8.75z" />
											</g>
										</g>
										</svg>
								</span>
								<span>Magic in progress</span>
							</header>
							<p className="subtitle" aria-live="polite">
							We’re putting your video together.
							</p>
						</div>
						<div className="spinner"></div>
							<div className="side-stars left">
								{[
								{ x: "-74px", y: "-18px", s: 1, d: "0ms" },
								{ x: "-62px", y: "14px", s: 0.9, d: "120ms" },
								{ x: "-48px", y: "-36px", s: 0.7, d: "260ms" },
								{ x: "-86px", y: "28px", s: 0.8, d: "420ms" },
								{ x: "-52px", y: "42px", s: 0.7, d: "640ms" }
								].map((s, i) => (
								<span
									key={i}
									style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
								/>
								))}
							</div>
							<div className="side-stars right">
								{[
								{ x: "74px", y: "-18px", s: 1, d: "80ms" },
								{ x: "62px", y: "12px", s: 0.9, d: "240ms" },
								{ x: "48px", y: "-34px", s: 0.7, d: "380ms" },
								{ x: "86px", y: "26px", s: 0.8, d: "540ms" },
								{ x: "52px", y: "40px", s: 0.7, d: "760ms" }
								].map((s, i) => (
								<span
									key={i}
									style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
								/>
								))}
							</div>
						<p className="expected">
						Expected time: <strong>about 2 minutes</strong>
						</p>
						<button className="primary" onClick={handleCheckAgain} disabled={isChecking} aria-busy={isChecking}>
						<span className="btnlabel">{isChecking ? 'Checking...' : 'Check again'}</span>
						</button>
						<p className="helper">{modal.message}</p>
						{/* <p className="helper">Processing time may vary depending on demand. We'll check automatically for you.</p> */}
					</div>
				</div>
				</>
			)}
			{isSubmitting && (
				<div className="modal-overlay-artist-page">
					<div className="">
						<Spinner animating={true} color="white" height="2rem" />
					</div>
				</div>
			)}
		</section>
	)
}

export default withArtists(Page)
