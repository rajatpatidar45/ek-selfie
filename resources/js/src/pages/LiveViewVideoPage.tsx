/* eslint-disable */
import _ from 'lodash'
import mergeImages from 'merge-images'
import React, { useEffect, useRef, useState } from 'react'
import Webcam from 'react-webcam'
import { CameraState, useCamera } from '../hooks/useCamera'
import { FacingMode } from '../models/FacingMode'
import { Utils } from '../utils/Utils'
import { SplashPage } from './SplashPage'
import type { Asset } from '../models/Artist'
import { useAppSettings } from '../hooks/useAppSettings'
import { withArtists } from '../HOC/withArtists'
import { type FrameSize, useWindowSize } from '../hooks/useWidnowSize'
import { useTranslation } from 'react-i18next';
import LogoHeader from '../components/common/LogoHeader'
import { Combination } from '../models/Combination'
import { Locals } from '../helpers/Storage'
import CapturePictureActions from '../components/CapturePictureActions'
import { renderMatches } from 'react-router-dom'
import { toast } from 'react-toastify'
import * as deepar from 'deepar'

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

	const selectedRef = useRef<HTMLVideoElement>(null)

	const { cameraState } = useCamera()

	const { t } = useTranslation();
	const appSettingsState = useAppSettings()
	const { height, width, originalHeight, originalWidth, frameWidth, frameHeight } = useWindowSize()

	const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight })
	const [increasableNumber, setIncreasableNumber] = useState<number>(0)
	const [facingMode, setFacingMode] = useState<FacingMode>(FacingMode.USER)
	const [selectedAsset, setSelectedAsset] = useState<Asset | undefined>(undefined)
	const [isSelectedImageLoaded, setSelectedImageLoaded] = useState<Boolean>(false)
	const [cameraPermission, setCameraPermission] = useState<CameraState | undefined>(CameraState.INACTIVE)
	const [error, setError] = useState<Error | undefined>(undefined)
	const [capturedUrl, setCapturedUrl] = useState<string>('')
	const [uploadResponse, setUploadResponse] = useState<any>(null)

	const [selectedCombination, setSelectedCombination] = useState<Combination | null>(null)

	useEffect(() => {
		setTimeout(() => {
			setIncreasableNumber(increasableNumber + 1)
		}, 100)

		const localCombination = localStorage.getItem(Locals.SELECTED_COMBINATION);
		if(localCombination){
			const parsedLocalCombination = JSON.parse(localCombination);
			if(parsedLocalCombination){
				setSelectedCombination(parsedLocalCombination);
			}
		}
	}, [])

	useEffect(() => {
		setCameraPermission(cameraState)
	}, [cameraState])

	useEffect(() => {
		setFrame({ width, height, originalWidth, originalHeight, frameWidth, frameHeight })
	}, [height, width, originalWidth, originalHeight, frameWidth, frameHeight])

	const webcamRef = React.useRef<Webcam>(null)

	const capture = React.useCallback(async (start, end) => {
		start && start()

		const imageSrc = webcamRef.current?.getScreenshot({
			width: originalWidth, //selectedRef!.current!.clientWidth,
			height: originalWidth * 3 / 2
		})

		try{
			const capturedUrl = window.URL.createObjectURL(Utils.convertBase64ToBlob(imageSrc!))
			const resizedSelectedImage = await resizeImage(selectedRef!.current!, {
				width: originalWidth, //selectedRef!.current!.clientWidth,
				height: originalWidth * 3 / 2, //selectedRef!.current!.clientHeight,
				originalWidth,
				originalHeight,
				frameWidth,
				frameHeight
			})

			const selectedUrl = window.URL.createObjectURL(resizedSelectedImage)

			const processedImage = await mergeImages([capturedUrl, selectedUrl])
			const url = window.URL.createObjectURL(Utils.convertBase64ToBlob(processedImage))
			setCapturedUrl(url);
		}catch(e) {
			console.log(e);
		}

		end && end()

		//navigate(PageRoutes.Preview.replace(':locale', i18n.resolvedLanguage), { state: { url } })
	}, [webcamRef, frame])

	const divHeight: React.CSSProperties = {
		height: frameHeight,
	}

	console.log(frameWidth, frameHeight);
	const RenderWebcam = React.useMemo(() => {
		return <Webcam
				screenshotFormat='image/jpeg'
				audio={false}
				ref={webcamRef}
				style={{objectFit: 'cover' }}
				videoConstraints={{
					width: {exact: frameWidth} ,
					height: {exact: frameHeight} ,
					aspectRatio:  0.6666666667 ,
				}}
				height={frameHeight}
				width={frameWidth}
				// minScreenshotWidth={frameWidth}
				// minScreenshotHeight={frameHeight}
				mirrored
				onUserMediaError={(err) => {
					console.error("[onUserMediaError]", err)
					setError(err)
				}}
				onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
				onLoad={() => {}}
				screenshotQuality={1}
				imageSmoothing={true}
			/>
	}, [selectedCombination, capturedUrl])

	const NoPermissionView = (
		<div className='no-camera-preview justify-content-center' style={divHeight}>
			<p className='text-center pl-2 pr-2'>
				{t('loading.reload_page_for_camera_access')}
				<span style={{ color: 'red' }}>
					{error ? " " + error.message : null}
				</span>
			</p>
			<button style={{ zIndex: 100 }}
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

	const FaceEffect= () => {

		const initFunction = async function() {
	
		if(!window.deepARVar){
		  window.deepARVar = await deepar.initialize({
			licenseKey: '5a504feb1bd31db1b367289faef2cbe28c7061d06beb2d960c72a2a381727b52e39f1a0077fef943',
			previewElement: document.querySelector('#deepar-div'),
			// effect: 'https://demo.deepar.ai/ads/effects/prada-SPR26Z_E16K_FE08Z_C_055.deepar'
			//effect: Utils.getImagePath(selectedFilter.deepar_file), //unComment that line When both projects run on same IP
			// effect: '/1711713327', //unComment that line When both projects run on same IP
		  });
		}
		}
	
		useEffect(() => {
			initFunction()
	
			return () => {
			  if (window.deepARVar) {
				window.deepARVar.shutdown();
				window.deepARVar = null
			  }
			}
		},[])
		
		return null;
	  }

	const MainView = (
		<>
			<div className='preview_img-user d-flex justify-content-center' id='deepar-div' style={{ width: '100%', objectFit: 'cover', height: frameHeight }}>
          </div>
		{ FaceEffect() }
		{selectedCombination?.asset_type === 'video' ? 
				<video width="100%" height="100%" autoPlay
					style={{ position: 'absolute', left: 0, zIndex: 1, top: 0 }}
					ref={selectedRef}
					// onEnded={() => capture(() => { }, () => { })}
					onTimeUpdate={(res) => {
						const currentTime = res.target.currentTime;
						if(Math.floor(currentTime) === Number(selectedCombination?.capture_second)){
							capture(() => { }, () => { })
						}
					}}
				>
					<source src={Utils.getImagePath(selectedCombination?.asset_path)} type="video/webm" />
					Your browser does not support the video tag.
				</video>
				:

				<img src={Utils.getImagePath(selectedCombination?.asset_path)} alt="" />
			}

			{capturedUrl.length > 0 &&
				<div className="captured-img-wrapper">
					<img src={capturedUrl} className="captured-img"/>
				</div>
			}
		</>
	);

	let component = NoPermissionView
	if (cameraPermission === CameraState.ACTIVE){
		component = MainView
	} else if (cameraPermission === CameraState.CHECKING) {
		component = <div className='no-camera-preview justify-content-center' style={divHeight}>
			<p className='text-center pl-2 pr-2'>
				{t('loading.camera_state')}
			</p>
		</div>
	}

	const handleRefresh = () => {
		if(!capturedUrl.length){
			return;
		}

		setCapturedUrl("");
		setUploadResponse(null);
		selectedRef.current.currentTime = 0;
		selectedRef.current?.load()
	}

	return (
		<section className="proximus-photo-section live-view-page">
			<LogoHeader showBackIcon />
			<div className="photo-video-section">
				<div className="ph-vd-div position-relative">
					{/* {RenderWebcam} */}
					{component}
				</div>
			</div>

			<CapturePictureActions capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />

			<div className="bottom-actions">
				<LogoHeader />
				<CapturePictureActions capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={handleRefresh} />
			</div>
		</section>
	)
}

export default withArtists(LiveViewVideoPage)
