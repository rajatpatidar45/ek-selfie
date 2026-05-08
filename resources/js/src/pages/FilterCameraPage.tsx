/* eslint-disable */
import _ from 'lodash'
import React, { useEffect, useState } from 'react'
import { Swiper, SwiperSlide } from 'swiper/react';
import { Pagination } from 'swiper/modules';
import mergeImages from 'merge-images'

import 'swiper/css';
import { useNavigate } from 'react-router-dom'
import { CameraState, useCamera } from '../hooks/useCamera'
import { Utils } from '../utils/Utils'
import { SplashPage } from './SplashPage'
import { useAppSettings } from '../hooks/useAppSettings'
import { type ArtistModel } from '../HOC/withArtists'
import { type FrameSize, useWindowSize } from '../hooks/useWidnowSize'
import { type ArtistState } from '../redux/slices/ArtistSlice'
import { useTranslation } from 'react-i18next';
import * as deepar from 'deepar'
import { withFilters } from '../HOC/withFilters'
import { Filter } from '../interface/FilterServiceInterface'
import LogoHeader from '../components/common/LogoHeader'
import CapturePictureActions from '../components/CapturePictureActions'
import DeepARCompo from '../components/DeepARCompo'
import { useDispatch } from 'react-redux'
import { getSendImageDataMethod } from '../redux/action/Action'
import { toast } from 'react-toastify'
import { Locals } from '../helpers/Storage'
import { Spinner } from '../components/common/Spinner';
import RecordIcon from "../components/common/RecordIcon";
import { IS_KIOSK_MODE } from '../helpers/constants';
import SEOTitle from '../components/SEOTitle';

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

const FilterCameraPage = ({}: ArtistModel & { artistState?: ArtistState }) => {

  const { cameraState } = useCamera()
  const navigate = useNavigate()
  const dispatch:any = useDispatch()

  const { height, width, originalHeight, originalWidth, frameWidth,frameHeight } = useWindowSize()
  const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight })

  const [capturedUrl, setCapturedUrl] = useState<string>('')
  const [selectedMediaType, setMediaType] = useState<string>('photo')
  const [isRecording, setRecording] = useState<boolean>(false)
  const [previewLoading, setPreviewLoading] = useState<boolean>(false)
  const [uploadResponse, setUploadResponse] = useState<any>(null)
  const [recordTime, setRecordTime] = useState<number>(10)
  const [sendImage, setSendImage] = useState<Blob>()
  const [imageName, setImageName] = useState<string>('')
  const timerRef = React.useRef(recordTime);
  const swiperRef = React.useRef(null);
  const overlayRef = React.useRef<HTMLImageElement>(null)

  const [cameraPermission, setCameraPermission] = useState<CameraState | undefined>(
    CameraState.INACTIVE,
  )

  const { t, i18n } = useTranslation();
  const [error, setError] = useState<Error | undefined>(undefined)

  const localStorageSelectedFilter = localStorage.getItem('selectedFilter');
  const [selectedFilter, setSelectedFilter] = useState<Filter>(localStorageSelectedFilter ? JSON.parse(localStorageSelectedFilter) : null)
  const isKioskMode = IS_KIOSK_MODE;
  // console.log("Is kiosk mode?", isKioskMode);

  const appSettingsState = useAppSettings()
  let timeInterval;

  useEffect(() => {
    setCameraPermission(cameraState)
  }, [cameraState])

  const startTimer = () => {
    const timerId = setInterval(async () => {
        timerRef.current -= 1;

        if (timerRef.current < 1) {
            const capturedVideo = await window.deepARVar.finishVideoRecording();
            setRecording(false);
            setRecordTime(10);
            clearInterval(timerId);
            const capturedUrl = URL.createObjectURL(capturedVideo)
            // const blob = Utils.convertBase64ToBlob(capturedVideo);
            setSendImage(capturedVideo);
            setCapturedUrl(capturedUrl);
        } else {
            setRecordTime(timerRef.current);
        }
    }, 1000);

    return () => {
        clearInterval(timerId);
    };
  }

  useEffect(() => {
    setFrame({ width, height, originalWidth, originalHeight, frameHeight, frameWidth})
  }, [height, width, originalWidth, originalHeight])

  const capture = React.useCallback(async (start, end) => {
      start && start();

      // Set imageName to current time with milliseconds
      const now = new Date();
      const ms = now.getMilliseconds().toString().padStart(3, '0');
      const timeString = `${now.getFullYear()}${(now.getMonth()+1).toString().padStart(2,'0')}${now.getDate().toString().padStart(2,'0')}_${now.getHours().toString().padStart(2,'0')}${now.getMinutes().toString().padStart(2,'0')}${now.getSeconds().toString().padStart(2,'0')}_${ms}`;
      setImageName(timeString);

      if(selectedMediaType === 'photo'){
        setPreviewLoading(true)
        const resizedOverlayImage = await resizeImage(overlayRef!.current!, {
          width:frameWidth * window.devicePixelRatio, //selectedRef!.current!.clientWidth,
          height:frameHeight * window.devicePixelRatio, //selectedRef!.current!.clientHeight,
          originalWidth,
          originalHeight,
          frameWidth,
          frameHeight
        })

        const overlayUrl = window.URL.createObjectURL(resizedOverlayImage)
        setCapturedUrl(overlayUrl);
        const imageSrc = await window.deepARVar.takeScreenshot()
        const processedImage = await mergeImages([imageSrc, overlayUrl])
        const capturedUrl = window.URL.createObjectURL(Utils.convertBase64ToBlob(processedImage!))
        // setCapturedUrl(capturedUrl);

        //const imageSrc = await window.deepARVar.takeScreenshot()

        //const capturedUrl = window.URL.createObjectURL(Utils.convertBase64ToBlob(imageSrc!))
        const blob = Utils.convertBase64ToBlob(processedImage);
        setSendImage(blob);
        setCapturedUrl(processedImage);
        
        setPreviewLoading(false)
      }else if(selectedMediaType === 'video'){
          timerRef.current = 10
          setRecording(true);
          setRecordTime(10);
          // console.log("recording started...")
          await window.deepARVar.startVideoRecording();
          startTimer()
      }

  }, [navigate, frame, selectedMediaType, isRecording, recordTime])

  const divHeight: React.CSSProperties = {
    height: window.innerHeight,
  }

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

  //```````````````````````````````````````````````````//
 //-------------Face mask Effect start----------------//
