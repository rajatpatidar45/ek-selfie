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
	
	// Check for iPad (including iPadOS 13+ which reports as Mac)
	const isIPad = /iPad/.test(ua) || 
		(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

	const isIOS = isIPhone || isIPad;
	
	if (!isIOS) return false;

	console.log(`Device detected: ${isIPhone ? 'iPhone/iPod' : 'iPad'}`);

	// Try multiple patterns for iOS version detection
	// Pattern 1: OS 14_5_1 or CPU OS 18_5 (works for both iPhone and iPad)
	let match = ua.match(/(?:iPhone|iPad|iPod).*?(?:OS|CPU OS) (\d+)_/);
	if (!match) {
		// Fallback for just OS pattern
		match = ua.match(/OS (\d+)_/);
	}
	
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS Version (OS pattern): ${version}`);
		// iPhone/iPod needs iOS 18+
		if (isIPhone) {
			return version >= 18;
		}
		// iPad needs iPadOS 13+
		return version >= 19;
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
		// iPad needs iPadOS 13+
		return version >= 19;
	}

	// Pattern 3: For iPadOS 13+ that reports as Mac
	// iPadOS 13+ always reports as Mac, so if we detect iPad via touch, it's 13+
	if (isIPad && !match) {
		console.log('iPadOS detected (via MacIntel with touch) - assuming iPadOS 13+');
		// If it's reporting as Mac with touch support, it's iPadOS 13 or higher
		// (This behavior started with iPadOS 13)
		return true;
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
					return version >= 10;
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
		
		// Modern Chrome shows "Android 10" for all 10+ devices (privacy feature)
		// So if we see Android 10, assume it's actually 10 or higher
		return version >= 10;
	}

	console.log('Android Version: Could not detect');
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
	
	// Assume Android 10 shown by modern browsers means 10+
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

	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();

	// Mobile OS Stability Check - with async Android detection
	useEffect(() => {
		const checkMobileStability = async () => {
			const ua = navigator.userAgent || "";
			
			// Detailed logging for debugging
			console.log('=== Device Detection Debug ===');
			console.log('User Agent:', ua);
			console.log('Platform:', navigator.platform);
			console.log('Max Touch Points:', navigator.maxTouchPoints);
			console.log('Screen Width:', window.screen.width);
			console.log('Screen Height:', window.screen.height);
			console.log('Window Width:', window.innerWidth);
			console.log('Window Height:', window.innerHeight);
			
			// Check for Chrome DevTools device emulation
			const isDevToolsEmulation = (
				// Chrome DevTools adds this property
				(window as any).__playwright || 
				(window as any).__puppeteer ||
				// Check if window size doesn't match screen size (common in emulation)
				(Math.abs(window.innerWidth - window.screen.width) > 100) ||
				// Check for desktop platforms with mobile UA (clear sign of emulation)
				(/Win32|Win64|MacIntel|Linux x86_64/.test(navigator.platform) && 
				 /Android/.test(ua) && 
				 window.innerWidth > 500)
			);
			
			console.log('DevTools Emulation Detected:', isDevToolsEmulation);
			
			if (isDevToolsEmulation) {
				console.log('⚠️ Chrome DevTools mobile emulation detected - skipping validation');
				console.log('=== End Debug ===');
				return;
			}
			
			// First check if it's actually a mobile/tablet device
			// Enhanced iPad detection for Safari (which doesn't have mobile keywords in UA)
			const isIPadSafari = (
				navigator.platform === 'MacIntel' && 
				/Safari/.test(ua) && 
				!/Chrome/.test(ua) && 
				navigator.maxTouchPoints > 0
			) || (/Macintosh/.test(ua) && 'ontouchend' in document);
			
			const isMobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua) || isIPadSafari;
			const hasTouch = navigator.maxTouchPoints > 0;
			const isMobileScreen = window.innerWidth <= 1024; // Use innerWidth instead of screen.width
			
			console.log('Is Mobile UA:', isMobileUA);
			console.log('Is iPad Safari:', isIPadSafari);
			console.log('Has Touch:', hasTouch);
			console.log('Is Mobile Screen:', isMobileScreen);
			
			// Desktop check - require both mobile UA AND (touch OR small screen)
			if (!isMobileUA) {
				console.log('❌ No mobile UA detected - skipping validation (DESKTOP)');
				return;
			}
			
			// If has mobile UA but no touch and large screen, likely desktop emulation
			if (isMobileUA && !hasTouch && !isMobileScreen) {
				console.log('❌ Mobile UA but no touch + large screen - skipping (DESKTOP EMULATION)');
				return;
			}
			
			const isIPhone = /iPhone|iPod/.test(ua);
			const isIPad = /iPad/.test(ua) || 
				// iPadOS 13+ in desktop mode (Chrome/Firefox)
				(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) ||
				// iPadOS Safari detection
				(navigator.platform === 'MacIntel' && 
				 /Safari/.test(ua) && 
				 !/Chrome/.test(ua) && 
				 navigator.maxTouchPoints > 0) ||
				// Alternative: Mac with touch events
				(/Macintosh/.test(ua) && 'ontouchend' in document);
			
			const isIOS = isIPhone || isIPad;
			const isAndroid = /Android/.test(ua);
			const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
			
			console.log(`✅ Mobile device detected - iOS: ${isIOS}, iPad: ${isIPad}, Android: ${isAndroid}, Android Tablet: ${isAndroidTablet}`);
			
			let isStable = false;
			let currentVersion = 'Unknown';
			
			if (isIOS) {
				// Detect iOS version
				// Try Pattern 1: iPhone/iPad CPU OS pattern
				let match = ua.match(/(?:iPhone|iPad|iPod).*?(?:OS|CPU OS) (\d+)_(\d+)?/);
				if (!match) {
					// Fallback: just OS pattern
					match = ua.match(/OS (\d+)_(\d+)?/);
				}
				
				if (match) {
					currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
				} else {
					// Try Version pattern (Safari)
					match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
					if (match) {
						currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
					} else if (isIPad) {
						// iPadOS that reports as Mac without version info
						// This happens with iPadOS 13+, so it's actually supported
						currentVersion = '19+';
					}
				}
				
				isStable = isStableIOS();
				console.log(`iOS/iPadOS Check - Stable: ${isStable}, Version: ${currentVersion}`);
				setDetectedVersion(currentVersion);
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
				
				// Check stability
				try {
					isStable = await isStableAndroidAsync();
					console.log(`Android Check - Stable: ${isStable}, Version: ${currentVersion}, Tablet: ${isAndroidTablet}`);
				} catch (error) {
					isStable = isStableAndroid();
					console.log(`Android Check (sync) - Stable: ${isStable}, Version: ${currentVersion}`);
				}
				
				setDetectedVersion(currentVersion);
			}
			
			// Only show warning if explicitly unsupported
			if ((isIOS || isAndroid) && !isStable) {
				console.log('⚠️ SHOWING WARNING - Device not supported');
				setShowIOSWarning(true);
			} else {
				console.log('✅ Device is supported or not mobile');
			}
			
			console.log('=== End Debug ===');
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
		if(location.pathname === '/selfie'){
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
		
		const minVersion = isIOS ? (isIPad ? '19' : '18') : '10';
		
		return (
			<main className="wearing-page">
				<section className="card" role="alert">
					<div className='text-center'>
						<svg
						xmlns="http://www.w3.org/2000/svg"
						width="70"
						height="70"
						viewBox="0 0 511.994 511.994"
						aria-hidden="true"
						>
							<g>
								<path
								d="M502.088 403.136 327.042 100.008c-4.509-7.838-14.53-10.527-22.377-6-7.838 4.518-10.527 14.539-6 22.377l175.037 303.119c5.663 9.835 7.092 18.622 3.923 24.116-3.178 5.503-11.503 8.654-22.847 8.654l-397.569-.027c-11.353 0-19.678-3.151-22.847-8.645-3.169-5.485-1.74-14.273 3.932-24.09L237.074 75.19c5.681-9.817 12.577-15.453 18.915-15.453 6.338 0 13.234 5.636 18.906 15.453 4.518 7.846 14.548 10.509 22.385 5.991s10.518-14.548 5.991-22.385c-11.69-20.22-28.918-31.83-47.292-31.83-18.356 0-35.593 11.601-47.292 31.839L9.917 403.136c-11.681 20.238-13.11 40.963-3.932 56.86 9.178 15.897 27.844 25.013 51.224 25.013l397.56.018c23.362 0 42.037-9.116 51.224-25.004 9.196-15.906 7.767-36.641-3.905-56.887z"
								fill="#ff0000"
								/>
								<path
								d="M255.98 345.725c9.054 0 16.394-7.332 16.385-16.376V159.434c0-9.054-7.332-16.385-16.385-16.385-9.054 0-16.385 7.332-16.385 16.385V329.34c0 9.054 7.332 16.385 16.385 16.385zM255.98 416.654c12.285 0 22.181-9.95 22.181-22.199 0-12.24-9.897-22.181-22.181-22.181-12.276 0-22.172 9.941-22.172 22.181 0 12.249 9.897 22.199 22.172 22.199z"
								fill="#ffffff"
								/>
							</g>
						</svg>
					</div>
					<h1 className="headline">Attention {deviceType} User</h1>
					<p className="note">
						Dear User,
						<br />
						This app does not support your current <strong>{deviceType} {detectedVersion}</strong> Version
					</p>
					<p className="sub">
						Please upgrade to 
						<strong className='text-white'> {isIOS ? (isIPad ? 'iPadOS' : 'iOS') : 'Android'} {minVersion}++</strong> to continue.
					</p>
				</section>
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
				{!showLandscapePrevented && 'landscape notice'}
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