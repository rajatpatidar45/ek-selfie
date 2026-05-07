/* eslint-disable  liveviewlandscapepage */
import _ from 'lodash'
import mergeImages from 'merge-images'
import React, { useCallback, useEffect, useRef, useState } from 'react'
import 'swiper/css';
import Webcam from 'react-webcam'
import { CameraState, useCamera } from '../hooks/useCamera'
import { Utils } from '../utils/Utils'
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
import BackArrowLight from '../components/common/BackArrowLight'
import { useCloudinary } from '../context/CloudinaryContext';
import { CLOUDINARY_NAME, APP_BASE_URL, IS_KIOSK_MODE } from "../helpers/constants";
import ImageAnimationLoader from '../components/common/ImageAnimationLoader'
import HighQualityCamera from './HighQualityCamera'
import { AppSettingApi, GifImageApi } from '../Apis/PROXClient'
import { useSplashUi } from '../context/SplashUiContext'
import { LoadImageWithTimeout } from '../components/liveviewpage/LoadImageWithTimeout'
import { WaitForImageReady } from '../components/liveviewpage/WaitForImageReady'
import { useAppSettings } from '../hooks/useAppSettings'
import OverlayReelRecorder from '../components/OverlayReelRecorder'
import ModeSelectionModal from '../components/ModeSelectionModal';
import SEOTitle from '../components/SEOTitle';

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

