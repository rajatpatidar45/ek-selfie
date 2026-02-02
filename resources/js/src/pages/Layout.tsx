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
import { IS_KIOSK_MODE } from '../helpers/constants'
import { Locals } from '../helpers/Storage'
import { getAppSettingsAsync } from '../services/appSettingService'
import { SplashScreen } from '../components/SplashScreen'

// iOS/iPadOS Stability Check Function
export async function isStableIOS(): Promise<boolean> {
	const ua = navigator.userAgent || "";
	console.log(`User Agent: ${ua}`);

	const settings = await getAppSettingsAsync();

	// Check for iPhone/iPod
	const isIPhone = /iPhone|iPod/.test(ua);
	
	// Check for iPad (including iPadOS 15+ which reports as Mac)
	const isIPad = /iPad/.test(ua) || 
		(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

	const isIOS = isIPhone || isIPad;
	
	if (!isIOS) return false;

	console.log(`Device detected: ${isIPhone ? 'iPhone/iPod' : 'iPad'}`);

	// Try multiple patterns for iOS version detection
	// Pattern 1: OS 14_5_1 (most reliable for iPhone)
	let match = ua.match(/OS (\d+)_/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS Version (OS pattern): ${version}`);
		// iPhone/iPod needs iOS 18+
		if (isIPhone) {
			return version >= settings.ios_version;
		}
		// iPad needs iPadOS 15+
		return version >= settings.ipad_version;
	}

	// Pattern 2: Version/14.0 (Safari - works for both iOS and iPadOS)
	match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS/iPadOS Version (Version pattern): ${version}`);
		// iPhone/iPod needs iOS 18+
		if (isIPhone) {
			return version >= settings.ios_version;
		}
		// iPad needs iPadOS 15+
		return version >= settings.ipad_version;
	}

	// Pattern 3: For iPadOS 13+ that reports as Mac
	// We need to check if it's 15+ but can't detect version reliably
	if (isIPad && !match) {
		console.log('iPadOS detected (via MacIntel with touch) but version unknown - blocking for safety');
		// Cannot confirm it's iPadOS 15+, so block it
		return false;
	}

	console.log('iOS/iPadOS Version: Could not detect');
	return false;
}

// Android Stability Check Function - Async version with Client Hints
export async function isStableAndroidAsync(): Promise<boolean> {

	const settings = await getAppSettingsAsync();

	const ua = navigator.userAgent || "";

	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;

	// Detect if it's a tablet
	const isTablet = !/Mobile/.test(ua) && /Android/.test(ua);
	console.log(`Android device type: ${isTablet ? 'Tablet' : 'Phone'}`);

	try {
		// Try User-Agent Client Hints API (modern browsers)
		if ('userAgentData' in navigator) {
			const uaData = (navigator as any).userAgentData;
			
			if (uaData && typeof uaData.getHighEntropyValues === 'function') {
				const hints = await uaData.getHighEntropyValues(['platformVersion', 'model']);
				
				if (hints.platformVersion) {
					const version = parseInt(hints.platformVersion.split('.')[0], 10);
					console.log(`Android Version (Client Hints): ${version}`);
					if (hints.model) {
						console.log(`Device Model: ${hints.model}`);
					}
					return version >= settings.android_version;
				}
			}
		}
	} catch (error) {
		console.warn('Client Hints API failed:', error);
	}

	// Fallback to User Agent string
	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`Android Version (UA String): ${version}`);
		
		// Check for Android 10+
		return version >= settings.android_version;
	}

	console.log('Android Version: Could not detect');
	return false;
}

// Synchronous fallback for Android
export async function isStableAndroid(): Promise<boolean> {

	const settings = await getAppSettingsAsync();

	const ua = navigator.userAgent || "";

	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;

	// Detect if it's a tablet
	const isTablet = !/Mobile/.test(ua) && /Android/.test(ua);
	console.log(`Android device type (Sync): ${isTablet ? 'Tablet' : 'Phone'}`);

	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (!match) return false;

	const version = parseInt(match[1], 10);
	console.log(`Android Version (Sync): ${version}`);
	
	// Check for Android 10+
	return version >= settings.android_version;
}

