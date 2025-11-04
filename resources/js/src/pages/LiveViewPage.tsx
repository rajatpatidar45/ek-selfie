/* eslint-disable */
import _ from 'lodash'
import mergeImages from 'merge-images'
import React, { useEffect, useRef, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Webcam from 'react-webcam'
import ArtistSelectCircle from '../components/artist/ArtistSelectCircle'
import { handleRoute } from '../hooks/handleRoute'
import { CameraState, useCamera } from '../hooks/useCamera'
import { FacingMode } from '../models/FacingMode'
import { PageRoutes } from '../models/RootEnum'
import { Utils } from '../utils/Utils'
import { SplashPage } from './SplashPage'
import type { Asset } from '../models/Artist'
import { useAppSettings } from '../hooks/useAppSettings'
import { type ArtistModel, withArtists } from '../HOC/withArtists'
import { type FrameSize, useWindowSize } from '../hooks/useWidnowSize'
import { type ArtistState } from '../redux/slices/ArtistSlice'
import {Spinner} from "../components/common/Spinner";
import { useTranslation } from 'react-i18next';
import * as deepar from 'deepar'
import DeepARComponent from '../components/DeepARComponent'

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

const LiveViewPage = ({
  getSelectedArtist,
  artistState,
}: ArtistModel & { artistState?: ArtistState }) => {
  
  handleRoute({ getSelectedArtist })
  const selectedRef = useRef<HTMLImageElement>(null)
  const centerElementRef = useRef<HTMLDivElement>(null)
  const scrollRef = useRef<HTMLDivElement>(null)
  const { cameraState } = useCamera()
  const navigate = useNavigate()
  const { height, width, originalHeight, originalWidth, frameWidth,frameHeight } = useWindowSize()
  const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight })
  const [increasableNumber, setIncreasableNumber] = useState<number>(0)
  const [facingMode, setFacingMode] = useState<FacingMode>(FacingMode.USER)
  const [assets, setAssets] = useState<Array<Asset>>([])
  const [selectedAsset, setSelectedAsset] = useState<Asset | undefined>(undefined)
  const [tempDeepar, setTempDeepar] = useState<deepar.DeepAR>();

  const [isSelectedImageLoaded, setSelectedImageLoaded] = useState<Boolean>(false)
  const [cameraPermission, setCameraPermission] = useState<CameraState | undefined>(
    CameraState.INACTIVE,
  )
  
  const { t, i18n } = useTranslation();
  const [error, setError] = useState<Error | undefined>(undefined)
  const [selectedMask, setSelectedMask] = useState<string>("")
  const masks = ['1.deepar','2.deepar','3.deepar','4.deepar','5.deepar','6.deepar']
  const appSettingsState = useAppSettings()
  useEffect(() => {
    if (artistState?.artists && getSelectedArtist) {
      const Artist = getSelectedArtist()
      const assets = _.chain(artistState?.artists)
        .filter((artist) => {
          return Artist?.id === artist?.id
          return false
        })
        .first()
        ?.value().assets
      setAssets(assets ?? [])
      const selectedAsset = _.head(assets.filter((asset : Asset) => asset.locale === i18n.resolvedLanguage))
        setSelectedImageLoaded(false)
      setSelectedAsset(selectedAsset)
    }
  }, [artistState, getSelectedArtist])

  useEffect(() => {
    setTimeout(() => {
      setIncreasableNumber(increasableNumber + 1)
    }, 100)
  }, [])

  useEffect(() => {
    setCameraPermission(cameraState)
  }, [cameraState])

  useEffect(() => {
    setFrame({ width, height, originalWidth, originalHeight, frameHeight, frameWidth})
  }, [height, width, originalWidth, originalHeight])

  const webcamRef = React.useRef<Webcam>(null)
  const DeepARComponentRef = React.createRef();

  const assetsWrapperRefs = useRef<{ [key: string]: HTMLDivElement | null }>({})
  const capture = React.useCallback(async (imageSrc, start, end) => {
      start && start()

    // const imageSrc = webcamRef.current?.getScreenshot({
    //   width: originalWidth, //selectedRef!.current!.clientWidth,
    //   height: originalHeight
    // })
    const capturedUrl = window.URL.createObjectURL(Utils.convertBase64ToBlob(imageSrc!))
    const resizedSelectedImage = await resizeImage(selectedRef!.current!, {
      width: originalWidth, //selectedRef!.current!.clientWidth,
      height: originalHeight, //selectedRef!.current!.clientHeight,
      originalWidth,
      originalHeight,
      frameWidth,
      frameHeight
    })

    const selectedUrl = window.URL.createObjectURL(resizedSelectedImage)

    const processedImage = await mergeImages([capturedUrl, selectedUrl])
    const url = window.URL.createObjectURL(Utils.convertBase64ToBlob(processedImage))
      end && end()
      navigate(PageRoutes.Preview.replace(':locale', i18n.resolvedLanguage), { state: { url } })
  }, [webcamRef, navigate, frame, tempDeepar])

  useEffect(() => {
    if (selectedAsset) {
      setFacingMode(
        selectedAsset?.facingmode === FacingMode.ENVIRONMENT
          ? FacingMode.ENVIRONMENT
          : FacingMode.USER,
      )
    }
  }, [selectedAsset])

  //this was for kisok mode cameraType but we removed it beacuse this was not correct place to manage cameraType()
  // useEffect(() => {
  //   const isKioskMode = window.location.hostname.toLowerCase().includes('kiosk');
  //   console.log("Is kiosk mode?", isKioskMode);
  //   if (selectedAsset) {
  //     console.log("Selected Asset Facing Mode:", selectedAsset.facingmode);
  //     if (isKioskMode === true) {
  //       console.log("Kiosk mode detected, setting facing mode to USER");
  //       setFacingMode(FacingMode.USER);
  //     } else {
  //       console.log("Kiosk mode not detected, setting facing mode based on selected asset");
  //       setFacingMode(
  //         selectedAsset?.facingmode === FacingMode.ENVIRONMENT ? FacingMode.ENVIRONMENT : FacingMode.USER,
  //       );
  //     }
  //   }
  // }, [selectedAsset]);

  const switchMask = (maskName: string) => {
    setSelectedMask(maskName);
    DeepARComponentRef.current?.switchEffect(`/deepar/${maskName}`);
    // tempDeepar?.switchEffect(`/deepar/${maskName}`)
  }

  const divHeight: React.CSSProperties = {
    height: window.innerHeight,
  }
  const isAssetLoading =  (!isSelectedImageLoaded)
  const MainView = (
    <>
      <div
        className='padding_view img_preview'
        style={{ position: 'fixed', width: '100%', zIndex: 2, gap: '0' }}
      >
        <div className='header_logo d-block'>
          <div className='team_logo register_header justify-content-between'>
            <div className='back-div'>
              <img
                src='/images/left-arrow.svg'
                alt=''
                onClick={() => {
                  navigate(PageRoutes.Root.replace(':locale', i18n.resolvedLanguage))
                }}
              />
            </div>
          </div>
        </div>
        <div className='desk_width'>
          <div className='mask-wrapper'>
            {masks.map((mask, index) => {
              return <div onClick={() => switchMask(mask)} className={`mask-switch-item ${selectedMask === mask ? 'active' : ''}`} key={`mask_${index}`}>{index + 1}</div>
            })}
          </div>
          <div ref={scrollRef} className='user-box d-flex   bottom-user align-items-center'>
            <div
              className='user_border fixed-user'
              onClick={() => {
                DeepARComponentRef.current?.takePicture('swda');
              }}
            >
              <div ref={centerElementRef} className='user_preview user-shadow capture_button' style={{
                  backgroundColor: isAssetLoading ? '#626060c9' : '#f31111c9',
              }}>
                  {
                      (isAssetLoading) ? (
                          <div style={{
                              marginTop: "5px",
                              marginLeft: "8px"
                          }}>
                              <Spinner animating={true} color={appSettingsState?.appSettings?.app_primary_color}/>
                          </div>
                          ) : (
                          <img
                              src='/images/icon-camera.png'
                              alt=''
                              style={{ height: '100%', width: '100%' }}
                          />
                      )
                  }
                {}
              </div>
            </div>
            { assets.filter(a => a.locale === i18n.resolvedLanguage).map((a, index) => (
              <ArtistSelectCircle
                ref={(ref) => {
                  const id = a.id?.toString()
                  if (id) {
                    assetsWrapperRefs.current[id.toString()] = ref
                  }
                }}
                {...a}
                setSelected={() => {
                  if (selectedAsset?.id !== a.id){
                    setSelectedImageLoaded(false)
                  }
                  setSelectedAsset(a)
                }}
                key={index}
              />
            ))}
          </div>
        </div>
      </div>
    </>
  )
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

  const RenderWebcam = React.useMemo(() => {
    return <Webcam
      audio={false}
      ref={webcamRef}
      style={{ position: 'absolute', zIndex: -1, objectFit: 'cover' }}
      height={frame.height}
      width={frame.width}
      videoConstraints={{
        width: frame.height,
        height: frame.width,
          facingMode: selectedAsset?.facingmode ?? FacingMode.ENVIRONMENT
      }}
      onUserMediaError={(err) => {
        console.error("[onUserMediaError]", err)
        setError(err)
      }
      }
      onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
      onLoad={() => console.log('Webcam Load')}
      screenshotQuality={1}
      imageSmoothing={true}
    />
  }, [selectedAsset])

  //```````````````````````````````````````````````````//
 //-------------Face mask Effect start----------------//
