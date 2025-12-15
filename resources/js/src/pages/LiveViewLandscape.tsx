/* eslint-disable  liveviewlandscapepage */
import _ from 'lodash'
import mergeImages from 'merge-images'
import React, { useEffect, useRef, useState } from 'react'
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
import { CLOUDINARY_NAME } from "../helpers/constants";
import ImageAnimationLoader from '../components/common/ImageAnimationLoader'
import HighQualityCamera from './HighQualityCamera'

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

	// handleRoute({ getSelectedArtist })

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
	const [mainImageUrl, setMainImageUrl] = useState<string>("");

	const [layerStyle, setLayerStyle] = useState({ position: 'absolute', left: (width - frameWidth) / 2, top: 0, zIndex: 1 })
	const standard_background = localStorage.getItem('standard_background');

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
		console.log({orientation})
	}, [orientation])

	useEffect(() => {
  window.addEventListener('orientationchange', updateOrientation);
  window.addEventListener('resize', updateOrientation); // ✅ extra safety for old iPads

  return () => {
    window.removeEventListener('orientationchange', updateOrientation);
    window.removeEventListener('resize', updateOrientation);
  };
}, []);

	useEffect(() => {
		setTimeout(() => {
			setIncreasableNumber(increasableNumber + 1)
		}, 100)

		const localMedia = localStorage.getItem(Locals.SELECTED_MEDIA);
		if(localMedia){
			const parsedLocalMedia = JSON.parse(localMedia);
			if(parsedLocalMedia){
				setSelectedMedia(parsedLocalMedia);
			}else{
				navigate(PageRoutes.Root)
			}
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

	const capture = React.useCallback(() => {
		if (hasCaptured) return;
		setHasCaptured(true);
		if (hqCameraRef.current) {
			hqCameraRef.current.takePhoto();
		}
	}, [webcamRef, frame, hasCaptured]);

	const { uploadImageToCloudinary, uploading, uploadResponses } = useCloudinary();

		useEffect(() => {
			let isMounted = true;
			localStorage.setItem('filter_mode', 'false');
		
			if (!rawImage) return;
		
			// const processImage = async () => {
			// 	try {
			// 	const standard_background = localStorage.getItem('standard_background') === 'true' ? true : false;
			// 	let safeMainImage = "";
			// 	let mainImageUrl = "";
			// 	if(standard_background) {
			// 		// Set imageName to current time with milliseconds
			// 		const now = new Date();
			// 		const ms = now.getMilliseconds().toString().padStart(3, '0');
			// 		const timeString = `${now.getFullYear()}${(now.getMonth()+1).toString().padStart(2,'0')}${now.getDate().toString().padStart(2,'0')}_${now.getHours().toString().padStart(2,'0')}${now.getMinutes().toString().padStart(2,'0')}${now.getSeconds().toString().padStart(2,'0')}_${ms}`;
			// 		setImageName(''); //we are sending null because when setImageName will go null , we will use mediaObject.name which we are getting from client-media upload.
			// 		if (typeof rawImage === "string") {
			// 			mainImageUrl = rawImage;
			// 		} else {
			// 			mainImageUrl = URL.createObjectURL(rawImage);
			// 		}
			// 	} else {
			// 		//  Upload main image to Cloudinary
			// 		const uploaded = await uploadImageToCloudinary(rawImage);
			// 		if (!uploaded || !isMounted) return;
			// 		mainImageUrl = uploaded.secure_url;
			// 		setMainImageUrl(mainImageUrl);
			// 		const mainImagePublicId = mainImageUrl
			// 			.split("/upload/")[1]
			// 			.split("/").slice(1).join("/")
			// 			.split(".")[0];
			// 		const lastPart = mainImagePublicId.split('/').pop();
			// 		setImageName(lastPart || "");
			// 		safeMainImage = mainImagePublicId.replaceAll("/", ":");
			// 	}
			// 	const ai_background = localStorage.getItem('ai_background') === 'true' ? true : false;
			// 	let backgroundPublicId = "";
			// 	if(!standard_background) {
			// 		if(!ai_background) {
			// 			//  Get background public ID from local storage
			// 			const storedBackground = localStorage.getItem("backgroundImage");
			// 			if (!storedBackground) return console.log("No background image found");
				
			// 			const backgroundImage = JSON.parse(storedBackground);
			// 			backgroundPublicId = backgroundImage.background_image_public_id;
			// 			if (!backgroundPublicId) return;
			// 		}
			// 	}

			// 	const img = new Image();
			// 	img.src = mainImageUrl;
			// 	setShowLoader(true);
			// 	img.onload = () => {
			// 		const mainWidth = img.width;
			// 		const mainHeight = img.height;
			// 		let finalUrl = ''; // declare once, use later
			// 		if(!standard_background) {
			// 			const prompt = localStorage.getItem('prompt') ?? "modern_office_background_with_warm_light";
			// 			const encodedPrompt = encodeURIComponent(prompt.trim().replace(/^"|"$/g, ''));
			// 			if (ai_background) {
			// 				const promptText = encodedPrompt;
			// 				const cloudinaryBase = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload`;
			// 				const mainImagePath = mainImageUrl.split("/upload/")[1];
			// 				finalUrl = `${cloudinaryBase}/e_gen_background_replace:prompt_${promptText}/${mainImagePath}`;
			// 			} else {
			// 				finalUrl = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload/w_${mainWidth},h_${mainHeight},c_fill/e_background_removal,l_${safeMainImage},g_center/${backgroundPublicId}`;
			// 			}
			// 		} else {
			// 			finalUrl = mainImageUrl;
			// 		}
			// 		if (isMounted) {
			// 			const finalImage = new Image();
			// 			finalImage.src = finalUrl;

			// 			const toBlobUrl = async (url) => {
			// 			const response = await fetch(url, { mode: 'cors' });
			// 			const blob = await response.blob();
			// 			return window.URL.createObjectURL(blob);
			// 		};

			// 			finalImage.onload = async () => {
			// 				if (isMounted) {
			// 					try {
			// 						const resizedSelectedImage = await resizeImage(staticRef!.current!, {
			// 						width: originalWidth, //selectedRef!.current!.clientWidth,
			// 						height: originalWidth * 2 / 3, //selectedRef!.current!.clientHeight,
			// 						originalWidth,
			// 						originalHeight,
			// 						frameWidth,
			// 						frameHeight
			// 					});

			// 					const selectedUrl = window.URL.createObjectURL(resizedSelectedImage);

			// 					let cloudBlobUrl = "";
			// 					if(!standard_background){
			// 						console.log("Standard background is false, converting to blob URL");
			// 						console.log("Final Image Src:", finalImage.src);
			// 						cloudBlobUrl = await toBlobUrl(finalImage.src);
			// 					} else {
			// 						console.log("Standard background is true, using final URL directly");
			// 						console.log("Final URL:", finalUrl);
			// 						cloudBlobUrl = finalUrl;
			// 					}

			// 					const processedImage = await mergeImages([cloudBlobUrl, selectedUrl])
			// 					const blob = Utils.convertBase64ToBlob(processedImage);
			// 					setCapturedUrl(processedImage);
			// 					setSendImage(blob);
			// 					}catch (err) { 
			// 						console.error("Error during image processing, something went wrong:", err);
			// 						alert("Try again, something went wrong.");
			// 						 window.location.reload();
			// 					}
			// 				}
			// 			};

			// 			finalImage.onerror = () => {
			// 				console.error("Failed to load final image:", finalUrl);
			// 				setShowLoader(false);
			// 			};
			// 		}
			// 	};

			// 	} catch (err) {
			// 	console.error("Error uploading or generating final image", err);
			// 	}
			// };
			const processImage = async () => {
				let hasProcessed = false;

				try {
					const standard_background =
					localStorage.getItem("standard_background") === "true";

					const ai_background =
					localStorage.getItem("ai_background") === "true";

					let safeMainImage = "";
					let mainImageUrl = "";

					/* ---------------- MAIN IMAGE ---------------- */

					if (standard_background) {
					setImageName("");

					if (typeof rawImage === "string") {
						mainImageUrl = rawImage;
					} else {
						mainImageUrl = URL.createObjectURL(rawImage);
					}
					} else {
					const uploaded = await uploadImageToCloudinary(rawImage);
					if (!uploaded || !isMounted) return;

					mainImageUrl = uploaded.secure_url;
					setMainImageUrl(mainImageUrl);

					const mainImagePublicId = mainImageUrl
						.split("/upload/")[1]
						.split("/")
						.slice(1)
						.join("/")
						.split(".")[0];

					const lastPart = mainImagePublicId.split("/").pop();
					setImageName(lastPart || "");

					safeMainImage = mainImagePublicId.replaceAll("/", ":");
					}

					/* ---------------- BACKGROUND ---------------- */

					let backgroundPublicId = "";

					if (!standard_background && !ai_background) {
					const storedBackground = localStorage.getItem("backgroundImage");
					if (!storedBackground) {
						console.error("No background image found");
						return;
					}

					const backgroundImage = JSON.parse(storedBackground);
					backgroundPublicId = backgroundImage.background_image_public_id;

					if (!backgroundPublicId) return;
					}

					/* ---------------- LOAD MAIN IMAGE ---------------- */

					const img = new Image();
					img.src = mainImageUrl;
					setShowLoader(true);

					img.onload = () => {
					const mainWidth = img.width;
					const mainHeight = img.height;

					let finalUrl = "";

					if (!standard_background) {
						if (ai_background) {
						const prompt =
							localStorage.getItem("prompt") ??
							"modern_office_background_with_warm_light";

						const encodedPrompt = encodeURIComponent(
							prompt.trim().replace(/^"|"$/g, "")
						);

						const cloudinaryBase = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload`;
						const mainImagePath = mainImageUrl.split("/upload/")[1];

						finalUrl = `${cloudinaryBase}/e_gen_background_replace:prompt_${encodedPrompt}/${mainImagePath}`;
						} else {
						finalUrl = `https://res.cloudinary.com/${CLOUDINARY_NAME}/image/upload/w_${mainWidth},h_${mainHeight},c_fill/e_background_removal,l_${safeMainImage},g_center/${backgroundPublicId}`;
						}
					} else {
						finalUrl = mainImageUrl;
					}

					const finalImage = new Image();
					finalImage.src = finalUrl;

					finalImage.onload = async () => {
						if (!isMounted || hasProcessed) return;
						hasProcessed = true;

						try {
						if (!staticRef.current || !originalWidth || !originalHeight) {
							throw new Error("Resize dependencies not ready");
						}

						const resizedSelectedImage = await resizeImage(
							staticRef.current,
							{
							width: originalWidth,
							height: (originalWidth * 2) / 3,
							originalWidth,
							originalHeight,
							frameWidth,
							frameHeight
							}
						);

						const selectedUrl = URL.createObjectURL(resizedSelectedImage);

						// IMPORTANT: use Cloudinary URL directly (no fetch / no CORS)
						const cloudBlobUrl = finalImage.src;

						const processedImage = await mergeImages([
							cloudBlobUrl,
							selectedUrl
						]);

						const blob = Utils.convertBase64ToBlob(processedImage);

						setCapturedUrl(processedImage);
						setSendImage(blob);
						setShowLoader(false);
						} catch (err) {
							console.error("❌ IMAGE PROCESSING FAILED");
							console.error(err);
							console.error("Stack:", err instanceof Error ? err.stack : err);

							setShowLoader(false);
							alert("Try again, something went wrong.");
						}
					};

					finalImage.onerror = () => {
						console.error("Failed to load final image:", finalUrl);
						setShowLoader(false);
					};
					};

					img.onerror = () => {
					console.error("Failed to load main image:", mainImageUrl);
					setShowLoader(false);
					};
				} catch (err) {
					console.error("Error uploading or generating final image:", err);
					setShowLoader(false);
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

	const RenderWebcam = React.useMemo(() => {
		return <Webcam
				screenshotFormat='image/jpeg'
				audio={false}
				ref={webcamRef}
				style={{objectFit: 'cover'}}
				videoConstraints={{
					aspectRatio:  1.5 ,
					facingMode : 'user'
				}}
				height={frameHeight}
				width={frameWidth}
				mirrored={true}
				onUserMediaError={(err) => {
					console.error("[onUserMediaError]", err)
					setError(err)
				}}
				onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
				onLoad={() => {}}
				screenshotQuality={1}
				imageSmoothing={true}
			/>
	}, [frameWidth, frameHeight])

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
				className='btn btn_submit'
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
			<video poster={'/front/assets/img/loader-5.gif'} width={frameWidth} height={frameHeight} playsInline autoPlay={capturedUrl?.length > 0 ? false : true} muted
				style={{position: 'absolute', zIndex: 1, left: 0}}
				ref={selectedRef}
				onTimeUpdate={(res) => {
					const currentTime = res.target.currentTime;
					if (!hasCaptured && Math.floor(currentTime) === Number(selectedMedia?.capture_second)) {
						capture();
					}
				}}
				onEnded={() => {
					setShowLoader(true);
  				}}
				preload="auto"
			>
				{isIOS ?
					<source src={Utils.getImagePath(selectedMedia?.asset_ios, true)} type={`video/mp4;codecs=hvc1`} />
					:
					<source src={Utils.getImagePath(selectedMedia?.asset_path.replace("upload", "upload/q_auto:good"), false, true)} type={`video/webm`} />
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
				rawImage && rawImage.length > 0 && (
					<div className="captured-img-wrapper">
						<ImageAnimationLoader final_image={capturedUrl} captured_image={rawImage} />
					</div>
				)
			)}
			<HighQualityCamera
				ref={hqCameraRef}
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
        </>
	)


	const rotateComponent = <div className="rotate-screen-wrapper">
		<div className='rotate-title'>
			{t('camera.rotate_title')}
		</div>
		<img src={'/images/turn.svg'} alt="" />
	</div>

	let component = NoPermissionView
	if (cameraPermission === CameraState.ACTIVE){
		component = <>{(orientation.includes('landscape')) && MainViewLandscape }
		</>
	} else if (cameraPermission === CameraState.CHECKING) {
		component = <></>
	}

	const handleRefresh = () => {
		localStorage.setItem('filter_mode', 'false');
		setRawImage(null);
		setShowLoader(false);
		setCapturedUrl("");
		setUploadResponse(null);
		setHasCaptured(false);
		if (selectedRef.current) {
			selectedRef.current.currentTime = 0;
			selectedRef.current?.load();
		}
	}

	return (
		<section className="proximus-photo-section live-view-page h-100vh selfie-page">
			
			<LogoHeader showBackIcon />
			{orientation.includes('portrait') && <div className={`photo-video-section ${selectedHandType}`}>
				<div className="ph-vd-div position-relative portrait-video" style={orientation.includes('portrait') === true ? {height: frameHeight } : {}}>
					{RenderWebcam}
					{component}
					{ rotateComponent }
				</div>
			</div>}

            {orientation.includes('landscape') && <div className={`photo-video-section mx-auto ${selectedHandType}`}>
				<div className="back-arrow-wrapper">
                    <BackArrowLight onClick={() => navigate(-1)} />
                </div>
				<div className="ph-vd-div position-relative " style={{width: frameWidth, height: frameHeight, top: layerStyle.top}}>
					{RenderWebcam}
					{component}
				</div>
				<div className="bottom-actions" style={{width: 220}}>
					<LogoHeader />
					<CapturePictureActions sendImage={sendImage} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
				</div>
			</div>}

			<CapturePictureActions sendImage={sendImage} imageName={imageName} capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
		</section>
	)
}

export default withArtists(LiveViewLandscape)
