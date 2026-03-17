/* eslint-disable   liveviewvieopage */
import _ from 'lodash'
import mergeImages from 'merge-images'
import React, { useCallback, useEffect, useRef, useState } from 'react'
import Webcam from 'react-webcam'
import { CameraState, useCamera } from '../hooks/useCamera'
import { FacingMode } from '../models/FacingMode'
import { Utils } from '../utils/Utils'
import type { Asset } from '../models/Artist'
import { useAppSettings } from '../hooks/useAppSettings'
import { withArtists } from '../HOC/withArtists'
import { type FrameSize, useWindowSize } from '../hooks/useWidnowSize'
import { useTranslation } from 'react-i18next';
import LogoHeader from '../components/common/LogoHeader'
import { Locals } from '../helpers/Storage'
import CapturePictureActions from '../components/CapturePictureActions'
import { Media } from '../models/Media'
import { CameraTypes, HandTypes, PageRoutes } from '../models/RootEnum'
import { useNavigate } from 'react-router-dom'
import { deviceOsType } from '../hooks/useDeviceType'
import { CLOUDINARY_URL, CLOUDINARY_NAME, CLOUDINARY_PRESET, IS_KIOSK_MODE, APP_BASE_URL } from "../helpers/constants";
import { useCloudinary } from '../context/CloudinaryContext';
import { Spinner } from '../components/common/SelfieSpinner'
import ImageAnimationLoader from '../components/common/ImageAnimationLoader'
import HighQualityCamera from './HighQualityCamera'
import { AppSettingApi, GifImageApi } from '../Apis/PROXClient'
import { set } from 'date-fns'
import { useSplashUi } from '../context/SplashUiContext'
import { LoadImageWithTimeout } from '../components/liveviewpage/LoadImageWithTimeout'
import { WaitForImageReady } from '../components/liveviewpage/WaitForImageReady'
import OverlayReelRecorder from '../components/OverlayReelRecorder'
import { Swiper, SwiperSlide } from 'swiper/react';
import { Pagination } from 'swiper/modules';
import 'swiper/css';
import { use } from 'i18next'
import ModeSelectionModal from '../components/ModeSelectionModal'

const REEL_COUNTDOWN_SECONDS = 15;

export const resizeImage = async (file: any, frame: FrameSize) => {
	const canvas = document.createElement('canvas')
	const ctx = canvas.getContext('2d')

	canvas.width = frame.width
	canvas.height = frame.height

	const bitmap = await createImageBitmap(file)
	const { width, height } = bitmap

	const ratio = Math.max(frame.width / width, frame.height / height)

	const x = (frame.width - width * ratio) / 2
	const y = (frame.height - height * ratio) / 2

	ctx?.drawImage(bitmap, 0, 0, width, height, x, y, width * ratio, height * ratio)

	return new Promise<Blob>((resolve) => {
		canvas.toBlob(
			(blob) => {
				resolve(blob!)
			},
			'image/jpg',
			1,
		)
	})
}

