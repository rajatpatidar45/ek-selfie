import React, { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { type TranslationState, withAppSettigs } from '../HOC/withAppSettings'
import { type CameraProps, CameraStatus } from '../hooks/useCamera'
import { withCameraPermission } from '../HOC/withCameraPermission'
import { deviceType } from '../hooks/useDeviceType'
import { MobileSupportOnly, SplashPage } from './SplashPage'
import { CameraTypes } from '../models/RootEnum'
import { IS_KIOSK_MODE, PRINTER_NOT_AVAILABLE_SCREEN, PRINTER_PASSCODE } from '../helpers/constants'
import { Locals } from '../helpers/Storage'
import { getAppSettingsAsync } from '../services/appSettingService'
import { SplashScreen } from '../components/SplashScreen'
import { useSplashUi } from '../context/SplashUiContext'
import { useSocket } from '../context/Socketcontext'
import { use } from 'i18next'
import { Loader } from '../components/common/Loader'
import { Spinner } from '../components/common/Spinner'

export async function isStableIOS(): Promise<boolean> {
	const ua = navigator.userAgent || "";
	// console.log(`User Agent: ${ua}`);
	const settings = await getAppSettingsAsync();
	const isIPhone = /iPhone|iPod/.test(ua);
	const isIPad = /iPad/.test(ua) || 
		(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	const isIOS = isIPhone || isIPad;
	if (!isIOS) return false;
	let match = ua.match(/OS (\d+)_/);
	if (match) {
		const version = parseInt(match[1], 10);
		// console.log(`iOS Version (OS pattern): ${version}`);
		if (isIPhone) {
			return version >= settings.ios_version;
		}
		return version >= settings.ipad_version;
	}
	match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		// console.log(`iOS/iPadOS Version (Version pattern): ${version}`);
		if (isIPhone) {
			return version >= settings.ios_version;
		}
		return version >= settings.ipad_version;
	}
	if (isIPad && !match) {
		console.log('iPadOS detected (via MacIntel with touch) but version unknown - blocking for safety');
		return false;
	}

	// console.log('iOS/iPadOS Version: Could not detect');
	return false;
}

export async function isStableAndroidAsync(): Promise<boolean> {
	const settings = await getAppSettingsAsync();
	const ua = navigator.userAgent || "";
	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;
	const isTablet = !/Mobile/.test(ua) && /Android/.test(ua);

	try {
		if ('userAgentData' in navigator) {
			const uaData = (navigator as any).userAgentData;
			
			if (uaData && typeof uaData.getHighEntropyValues === 'function') {
				const hints = await uaData.getHighEntropyValues(['platformVersion', 'model']);
				
				if (hints.platformVersion) {
					const version = parseInt(hints.platformVersion.split('.')[0], 10);
					if (hints.model) {
					}
					return version >= settings.android_version;
				}
			}
		}
	} catch (error) {
		console.warn('Client Hints API failed:', error);
	}
	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		// console.log(`Android Version (UA String): ${version}`);
		return version >= settings.android_version;
	}
	// console.log('Android Version: Could not detect');
	return false;
}

export async function isStableAndroid(): Promise<boolean> {
	const settings = await getAppSettingsAsync();
	const ua = navigator.userAgent || "";
	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;
	const isTablet = !/Mobile/.test(ua) && /Android/.test(ua);
	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (!match) return false;
	const version = parseInt(match[1], 10);
	return version >= settings.android_version;
}

function isDesktopDevice(): boolean {
	const ua = navigator.userAgent || "";
	const hasDesktopOS = /Windows NT|Macintosh|Linux x86_64|X11/.test(ua) && 
		!/Android|Mobile|Tablet|iPhone|iPad|iPod/.test(ua);
	const hasNoTouch = navigator.maxTouchPoints <= 1 && !('ontouchstart' in window);
	const hasLargeScreen = window.innerWidth >= 1024 && window.innerHeight >= 768;
	return (hasDesktopOS && hasNoTouch) || (hasLargeScreen && hasNoTouch && !('ontouchstart' in window));
}

