import React, { useEffect, useRef, useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { type TranslationState, withAppSettigs } from '../HOC/withAppSettings'
import { type CameraProps, CameraStatus } from '../hooks/useCamera'
import { withCameraPermission } from '../HOC/withCameraPermission'
import { deviceType } from '../hooks/useDeviceType'
import { SplashPage } from './SplashPage'
import { CameraTypes } from '../models/RootEnum'
import { IS_KIOSK_MODE } from '../helpers/constants'
import { Locals } from '../helpers/Storage'
import { getAppSettingsAsync } from '../services/appSettingService'
import { SplashScreen } from '../components/SplashScreen'
import { useSplashUi } from '../context/SplashUiContext'
import { useSocket } from '../context/Socketcontext'
import { Spinner } from '../components/common/Spinner'
import { use } from 'i18next'
import { PrinterSettingApi } from '../Apis/PROXClient'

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
		// console.log('iPadOS detected (via MacIntel with touch) but version unknown - blocking for safety');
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
	const [splashProgress, setSplashProgress] = useState<number>(0)
	const [showPrinterTooltip, setShowPrinterTooltip] = useState<boolean>(false)
	const reconnectInFlightRef = useRef<boolean>(false)

	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();
	const settings = appSettings;
	const isKioskMode = IS_KIOSK_MODE;
	const { processing, modalOpen, splashVisible } = useSplashUi();
	const reDirectTime = (settings?.splash_default_time ?? 60) * 1000; // default to 60 seconds
	const { socket, connected, printerStatus, remainingCapacity, boothName, printerName, isPrinting } = useSocket();
	const normalizedPrinterStatus = String(printerStatus || '').toUpperCase()
	const [printerDetails, setPrinterDetails] = useState({})

	const loadPrinterSettings = async () => {
		if (!isKioskMode) return;
		if (!boothName || !printerName) return;

		try {
			const res = await PrinterSettingApi.getPrinterSettingsValue(boothName, printerName);
			setPrinterDetails(res.data.data);
		} catch (err) {
			console.error("failed to load printer settings", err);
		}
	}
	
	const printerTooltipMessage = !connected
		? 'Printer server unavailable or on a different network'
		: normalizedPrinterStatus === 'OFFLINE' || normalizedPrinterStatus === 'ERROR' || normalizedPrinterStatus === ''
			? 'Printer offline'
			: remainingCapacity <= 10
				? 'Printer paper quality low'
				: ''

	useEffect(() => {
		loadPrinterSettings();
	}, [isKioskMode, boothName, printerName]);

	// const isPrinterUnavailable = () =>{
	// 	if (isKioskMode && !connected) {
	// 		return true;
	// 	} else { 
	// 	isKioskMode && 
	// 	(printerDetails.print_module_active === true) &&
	// 	!isPrinting &&
	// 	(!connected || normalizedPrinterStatus === '' || normalizedPrinterStatus === 'OFFLINE' || normalizedPrinterStatus === 'ERROR')
	// 	}
	// }
	const isPrinterUnavailable = (): boolean => {
		if (!isKioskMode) return false;
		if (!connected) return true;
		return (
			printerDetails.print_module_active === true &&
			(
				normalizedPrinterStatus === "" ||
				normalizedPrinterStatus === "OFFLINE" ||
				normalizedPrinterStatus === "ERROR"
			)
		);
	};
	// const isPrinterUnavailable = 
	// 	isKioskMode && 
	// 	// location.pathname !== '/thankyou' &&
	// 	(printerDetails.print_module_active === true) &&
	// 	!isPrinting &&
	// 	(!connected || normalizedPrinterStatus === '' || normalizedPrinterStatus === 'OFFLINE' || normalizedPrinterStatus === 'ERROR');

	const showPrinterUnavailable = isPrinterUnavailable();

	const handleRetrySocketConnection = () => {
		if (!isKioskMode) return;
		if (connected || reconnectInFlightRef.current) return;
		reconnectInFlightRef.current = true;
		socket.discover().then(() => {
			socket.connect();
		}).catch((error) => {
			console.error('Error during socket rediscovery:', error);
		}).finally(() => {
			reconnectInFlightRef.current = false;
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
					// console.log(`Screen: ${window.innerWidth}x${window.innerHeight}, Touch points: ${navigator.maxTouchPoints}`);
					return;
				}
				
				const isIPhone = /iPhone|iPod/.test(ua);
				const isIPad = /iPad/.test(ua) || 
					(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
				const isIOS = isIPhone || isIPad;
				const isAndroid = /Android/.test(ua);
				const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
				if (!isIOS && !isAndroid) {
					// console.log('Not a mobile device - skipping OS version check');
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

	// const NoPrinterComponent = (
	// 	<div className='print-page'>
	// 		<div className="text-center not-available">
	// 			<div className='d-block'>
	// 				<h5 >Printer is not available...</h5>
	// 			</div>
	// 			<div className='prompt-btn-wrapper mt-2'>
	// 				<button onClick={() => handleRetrySocketConnection()} className='main-btn'> 
	// 					<span className='me-2'>Retry</span> 
	// 					{loading ? <Spinner animating={true} color={'white'} /> : ''}
	// 				</button>
	// 			</div>
	// 		</div>
	// 	</div>
	// )

	useEffect(() => {
		if (showPrinterTooltip) {
			const timer = setTimeout(() => {
				setShowPrinterTooltip(false);
			}, 5000); 

			return () => clearTimeout(timer); 
		}
	}, [showPrinterTooltip]);

	const handlePrinterClick = () => {
		setShowPrinterTooltip(true);
	};

	const NoPrinterComponent = (
		<div className='printer-unavailable-page'>
			<div style={{ position: "relative", display: "inline-block" }}>
				<svg
					xmlns="http://www.w3.org/2000/svg"
					viewBox="0 0 64 64"
					width="40"
					height="40"
					fillRule="evenodd"
					style={{ cursor: "pointer" }}
					onClick={handlePrinterClick}
				>
					<g>
						<path
							d="M34.979 42H24.977a2 2 0 0 0 0 4h10.002c1.104 0 2.001-.896 2.001-2s-.897-2-2.001-2zM38.986 49H24.985a2 2 0 0 0 0 4h14.001a2.001 2.001 0 0 0 0-4z"
							fill="#ff0000"
						/>
						<path
							d="M15 19h-5a6 6 0 0 0-6 6v18a6 6 0 0 0 6 6h5v6.5a4.5 4.5 0 0 0 4.5 4.5h25a4.5 4.5 0 0 0 4.5-4.5V49h5a6 6 0 0 0 6-6V25a6 6 0 0 0-6-6h-5V8.5A4.5 4.5 0 0 0 44.5 4h-25A4.5 4.5 0 0 0 15 8.5zm29.5 37h-25a.504.504 0 0 1-.354-.146A.504.504 0 0 1 19 55.5v-16c0-.133.053-.26.146-.354A.504.504 0 0 1 19.5 39h25c.133 0 .26.053.354.146A.504.504 0 0 1 45 39.5v16c0 .133-.053.26-.146.354A.504.504 0 0 1 44.5 56zM51 26a2 2 0 1 1-.001 4.001A2 2 0 0 1 51 26zm-6-7V8.5a.504.504 0 0 0-.146-.354A.504.504 0 0 0 44.5 8h-25a.504.504 0 0 0-.354.146A.504.504 0 0 0 19 8.5V19z"
							fill="#ff0000"
						/>
					</g>
				</svg>
				{showPrinterTooltip && (
					<div
						className="printer-tooltip"
					>
						<span>
							{printerTooltipMessage}
						</span>
					</div>
				)}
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
		{/* <div>
			iskioskmode : {isKioskMode ? 'true' : 'false'};
			module : {printerDetails?.print_module_active ? 'true' : 'false'};
			isnotprinting : {!isPrinting ? 'true' : 'false'};
			connected : {connected ? 'true' : 'false'};
			printerStatus: {normalizedPrinterStatus};
		</div> */}
			{isKioskMode && !splashVisible && splashProgress > 0 && location.pathname === '/live-view' && (
				<div className="splash-progress-bar" aria-hidden="true">
					<div
						className="splash-progress-bar-fill"
						style={{ width: `${splashProgress}%` }}
					/>
				</div>
			)}
			<SplashScreen
				reDirectTime={reDirectTime}
				processing={processing}
				modalOpen={modalOpen}
				onProgressChange={setSplashProgress}
			/>
			{showPrinterUnavailable &&
				NoPrinterComponent
			}
			<>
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
		</>
	)
}

const LayoutWithPermission = withCameraPermission(Layout)
export default withAppSettigs(LayoutWithPermission)