// Helper function to detect if device is desktop
function isDesktopDevice(): boolean {
	const ua = navigator.userAgent || "";
	
	// Check 1: Traditional desktop OS patterns (exclude mobile indicators)
	const hasDesktopOS = /Windows NT|Macintosh|Linux x86_64|X11/.test(ua) && 
		!/Android|Mobile|Tablet|iPhone|iPad|iPod/.test(ua);
	
	// Check 2: No touch capability (most reliable indicator)
	const hasNoTouch = navigator.maxTouchPoints <= 1 && !('ontouchstart' in window);
	
	// Check 3: Large screen size typical of desktops/laptops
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


	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();
	const settings = appSettings;
	const isKioskMode = IS_KIOSK_MODE;
	const reDirectTime = (settings?.splash_default_time ?? 60) * 1000; // default to 60 seconds


	const [combinationReady, setCombinationReady] = useState(true);
	const [modalOpen, setModalOpen] = useState(false);
	useEffect(() => {
		if (location.pathname.toLowerCase().includes('background')) {
			setCombinationReady(sessionStorage.getItem('videoStatus') === 'ready');
			setModalOpen(sessionStorage.getItem('modalOpen') === 'true');
		} else {
			setCombinationReady(true);
			setModalOpen(false);
		}
	}, [location.pathname]);

	// Mobile OS Stability Check - with async Android detection
	useEffect(() => {
		const checkMobileStability = async () => {
			try {
				if (isKioskMode) {
					setShowIOSWarning(false);
					return;
				}
				const ua = navigator.userAgent || "";
				
				// Use helper function for cleaner desktop detection
				if (isDesktopDevice()) {
					console.log('Desktop device detected - skipping mobile OS check');
					console.log(`Screen: ${window.innerWidth}x${window.innerHeight}, Touch points: ${navigator.maxTouchPoints}`);
					return;
				}
				
				const isIPhone = /iPhone|iPod/.test(ua);
				const isIPad = /iPad/.test(ua) || 
					(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
				const isIOS = isIPhone || isIPad;
				const isAndroid = /Android/.test(ua);
				const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
				
				console.log(`Device detection - iOS: ${isIOS}, iPad: ${isIPad}, Android: ${isAndroid}, Android Tablet: ${isAndroidTablet}`);
				
				// Extra safety: if neither iOS nor Android, skip check
				if (!isIOS && !isAndroid) {
					console.log('Not a mobile device - skipping OS version check');
					return;
				}
				
				let isStable = false;
				let currentVersion = 'Unknown';
				let detectedDeviceType = 'Unknown';
				
				if (isIOS) {
					// Detect iOS version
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
					
					// ✅ FIXED: Now properly awaits the async function
					isStable = await isStableIOS();
					detectedDeviceType = isIPad ? 'iPadOS' : 'iOS';
					console.log(`isStableIOS/iPadOS: ${isStable}, Version: ${currentVersion}`);
					setDetectedVersion(currentVersion);
					setDeviceTypeDetected(detectedDeviceType);
				} else if (isAndroid) {
					// Try async detection first for version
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
					
					// Fallback to UA string for version
					if (currentVersion === 'Unknown') {
						const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
						if (match) {
							currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
						}
					}
					
					// ✅ FIXED: Now properly awaits the async function
					try {
						isStable = await isStableAndroidAsync();
						detectedDeviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
						console.log(`isStableAndroid ${detectedDeviceType} (async): ${isStable}, Version: ${currentVersion}`);
					} catch (error) {
						console.error('Async stability check failed:', error);
						// Fallback to sync version
						isStable = await isStableAndroid();
						detectedDeviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
						console.log(`isStableAndroid ${detectedDeviceType} (sync fallback): ${isStable}, Version: ${currentVersion}`);
					}
					
					setDetectedVersion(currentVersion);
					setDeviceTypeDetected(detectedDeviceType);
				}
				
				// ✅ FIXED: Show warning if explicitly unsupported
				if ((isIOS || isAndroid) && !isStable) {
					setShowIOSWarning(true);
				}
			} catch (error) {
				console.error('Mobile stability check failed:', error);
				// Don't block users if detection fails, but log the error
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
			<SplashScreen 
				reDirectTime={reDirectTime} 
				combinationReady={combinationReady} 
				modalOpen={modalOpen} 
			/>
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
	)
}

const LayoutWithPermission = withCameraPermission(Layout)
export default withAppSettigs(LayoutWithPermission)