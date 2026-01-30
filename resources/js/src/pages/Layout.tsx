import React, { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { type TranslationState, withAppSettigs } from '../HOC/withAppSettings'
import { type CameraProps, CameraStatus } from '../hooks/useCamera'
import { withCameraPermission } from '../HOC/withCameraPermission'
import { deviceType } from '../hooks/useDeviceType'
import { MobileSupportOnly, SplashPage } from './SplashPage'

// iOS/iPadOS Stability Check Function
export function isStableIOS(): boolean {
	const ua = navigator.userAgent || "";
	console.log(`User Agent: ${ua}`);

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
			return version >= 18;
		}
		// iPad needs iPadOS 15+
		return version >= 15;
	}

	// Pattern 2: Version/14.0 (Safari - works for both iOS and iPadOS)
	match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS/iPadOS Version (Version pattern): ${version}`);
		// iPhone/iPod needs iOS 18+
		if (isIPhone) {
			return version >= 18;
		}
		// iPad needs iPadOS 15+
		return version >= 15;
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
					return version >= 10; // Android 10+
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
		return version >= 10;
	}

	// console.log('Android Version: Could not detect');
	return false;
}

// Synchronous fallback for Android
export function isStableAndroid(): boolean {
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
	return version >= 10;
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
	const [detectedOS, setDetectedOS] = useState<string>('Unknown')

	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();

	// Mobile OS Stability Check - with async Android detection
	useEffect(() => {
		const checkMobileStability = async () => {
			const ua = navigator.userAgent || "";
			
			// Enhanced desktop detection
			const isDesktop = 
				// Check 1: Traditional desktop OS patterns
				(/Windows NT|Macintosh|Linux x86_64|X11/.test(ua) && 
				 !/Android|Mobile|Tablet/.test(ua) && 
				 navigator.maxTouchPoints <= 1) ||
				// Check 2: Large screen size (desktop/laptop typical resolution)
				(window.screen.width >= 1024 && window.screen.height >= 768 && 
				 navigator.maxTouchPoints <= 1) ||
				// Check 3: Chrome DevTools detection
				(/Chrome/.test(ua) && window.innerWidth >= 800 && 
				 !('ontouchstart' in window) && navigator.maxTouchPoints === 0);
			
			if (isDesktop) {
				console.log('Desktop device detected - skipping mobile OS check');
				console.log(`Screen: ${window.screen.width}x${window.screen.height}, Touch points: ${navigator.maxTouchPoints}`);
				return; // Don't check mobile OS versions for desktop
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
			let osName = 'Unknown';
			
			if (isIOS) {
				// Set OS name
				osName = isIPad ? 'iPadOS' : 'iOS';
				
				// Detect iOS version
				let match = ua.match(/OS (\d+)_(\d+)?/);
				if (match) {
					currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
				} else {
					match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
					if (match) {
						currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
					} else if (isIPad) {
						// iPadOS that reports as Mac without version info
						// Cannot confirm version, so mark as unknown
						currentVersion = 'Unknown';
					}
				}
				
				isStable = isStableIOS();
				console.log(`isStableIOS/iPadOS: ${isStable}, Version: ${currentVersion}`);
				setDetectedVersion(currentVersion);
				setDetectedOS(osName);
			} else if (isAndroid) {
				// Set OS name
				osName = isAndroidTablet ? 'Android (Tablet)' : 'Android';
				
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
				
				// Check stability
				try {
					isStable = await isStableAndroidAsync();
					console.log(`isStableAndroid ${isAndroidTablet ? '(Tablet)' : '(Phone)'} (async): ${isStable}, Version: ${currentVersion}`);
				} catch (error) {
					isStable = isStableAndroid();
					console.log(`isStableAndroid ${isAndroidTablet ? '(Tablet)' : '(Phone)'} (sync fallback): ${isStable}, Version: ${currentVersion}`);
				}
				
				setDetectedVersion(currentVersion);
				setDetectedOS(osName);
			}
			
			// Only show warning if explicitly unsupported
			if ((isIOS || isAndroid) && !isStable) {
				// Show warning even if version is Unknown for iPadOS
				setShowIOSWarning(true);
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

	}, [cameraStatus, settingLoading, translationLoading])

	useEffect(() => {
		if(location.pathname === '/selfie' || location.pathname === '/shoot-reel'){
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

	if (showIOSWarning) {
		const ua = navigator.userAgent || "";
		const isIPhone = /iPhone|iPod/.test(ua);
		const isIPad = /iPad/.test(ua) || 
			(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
		const isIOS = isIPhone || isIPad;
		const isAndroid = /Android/.test(ua);
		const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
		
		let deviceType = 'Mobile';
		if (isIOS) {
			deviceType = isIPad ? 'iPadOS' : 'iOS';
		} else if (isAndroid) {
			deviceType = isAndroidTablet ? 'Android (Tablet)' : 'Android';
		}
		
		const minVersion = isIOS ? (isIPad ? '15' : '18') : '10';
		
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
							<img src={`/front/assets/img/error.png`} className="img-fluid" alt="" />
						</div>
						<h1 className="error-title">Device not supported!</h1>
						<p className="error-message">
							Your device is not supported by this app.<br />
							<strong>Detected OS: {detectedOS}</strong><br />
							<strong>Current Version: {detectedVersion}</strong><br />
							<strong>Minimum Required: {deviceType} {minVersion}</strong><br />
							Please update your device<br />
							for the best experience.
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