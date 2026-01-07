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
	// Pattern 1: OS 14_5_1 (most reliable for iPhone)
	let match = ua.match(/OS (\d+)_/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS Version (OS pattern): ${version}`);
		return version >= 18;
	}

	// Pattern 2: Version/14.0 (Safari - works for both iOS and iPadOS)
	match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS/iPadOS Version (Version pattern): ${version}`);
		return version >= 18;
	}

	// Pattern 3: For iPadOS that reports as Mac
	// Check if it's likely iPadOS based on touch support
	if (isIPad && !match) {
		console.log('iPadOS detected (via MacIntel), assuming modern version');
		// If we detect iPad but can't get version, assume it's recent
		// (iPadOS 13+ reports as Mac, so likely modern)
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
			const isIPhone = /iPhone|iPod/.test(ua);
			const isIPad = /iPad/.test(ua) || 
				(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
			const isIOS = isIPhone || isIPad;
			const isAndroid = /Android/.test(ua);
			const isAndroidTablet = isAndroid && !/Mobile/.test(ua);
			
			console.log(`Device detection - iOS: ${isIOS}, iPad: ${isIPad}, Android: ${isAndroid}, Android Tablet: ${isAndroidTablet}`);
			
			let isStable = false;
			let currentVersion = 'Unknown';
			
			if (isIOS) {
				// Detect iOS version
				let match = ua.match(/OS (\d+)_(\d+)?/);
				if (match) {
					currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
				} else {
					match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
					if (match) {
						currentVersion = match[2] ? `${match[1]}.${match[2]}` : match[1];
					}
				}
				
				isStable = isStableIOS();
				console.log(`isStableIOS/iPadOS: ${isStable}, Version: ${currentVersion}`);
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
					console.log(`isStableAndroid ${isAndroidTablet ? '(Tablet)' : '(Phone)'} (async): ${isStable}, Version: ${currentVersion}`);
				} catch (error) {
					isStable = isStableAndroid();
					console.log(`isStableAndroid ${isAndroidTablet ? '(Tablet)' : '(Phone)'} (sync fallback): ${isStable}, Version: ${currentVersion}`);
				}
				
				setDetectedVersion(currentVersion);
			}
			
			// Only show warning if explicitly unsupported
			if ((isIOS || isAndroid) && !isStable && currentVersion !== 'Unknown') {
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
		
		const minVersion = isIOS ? '18' : '10';
		
		return (
			<div className="device-not-supported">
				<div className="device-not-supported__content">
					<div className="device-not-supported__icon">
						<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="100" height="100" x="0" y="0" viewBox="0 0 48 48" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><linearGradient id="b" x1="12.134" x2="42.027" y1="20.336" y2="41.389" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#fed200"></stop><stop offset="1" stop-color="#f59815"></stop></linearGradient><linearGradient id="a" x1="20.318" x2="27.55" y1="15.588" y2="26.115" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#3e4154"></stop><stop offset="1" stop-color="#1b2129"></stop></linearGradient><linearGradient xlink:href="#a" id="c" x1="21.779" x2="26.076" y1="32.279" y2="36.576"></linearGradient><path fill="url(#b)" d="m44.5 34.5-16.17-28a5 5 0 0 0-8.66 0L3.5 34.5A5 5 0 0 0 7.834 42h32.332a5 5 0 0 0 4.33-7.5z" opacity="1" data-original="url(#b)" class=""></path><path fill="url(#a)" d="M24 30a2.1 2.1 0 0 0 2.1-1.9l1.18-11.8a3 3 0 0 0-2.99-3.3h-.58a3 3 0 0 0-2.985 3.3l1.18 11.8A2.1 2.1 0 0 0 24 30z" opacity="1" data-original="url(#a)"></path><circle cx="24" cy="34.5" r="3.5" fill="url(#c)" opacity="1" data-original="url(#c)"></circle></g></svg>
					</div>
					<h2 className="device-not-supported__title">
					{deviceType} Version Not Supported
					</h2>
					<p className="device-not-supported__text">
					This app doesn’t support your current {deviceType} {detectedVersion} version.
					To continue using the app smoothly, please upgrade your device to {isIOS ? (isIPad ? 'iPadOS' : 'iOS') : 'Android'} {minVersion} or higher.
					</p>
				</div>
			</div>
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