import React, { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { type TranslationState, withAppSettigs } from '../HOC/withAppSettings'
import { type CameraProps, CameraStatus } from '../hooks/useCamera'
import { withCameraPermission } from '../HOC/withCameraPermission'
import { deviceType } from '../hooks/useDeviceType'
import { MobileSupportOnly, SplashPage } from './SplashPage'

// iOS Stability Check Function
export function isStableIOS(): boolean {
	const ua = navigator.userAgent || "";
	console.log(`User Agents: ${ua}`);

	const isIOS = /iPhone|iPad|iPod/.test(ua);
	if (!isIOS) return false;

	// Try multiple patterns for iOS version detection
	// Pattern 1: OS 14_5_1 (most reliable)
	let match = ua.match(/OS (\d+)_/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS Version (OS pattern): ${version}`);
		return version >= 18;
	}

	// Pattern 2: Version/14.0 (Safari)
	match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (match) {
		const version = parseInt(match[1], 10);
		console.log(`iOS Version (Version pattern): ${version}`);
		return version >= 18;
	}

	console.log('iOS Version: Could not detect');
	return false;
}

// Android Stability Check Function - Async version with Client Hints
export async function isStableAndroidAsync(): Promise<boolean> {
	const ua = navigator.userAgent || "";

	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;

	try {
		// Try User-Agent Client Hints API (modern browsers)
		if ('userAgentData' in navigator) {
			const uaData = (navigator as any).userAgentData;
			
			if (uaData && typeof uaData.getHighEntropyValues === 'function') {
				const hints = await uaData.getHighEntropyValues(['platformVersion']);
				
				if (hints.platformVersion) {
					const version = parseInt(hints.platformVersion.split('.')[0], 10);
					console.log(`Android Version (Client Hints): ${version}`);
					return version >= 14;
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
		return version >= 14;
	}

	console.log('Android Version: Could not detect');
	return false;
}

// Synchronous fallback for Android
export function isStableAndroid(): boolean {
	const ua = navigator.userAgent || "";

	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;

	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (!match) return false;

	const version = parseInt(match[1], 10);
	console.log(`Android Version (Sync): ${version}`);
	
	// Assume Android 10 shown by modern browsers means 10+
	return version >= 14;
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

	const { isMobile } = deviceType()
	const location = useLocation();
	const { t } = useTranslation();

	// Mobile OS Stability Check - with async Android detection
	useEffect(() => {
		const checkMobileStability = async () => {
			const ua = navigator.userAgent || "";
			const isIOS = /iPhone|iPad|iPod/.test(ua);
			const isAndroid = /Android/.test(ua);
			
			let isStable = false;
			
			if (isIOS) {
				isStable = isStableIOS();
				console.log(`isStableIOS: ${isStable}`);
			} else if (isAndroid) {
				// Try async detection first
				try {
					isStable = await isStableAndroidAsync();
					console.log(`isStableAndroid (async): ${isStable}`);
				} catch (error) {
					// Fallback to sync detection
					isStable = isStableAndroid();
					console.log(`isStableAndroid (sync fallback): ${isStable}`);
				}
			}
			
			// Only show warning if explicitly unsupported
			// Don't show warning if we can't detect version
			if ((isIOS || isAndroid) && !isStable) {
				const match = ua.match(/Android (\d+)|OS (\d+)_/);
				if (match) {
					// We have a version number and it's below threshold
					setShowIOSWarning(true);
				}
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
		const isIOS = /iPhone|iPad|iPod/.test(ua);
		const isAndroid = /Android/.test(ua);
		
		const deviceType = isIOS ? 'iOS' : isAndroid ? 'Android' : 'Mobile';
		const minVersion = isIOS ? '18' : '14';
		
		return (
			<div style={{
				position: 'fixed',
				top: 0,
				left: 0,
				right: 0,
				bottom: 0,
				backgroundColor: '#fff',
				display: 'flex',
				flexDirection: 'column',
				alignItems: 'center',
				justifyContent: 'center',
				padding: '20px',
				textAlign: 'center',
				zIndex: 9999
			}}>
				<div style={{
					maxWidth: '400px',
					width: '100%'
				}}>
					<div style={{
						fontSize: '64px',
						marginBottom: '20px'
					}}>
						⚠️
					</div>
					<h2 style={{
						color: '#000',
						marginBottom: '16px',
						fontSize: '24px',
						fontWeight: 'bold'
					}}>
						{deviceType} Version Not Supported
					</h2>
					<p style={{
						color: '#666',
						fontSize: '16px',
						lineHeight: '1.6',
						marginBottom: '24px'
					}}>
						Your {deviceType} version is not supported by this app. Please update your device to {deviceType} {minVersion} or higher for the best experience.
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