const LiveViewLandscape = () => {

	const selectedRef = useRef<HTMLVideoElement>(null)
	const staticRef = useRef<HTMLImageElement>(null)

	const { t } 			= useTranslation();
	const navigate 			= useNavigate()
	const { isIOS } 		= deviceOsType()
	const { cameraState } 	= useCamera()
	const hqCameraRef = useRef(null);

	const { height, width, originalHeight, originalWidth, frameWidth, frameHeight } = useWindowSize()

	const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight })
	const [increasableNumber, setIncreasableNumber] = useState<number>(0)
	const [cameraPermission, setCameraPermission] = useState<CameraState | undefined>(CameraState.INACTIVE)
	const [error, setError] = useState<Error | undefined>(undefined)
	const [capturedUrl, setCapturedUrl] = useState<string>('')
	const [uploadResponse, setUploadResponse] = useState<any>(null)
	const [selectedMedia, setSelectedMedia] = useState<Media | null>(null)
	const localCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;
	const localHandType = localStorage.getItem(Locals.HAND_TYPE) ?? HandTypes.LEFT;
	const [selectedCameraType, setCameraType] = useState<string | null>(localCameraType)
	const [selectedHandType, setHandType] = useState<string | null>(localHandType)
	const [rawImage, setRawImage] = useState<Blob | string | null>(null)
	const [sendImage, setSendImage] = useState<Blob | null>(null)
	const [hasCaptured, setHasCaptured] = useState<boolean>(false)
	const [showLoader, setShowLoader] = useState(false)
	const [imageName, setImageName] = useState<string>("");
	const [overlayImageUrl, setOverlayImageUrl] = useState<string>("");
	const [mainImageUrl, setMainImageUrl] = useState<string>("");
	const player_video = JSON.parse(localStorage.getItem('player_video') || '{}');
	//console.log("Video Player Object:", player_video);
	const player_video_object = player_video?.data?.video;
	const player_webm_video = player_video_object?.asset_webm;
	const player_mp4_video = player_video_object?.asset_mp4;
	//console.log("Webm Video Player Path:", player_webm_video);

	const [layerStyle, setLayerStyle] = useState({ position: 'absolute', left: (width - frameWidth) / 2, top: 0, zIndex: 1 })
	const standard_background = localStorage.getItem('standard_background');
	const [gifImageData, setGifImageData] = useState<any>(null);
	const [videoLoaded, setVideoLoaded] = useState<boolean>(false);
	const [gifKey, setGifKey] = React.useState(0);
	const [isVideoPlaying, setIsVideoPlaying] = useState<boolean>(false);
	const { setProcessing, setModalOpen } = useSplashUi();
	const [isImageProcessed, setIsImageProcessed] = useState<boolean>(false);

	const camera_type = localStorage.getItem(Locals.CAMERA_TYPE);
	const hand_type = localStorage.getItem(Locals.HAND_TYPE);
	const locale = localStorage.getItem(Locals.SELECTED_LOCALE);
	const [isUploadFailed, setIsUploadFailed] = useState(false);

	const [hasStarted, setHasStarted] = useState(false);
	const [userInteracted, setUserInteracted] = useState(false);
	const [showSliderButton, setShowSliderButton] = useState(true);
	const [startRecording, setStartRecording] = useState(false);
	const [reelCountdown, setReelCountdown] = useState<number | null>(null);
	const [videoActions, setVideoActions] = useState<any>(null);
	const [mode, setMode] = useState('');
	const [selectedMediaType, setMediaType] = useState<string>('photo');
	const countdownIntervalRef = useRef<ReturnType<typeof setInterval> | null>(null);
	const appSettings = useAppSettings().appSettings;
	const isStandardBackgroundVideoReel = standard_background === 'true' && ((appSettings?.is_video_reel_app === '1' && !IS_KIOSK_MODE) || (appSettings?.is_video_reel_kiosk === '1' && IS_KIOSK_MODE));
	const isReelAppModeEnabled = standard_background === 'true' && !IS_KIOSK_MODE && appSettings?.is_video_reel_app === '1';
	const isReelKioskModeEnabled = standard_background === 'true' && IS_KIOSK_MODE && appSettings?.is_video_reel_kiosk === '1';
	const shouldShowModeSelection = IS_KIOSK_MODE ? isReelKioskModeEnabled : isReelAppModeEnabled;
	const [startCountDown, setStartCountDown] = useState(false);
	const [modeSelectionVisible, setModeSelectionVisible] = useState(false);
	  const [cameraError, setCameraError] = useState<string | null>(null);
		const [isHighQualityCameraReady, setIsHighQualityCameraReady] = useState(false);
		const reelTrackCleanupRef = useRef<null | (() => void)>(null);
		const reelTrackMuteTimeoutRef = useRef<number | null>(null);
		const hasCameraError = cameraError !== null;
		const hasAnyCameraError = hasCameraError || !!error;

	useEffect(() => {
		setModeSelectionVisible(shouldShowModeSelection);
	}, [shouldShowModeSelection])

	const clearReelCountdown = useCallback(() => {
		if (countdownIntervalRef.current) {
			clearInterval(countdownIntervalRef.current);
			countdownIntervalRef.current = null;
		}
		setReelCountdown(null);
	}, []);

	const restartIntroVideo = useCallback(() => {
		const video = selectedRef.current;
		if (!video) return;

		const playVideo = () => {
			video.play().catch(() => {});
		};

		video.pause();
		video.currentTime = 0;
		video.load();

		if (video.readyState >= 2) {
			requestAnimationFrame(playVideo);
			return;
		}

		const handleCanPlay = () => {
			video.removeEventListener('canplay', handleCanPlay);
			playVideo();
		};

		video.addEventListener('canplay', handleCanPlay);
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

	useEffect(() => {
		const payload = {
			camera_type: camera_type, 
			position: null, 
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
		const key = teamId === '2' ? 'selfie_flames_overlay_image' : 'selfie_devils_overlay_image';
		const is_kiosk = IS_KIOSK_MODE;

		AppSettingApi.getSettingsValue([key], is_kiosk)
			.then((res) => {
				//console.log("Overlay Image Data:", res);
			const overlayUrl = res?.data?.data?.values?.[key] ?? "";
			setOverlayImageUrl(overlayUrl);
			//console.log("Overlay image URL:", overlayUrl);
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


	/****** Orientation change event code start */
	// const getOrientation = () => window?.screen?.orientation?.type ?? 'portrait-primary';
	const getOrientation = () => {
		if (window?.orientation === 90 || window?.orientation === -90 ) {
			return 'landscape-primary';
		} else if (window.screen?.orientation?.type) {
			return window.screen.orientation.type;
		} else{
			return 'portrait-primary';
		}
	};
	const [orientation, setOrientation] = useState(getOrientation())

	const updateOrientation = () => {
		setTimeout(() => {
			const o = getOrientation();
			setOrientation(o);
		}, 200);
	};

	useEffect(() => {
		// console.log({orientation})
	}, [orientation])

	useEffect(() => {
		window.addEventListener('orientationchange', updateOrientation);
		window.addEventListener('resize', updateOrientation);

		return () => {
			window.removeEventListener('orientationchange', updateOrientation);
			window.removeEventListener('resize', updateOrientation);
		};
	}, []);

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
		setTimeout(() => {
			setIncreasableNumber(increasableNumber + 1)
		}, 100)

		// const localMedia = localStorage.getItem(Locals.SELECTED_MEDIA);
		// if(localMedia){
		// 	const parsedLocalMedia = JSON.parse(localMedia);
		// 	if(parsedLocalMedia){
		// 		setSelectedMedia(parsedLocalMedia);
		// 	}else{
		// 		navigate(PageRoutes.Root)
		// 	}
		// }else{
		// 	navigate(PageRoutes.Root)
		// }

		if(player_video_object){
			setSelectedMedia(player_video_object);
		}else{
			navigate(PageRoutes.Root)
		}
	}, [])

	useEffect(() => {
		setCameraPermission(cameraState)
	}, [cameraState])

	useEffect(() => {
		setFrame({ width, height, originalWidth, originalHeight, frameWidth, frameHeight })
	}, [height, width, originalWidth, originalHeight, frameWidth, frameHeight])

		const webcamRef = React.useRef<Webcam>(null)

		const clearReelTrackMuteTimeout = useCallback(() => {
			if (reelTrackMuteTimeoutRef.current !== null) {
				window.clearTimeout(reelTrackMuteTimeoutRef.current);
				reelTrackMuteTimeoutRef.current = null;
			}
		}, []);

		const clearReelTrackListeners = useCallback(() => {
			reelTrackCleanupRef.current?.();
			reelTrackCleanupRef.current = null;
			clearReelTrackMuteTimeout();
		}, [clearReelTrackMuteTimeout]);

		const reportReelCameraUnavailable = useCallback(() => {
			clearReelTrackMuteTimeout();
			setError(new Error("Camera is busy or became unavailable. Close other apps or tabs using the camera and try again."));
		}, [clearReelTrackMuteTimeout]);

		const attachReelTrackListeners = useCallback((stream: MediaStream) => {
			clearReelTrackListeners();
			setError(undefined);

			const track = stream.getVideoTracks()[0];
			if (!track) return;

			const handleTrackEnded = () => {
				reportReelCameraUnavailable();
			};

			const handleTrackMute = () => {
				if (track.readyState === "ended") {
					reportReelCameraUnavailable();
					return;
				}

				if (!track.muted) {
					clearReelTrackMuteTimeout();
					return;
				}

				clearReelTrackMuteTimeout();
				reelTrackMuteTimeoutRef.current = window.setTimeout(() => {
					if (track.readyState === "ended" || track.muted) {
						reportReelCameraUnavailable();
					}
				}, isIOS ? 1500 : 300);
			};

			const handleTrackUnmute = () => {
				clearReelTrackMuteTimeout();
			};

			track.addEventListener("ended", handleTrackEnded);
			track.addEventListener("mute", handleTrackMute);
			track.addEventListener("unmute", handleTrackUnmute);

			track.onended = handleTrackEnded;
			track.onmute = handleTrackMute;
			track.onunmute = handleTrackUnmute;

			reelTrackCleanupRef.current = () => {
				track.removeEventListener("ended", handleTrackEnded);
				track.removeEventListener("mute", handleTrackMute);
				track.removeEventListener("unmute", handleTrackUnmute);
				if (track.onended === handleTrackEnded) track.onended = null;
				if (track.onmute === handleTrackMute) track.onmute = null;
				if (track.onunmute === handleTrackUnmute) track.onunmute = null;
				clearReelTrackMuteTimeout();
			};
		}, [clearReelTrackListeners, clearReelTrackMuteTimeout, isIOS, reportReelCameraUnavailable]);

		useEffect(() => {
			if (mode !== 'reel') {
				clearReelTrackListeners();
			}
		}, [mode, clearReelTrackListeners]);

		useEffect(() => {
			return () => {
				clearReelTrackListeners();
			};
		}, [clearReelTrackListeners]);

		const capture = React.useCallback(async () => {
			if(hasCameraError) return;
		if (hasCaptured) return;
		setHasCaptured(true);

		if (hqCameraRef.current) {
			hqCameraRef.current.takePhoto();
		}
	}, [webcamRef, frame, hasCaptured, hasCameraError]);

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
						mainImageUrl = rawImage;
					} else {
						mainImageUrl = URL.createObjectURL(rawImage);
					}
				} else {
					//  Upload main image to Cloudinary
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
						if (!storedBackground) return //console.log("No background image found");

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
					} else {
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

					try {
						// finalImage.onload = async () => {
						await LoadImageWithTimeout(finalImage); //same as finalImage.onload
							if (isMounted) {
									// logImageState("BEFORE wait", staticRef.current);
									await WaitForImageReady(staticRef.current!);
									// logImageState("AFTER wait and BEFORE resizeImage", staticRef.current);
									const resizedSelectedImage = await resizeImage(staticRef!.current!, {
									width: originalWidth, //selectedRef!.current!.clientWidth,
									height: originalWidth * 2 / 3, //selectedRef!.current!.clientHeight,
									originalWidth,
									originalHeight,
									frameWidth,
									frameHeight
								});
								// logImageState("after resizeImage", staticRef.current);

								const selectedUrl = window.URL.createObjectURL(resizedSelectedImage);
                                //console.log({selectedUrl});

								let cloudBlobUrl = "";
								if(!standard_background){
									//console.log("Standard background is false, converting to blob URL");
									//console.log("Final Image Src:", finalImage.src);
									cloudBlobUrl = await toBlobUrl(finalImage.src);
                                    //console.log("Cloud Blob URL:", cloudBlobUrl);
								} else {
									//console.log("Standard background is true, using final URL directly");
									//console.log("Final URL:", finalUrl);
									cloudBlobUrl = finalUrl;
                                    //console.log("Cloud Blob URL:", cloudBlobUrl);
								}

								// const processedImage = await mergeImages([cloudBlobUrl, selectedUrl])
								// const blob = Utils.convertBase64ToBlob(processedImage);
								// setCapturedUrl(processedImage);

								const processedImage = await mergeImages([cloudBlobUrl, selectedUrl], { crossOrigin: 'anonymous' })
								const overlayUrl = overlayImageUrl || `${APP_BASE_URL}/storage/media/app_overlays/selfie.png`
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
								setCapturedUrl(finalOverlayImage);
								setIsImageProcessed(false);

								setSendImage(blob);
							}
						}catch (err) {
							setIsUploadFailed(true);
							console.error("Error during image processing, something went wrong:", err);
							console.error({ err });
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

	// const webcamVideoConstraints = React.useMemo(() => ({
	// 	aspectRatio: 1.5,
	// 	facingMode: 'user',
	// 	width: { ideal: 1920, min: 1280 },
	// 	height: { ideal: 1280, min: 720 },
	// 	frameRate: { ideal: 30, min: 24 }
	// }), [])
	// const webcamVideoConstraints = React.useMemo(() => {
	// 	if (mode === "reel") {
	// 		return {
	// 			width: { ideal: 1920, min: 1280 },
	// 			height: { ideal: 1280, min: 720 },
	// 			frameRate: { ideal: 30, min: 24 },
	// 			aspectRatio: 1.5,
	// 			facingMode: 'user',
	// 		};
	// 	}
	// 	return {
	// 		aspectRatio: 1.5,
	// 		facingMode: 'user',
	// 	};
	// }, [mode]);
	// const webcamVideoConstraints = React.useMemo(() => {
	// 	return {
	// 		aspectRatio: 1.5,
	// 		facingMode: 'user',
	// 	};
	// }, []);
	// console.log("Webcam video constraints:", webcamVideoConstraints);

		const RenderWebcam = React.useMemo(() => {
			if (mode === 'image')  return null;
			return <Webcam
				screenshotFormat='image/jpeg'
				audio={false}
				ref={webcamRef}
				style={{objectFit: 'cover'}}
				videoConstraints={{ aspectRatio: 1.5, facingMode: 'user' }}
				height={frameHeight}
				width={frameWidth}
				mirrored={true}
				onUserMediaError={(err) => {
					console.error("[onUserMediaError]", err)
					setError(err)
				}}
				onUserMedia={attachReelTrackListeners}
				onLoad={() => {}}
				screenshotQuality={1}
				imageSmoothing={true}
				/>
		}, [attachReelTrackListeners, frameWidth, frameHeight, mode])

		const RenderHighQualityPreview = React.useMemo(() => {
			if (mode === 'reel') return null;

			return (
				<HighQualityCamera
					ref={hqCameraRef}
					showPreview={true}
					facingMode='user'
					mirrored={true}
					videoStyle={{ position: 'absolute', inset: 0, width: frameWidth, height: frameHeight, objectFit: 'cover' }}
					onCameraErrorChange={setCameraError}
					onCameraReadyChange={setIsHighQualityCameraReady}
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
			);
		}, [frameWidth, frameHeight, mode])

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

	const MainViewLandscape = (
        <>
			<img src={selectedMedia?.overlay_image ? selectedMedia?.overlay_image : "/front/assets/img/landscape_static.png?v=1"} ref={staticRef} style={{zIndex: -1, position: 'absolute', top: 0, left: 0, height: frameHeight, width: frameWidth}}/>
			{/* <video poster={'/front/assets/img/loader-5.gif'} width={frameWidth} height={frameHeight} playsInline autoPlay={capturedUrl?.length > 0  ? false : true} muted */}
			<video
				poster={isStandardBackgroundVideoReel && mode === "reel" ? '' :'/front/assets/img/loader-5.gif'}
				width={frameWidth}
				height={frameHeight}
				playsInline
				autoPlay={isStandardBackgroundVideoReel && mode === "reel" ? false : true}
				muted
				style={{ position: 'absolute', zIndex: 1, left: 0 }}
				ref={selectedRef}
				onTimeUpdate={(res) => {
					if ( isStandardBackgroundVideoReel && mode === "reel" && !hasStarted) return;
					const currentTime = res.target.currentTime;
					if (!hasCaptured && Math.floor(currentTime) === Number(selectedMedia?.capture_second)) {
						capture();
					}
				}}
				onPlay={() => {
					setHasStarted(true);
					if (isStandardBackgroundVideoReel && mode === "reel") return;
					setIsVideoPlaying(true);
					setIsImageProcessed(true);
					setGifKey((prev) => prev + 1);
				}}
				onEnded={() => {
					setShowLoader(true);
					setIsVideoPlaying(false);
  				}}
				preload="auto" onLoadedData={() => {
                    // console.log('Data is loaded!')
                    setVideoLoaded(true)
                }}			>
				{isIOS ?
					<source src={`${APP_BASE_URL}/storage/${player_mp4_video}`} type={`video/mp4;codecs=hvc1`} />
					:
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
	)


	const rotateComponent = <div className="rotate-screen-wrapper">
		<div className='rotate-title'>
			{t('camera.rotate_title')}
		</div>
		<img src={'/images/turn.svg'} alt="" />
	</div>

	let component = (!hasCameraError) ? NoPermissionView : null;
	if (cameraPermission === CameraState.ACTIVE && !hasAnyCameraError){
		component = isHighQualityCameraReady ? <>{(orientation.includes('landscape')) && MainViewLandscape }
		</> : <></>
	} else if (cameraPermission === CameraState.CHECKING) {
		component = <></>
	}

	const handleRefresh = useCallback(() => {
		localStorage.setItem('filter_mode', 'false');
		setRawImage(null);
		setShowLoader(false);
		setCapturedUrl("");
		setSendImage(null);
		setUploadResponse(null);
		setImageName("");
		setMainImageUrl("");
		setIsUploadFailed(false);
		setHasCaptured(false);
		setHasStarted(false);
		setIsVideoPlaying(false);
		setIsImageProcessed(false);
		setStartRecording(false);
		setStartCountDown(false);
		setMediaType('photo');
		if (!(isStandardBackgroundVideoReel && mode === "reel")) {
			restartIntroVideo();
		}
		setGifKey(prev => prev + 1);
		setVideoActions(null);
		setUserInteracted(false);
		setShowSliderButton(true);
		clearReelCountdown();
	}, [clearReelCountdown, isStandardBackgroundVideoReel, mode, restartIntroVideo])

	const handleCaptureReel = () => {
		if (hasAnyCameraError) return;
		setUserInteracted(true);
		setShowSliderButton(false);
		// startReelCountdown();
		setStartRecording(true);
	}

	return (
		<section className={`proximus-photo-section live-view-page h-100vh selfie-page ${selectedHandType}`}>
			<SEOTitle title="Live View Selfie" />
			<LogoHeader showBackIcon />
			{ !isStandardBackgroundVideoReel || mode === "image" ? (
			<>
					{orientation.includes('portrait') && <div className={`photo-video-section ${selectedHandType}`}>
						<div className="ph-vd-div position-relative portrait-video" style={orientation.includes('portrait') === true ? {height: frameHeight } : {}}>
								{RenderHighQualityPreview}
								{component}
								{ rotateComponent }
						</div>
					</div>}

				{orientation.includes('landscape') && <div className={`photo-video-section mx-auto ${selectedHandType}`}>
					<div className="back-arrow-wrapper">
						<BackArrowLight onClick={() => navigate(-1)} />
					</div>
						<div className="ph-vd-div position-relative " style={{width: frameWidth, height: frameHeight, top: layerStyle.top}}>
								{!hasAnyCameraError && isVideoPlaying && gifImageData && !rawImage && <img 
								key={`${gifKey}-${gifImageData}`}
								src={`${gifImageData}?v=${gifKey}-${Date.now()}`}  
								className={selectedCameraType === CameraTypes.SELFIE ? (hand_type === 'left' ? 'image-left' : 'image-right') : ''}
									style={{ zIndex: isVideoPlaying ? 2 : 1 }} 
									alt='gif_image'
								/>}
								{RenderHighQualityPreview}
								{component}
						</div>
					<div className="bottom-actions" style={{width: 220}}>
						<LogoHeader />
						<CapturePictureActions sendImage={sendImage as any} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
					</div>
				</div>}

				<CapturePictureActions sendImage={sendImage as any} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
			</>
			):(
				<>
					{orientation.includes('portrait') && <div className={`photo-video-section ${selectedHandType}`}>
						<div className="ph-vd-div position-relative portrait-video" style={orientation.includes('portrait') === true ? {height: frameHeight } : {}}>
							{hasAnyCameraError ? component : RenderWebcam}
							{hasAnyCameraError ? null : rotateComponent}
						</div>
					</div>}

						{orientation.includes('landscape') && 
							<div className={`photo-video-section mx-auto ${selectedHandType}`}>
								<div className="back-arrow-wrapper">
									<BackArrowLight onClick={() => navigate(-1)} />
								</div>
								<div className="ph-vd-div position-relative " style={{width: frameWidth, height: frameHeight, top: layerStyle.top}}>
									{hasAnyCameraError ? component : RenderWebcam}
									{!hasAnyCameraError && mode === "reel" && (
										<OverlayReelRecorder
											webcam={RenderWebcam}
											externalWebcamRef={webcamRef}
											embedded={true}
											onCapture={startRecording}
											setStartCountDown={setStartCountDown}
											setOnCapture={setStartRecording}
											setUserInteracted={setUserInteracted}
											onClose={() => {
												// setMode('image');
												setMediaType('photo');
											}}
											onCapturePictureActions={(data) => setVideoActions(data)}
										/>
									)}
								</div>
								<div className="bottom-actions" style={{width: 220}}>
									<LogoHeader />
									{reelCountdown !== null && (
										<div className="video-countdown">
											{reelCountdown}
										</div>
									)}
								{mode === "reel" && videoActions && userInteracted && reelCountdown === null && (
									<CapturePictureActions 
										sendImage={videoActions.sendImage}
										imageName={videoActions.imageName}
										capturedUrl={videoActions.capturedUrl}
										handleRefresh={videoActions.handleRefresh}
									/>
								)}
							</div>
						</div>
					}
				</>
				)}
				{modeSelectionVisible && shouldShowModeSelection && orientation.includes('landscape') && (	
				<ModeSelectionModal 
					onImageModeSelect={() => {setModeSelectionVisible(false); setMode('image') }}
					onReelModeSelect={() => {setModeSelectionVisible(false); setMode('reel'); if (!hasAnyCameraError) setTimeout(handleCaptureReel, 1000); }}
				/>	
			)}
			</section>
		)
	}

export default withArtists(LiveViewLandscape)
