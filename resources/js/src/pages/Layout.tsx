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
	console.log(`User Agent: ${ua}`);

	const isIOS = /iPhone|iPad|iPod/.test(ua);
	if (!isIOS) return false;

	const match = ua.match(/Version\/(\d+)(?:\.(\d+))?/);
	if (!match) return false;

	return parseInt(match[1], 10) >= 18;
}

// Android Stability Check Function
export function isStableAndroid(): boolean {
	const ua = navigator.userAgent || "";

	const isAndroid = /Android/.test(ua);
	if (!isAndroid) return false;

	const match = ua.match(/Android (\d+)(?:\.(\d+))?/);
	if (!match) return false;

	return parseInt(match[1], 10) >= 10;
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

	// Mobile OS Stability Check
	useEffect(() => {
		const ua = navigator.userAgent || "";
		const isIOS = /iPhone|iPad|iPod/.test(ua);
		const isAndroid = /Android/.test(ua);
		
		let isStable = false;
		
		if (isIOS) {
			isStable = isStableIOS();
			console.log(`isStableIOS: ${isStable}`);
		} else if (isAndroid) {
			isStable = isStableAndroid();
			console.log(`isStableAndroid: ${isStable}`);
		}
		
		if ((isIOS || isAndroid) && !isStable) {
			setShowIOSWarning(true);
		}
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
		const minVersion = isIOS ? '18' : '10';
		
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
						color: '#d32f2f',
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