//___________________________________________________//

  const FaceEffect= () => {

    const initFunction = async function() {
    
    const deeparkey = isKioskMode ? import.meta.env.VITE_DEEPAR_KIOSK_LICENCE_KEY : import.meta.env.VITE_DEEPAR_LICENCE_KEY;

    if(!window.deepARVar){
      window.deepARVar = await deepar.initialize({
        // licenseKey: import.meta.env.VITE_DEEPAR_LICENCE_KEY,
        licenseKey: deeparkey,
        previewElement: document.querySelector('#deepar-div'),
        //effect: 'https://demo.deepar.ai/ads/effects/prada-SPR26Z_E16K_FE08Z_C_055.deepar'
        // effect: Utils.getImagePath(selectedFilter.deepar_file), //unComment that line When both projects run on same IP
        effect: Utils.getFilterPath(selectedFilter.deepar_file), //unComment that line When both projects run on same IP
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

  let component = NoPermissionView
  if (cameraPermission === CameraState.ACTIVE) {
    // component = <DeepARComponent ref={DeepARComponentRef} sendImage={(res) => {
    //     capture(res, () => {
    //         setSelectedImageLoaded(false)
    //     }, () => {
    //         setSelectedImageLoaded(true)
    //     })
    //   }} />

    component = <div></div>

  } else if (cameraPermission === CameraState.CHECKING) {
    component = <SplashPage isAnimating={true} label={t('loading.camera_state')} color={'white'} logo={appSettingsState.appSettings?.main_logo} />
  } else {
    component = NoPermissionView
  }
  return (
    <section className="proximus-photo-section live-view-page filter-page">
      <SEOTitle title="Filter-Camera" />
			<LogoHeader showBackIcon />
			<div className="photo-video-section">
				<div className="ph-vd-div position-relative filter-video-h" style={{height: frameHeight}}>
          <img className='image' ref={overlayRef} src="/front/assets/img/filter_overlay.png" style={{ width: frameWidth, height: frameHeight, margin: 'auto', position: 'absolute', top : 0, left: (width - frameWidth) /2, zIndex: -1 }} />
          <div className='preview_img-user d-flex justify-content-center filter-video-h position-relative' id='deepar-div' style={{ width: frameWidth, objectFit: 'cover', height: frameHeight, margin: 'auto' }}>
             {isRecording &&  <RecordIcon />  }
          </div>
					{ FaceEffect() }
					{capturedUrl.length > 0 &&
						<div className="captured-img-wrapper">
              {selectedMediaType === 'photo' && <img src={capturedUrl} className="captured-img"/> }

              {selectedMediaType === 'video' &&
                <video  muted={true} autoPlay loop className="captured-img" playsInline>
                  <source src={capturedUrl} type="video/mp4" />
                  Your browser does not support the video tag.
                </video>
              }
            </div>
					}
				</div>
			</div>
      {capturedUrl.length === 0 ?
        <div className="photo-tool-section flex-column">
            <span className="sutter-div">
              <button className="btn p-0" type='button' id="shutter-btn" disabled={isRecording} onClick={() => {
                capture(() => {}, () => {})
              }}>
                {isRecording ?
                  <div className='record-time-button'>{recordTime}</div> :

                  <img
                    className="sutter-img"
                    src="/front/assets/img/shutter-button.svg"
                    alt=""
                  />
                }
              </button>
            </span>
          <Swiper
            slidesPerView={3}
            spaceBetween={2}
            centeredSlides={true}
            pagination={{
              clickable: true,
            }}
            ref={swiperRef}
            onActiveIndexChange={(res) => {
              if(res.activeIndex === 0){
                setMediaType('photo')
              }else{
                setMediaType('video')
              }
            }}
            modules={[Pagination]}
            className="photo-video-wrapper w-50"
          >
            <SwiperSlide>
              <div onClick={() => {
                if(isRecording){
                  return;
                }
                setMediaType('photo'); swiperRef?.current?.swiper?.slideTo(0)
              }} className={`item-btn photo-btn ${selectedMediaType === 'photo' ? 'active' : ''}`}>Photo
              </div>
            </SwiperSlide>
            <SwiperSlide>
              <div onClick={() => {
                if(isRecording){
                  return;
                }
                setMediaType('video'); swiperRef?.current?.swiper?.slideTo(1) }} className={`item-btn video-btn ${selectedMediaType === 'video' ? 'active' : ''}`}>Video
              </div>
            </SwiperSlide>
            {/* {selectedMediaType === 'photo' && <div style={{visibility: 'hidden'}} className={`item-btn photo-btn`}>Photo</div>}
            <SwiperSlide><div onClick={() => { setMediaType('photo'); swiperRef?.current?.swiper?.slideTo(0) }} className={`item-btn photo-btn ${selectedMediaType === 'photo' ? 'active' : ''}`}>Photo</div></SwiperSlide>
            <SwiperSlide><div onClick={() => { setMediaType('video'); swiperRef?.current?.swiper?.slideTo(1) }} className={`item-btn video-btn ${selectedMediaType === 'video' ? 'active' : ''}`}>Video</div></SwiperSlide>



            {selectedMediaType === 'video' && <div style={{visibility: 'hidden'}} className={`item-btn photo-btn`}>Video</div>} */}
            </Swiper>
        </div>
        :
        <>
        {localStorage.setItem('filter_mode', 'true')}
			  <CapturePictureActions capturedUrl={uploadResponse ? uploadResponse?.content_url : capturedUrl} handleRefresh={() => {
          setCapturedUrl("")
          setUploadResponse(null)
        }} imageName='' sendImage={sendImage} />
        </>
      }
		</section>
  )
}
export default withFilters(FilterCameraPage)
