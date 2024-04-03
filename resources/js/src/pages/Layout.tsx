import React, { useEffect, useState } from 'react'
import { Outlet } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

import type { AppServiceState } from '../redux/slices/AppServiceSlice'
import { type TranslationState, withAppSettigs } from '../HOC/withAppSettings'
import { type CameraProps, CameraStatus } from '../hooks/useCamera'
import { withCameraPermission } from '../HOC/withCameraPermission'
import { deviceType } from '../hooks/useDeviceType'
import { MobileSupportOnly, SplashPage } from './SplashPage'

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

	const { isMobile } = deviceType()
	const { t } = useTranslation();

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

	if (!isMobile && translation) {
		return (
			<MobileSupportOnly
				color={'white'}
				logo={appSettings?.main_logo}
				text={translation?.launch?.desktop_not_support_msg}
			/>
		)
	}

	const NoCameraComponent = (
		<SplashPage
			isAnimating={true}
			label={label}
			color={cameraStatus === CameraStatus.HAS_NO_CAMERA ? 'red' : ''}
			logo={appSettings?.main_logo}
		/>
	)

	return (
		<>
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
			)}
		</>
	)
}

const LayoutWithPermission = withCameraPermission(Layout)
export default withAppSettigs(LayoutWithPermission)