//___________________________________________________//

  const FaceEffect= () => {
    const [deeparState, setDeeparState] = useState();
    const myEffect =  selectedAsset?.fullimage
    const effectUrl = '/storage/'+ myEffect

    const initFunction = async function() {
      if(tempDeepar){
        tempDeepar.shutdown()
      }

      setTimeout(async () => {
        setTempDeepar(await deepar.initialize({
          licenseKey: 'c24979a824bab6b446a205382a06d329d20e890722452a6e432f91176f87bba7365e5f8c6021646e',
          previewElement: document.querySelector('#deepar-div'),
          effect: '/storage/images/FinalVersion.deepar', //unComment that line When both projects run on same IP
          additionalOptions: {
            cameraConfig: {
              // facingMode: 'environment'  // Flip camera(mirror effect) 
            },
          },
        }));
      }, 1000)
      // deepAR.backgroundReplacement(true,"/storage/image/image1.png")
    }

    useEffect(() => {
        initFunction()
    },[])
    
    return ( <>
      <div className='preview_img-user d-flex justify-content-center' id='deepar-div' style={{height: "100vh"}}>
      </div>
      <img
          src={'/images/T269eGDpta2qBGL5beZO52Vl47X5tyufwqZCmLf3.png'}
          style={{ height: frame.height, width: frame.width, position: 'absolute', top: 0, zIndex: 0}}
          loading='eager'
        />
      </>
    );
  }

  let component = NoPermissionView
  if (cameraPermission === CameraState.ACTIVE) {
    component = (<>
      <div
        className='preview_img-user d-flex justify-content-center'
        style={{ position: 'absolute', zIndex: 2, objectFit: 'cover' }}
      >
        <img
          ref={selectedRef}
          // src={Utils.getImagePath(selectedAsset?.fullimage)}
          src={`/images/camera1.png`}
          style={{ height: frame.height, width: frame.width }}
          onLoad={() => setSelectedImageLoaded(true)}
          loading='eager'
        />
      </div>
      {MainView}
    </>)
  } else if (cameraPermission === CameraState.CHECKING) {
    component = <SplashPage isAnimating={true} label={t('loading.camera_state')} color={'white'} logo={appSettingsState.appSettings?.main_logo} />
  } else {
    component = NoPermissionView
  }
  return (
    <>
      <div className='live_scroll' style={divHeight}>
        {component}
        <DeepARComponent ref={DeepARComponentRef} sendImage={(res) => {
          capture(res, () => {
              setSelectedImageLoaded(false)
          }, () => {
              setSelectedImageLoaded(true)
          })
        }} />
        {FaceEffect()}
      </div>
    </>
  )
}
export default withArtists(LiveViewPage)