const Layout = ({
	cameraStatus,
	settingLoading,
	translationLoading,
	translations,
	appSettings,
	translation,
}: CameraProps & AppServiceState & TranslationState) => {

	const [label, setLabel] 	= useState<string>('Loader...')
	const [loading, setLoading] = useState<boolean>(true)
	const [showLandscapePrevented, setLandscapePrevented] = useState<boolean>(true)
	const [showIOSWarning, setShowIOSWarning] = useState<boolean>(false)
	const [detectedVersion, setDetectedVersion] = useState<string>('Unknown')
	const cameraType = localStorage.getItem(Locals.CAMERA_TYPE)
	const [deviceTypeDetected, setDeviceTypeDetected] = useState<string>('Unknown')
	const [openPrinterSetting, setOpenPrinterSetting] = useState<boolean>(false)
	const [printerPasscodeInput, setPrinterPasscodeInput] = useState<string>('')
	const [isPrinterPasscodeVerified, setIsPrinterPasscodeVerified] = useState<boolean>(false)
	const [printerPasscodeError, setPrinterPasscodeError] = useState<string>('')


	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();
	const settings = appSettings;
	const isKioskMode = IS_KIOSK_MODE;
	const { processing, modalOpen } = useSplashUi();
	const reDirectTime = (settings?.splash_default_time ?? 60) * 1000; // default to 60 seconds
	const { socket, connected, printerStatus, remainingCapacity } = useSocket();
	const normalizedPrinterStatus = String(printerStatus || '').toUpperCase()
	const isPrinterUnavailable = isKioskMode && PRINTER_NOT_AVAILABLE_SCREEN && (!connected || normalizedPrinterStatus === '' || normalizedPrinterStatus === 'OFFLINE' || normalizedPrinterStatus === 'ERROR')

	useEffect(() => {
		if (!openPrinterSetting) {
			setPrinterPasscodeInput('')
			setIsPrinterPasscodeVerified(false)
			setPrinterPasscodeError('')
		}
	}, [openPrinterSetting])

	const handlePasscodeSubmit = () => {
		const expectedPasscode = PRINTER_PASSCODE;
		const enteredPasscode = printerPasscodeInput.trim()

		if (!expectedPasscode) {
			setIsPrinterPasscodeVerified(false)
			setPrinterPasscodeError('Passcode is not configured.')
			return
		}

		if (enteredPasscode === expectedPasscode) {
			setIsPrinterPasscodeVerified(true)
			setPrinterPasscodeError('')
			return
		}

		setIsPrinterPasscodeVerified(false)
		setPrinterPasscodeError('Invalid passcode.')
	}

	const handleResetPrinterCount = () => {
		const defaultPrinterCount = 400
		const diffToReset = defaultPrinterCount - Number(remainingCapacity || 0)
		if (diffToReset > 0) {
			socket.emit('reset_printer_count', { count: diffToReset })
		}
		setOpenPrinterSetting(false);
	}

	const handleRetrySocketConnection = () => {
		if (!isKioskMode) return;
		setLoading(true)
		socket.discover().then(() => {
			socket.connect();
		}).catch((error) => {
			setLoading(false)
			console.error('Error during socket rediscovery:', error);
		}).finally(() => {
			setLoading(false);
		});
	}

	useEffect(() => {
		let intervalId: number | null = null;
		if (!connected) {
			intervalId = window.setInterval(() => {
				handleRetrySocketConnection();
			}, 10000);
		}
		return () => {
			if (intervalId !== null) {
				window.clearInterval(intervalId);
			}
		};
	}, [connected, isKioskMode]);

	useEffect(() => {
		const checkMobileStability = async () => {
			try {
				if (isKioskMode) {
					setShowIOSWarning(false);
					return;
				}
				const ua = navigator.userAgent || "";
				if (isDesktopDevice()) {
					// console.log('Desktop device detected - skipping mobile OS check');
					console.log(`Screen: ${window.innerWidth}x${window.innerHeight}, Touch points: ${navigator.maxTouchPoints}`);
					return;
				}
				
				const isIPhone = /iPhone|iPod/.test(ua);
				const isIPad = /iPad/.test(ua) || 
					(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
				const isIOS = isIPhone || isIPad;
				const isAndroid = /Android/.test(ua);
				const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
				if (!isIOS && !isAndroid) {
					console.log('Not a mobile device - skipping OS version check');
					return;
				}
				
				let isStable = false;
				let currentVersion = 'Unknown';
				let detectedDeviceType = 'Unknown';
				
				if (isIOS) {
					let match = ua.match(/OS (\d+)_(\d+)?/);
					if (match) {
						currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
					} else {
						match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
						if (match) {
							currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
						} else if (isIPad) {
							currentVersion = 'Unknown';
						}
					}
					isStable = await isStableIOS();
					detectedDeviceType = isIPad ? 'iPadOS' : 'iOS';
					// console.log(`isStableIOS/iPadOS: ${isStable}, Version: ${currentVersion}`);
					setDetectedVersion(currentVersion);
					setDeviceTypeDetected(detectedDeviceType);
				} else if (isAndroid) {
					try {
						if ('userAgentData' in navigator) {
							const uaData = (navigator as any).userAgentData;
							
							if (uaData && typeof uaData.getHighEntropyValues === 'function') {
								const hints = await uaData.getHighEntropyValues(['platformVersion']);
								
								if (hints.platformVersion) {
									currentVersion = hints.platformVersion;
								}
							}
						}
					} catch (error) {
						console.warn('Client Hints API failed for version:', error);
					}
					
					if (currentVersion === 'Unknown') {
						const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
						if (match) {
							currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
						}
					}
					try {
						isStable = await isStableAndroidAsync();
						detectedDeviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
					} catch (error) {
						console.error('Async stability check failed:', error);
						isStable = await isStableAndroid();
						detectedDeviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
						// console.log(`isStableAndroid ${detectedDeviceType} (sync fallback): ${isStable}, Version: ${currentVersion}`);
					}
					
					setDetectedVersion(currentVersion);
					setDeviceTypeDetected(detectedDeviceType);
				}
				
				if ((isIOS || isAndroid) && !isStable) {
					setShowIOSWarning(true);
				}
			} catch (error) {
				console.error('Mobile stability check failed:', error);
			}
		};

		checkMobileStability();
	}, []);

	useEffect(() => {
		if (cameraStatus === CameraStatus.CHECKING) {
			setLabel(t('loading.camera_permission'))
		} else if (cameraStatus === CameraStatus.HAS_NO_CAMERA) {
			setLabel(t('loading.no_camera_on_device'))
		} else if (settingLoading) {
			setLabel(t('loading.loading_settings'))
		} else if (translationLoading) {
			setLabel(t('loading.loading_translation'))
		}
		const isCameraChecking = cameraStatus === CameraStatus.CHECKING
		const isSettingLoading = settingLoading ?? true
		const isTransLoading = translationLoading ?? true
		const isLoading = isCameraChecking || isSettingLoading || isTransLoading

		setLoading(isLoading)

	}, [cameraStatus, settingLoading, translationLoading, t])

	useEffect(() => {

		const isKioskMode = IS_KIOSK_MODE
		const isSelfie = cameraType === CameraTypes.SELFIE && location.pathname === '/shoot-reel' && !isKioskMode;

		if(location.pathname === '/selfie' || isSelfie){
			setLandscapePrevented(false)
		}else{
			setLandscapePrevented(true)
		}
	}, [location]);

	const NoPrinterComponent = (
		<div className='print-page'>
			<div className="text-center not-available">
				<div className='d-block'>
					<h5 >Printer is not available...</h5>
				</div>
				<div className='prompt-btn-wrapper mt-2'>
					<button onClick={() => handleRetrySocketConnection()} className='main-btn confirm-btn'> 
						<span className='me-2'>Retry</span> 
						{loading ? <Spinner animating={true} color={'white'} /> : ''}
					</button>
				</div>
			</div>
		</div>
	)

	const NoCameraComponent = (
		<SplashPage
			isAnimating={true}
			label={label}
			color={cameraStatus === CameraStatus.HAS_NO_CAMERA ? 'red' : appSettings?.button_text_color ?? "#fff"}
			logo={appSettings?.main_logo}
		/>
	)

	if (showIOSWarning && !isKioskMode) {
		const ua = navigator.userAgent || "";
		const isIPhone = /iPhone|iPod/.test(ua);
		const isIPad = /iPad/.test(ua) || 
			(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
		const isIOS = isIPhone || isIPad;
		const isAndroid = /Android/.test(ua);
		const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
		
		let displayDeviceType = 'Mobile';
		if (isIOS) {
			displayDeviceType = isIPad ? 'iPadOS' : 'iOS';
		} else if (isAndroid) {
			displayDeviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
		}
		
		return (
			<main className="wearing-page">
				<div className="main-container">
					<div className="header-section">
						<div className="logo-container">
							<img src={`/front/assets/img/error-header-logo2.png`} className="" alt="" />
						</div>
					</div>
					<div className="content-section">
						<div className="warning-icon">
							<img src={settings?.device_restriction_logo} className="img-fluid" alt="" />
						</div>
						<h1 className="error-title">{settings?.device_restriction_heading}</h1>
						<p className="error-message">
							{settings?.device_restriction_sub_heading}
						</p>
					</div>
					<div className="flag-footer">
						<div className="flag-black"></div>
						<div className="flag-yellow"></div>
						<div className="flag-red"></div>
					</div>
				</div>
			</main>
		);
	}

	return (
		<> 
			<SplashScreen reDirectTime={reDirectTime} processing={processing} modalOpen={modalOpen} />
			{isPrinterUnavailable &&
				NoPrinterComponent
			}
				<>
					{isKioskMode && connected && 
					<div className=''>
						Status : {printerStatus} |
						Remaining capacity : {remainingCapacity} |
						<button onClick={() => setOpenPrinterSetting(true)} className='border-0 bg-body px-2'>
							<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="20" height="20" x="0" y="0" viewBox="0 0 24 24" xml:space="preserve"><g><path d="m22.683 9.394-1.88-.239a9.45 9.45 0 0 0-.569-1.374l1.161-1.495a1.486 1.486 0 0 0-.122-1.979l-1.575-1.575a1.49 1.49 0 0 0-1.985-.127L16.22 3.766a9.416 9.416 0 0 0-1.375-.569l-.239-1.877A1.498 1.498 0 0 0 13.12 0h-2.24c-.757 0-1.396.567-1.486 1.317l-.239 1.88a9.307 9.307 0 0 0-1.375.569L6.286 2.605a1.488 1.488 0 0 0-1.979.122L2.732 4.301a1.49 1.49 0 0 0-.127 1.986l1.161 1.494a9.34 9.34 0 0 0-.569 1.374l-1.877.239C.567 9.484 0 10.123 0 10.88v2.24c0 .757.567 1.396 1.317 1.486l1.88.239c.155.477.346.937.569 1.374l-1.161 1.495a1.486 1.486 0 0 0 .122 1.979l1.575 1.575a1.492 1.492 0 0 0 1.985.126l1.494-1.161c.437.224.897.415 1.374.569l.239 1.876c.09.755.729 1.322 1.486 1.322h2.24c.757 0 1.396-.567 1.486-1.317l.239-1.88a9.45 9.45 0 0 0 1.374-.569l1.495 1.161c.605.47 1.459.415 1.979-.122l1.575-1.575a1.49 1.49 0 0 0 .127-1.985l-1.161-1.494c.224-.437.415-.897.569-1.374l1.876-.239a1.498 1.498 0 0 0 1.32-1.486v-2.24a1.496 1.496 0 0 0-1.316-1.486zM12 17c-2.757 0-5-2.243-5-5s2.243-5 5-5 5 2.243 5 5-2.243 5-5 5z" fill="#000000" opacity="1" data-original="#000000"></path></g></svg>
						</button>
					</div>}
						<div 
						id={`landscape-screen`}
						className={`${showLandscapePrevented ? 'active' : 'inactive'} `} 
						style={{
							display: !showLandscapePrevented ? 'none' : ''
						}}
					>
						<h5>This app works only on mobile and tablet devices</h5>
						{/* {!showLandscapePrevented && 'landscape notice'} */}
						<p>Please go back to portrait mode for the best experience.</p>
					</div>

					{loading ? (
						NoCameraComponent
					) : (
							<Outlet
								context={{
									cameraStatus,
									settingLoading,
									translationLoading,
									translations,
									appSettings,
									translation,
								}}
							/>
						)
					}
				</>
			{/* // } */}
			{openPrinterSetting && (
				<div className='prompt-overlay'>
				<div  className='prompt-modal m-0'  style={{position: 'fixed', top: '50%', left: '50%', transform: 'translate(-50%, -50%)'}}>
					{!isPrinterPasscodeVerified &&(
						<div>
							<h5 className='prompt-title text-center'>Enter Printer Passcode</h5>
							<div className='d-block'>
							<input
								type="number"
								value={printerPasscodeInput}
								onChange={(e) => setPrinterPasscodeInput(e.target.value)}
								className='prompt-input'
							/>
							{printerPasscodeError && (
								<p style={{ color: 'red'}} className='pb-2'>{printerPasscodeError}</p>
							)}
							</div>
							<div className='prompt-btn-wrapper mt-2'>
							<button onClick={handlePasscodeSubmit} className='main-btn confirm-btn'>Submit</button>
							
						</div>
						</div>
					)}
					{isPrinterPasscodeVerified && (
                        // <button onClick={handleResetPrinterCount} style={{padding: '5px'}}>Reset printer count</button>
						<div>
							<p className='prompt-title p-0 text-center'>You are going to reset printer capacity.</p>
            				<div className='prompt-btn-wrapper mt-2'>
							<button type="submit" id="submitBtn" className='main-btn confirm-btn' onClick={handleResetPrinterCount}>
                                <span className="btn-text">Reset Capacity</span>
                                <span className="loader d-none" ></span>
                            </button>
							</div>
						</div>
                    )}
					<button onClick={() => setOpenPrinterSetting(false)} style={{padding: '5px'}} className='close-btn'>✕</button>
				</div>
				</div>
			)}
		</>
	)
}

const LayoutWithPermission = withCameraPermission(Layout)
export default withAppSettigs(LayoutWithPermission)