const LiveViewVideoPage = () => {

	// handleRoute({ getSelectedArtist })

	const { t } 			= useTranslation();
	const navigate 			= useNavigate()
	const { isIOS } 	  	= deviceOsType()
	const selectedRef 		= useRef<HTMLVideoElement>(null)
	const staticRef 		= useRef<HTMLImageElement>(null)
	const { cameraState } 	= useCamera()
	const hqCameraRef = useRef(null);
	const [cameraKey, setCameraKey] = useState(0);


	const { height, width, originalHeight, originalWidth, frameWidth, frameHeight } = useWindowSize();

	const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight })
	const [increasableNumber, setIncreasableNumber] = useState<number>(0)
	const [cameraPermission, setCameraPermission] = useState<CameraState | undefined>(CameraState.INACTIVE)
	const [error, setError] = useState<Error | undefined>(undefined)
	const [capturedUrl, setCapturedUrl] = useState<string>('')
	const [rawImage, setRawImage] = useState<Blob | string | null>(null)
	const [sendImage, setSendImage] = useState<Blob | null>(null)
	const [uploadResponse, setUploadResponse] = useState<any>(null)
	const [selectedMedia, setSelectedMedia] = useState<Media | null>(null)
	const localCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;
	const localHandType = localStorage.getItem(Locals.HAND_TYPE) ?? HandTypes.LEFT;
	const [selectedCameraType, setCameraType] = useState<string | null>(localCameraType)
	const [selectedHandType, setHandType] = useState<string | null>(localHandType)
	const [hasCaptured, setHasCaptured] = useState<boolean>(false)
	const [showLoader, setShowLoader] = useState(false)
	const [imageName, setImageName] = useState<string>("");
	const [mainImageUrl, setMainImageUrl] = useState<string>("");
	const [overlayImageUrl, setOverlayImageUrl] = useState<string>("");
	const player_video = JSON.parse(localStorage.getItem('player_video') || '{}');
	const player_video_object = player_video?.data?.video;
	const player_webm_video = player_video_object?.asset_webm;
	const player_mp4_video = player_video_object?.asset_mp4;

	const [layerStyle, setLayerStyle] = useState({ position: 'absolute', left: (width - frameWidth) / 2, top: 0, zIndex: 1 })

	/****** Orientation change event code start */
	const getOrientation = () => window?.screen?.orientation?.type ?? 'portrait-primary';
	const [orientation, setOrientation] = useState(getOrientation())
	const standard_background = localStorage.getItem('standard_background');
	const [gifImageData, setGifImageData] = useState('');
	const [videoLoaded, setVideoLoaded] = useState<boolean>(false);
	const [gifKey, setGifKey] = React.useState(0);
	const [isVideoPlaying, setIsVideoPlaying] = useState<boolean>(false);
	const { setProcessing, setModalOpen } = useSplashUi();
	const [isImageProcessed, setIsImageProcessed] = useState<boolean>(false);
	const [isUploadFailed, setIsUploadFailed] = useState(false);
	const [capturingStarted, setCapturingStarted] = useState(false);
	const [hasStarted, setHasStarted] = useState(false);
	const [userInteracted, setUserInteracted] = useState(false);
	const [showSliderButton, setShowSliderButton] = useState(true);
	const [startRecording, setStartRecording] = useState(false);
	const [reelCountdown, setReelCountdown] = useState<number | null>(null);
	const [mode, setMode] = useState<"image" | "reel" >("image");
	const [selectedMediaType, setMediaType] = useState<string>('photo');
	const swiperRef = React.useRef(null);
	const appSettings = useAppSettings().appSettings;
	const [updateClass, setUpdateClass] = useState(false);
	const countdownIntervalRef = useRef<ReturnType<typeof setInterval> | null>(null);
	const isStandardBackgroundVideoReel = standard_background === 'true' && appSettings?.is_video_reel === '1';
	const [startCountDown, setStartCountDown] = useState(false);
	const [modeSelectionVisible, setModeSelectionVisible] = useState(false);
	const [cameraError, setCameraError] = useState<string | null>(null);
	const hasCameraError = cameraError !== null;

	const closeModeSelection = useCallback(() => {
		setModeSelectionVisible(false);
		setMode('image');
	}, []);

	const handleSelectCaptureMode = useCallback((nextMode: "image" | "reel") => {
		setMode(nextMode);
		setModeSelectionVisible(false);
	}, []);

	useEffect(() => {
		if(isStandardBackgroundVideoReel){
			setModeSelectionVisible(true);
		}
	}, [isStandardBackgroundVideoReel])

	useEffect(() => {
		if (!modeSelectionVisible) return;

		const onEscPress = (event: KeyboardEvent) => {
			if (event.key === 'Escape') {
				closeModeSelection();
			}
		};

		document.addEventListener('keydown', onEscPress);
		return () => {
			document.removeEventListener('keydown', onEscPress);
		};
	}, [closeModeSelection, modeSelectionVisible]);

	const clearReelCountdown = useCallback(() => {
		if (countdownIntervalRef.current) {
			clearInterval(countdownIntervalRef.current);
			countdownIntervalRef.current = null;
		}
		setReelCountdown(null);
	}, []);

	const startReelCountdown = useCallback(() => {
		clearReelCountdown();
		let current = REEL_COUNTDOWN_SECONDS;
		setReelCountdown(current);

		countdownIntervalRef.current = setInterval(() => {
			current -= 1;
			if (current <= 0) {
				clearReelCountdown();
				return;
			}
			setReelCountdown(current);
		}, 1000);
	}, [clearReelCountdown]);

	useEffect(() => {
		if (mode !== "reel") return;

		if (startCountDown) {
			startReelCountdown();
			return;
		}

		clearReelCountdown();
	}, [clearReelCountdown, mode, startCountDown, startReelCountdown]);

	const camera_type = localStorage.getItem(Locals.CAMERA_TYPE);
	const hand_type = localStorage.getItem(Locals.HAND_TYPE);
	const locale = localStorage.getItem(Locals.SELECTED_LOCALE);
	const player_count = localStorage.getItem('selected_player_count');
	const position = player_count === '1' ? 'right' : 'middle';

	useEffect(() => {
		const payload = {
			camera_type: camera_type, 
			position: position,
			hand_type: hand_type, 
			locale: locale
		};
		
		GifImageApi.getGifImage(payload)
			.then((res) => {
				setGifImageData(res.data.data.value);
				//console.log("GIF Image Data:", res);	
			})
			.catch((err) => {
				console.error(err);
			});
	}, [])

	useEffect(() => {
        setModalOpen(isImageProcessed);
    }, [isImageProcessed, setModalOpen]);

    useEffect(() => {
        return () => {
            setProcessing(false);
            setModalOpen(false);
        };
    }, [setProcessing, setModalOpen]);

	useEffect(() => {
		const teamId = localStorage.getItem(Locals.TEAM_ID);
		const key = teamId === '2' ? 'portrait_flames_overlay_image' : 'portrait_devils_overlay_image';
		const is_kiosk = IS_KIOSK_MODE ;

		AppSettingApi.getSettingsValue([key], is_kiosk)
			.then((res) => {
				// console.log("Overlay Image Data:", res);
			const overlayUrl = res?.data?.data?.values?.[key] ?? "";
			setOverlayImageUrl(overlayUrl);
			// console.log("Overlay image URL:", overlayUrl);
			})
			.catch((err) => {
			console.error("Failed to load overlay image URL", err);
			});
	}, []);

	// const logImageState = (
	// 	label: string,
	// 	img: HTMLImageElement | null
	// ) => {
	// 		if (!img) {
	// 			console.warn(label, "Image ref is null");
	// 			return;
	// 		}

	// 		console.log(label, {
	// 			src: img.src,
	// 			complete: img.complete,
	// 			naturalWidth: img.naturalWidth,
	// 			naturalHeight: img.naturalHeight,
	// 			currentSrc: img.currentSrc,
	// 			readyState: (img as any).readyState, // browser-dependent
	// 			time: performance.now().toFixed(1)
	// 		});
	// 	};


	const updateOrientation = event => {
		setOrientation(getOrientation())
	}

	useEffect(() => {
		window.addEventListener(
		  'orientationchange',
		  updateOrientation
		)

		const topStyle = selectedCameraType === CameraTypes.PORTRAIT ? 0 : (height - frameHeight ) / 2;
		const leftStyle = selectedCameraType === CameraTypes.PORTRAIT ? (width - frameWidth ) / 2 : (selectedHandType === HandTypes.LEFT ? 220 : 0);
		setLayerStyle((prev) => {
			return {...prev, top: topStyle, left: leftStyle}
		})

		return () => {
		  window.removeEventListener(
			'orientationchange',
			updateOrientation
		  )
		}
	}, [])

	/****** Orientation change event code end */

	useEffect(() => {
		// Enhanced zoom prevention
		const preventZoom = (e: Event) => {
			// Prevent wheel zoom
			if (e instanceof WheelEvent && e.ctrlKey) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
			// Prevent pinch zoom
			if (e instanceof TouchEvent && e.touches.length === 2) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		const preventKeyboardZoom = (e: KeyboardEvent) => {
			// Prevent keyboard zoom shortcuts
			if ((e.ctrlKey || e.metaKey) && 
				(e.key === '+' || e.key === '-' || e.key === '0' || e.key === '=' || e.key === '_' || 
				 e.keyCode === 61 || e.keyCode === 173 || e.keyCode === 48 || e.keyCode === 109 || e.keyCode === 187)) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		const preventTouchZoom = (e: TouchEvent) => {
			// Prevent any multi-touch gestures
			if (e.touches.length > 1) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		// Enhanced event listeners with capture phase
		document.addEventListener('wheel', preventZoom, { passive: false, capture: true });
		document.addEventListener('keydown', preventKeyboardZoom, { capture: true });
		document.addEventListener('touchstart', preventTouchZoom, { passive: false, capture: true });
		document.addEventListener('touchmove', preventTouchZoom, { passive: false, capture: true });
		document.addEventListener('touchend', preventTouchZoom, { passive: false, capture: true });

		// Prevent double tap zoom with more aggressive timing
		let lastTouchEnd = 0;
		const preventDoubleTapZoom = (e: TouchEvent) => {
			const now = Date.now();
			if (now - lastTouchEnd <= 300) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
			lastTouchEnd = now;
		};

		document.addEventListener('touchend', preventDoubleTapZoom, { passive: false, capture: true });

		// Prevent context menu (can trigger zoom on some devices)
		const preventContextMenu = (e: Event) => {
			e.preventDefault();
			e.stopPropagation();
			return false;
		};
		document.addEventListener('contextmenu', preventContextMenu);

		// Set and enforce viewport meta tag
		const setViewport = () => {
			const viewport = document.querySelector('meta[name="viewport"]');
			if (viewport) {
				viewport.setAttribute('content', 
					'width=device-width, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0, user-scalable=no, viewport-fit=cover'
				);
			}
		};
		setViewport();

		// Monitor viewport changes
		const observer = new MutationObserver(() => {
			setViewport();
		});
		const viewport = document.querySelector('meta[name="viewport"]');
		if (viewport) {
			observer.observe(viewport, { attributes: true, attributeFilter: ['content'] });
		}

		// Prevent zoom at window level
		const preventWindowZoom = (e: any) => {
			if (e.ctrlKey && (e.deltaY || e.detail)) {
				e.preventDefault();
				return false;
			}
		};
		window.addEventListener('wheel', preventWindowZoom, { passive: false, capture: true });

		return () => {
			// Clean up all event listeners
			document.removeEventListener('wheel', preventZoom);
			document.removeEventListener('keydown', preventKeyboardZoom);
			document.removeEventListener('touchstart', preventTouchZoom);
			document.removeEventListener('touchmove', preventTouchZoom);
			document.removeEventListener('touchend', preventTouchZoom);
			document.removeEventListener('touchend', preventDoubleTapZoom);
			document.removeEventListener('contextmenu', preventContextMenu);
			window.removeEventListener('wheel', preventWindowZoom);
			observer.disconnect();
		};
	}, []);

	useEffect(() => {
		setTimeout(() => {
			setIncreasableNumber(increasableNumber + 1)
		}, 100)

		// const localMedia = localStorage.getItem(Locals.SELECTED_MEDIA);
		// if(localMedia){
		// 	const parsedLocalMedia = JSON.parse(localMedia);
		// 	if(parsedLocalMedia){
		// 		setSelectedMedia(parsedLocalMedia);
		// 	}else{
		// 		// navigate(PageRoutes.Root)
		// 	}
		// }else{
		// 	navigate(PageRoutes.Root)
		// }

		// const localMedia = player_video_object;
		if(player_video_object){
			// const parsedLocalMedia = JSON.parse(localMedia);
			// if(parsedLocalMedia){
				setSelectedMedia(player_video_object);
			// }else{
				// navigate(PageRoutes.Root)
			// }
		}else{
			navigate(PageRoutes.Root)
		}
	}, [])

	useEffect(() => {
		return () => {
			clearReelCountdown();
		};
	}, [clearReelCountdown]);

	useEffect(() => {
		if (mode !== 'reel') {
			clearReelCountdown();
		}
	}, [mode, clearReelCountdown]);

	useEffect(() => {
		setCameraPermission(cameraState)
	}, [cameraState])

	useEffect(() => {
		setFrame({ width, height, originalWidth, originalHeight, frameWidth, frameHeight })
	}, [height, width, originalWidth, originalHeight, frameWidth, frameHeight])

	const webcamRef = React.useRef<Webcam>(null)

	const capture = React.useCallback(async () => {
		if(hasCameraError) return;
		if (hasCaptured) return;
		setHasCaptured(true);

		if (hqCameraRef.current) {
			hqCameraRef.current.takePhoto();
		}
	}, [webcamRef, frame, hasCaptured, hasCameraError])

	const { uploadImageToCloudinary, uploading, uploadResponses } = useCloudinary();

	useEffect(() => {
	let isMounted = true;
	localStorage.setItem('filter_mode', 'false');

	if (!rawImage) return;

	const processImage = async () => {
		try {
		const standard_background = localStorage.getItem('standard_background') === 'true' ? true : false;
		let safeMainImage = "";
		let mainImageUrl = "";
		if(standard_background) {
			// Set imageName to current time with milliseconds
			const now = new Date();
			const ms = now.getMilliseconds().toString().padStart(3, '0');
			const timeString = `${now.getFullYear()}${(now.getMonth()+1).toString().padStart(2,'0')}${now.getDate().toString().padStart(2,'0')}_${now.getHours().toString().padStart(2,'0')}${now.getMinutes().toString().padStart(2,'0')}${now.getSeconds().toString().padStart(2,'0')}_${ms}`;
			setImageName(''); //we are sending null because when setImageName will go null , we will use mediaObject.name which we are getting from client-media upload.
			if (typeof rawImage === "string") {
				//console.log("rawImage is string");
				mainImageUrl = rawImage;
			} else {
				//console.log("rawImage is Blob");
				mainImageUrl = URL.createObjectURL(rawImage);
			}
		} else {
			const uploaded = await uploadImageToCloudinary(rawImage);
			if (!uploaded || !isMounted) {
				console.error("uploadImageToCloudinary Failed:", uploaded);
				setIsUploadFailed(true);
				alert("cloudinary upload failed, please try again");
				window.location.reload();
				return;
			}

			mainImageUrl = uploaded.secure_url;
			setMainImageUrl(mainImageUrl);
			const mainImagePublicId = mainImageUrl
				.split("/upload/")[1]
				.split("/").slice(1).join("/")
				.split(".")[0];
			const lastPart = mainImagePublicId.split('/').pop();
			setImageName(lastPart || "");
			safeMainImage = mainImagePublicId.replaceAll("/", ":");
		}

		const ai_background = localStorage.getItem('ai_background') === 'true' ? true : false;
		let backgroundPublicId = "";
		if(!standard_background) {
			if(!ai_background) {
				//  Get background public ID from local storage
				const storedBackground = localStorage.getItem("backgroundImage");
				if (!storedBackground) return;

				const backgroundImage = JSON.parse(storedBackground);
				backgroundPublicId = backgroundImage.background_image_public_id;
				if (!backgroundPublicId) return;
			}
		}
		const img = new Image();
		img.src = mainImageUrl;
		setShowLoader(true);
		img.onload = async () => {
			const mainWidth = img.width;
			const mainHeight = img.height;
			let finalUrl = ''; // declare once, use later
			if(!standard_background) {
				const prompt = localStorage.getItem('prompt') ?? "modern_office_background_with_warm_light";
				const encodedPrompt = encodeURIComponent(prompt.trim().replace(/^"|"$/g, ''));
				if (ai_background) {
					const promptText = encodedPrompt;
					const cloudinaryBase = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload`;
					const mainImagePath = mainImageUrl.split("/upload/")[1];
					finalUrl = `${cloudinaryBase}/e_gen_background_replace:prompt_${promptText}/${mainImagePath}`;
				} else {
					finalUrl = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload/w_${mainWidth},h_${mainHeight},c_fill/e_background_removal,l_${safeMainImage},g_center/${backgroundPublicId}`;
				}
			} else{
				finalUrl = mainImageUrl;
			}
			//console.log("Final image URL:", finalUrl);
			if (isMounted) {
				const finalImage = new Image();
				finalImage.src = finalUrl;

				const toBlobUrl = async (url) => {
					const response = await fetch(url, { mode: 'cors' });
					const blob = await response.blob();
					return window.URL.createObjectURL(blob);
					};

					try{
						// finalImage.onload = async () => {
						//console.log({finalImage});
						//console.log({finalUrl});
						await LoadImageWithTimeout(finalImage); //same as finalImage.onload
					if (isMounted) {
							// logImageState("BEFORE wait", staticRef.current);
							await WaitForImageReady(staticRef.current!);
							// logImageState("AFTER wait and BEFORE resizeImage", staticRef.current);
							const resizedSelectedImage = await resizeImage(staticRef!.current!, {
							width: originalWidth, //selectedRef!.current!.clientWidth,
							height: originalWidth * 3 / 2, //selectedRef!.current!.clientHeight,
							originalWidth,
							originalHeight,
							frameWidth,
							frameHeight
						})
						// logImageState("after resizeImage", staticRef.current);
						const selectedUrl = window.URL.createObjectURL(resizedSelectedImage);

						let cloudBlobUrl = "";
						if(!standard_background){
							//console.log("Not Standard background is trueFinal Image Src:", finalImage.src);
							cloudBlobUrl = await toBlobUrl(finalImage.src);
						} else {
							//console.log("Standard background is true finalUrl:", finalUrl);
							cloudBlobUrl = finalUrl;
						}

						// const processedImage = await mergeImages([cloudBlobUrl, selectedUrl])
						// const blob = Utils.convertBase64ToBlob(processedImage);
						// setCapturedUrl(processedImage);

						const processedImage = await mergeImages([cloudBlobUrl, selectedUrl], { crossOrigin: 'anonymous' })
						const overlayUrl = overlayImageUrl || `${APP_BASE_URL}/storage/media/app_overlays/portrait.png`
						const overlayBlob = await (await fetch(overlayUrl, { mode: 'cors' })).blob();
						const resizedOverlayBlob = await resizeImage(overlayBlob, {
							width: mainWidth,
							height: mainHeight,
							originalWidth: mainWidth,
							originalHeight: mainHeight,
							frameWidth,
							frameHeight
						});
						const overlayResizedUrl = window.URL.createObjectURL(resizedOverlayBlob);
						const finalOverlayImage = await mergeImages([processedImage, overlayResizedUrl], { crossOrigin: 'anonymous' })
						const blob = Utils.convertBase64ToBlob(finalOverlayImage);
						setIsImageProcessed(false);
						setCapturedUrl(finalOverlayImage);

						setSendImage(blob);
					}
				} catch(e) {
					setIsUploadFailed(true);
					console.error("something went wrong in processing image:");
					console.error({ e });
					alert("Try again, something went wrong.");
					window.location.reload();
				}
				// };

				finalImage.onerror = (e) => {
					console.error("Final image error event:", e);
					console.error({ e });
					console.error("Failed to load final image:", finalUrl);
					setShowLoader(false);
				};
			}
		};

		} catch (err) {
		console.error("Error uploading or generating final image", err);
		}
	};

	processImage();

	return () => {
		isMounted = false;
	};
	}, [rawImage]);

	const divHeight: React.CSSProperties = {
		height: frameHeight,
	}
	const isKioskMode = IS_KIOSK_MODE;
	const RenderWebcam = React.useMemo(() => {
		return <Webcam
				screenshotFormat='image/jpeg'
				audio={false}
				ref={webcamRef}
				style={{objectFit: 'cover'}}
				videoConstraints={{
					aspectRatio:  1.5 ,
					facingMode : selectedCameraType == CameraTypes.SELFIE || isKioskMode ? 'user' : 'environment'
				}}
				height={frameHeight}
				width={frameWidth}
				mirrored={selectedCameraType == CameraTypes.SELFIE ? true : false}
				onUserMediaError={(err) => {
					console.error("[onUserMediaError]", err)
					setError(err)
				}}
				// onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
				onLoad={() => {}}
				screenshotQuality={1}
				imageSmoothing={true}
			/>
	}, [frameWidth, frameHeight, isKioskMode, selectedCameraType])

	const NoPermissionView = (
		<div className='no-camera-preview justify-content-center' style={divHeight}>
			<p className='text-center pl-2 pr-2'>
				{t('loading.reload_page_for_camera_access')}
				<span style={{ color: 'red' }}>
					{error ? " " + error.message : null}
				</span>
			</p>
			<button style={{ zIndex: 1 }}
				onClick={() => { window.location.reload() }}
				className='btn main-btn mt-3'
			>
				{t('loading.refresh')}
			</button>
		</div>
	)
	useEffect(() => {
		if (error) {
			setCameraPermission(CameraState.EXCEPTION)
		}
	}, [error])

	const MainViewPortrait = (
		<>
			<img className='image' src={selectedMedia?.overlay_image ? selectedMedia?.overlay_image : "/front/assets/img/portrait_static.png?v=1"} ref={staticRef} style={{zIndex: -1, position: 'absolute', top: 0, left: 0, height: frameHeight, width: frameWidth}}/>
				<video 
				className='video' 
				poster={isStandardBackgroundVideoReel ? '' : '/front/assets/img/loader-5.gif'} 
				width={frameWidth} 
				height={frameHeight} 
				playsInline 
				autoPlay={isStandardBackgroundVideoReel ? false : true} 
				muted
				style={{position: 'absolute', zIndex: 1, left: (width - frameWidth)/2, top: 0}}
				ref={selectedRef}
				onTimeUpdate={(res) => {
					if ( isStandardBackgroundVideoReel && !hasStarted) return;
					const currentTime = res.target.currentTime;
					if(!hasCaptured && Math.floor(currentTime) === Number(selectedMedia?.capture_second)){
						capture();
					}
				}}
				 onEnded={() => {
					setShowLoader(true);
					setIsVideoPlaying(false);
  				}}
				onPlay={() => {
					if (isStandardBackgroundVideoReel) return;
					setIsVideoPlaying(true);
					setIsImageProcessed(true);
					setGifKey(prev => prev + 1);
				}}
                preload="auto"
				onLoadedData={() => {
                    //console.log('Data is loaded!')
                    setVideoLoaded(true)
                }}
			>

				{/* { isIOS === true ? <source src={Utils.getImagePath(selectedMedia?.asset_ios, true)} type={`video/mp4`} /> :
					<source src={Utils.getImagePath(selectedMedia?.asset_path.replace("upload", "upload/q_auto:good"))} type={`video/webm`} />
				} */}
				{ isIOS === true ? <source src={`${APP_BASE_URL}/storage/${player_mp4_video}`} type={`video/mp4`} /> :
					<source src={`${APP_BASE_URL}/storage/${player_webm_video}`} type={`video/webm`} />
				}
				Your browser does not support the video tag.
			</video>

			{standard_background === 'true' ? (
				capturedUrl.length > 0 && (
					<div className="captured-img-wrapper">
						<img src={capturedUrl} className="captured-img"/>
					</div>
				)
			):(
				rawImage && rawImage.length > 0 && !isUploadFailed && (
					<div className="captured-img-wrapper">
						<ImageAnimationLoader final_image={capturedUrl} captured_image={rawImage} />
					</div>
				)
			)}
		</>
	);

	// const MainViewLanscape = (
	// 	<video className='video-2' poster={'/front/assets/img/loader-5.gif'} width={frameWidth} height={frameHeight} playsInline autoPlay muted
	// 		style={{position: 'absolute', zIndex: 1}}
	// 		ref={selectedRef}
	// 		onTimeUpdate={(res) => {
	// 			if ( standard_background === 'true' && !hasStarted) return;
	// 			const currentTime = res.target.currentTime;
	// 			if(Math.floor(currentTime) === Number(selectedMedia?.capture_second)){
	// 				capture(() => { }, () => { })
	// 			}
	// 		}}
    //            preload="auto">

	// 		{ isIOS === true ? <source src={`${APP_BASE_URL}/storage/${player_mp4_video}`} type={`video/mp4;codecs=hvc1`} /> :
	// 		<source src={`${APP_BASE_URL}/storage/${player_webm_video}`} type={`video/webm`} /> }

	// 		{/* { isIOS === true ? <source src={Utils.getImagePath(selectedMedia?.asset_ios)} type={`video/mp4;codecs=hvc1`} /> :
	// 		<source src={Utils.getImagePath(selectedMedia?.asset_path.replace("upload", "upload/q_auto:good"))} type={`video/webm`} /> } */}
	// 			Your browser does not support the video tag.
	// 	</video>
	// )


	const rotateComponent = <div className="rotate-screen-wrapper">
		<div className='rotate-title'>
			{t('camera.rotate_title')}
		</div>
		<img src={'/images/turn.svg'} alt="" />
	</div>

	let component = (!hasCameraError) ? NoPermissionView : null;
	if (cameraPermission === CameraState.ACTIVE){
		component = <>
		{selectedCameraType === CameraTypes.PORTRAIT && MainViewPortrait }
		{(selectedCameraType === CameraTypes.SELFIE && orientation.includes('landscape')) && MainViewLanscape }
		</>
	} else if (cameraPermission === CameraState.CHECKING) {
		component = <></>
	}

	const handleRefresh = useCallback(() => {
		setCameraError(null);
		setRawImage(null);
		setCapturedUrl("");
		setSendImage(null);
		setShowLoader(false);
		setUploadResponse(null);
		setHasCaptured(false);
		setHasStarted(false);
		setIsVideoPlaying(false);
		if (selectedRef.current) {
			selectedRef.current.currentTime = 0;
			selectedRef.current.load();
		}
		// setCameraKey(prev => prev + 1);
		setGifKey(prev => prev + 1);
		setUserInteracted(false);
		setShowSliderButton(true);
		// setMode('image');
		clearReelCountdown();
	}, [hqCameraRef, clearReelCountdown])

	const handleCapture = () => {
		if (hasCameraError) return;
		if (!selectedRef.current) return;

		setUserInteracted(true);
		setShowSliderButton(false);

		setCapturingStarted(true);
		setHasStarted(true);

		selectedRef.current.currentTime = 0;
		selectedRef.current.play();

		setIsVideoPlaying(true);
		setIsImageProcessed(true);
		setGifKey(prev => prev + 1);
	}

	const handleCaptureReel = () => {
		if (hasCameraError) return;
		setUserInteracted(true);
		setShowSliderButton(false);
		// startReelCountdown();
		setStartRecording(true);
	}

	const handleClickStart = () => {
		if (hasCameraError) return;
		if (mode === "image") {
			handleCapture();
		}
		if (mode === "reel") {
			handleCaptureReel();
			setUpdateClass(true);
		}
	}

	return (
		<section className={`proximus-photo-section live-view-page webcam-recorder video-page-height ${mode === "reel" ? 'video-reel' : ''} ${!showSliderButton ? 'click-btn-update-class' : ''}`}>
			<LogoHeader showBackIcon />
			{ !isStandardBackgroundVideoReel ? (
				<>
					<div className={`photo-video-section mx-auto ${selectedHandType}`}>
						<div className="ph-vd-div position-relative portrait-video" style={orientation.includes('portrait') === true ? {height: frameHeight } : {}}>
						{!hasCameraError && <>
							{isVideoPlaying && !!gifImageData && !rawImage && <img 
								key={`${gifKey}-${gifImageData}`}
								src={`${gifImageData}?v=${gifKey}-${Date.now()}`}
								className={position === 'right' ? 'position-right' : 'position-center'} 
								style={{ zIndex: isVideoPlaying ? 2 : 1 }} 
								alt='gif_image'
							/>}
							{RenderWebcam}
							{component}
							{(selectedCameraType === CameraTypes.SELFIE && orientation.includes('portrait')) && rotateComponent }
						</>}
						</div>
						<div className="bottom-actions" style={{width: 220}}>
							<LogoHeader />
							<CapturePictureActions sendImage={sendImage as any} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
						</div>
					</div>
					{!hasCameraError && <>
					<CapturePictureActions sendImage={sendImage as any} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
					</>}
				</>
				):(
					<>
						<div className={`photo-video-section mx-auto ${selectedHandType}`}>
							<div className="ph-vd-div position-relative portrait-video" style={orientation.includes('portrait') === true ? {height: frameHeight } : {}}>
								{mode === "image" && isVideoPlaying && !!gifImageData && !rawImage && <img 
									key={`${gifKey}-${gifImageData}`}
									src={`${gifImageData}?v=${gifKey}-${Date.now()}`}
									className={position === 'right' ? 'position-right' : 'position-center'} 
									style={{ zIndex: isVideoPlaying ? 2 : 1 }} 
									alt='gif_image'
								/>}
								{RenderWebcam}
								{mode === "image" && (
									<>
										{component}
										{(selectedCameraType === CameraTypes.SELFIE && orientation.includes('portrait')) && rotateComponent }
									</>
								)}
								{mode === "reel" && (
									<>
										<OverlayReelRecorder
											webcam={RenderWebcam}
											externalWebcamRef={webcamRef}
											embedded={true}
											onCapture={startRecording}
											setStartCountDown={setStartCountDown}
											setOnCapture={setStartRecording}
											setShowSliderButton={setShowSliderButton}
											setUserInteracted={setUserInteracted}
											onClose={() => {
												// setMode('image');
												setMediaType('photo');
											}}
										/>
									</>
								)}
							</div>
							
							<div className="bottom-actions" style={{width: 220}}>
								<LogoHeader />
								{mode === "image" && userInteracted && 
									<CapturePictureActions 
										sendImage={sendImage as any} 
										imageName={imageName} 
										capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} 
										handleRefresh={handleRefresh} 
									/>
								}
							</div>
						</div>
						<div className='video-countdown-container'>
						{mode === "image" && userInteracted && (
							<CapturePictureActions 
								sendImage={sendImage as any} 
								imageName={imageName} 
								capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} 
								handleRefresh={handleRefresh} 
							/>
						)}
						</div>
						<div className='d-flex justify-content-center v-container'>
						{reelCountdown !== null && (
							<div className="video-countdown">
								{reelCountdown}
							</div>
						)}
						</div>
					{showSliderButton && !hasCameraError && (
						<div className="photo-tool-section flex-column">
							<span className="sutter-div">
								<button className="btn p-0" type='button' id="shutter-btn" onClick={handleClickStart}>
									<img
										className="sutter-img"
										src="/front/assets/img/shutter-button.svg"
										alt=""
									/>
								</button>
							</span>
								{/* <Swiper
									slidesPerView={3}
									spaceBetween={2}
									centeredSlides={true}
									pagination={{ clickable: true }}
									ref={swiperRef}
									onActiveIndexChange={(res) => {
										if (res.activeIndex === 0) {
											if (mode !== 'image') {
												setMode('image');
											}
											if (selectedMediaType !== 'photo') {
												setMediaType('photo');
											}
										} else {
											if (mode !== 'reel') {
												setMode('reel');
											}
											if (selectedMediaType !== 'video') {
												setMediaType('video');
											}
										}
									}}
									modules={[Pagination]}
									className="photo-video-wrapper w-25"
								>
									<SwiperSlide>
										<div onClick={() => {
											swiperRef?.current?.swiper?.slideTo(0)
										}} className={`item-btn photo-btn ${selectedMediaType === 'photo' ? 'active' : ''}`}>Photo
										</div>
									</SwiperSlide>
									{appSettings?.is_video_reel === '1' && (
										<SwiperSlide>
											<div onClick={() => {
												swiperRef?.current?.swiper?.slideTo(1)
											}} className={`item-btn video-btn ${selectedMediaType === 'video' ? 'active' : ''}`}>Video
											</div>
										</SwiperSlide>
									)}
								</Swiper> */}
						</div>
					)}
				</>
				)}
			<HighQualityCamera
				ref={hqCameraRef}
				onCameraErrorChange={setCameraError}
				onPhotoCaptured={(blob) => {
					if (blob) {
						const reader = new FileReader();
						reader.onloadend = () => {
							setRawImage(reader.result as string);
						};
						reader.readAsDataURL(blob);
					}
				}}
			/>
			{modeSelectionVisible && isStandardBackgroundVideoReel && (
				// <div className="prompt-overlay">
				// 	<div className="prompt-modal">
				// 		<button
				// 			className="close-btn"
				// 			onClick={() => {setModeSelectionVisible(false); setMode('image') }}
				// 		>
				// 			✕
				// 		</button>
				// 		<h4 className="prompt-title">Ready to capture something with the player?</h4>
				// 		<button 
				// 			onClick={() => {setModeSelectionVisible(false); setMode('image') }}
				// 		>
				// 			Snap a Photo
				// 		</button>
				// 		<button 
				// 			onClick={() => {setModeSelectionVisible(false); setMode('reel') }}
				// 		>
				// 			Snap a Reel
				// 		</button>
				// 	</div>
				// </div>	
				<ModeSelectionModal 
					// onCrossClick={() => {setModeSelectionVisible(false); setMode('image') }}
					onImageModeSelect={() => {setModeSelectionVisible(false); setMode('image') }}
					onReelModeSelect={() => {setModeSelectionVisible(false); setMode('reel') }}
				/>
			)}
		</section>
	)
}

export default withArtists(LiveViewVideoPage)
