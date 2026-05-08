import React, { useEffect, useRef, useState } from 'react';
import { FunFactors, PageRoutes } from "../models/RootEnum";
import { useLocation, useNavigate } from "react-router-dom";
import { deviceOsType } from '../hooks/useDeviceType';
import { useTranslation } from 'react-i18next';
import LogoHeader from '../components/common/LogoHeader';
import { Locals } from '../helpers/Storage';
import { useAppSettings } from '../hooks/useAppSettings';
import DownloadIcon from '../components/icons/DownloadIcon';
import ShareIcon from '../components/icons/ShareIcon';
import * as ApiContants from './../Apis/ApiConstants';
import { getSendImageDataMethod } from '../redux/action/Action';
import { useDispatch } from 'react-redux';
import { toast } from 'react-toastify';
import { Spinner } from '../components/common/Spinner';
import { useCloudinary } from "../context/CloudinaryContext";
import { PrinterSettingApi, QrApi } from '../Apis/PROXClient';
import { IS_KIOSK_MODE } from '../helpers/constants';
import { useSocket } from '../context/Socketcontext';
import { use } from 'i18next';
import TagManager from 'react-gtm-module';
import SEOTitle from '../components/SEOTitle';

export const ThankYouPage = () => {
    const navigate = useNavigate();
    const { state } = useLocation();
    const { t, i18n } = useTranslation();
    const { appSettings } = useAppSettings();
    const [isUploading, setUploading] = useState(true);
    const { isIOS } = deviceOsType();
    const [image, setImage] = useState<string>("/images/folder-ios.png");
    const [sharePageUrl, setSharePageUrl] = useState('');
    const [mediaObject, setMediaObject] = useState('');
    const [mediaUrl, setMediaUrl] = useState('');
    const [uploadingIssue, setUploadingIssue] = useState('');
    const dispatch: any = useDispatch(); 
    const { uploadResponses } = useCloudinary();
    const [qrUrl, setQrUrl] = useState(null);
    const [showQr, setShowQr] = useState(false);
    const [qrLoading, setQrLoading] = useState(false);
    const [showButton, setShowButton] = useState(true);
    const [showQrCode, setShowQrCode] = useState(false);
    const [retryFormData, setRetryFormData] = useState<FormData | null>(null);
    const [isPrintSubmitting, setIsPrintSubmitting] = useState(false);
    const isKioskMode = IS_KIOSK_MODE;
    const withPhotoImage = appSettings?.funfactor_with_photo_image || '/front/assets/img/with_photo.png';
    const withFilterImage = appSettings?.funfactor_with_filter_image || '/front/assets/img/with_filter.png';
    const standard_background = localStorage.getItem('standard_background');
    const video_reel = localStorage.getItem('video_reel');
    const captureUrl = state?.capturedUrl;
    const stats = state?.payload;
    const KIOSK_IDLE_TIMEOUT = parseInt(appSettings?.splash_thankyou_page_time) * 1000 ; 
    // console.log({appSettings});
    const { socket, connected, remainingCapacity, printerStatus, boothName, printerName } = useSocket(); 
    const [printerDetails, setPrinterDetails] = useState<any>({});
    const isPrintAutomated = connected && remainingCapacity > 0 && mediaObject?.content_url && printerStatus.toLowerCase() === 'ready' &&  printerDetails.print_module_active === true && printerDetails.automation_enabled === false;

    useEffect(() => {
        if (!boothName || !printerName) return;

        PrinterSettingApi.getPrinterSettingsValue(boothName, printerName)
            .then((res) => {
                setPrinterDetails(res.data.data);
            })
            .catch((err) => {
            console.error("Failed to load overlay image URL", err);
            });
    }, [boothName, printerName]);


    useEffect(() => {
        if (mediaObject?.name) {
            const newSharePageUrl = `${ApiContants.GUESTCAM_SHARE_PAGE_URL}/${ApiContants.GUESTCAM_CLIENT_NAME}/${ApiContants.GUESTCAM_EVENT_NAME}/${mediaObject?.name}`;
            setSharePageUrl(newSharePageUrl);
            localStorage.setItem('sharePageUrl', newSharePageUrl);  // Store sharePageUrl in localStorage
        }

        if (mediaObject?.content_url) {
            const newMediaUrl = mediaObject.content_url.replace('/upload', `/upload/fl_attachment:${mediaObject?.name}`);
            setMediaUrl(newMediaUrl);
            localStorage.setItem('mediaUrl', newMediaUrl);  // Store mediaUrl in localStorage
        } else {
            setMediaUrl('');
            setSharePageUrl('');
        }
    }, [mediaObject]);
    

    useEffect(() => {
        setImage(isIOS ? '/front/assets/img/folder-ios.png' : '/front/assets/img/folder.png');
    }, [isIOS]);

    useEffect(() => {
        if(!captureUrl){
            navigate(PageRoutes.FunFactor);
            return;
        }
        // Check if the flag exists in localStorage to prevent rerun
        const hasRunBefore = localStorage.getItem('effectRanOnce');
 
        if (!hasRunBefore && captureUrl) {
            // const blob = state.blob;
            const capturedUrl = captureUrl;
            const sendImage = state.sendImage;
            //console.log('inside thankyou page', capturedUrl);

            let filter_mode = localStorage.getItem('filter_mode') || '';
            let latestUpload = null;
            //console.log({latestUpload});
            if (filter_mode == 'true') {
                //console.log('filter_mode found');
                latestUpload = null;
                localStorage.setItem('filter_mode', 'false');
            } 
            else if (standard_background == 'true') {
                //console.log('standard_background is true');
                latestUpload = null;
            } 
            else if (video_reel == 'true') {
                //console.log('video_reel is true');
                latestUpload = null;
            } 
            else {
                //console.log('no filter_mode found');
                latestUpload = uploadResponses.length > 0
                ? uploadResponses[uploadResponses.length - 1]
                : null;
            }
            //console.log('now gettig out from filter_mode');

            //   const latestUpload = uploadResponses.length > 0
            //     ? uploadResponses[uploadResponses.length - 1]
            //     : null;
            // useEffect(() => {
            //     if (uploadResponses.length > 0) {
            //         setLatestUpload(uploadResponses[uploadResponses.length - 1]);
            //     } else {
            //         setLatestUpload(null); // <-- Reset case
            //     }
            // }, [uploadResponses]);
            //console.log('uploadResponses:', uploadResponses);
            //console.log('latestUpload:', latestUpload);

            try {
                // Process blob and create new File object
                // const typeArray = blob.type.split("/");
                // const filename = "captured." + (typeArray[1] ?? 'png');
                // const newFile = new File([blob], filename, { type: blob.type || 'image/png' });
                
                const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA) || '{}');
                const event_id = registration_data?.event_id ?? '';
                const mail_recipient_id = registration_data?.id ?? '';

                const formdata = new FormData();
                // formdata.append('file', newFile);
                formdata.append('mail_recipient_id', mail_recipient_id);
                formdata.append('event_id', event_id);
                // formdata.append('final_secure_url', sendImage);
                //console.log('sendImage:', sendImage);

                let file;
                let filetype;
                if(sendImage && sendImage?.type === 'image/png'){
                    file = new File([sendImage], 'final_image.png', { type: sendImage.type || 'image/png' });
                    filetype = 'image';
                }else{
                    
                    file = new File([sendImage], 'final_image.mp4', { type: sendImage.type || 'video/mp4' });
                    filetype = 'video';
                }

                // const file = new File([sendImage], 'final_image.png', { type: sendImage.type || 'image/png' });
                //console.log('final_secure_url file:', file);
                //console.log('file size:', file.size);
                //console.log('file type:', file.type);
                formdata.append('final_secure_url', file);
                formdata.append('secure_url', latestUpload?.secure_url || '');
                formdata.append('public_id', latestUpload?.public_id || '');
                formdata.append('height', latestUpload?.height || '');
                formdata.append('width', latestUpload?.width || '');
                formdata.append('bytes', latestUpload?.bytes || '');
                formdata.append('width', latestUpload?.width || '');
                formdata.append('resource_type', latestUpload?.resource_type || filetype);
                formdata.append('filter_mode', stats?.filter_mode || '');
                formdata.append('camera_type', stats?.camera_type || '');
                formdata.append('hand_type', stats?.hand_type || '');
                formdata.append('team_id', stats?.team_id || '');
                formdata.append('team_name', stats?.team_name || '');
                formdata.append('background_id', stats?.background_id || '');
                formdata.append('media_name', stats?.media_name || '');
                formdata.append('media_id', stats?.media_id || '');
                formdata.append('filter_name', stats?.filter_name || '');
                formdata.append('ai_background', stats?.ai_background || '');
                formdata.append('standard_background', stats?.standard_background || '');
                // formdata.append('is_kiosk_mode', stats?.is_kiosk_mode || '');
                formdata.append('is_kiosk_mode', stats?.is_kiosk_mode ? '1' : '0');
                // console.log('we are sending formdata to backend(mediaObject)', formdata);
                // for (let [key, value] of formdata.entries()) {
                //     console.log(`${key}:`, value);
                // }

                // Store formdata for retry
                setRetryFormData(formdata);

                // Function to handle the upload
                const handleImageUpload = (formdata: FormData) => {
                  console.info('client-media api called from Thankyou page');
                  dispatch(getSendImageDataMethod(formdata))
                    .then((_response) => {
                      setUploading(false);
                      const mediaObjectRes = _response?.data;
                      //console.log('Response from getSendImageDataMethod:', _response);
                      //console.log("client media pass");
                      setMediaObject(mediaObjectRes);
                      setShowQrCode(true);
                        TagManager.dataLayer({
                            dataLayer: {
                                event: 'total_images_captured',
                                label: 'Image Captured Success Event.',
                            }
                        });
                    })
                    .catch((error) => {
                      console.error('Error occurred during dispatch:', error);
                      setUploading(false);
                      
                      const errorMessage = _.get(error, 'response.data.data.image', 'Something went wrong, please try again');
                      
                      toast(t('preview.uploading') + ' ' + errorMessage);
                      
                      setUploadingIssue(errorMessage);
                      localStorage.setItem('uploadingIssue', errorMessage);
                    });
                };

                // Call the function
                handleImageUpload(formdata);

                // Set flag in localStorage after first run
                localStorage.setItem('effectRanOnce', 'true');

            } catch (e) {
                console.error('Error occurred during processing:', e);
                setUploading(true);
                toast('Something went wrong, please try again');
            }
        }
        else{
            //On page refresh set url
            const sharePageUrl = localStorage.getItem('sharePageUrl') ?? '';
            const mediaUrl = localStorage.getItem('mediaUrl') ?? '';
            const uploadingIssue = localStorage.getItem('uploadingIssue') ?? '';
            if(sharePageUrl != "" && mediaUrl != ""){
                 setUploading(false);
            }
            setSharePageUrl(sharePageUrl);
            setMediaUrl(mediaUrl);
            setUploadingIssue(uploadingIssue);
        }

    }, [captureUrl]); // Runs only when state.blob is initially set now capturedUrl


    const handleRetry = () => {
        if (retryFormData) {
            setUploading(true);
            setUploadingIssue('');
            console.info('client-media api called from Thankyou page (retry)');
            dispatch(getSendImageDataMethod(retryFormData))
                .then((_response) => {
                    setUploading(false);
                    const mediaObjectRes = _response?.data;
                    setMediaObject(mediaObjectRes);
                    setShowQrCode(true);
                    TagManager.dataLayer({
                        dataLayer: {
                            event: 'total_images_captured',
                            label: 'Image Captured Success Event.',
                        }
                    });
                })
                .catch((error) => {
                    setUploading(false);
                    const errorMessage = _.get(error, 'response.data.data.image', 'Something went wrong, please try again');
                    toast(t('preview.uploading') + ' ' + errorMessage);
                    setUploadingIssue(errorMessage);
                    localStorage.setItem('uploadingIssue', errorMessage);
                });
        }
    };

    const handleFunFactor = (factor: string) => {
        localStorage.setItem(Locals.FUN_FACTOR, factor);
        if (isKioskMode) {
            navigate(PageRoutes.Language, { replace: true });
            localStorage.clear();
        } else {
            if (factor === FunFactors.PHOTO && appSettings?.app_team_enabled === "1") {
                //console.log('Navigating to TEAM page');
                navigate(PageRoutes.TEAM, { replace: true });
            } else {
                //console.log('Navigating to REGISTRATION page');
                navigate(PageRoutes.Registration, { replace: true });
            }
        }
    };

    const handleClick = async (idOrName) => {
        //console.log({mediaObject});
        setQrLoading(true);
        if (!idOrName){
            console.error("Missing ID for QR generation");
            idOrName = mediaObject?.name || "";
        };
        try {
            const res = await QrApi.generateQr(idOrName);
            const data = res.data; 
            if (data.data.success && data.data.qr_url) {
                setQrUrl(data.data.qr_url);
                setShowQr(true);
                setQrLoading(false);
            } else {
                console.error("QR generation failed:", data);
                setQrLoading(false);
            }
        } catch (error) {
            console.error("QR generation error:", error);
            setQrLoading(false);
        }
    };

    useEffect(() => {
        if (!isKioskMode) return;

        if(location.pathname === PageRoutes.ThankYou && qrUrl){
            const timeoutId = setTimeout(() => {
                localStorage.clear();
                navigate(PageRoutes.Language, { replace: true });
            }, KIOSK_IDLE_TIMEOUT);
            return () => clearTimeout(timeoutId);
        }

    }, [isKioskMode, navigate, qrUrl]);

    useEffect(() => {
        if (showQrCode) {
            handleClick(state?.imageName || "");
        }
    }, [showQrCode]);
    useEffect(() => {
        //console.log({ remainingCapacity });
    });

    useEffect(() => {
        const handlePrintResult = (result: any) => {
            const printCompleted = result?.printingDone === true;
            const failed =
                result?.ok === false ||
                result?.success === false ||
                ['FAILED', 'ERROR', 'OUT_OF_PAPER', 'OFFLINE'].includes(String(result?.status || '').toUpperCase());

            if (printCompleted) {
                setIsPrintSubmitting(false);
                setShowButton(false);
                return;
            }

            if (failed) {
                setIsPrintSubmitting(false);
                setShowButton(true);
                return;
            }

            setIsPrintSubmitting(false);
            setShowButton(false);
        };

        const handleSocketError = () => {
            setIsPrintSubmitting(false);
            setShowButton(true);
        };

        socket.on('print_result', handlePrintResult);
        socket.on('error', handleSocketError);

        return () => {
            socket.off('print_result', handlePrintResult);
            socket.off('error', handleSocketError);
        };
    }, [socket]);

    const handlePrint = () => {
        if (isPrintSubmitting) return;
        setIsPrintSubmitting(true);
        socket.emit("print_image", {
            imageUrl: mediaObject?.content_url || "",
        });
    };

    useEffect(() => {
        if (!isKioskMode) return;
        if (connected && 
            mediaObject?.content_url && 
            printerStatus.toLowerCase() === 'ready' && 
            remainingCapacity > 0 &&  
            printerDetails.automation_enabled === true && 
            printerDetails.print_module_active === true
        ) {
            handlePrint();
        }
    }, [isKioskMode, connected, mediaObject, printerStatus, remainingCapacity, printerDetails]);
    
    return (
        <section className="proximus-section bg-overlay">
                <SEOTitle title="Thank you" />
            <div className="container">
                <LogoHeader />
                <div className="upload-section">
                    <div className="upload-content-div">
                       
                            {isKioskMode ? (
                                 <p className="upload-content text-center">
                                    {t('choose_bg.scan_qr')}
                                  </p>
                            ) : (
                                <p className="upload-content text-center">
                                    {t('thankyou.title')}
                                </p>
                            )}
                      
                    </div>
                    {!isUploading ? (
                        <div className=" thankyou-page">
                        {uploadingIssue ? (
                            <div className="d-flex justify-content-center ">
                                {/* <p className="cate-img text-danger">{uploadingIssue}</p> */}
                                <button 
                                    onClick={handleRetry}
                                    className="main-btn secondary-btn"
                                    style={{
                                        cursor: 'pointer',
                                        marginTop: '10px'
                                    }}
                                >
                                    {t('thankyou.retry_button')}
                                </button>
                            </div>
                        ) : (
                            <>
                        {isKioskMode ? (
                            <>
                               {showQr && (
                                    <div
                                        className="text-center pt-3"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        <img src={qrUrl} alt="QR Code" className="mx-auto qr-code p-2 bg-white d-block" />
                                    </div>
                                )}
                                {isPrintAutomated && showButton && (
                                    <div className='d-flex justify-content-center'>
                                        <button
                                        type='button'
                                        onClick={handlePrint}
                                        className="main-btn secondary-btn"
                                        disabled={isPrintSubmitting}
                                        style={{
                                            cursor: isPrintSubmitting ? 'not-allowed' : 'pointer',
                                            marginTop: '10px'
                                        }}>
                                            {isPrintSubmitting ? 'Printing...' : 'Print'}
                                        </button>
                                    </div>
                                 )}
                                 {qrLoading && (
                                    <div className="text-center pt-3">
                                        <Spinner animating={true} color="#fff" height="30" />
                                    </div>
                                )}
                            </>
                        ) : ( 
                            <>
                              <div className="share-icon-div">
                                    <div className="icon-wrapper text-center">
                                        <a href={mediaUrl} target="_blank" rel="noopener noreferrer">
                                            <DownloadIcon />
                                            <p className="share-text">{t('thankyou.download')}</p>
                                        </a>
                                    </div>
                                    <div className="icon-wrapper text-center">
                                        <a href={sharePageUrl} target="_blank" rel="noopener noreferrer">
                                            <ShareIcon />
                                            <p className="share-text">{t('thankyou.share')}</p>
                                        </a>
                                    </div>
                                </div>
                            </>
                        )}
                            </>
                        )}
                        </div>
                    ) : (
                        <div className="text-center">
                            <Spinner animating color="#fff" height="30" />
                            {/* <p className="cate-img">{'Uploading...'}</p> */}
                        </div>
                    )}
                </div>
            </div>
            <div className="category-section mt-0 upload-category">
                {!isKioskMode && (
                    <div className="cate-div" onClick={() => handleFunFactor(FunFactors.FILTER)}>
                        <a className="cate-img">
                            <img
                                src={withFilterImage}
                                alt=""
                                className="img-fluid category-img"
                            />
                        </a>
                        <a className="main-btn secondary-btn up-btn" style={{ minWidth: '150px' }}>
                            {t('funfactor.with_filter')}
                        </a>
                    </div>
                )}
                <div className="cate-div" onClick={() => handleFunFactor(FunFactors.PHOTO)}>
                    <a className="cate-img">
                        <img
                            src={withPhotoImage}
                            alt=""
                            className="img-fluid category-img"
                        />
                    </a>

                    <a className="main-btn secondary-btn up-btn" style={{ minWidth: '150px' }}>
                        {t('funfactor.with_photo')}
                    </a>
                </div>
            </div>
        </section>
    );
};
