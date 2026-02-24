import React, { useEffect, useMemo, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import Webcam from "react-webcam";
import LogoHeader from "../components/common/LogoHeader";
import { deviceOsType } from "../hooks/useDeviceType";
import { APP_BASE_URL, IS_KIOSK_MODE } from "../helpers/constants";
import { FrameSize, useWindowSize } from "../hooks/useWidnowSize";
import { CameraTypes, HandTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import { t } from "i18next";
import CapturePictureActions from "../components/CapturePictureActions";
import RecordIcon from "../components/common/RecordIcon";
import BackArrowLight from "../components/common/BackArrowLight";
import { useSplashUi } from "../context/SplashUiContext";
import { set } from "date-fns";

const { isIOS } = deviceOsType();

function pickRecorderMimeType() {
	if (typeof MediaRecorder === "undefined") return null;

	const candidates = [
		"video/webm;codecs=vp8",
		"video/webm",
		"video/mp4;codecs=h264",
		"video/mp4",
	];

	for (const t of candidates) {
		try {
			if (MediaRecorder.isTypeSupported(t)) return t;
		} catch { }
	}
	return null;
}

type SilentAudio = { track: MediaStreamTrack; stop: () => void };
function createSilentAudio(): SilentAudio | null {
	try {
		const AudioCtx =
			(window as any).AudioContext || (window as any).webkitAudioContext;
		const ctx = new AudioCtx();

		const oscillator = ctx.createOscillator();
		const gain = ctx.createGain();
		gain.gain.value = 0;

		const dest = ctx.createMediaStreamDestination();
		oscillator.connect(gain);
		gain.connect(dest);
		oscillator.start();

		const track = dest.stream.getAudioTracks()[0];

		const stop = () => {
			try {
				oscillator.stop();
			} catch { }
			try {
				track.stop();
			} catch { }
			try {
				ctx.close();
			} catch { }
		};

		return { track, stop };
	} catch {
		return null;
	}
}

function clampCanvasSize(srcW: number, srcH: number, maxH: number) {
	if (!srcW || !srcH) return { w: 480, h: 720 };
	const scale = Math.min(1, maxH / srcH);
	return {
		w: Math.max(2, Math.round(srcW * scale)),
		h: Math.max(2, Math.round(srcH * scale)),
	};
}

//  * Draw like CSS object-fit: cover (crop to fill destination without stretching)

function drawCover(
	ctx: CanvasRenderingContext2D,
	source: CanvasImageSource,
	srcW: number,
	srcH: number,
	dx: number,
	dy: number,
	dW: number,
	dH: number
) {
	const sAR = srcW / srcH;
	const dAR = dW / dH;

	let sX = 0,
		sY = 0,
		sW = srcW,
		sH = srcH;

	if (sAR > dAR) {
		// source wider -> crop left/right
		sW = Math.round(srcH * dAR);
		sX = Math.round((srcW - sW) / 2);
	} else {
		// source taller -> crop top/bottom
		sH = Math.round(srcW / dAR);
		sY = Math.round((srcH - sH) / 2);
	}

	ctx.drawImage(source, sX, sY, sW, sH, dx, dy, dW, dH);
}

const WebcamWithOverlayRecorder = () => {
		// Countdown state for recording
		const [countdown, setCountdown] = useState<number | null>(null);
	const navigate = useNavigate();

	const isKioskMode = IS_KIOSK_MODE;
	const webcamRef = useRef<Webcam>(null);
	const overlayRef = useRef<HTMLVideoElement>(null);
	const canvasRef = useRef<HTMLCanvasElement>(null);

	const recorderRef = useRef<MediaRecorder | null>(null);
	const chunksRef = useRef<Blob[]>([]);
	const rafRef = useRef<number | null>(null);

	const silentAudioRef = useRef<SilentAudio | null>(null);
	const canvasStreamRef = useRef<MediaStream | null>(null);

	// State for preview video URL
	const [previewUrl, setPreviewUrl] = useState<string | null>(null);
	const [previewBlob, setPreviewBlob] = useState<Blob | null>(null);
	const [uploadResponse, setUploadResponse] = useState<any>(null);

	const { height, width, originalHeight, originalWidth, frameWidth, frameHeight } = useWindowSize();
	const [frame, setFrame] = useState<FrameSize>({ width, height, originalHeight, originalWidth, frameWidth, frameHeight });

	const [recording, setRecording] = useState(false);
	const getOrientation = () => {
		if (window?.orientation === 90 || window?.orientation === -90 ) {
			return 'landscape-primary';
		} else if (window.screen?.orientation?.type) {
			return window.screen.orientation.type;
		} else{
			return 'portrait-primary';
		}
	};
	const [error, setError] = useState<string | null>(null);
	const localCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;
	const localHandType = localStorage.getItem(Locals.HAND_TYPE) ?? HandTypes.LEFT;
	const [selectedHandType, setHandType] = useState<string | null>(localHandType);
	const [selectedCameraType, setCameraType] = useState<string | null>(localCameraType);
	const [orientation, setOrientation] = useState(getOrientation());
	const [layerStyle, setLayerStyle] = useState({ position: 'absolute', left: (width - frameWidth) / 2, top: 0, zIndex: 1 });
    const { setProcessing, setModalOpen } = useSplashUi();
	const [isVideoPlaying, setIsVideoPlaying] = useState<boolean>(false);

	const player_video = JSON.parse(localStorage.getItem('player_video') || '{}');
	const player_video_object = player_video?.data?.video;
	const player_webm_video = player_video_object?.asset_webm;
	const player_mp4_video = player_video_object?.asset_mp4;

    useEffect(() => {
        setModalOpen(isVideoPlaying);
    }, [isVideoPlaying, setModalOpen]);

    useEffect(() => {
        return () => {
            setProcessing(false);
            setModalOpen(false);
        };
    }, [setProcessing, setModalOpen]);

	// Orientation event handling
	useEffect(() => {
		const updateOrientation = () => {
			setTimeout(() => {
				setOrientation(getOrientation());
			}, 200);
		};
		window.addEventListener('orientationchange', updateOrientation);
		window.addEventListener('resize', updateOrientation);
		return () => {
			window.removeEventListener('orientationchange', updateOrientation);
			window.removeEventListener('resize', updateOrientation);
		};
	}, []);

	useEffect(() => {
		// Enhanced zoom prevention
		const preventZoom = (e: Event) => {
			// Prevent wheel zoom
			if (e instanceof WheelEvent && e.ctrlKey) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
			// Prevent pinch zoom
			if (e instanceof TouchEvent && e.touches.length === 2) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		const preventKeyboardZoom = (e: KeyboardEvent) => {
			// Prevent keyboard zoom shortcuts
			if ((e.ctrlKey || e.metaKey) && 
				(e.key === '+' || e.key === '-' || e.key === '0' || e.key === '=' || e.key === '_' || 
				 e.keyCode === 61 || e.keyCode === 173 || e.keyCode === 48 || e.keyCode === 109 || e.keyCode === 187)) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		const preventTouchZoom = (e: TouchEvent) => {
			// Prevent any multi-touch gestures
			if (e.touches.length > 1) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		};

		// Enhanced event listeners with capture phase
		document.addEventListener('wheel', preventZoom, { passive: false, capture: true });
		document.addEventListener('keydown', preventKeyboardZoom, { capture: true });
		document.addEventListener('touchstart', preventTouchZoom, { passive: false, capture: true });
		document.addEventListener('touchmove', preventTouchZoom, { passive: false, capture: true });
		document.addEventListener('touchend', preventTouchZoom, { passive: false, capture: true });

		// Prevent double tap zoom with more aggressive timing
		let lastTouchEnd = 0;
		const preventDoubleTapZoom = (e: TouchEvent) => {
			const now = Date.now();
			if (now - lastTouchEnd <= 300) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
			lastTouchEnd = now;
		};

		document.addEventListener('touchend', preventDoubleTapZoom, { passive: false, capture: true });

		// Prevent context menu (can trigger zoom on some devices)
		const preventContextMenu = (e: Event) => {
			e.preventDefault();
			e.stopPropagation();
			return false;
		};
		document.addEventListener('contextmenu', preventContextMenu);

		// Set and enforce viewport meta tag
		const setViewport = () => {
			const viewport = document.querySelector('meta[name="viewport"]');
			if (viewport) {
				viewport.setAttribute('content', 
					'width=device-width, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0, user-scalable=no, viewport-fit=cover'
				);
			}
		};
		setViewport();

		// Monitor viewport changes
		const observer = new MutationObserver(() => {
			setViewport();
		});
		const viewport = document.querySelector('meta[name="viewport"]');
		if (viewport) {
			observer.observe(viewport, { attributes: true, attributeFilter: ['content'] });
		}

		// Prevent zoom at window level
		const preventWindowZoom = (e: any) => {
			if (e.ctrlKey && (e.deltaY || e.detail)) {
				e.preventDefault();
				return false;
			}
		};
		window.addEventListener('wheel', preventWindowZoom, { passive: false, capture: true });

		return () => {
			// Clean up all event listeners
			document.removeEventListener('wheel', preventZoom);
			document.removeEventListener('keydown', preventKeyboardZoom);
			document.removeEventListener('touchstart', preventTouchZoom);
			document.removeEventListener('touchmove', preventTouchZoom);
			document.removeEventListener('touchend', preventTouchZoom);
			document.removeEventListener('touchend', preventDoubleTapZoom);
			document.removeEventListener('contextmenu', preventContextMenu);
			window.removeEventListener('wheel', preventWindowZoom);
			observer.disconnect();
		};
	}, []);

	// Restrict mode: if selfie, only landscape; if portrait, only portrait
	const isSelfie = selectedCameraType === CameraTypes.SELFIE;
	const isPortrait = selectedCameraType === CameraTypes.PORTRAIT;
	const isLandscapeOrientation = orientation.includes('landscape');
	const isPortraitOrientation = orientation.includes('portrait');

	let showRotatePrompt = false;
	if (isSelfie && !isLandscapeOrientation) showRotatePrompt = true;
	if (isPortrait && !isPortraitOrientation) showRotatePrompt = true;

	// Change these if you want a different portrait box
	// const frameWidth = 400;
	// const frameHeight = 600; // 2:3 portrait

	const ios = useMemo(() => isIOS, []);
	const mimeType = useMemo(() => pickRecorderMimeType(), []);

	
	useEffect(() => {
		setFrame({ width, height, originalWidth, originalHeight, frameWidth, frameHeight })
	}, [height, width, originalWidth, originalHeight, frameWidth, frameHeight])

	const canWebRecord = useMemo(() => {
		return (
			typeof MediaRecorder !== "undefined" &&
			typeof (HTMLCanvasElement.prototype as any).captureStream === "function" &&
			!!mimeType
		);
	}, [mimeType]);

	const rotateComponent = <div className="rotate-screen-wrapper">
		<div className='rotate-title'>
			{t('camera.rotate_title')}
		</div>
		<img src={'/images/turn.svg'} alt="" />
	</div>;

	const stopRaf = () => {
		if (rafRef.current) cancelAnimationFrame(rafRef.current);
		rafRef.current = null;
	};

	const cleanupRecordingBits = () => {
		if (canvasStreamRef.current) {
			canvasStreamRef.current.getTracks().forEach((t) => {
				try {
					t.stop();
				} catch { }
			});
			canvasStreamRef.current = null;
		}
		if (silentAudioRef.current) {
			silentAudioRef.current.stop();
			silentAudioRef.current = null;
		}
	};

	const drawLoop = () => {
		const canvas = canvasRef.current!;
		const ctx = canvas.getContext("2d")!;
		const ov = overlayRef.current!;
		const camVideo = webcamRef.current?.video as HTMLVideoElement | undefined;

		const step = () => {
			const rec = recorderRef.current;
			if (!rec || rec.state !== "recording") return;

			const w = canvas.width;
			const h = canvas.height;

			ctx.clearRect(0, 0, w, h);

			// CAMERA
			if (camVideo && camVideo.readyState >= 2 && camVideo.videoWidth) {
				// Mirror if isSelfie && isLandscapeOrientation
				if (isSelfie && isLandscapeOrientation) {
					ctx.save();
					ctx.translate(w, 0);
					ctx.scale(-1, 1);
					drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
					ctx.restore();
				// }else if (isKioskMode) {
				// 	ctx.save();
				// 	ctx.translate(w, 0);
				// 	ctx.scale(-1, 1);
				// 	drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
				// 	ctx.restore();
				} else {
					drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
				}
			}

			// OVERLAY
			if (ov.readyState >= 2 && !ov.paused && !ov.ended) {
				try {
					if (ov.videoWidth && ov.videoHeight) {
						drawCover(ctx, ov, ov.videoWidth, ov.videoHeight, 0, 0, w, h);
					} else {
						ctx.drawImage(ov, 0, 0, w, h);
					}
				} catch {
					// ignore overlay draw failures
				}
			}

			rafRef.current = requestAnimationFrame(step);
		};

		step();
	};

	const startWebRecording = async () => {
		setError(null);
		setCountdown(15);

		if (!canWebRecord) {
			setError("Recording not supported in this browser.");
			return;
		}

		const camVideo = webcamRef.current?.video as HTMLVideoElement | undefined;
		const ov = overlayRef.current!;
		const canvas = canvasRef.current!;

		if (!camVideo) {
			setError("Camera is not ready yet.");
			return;
		}

		// iOS/Safari: play must be inside a user gesture handler
		await Promise.allSettled([camVideo.play(), ov.play()]);
		await new Promise((r) => setTimeout(r, 120));

		// Use actual camera dimensions once available
		const srcW = camVideo.videoWidth || 720;
		const srcH = camVideo.videoHeight || 1080;

		// Cap size for iOS stability
		const { w, h } = clampCanvasSize(srcW, srcH, ios ? 480 : 720);

		// Set canvas dimensions and aspect ratio for kiosk mode and others
		if (isKioskMode) {
			// Always portrait 2:3 in kiosk mode
			canvas.width = w;
			canvas.height = Math.round((w * 3) / 2);
		} else if ((selectedCameraType === CameraTypes.SELFIE && orientation.includes('landscape'))) {
			// Landscape: width > height (e.g., 3:2)
			canvas.width = w;
			canvas.height = Math.round((w * 2) / 3);
		} else {
			// Portrait: height > width (e.g., 2:3)
			canvas.width = w;
			canvas.height = Math.round((w * 3) / 2);
		}

		const stream = canvas.captureStream(30);
		canvasStreamRef.current = stream;

		// iOS: add silent audio (helps avoid tiny blobs)
		if (!silentAudioRef.current) silentAudioRef.current = createSilentAudio();
		if (silentAudioRef.current) {
			try {
				stream.addTrack(silentAudioRef.current.track);
			} catch { }
		}

		let rec: MediaRecorder;
		try {
			rec = new MediaRecorder(stream, { mimeType: mimeType! });
		} catch (e) {
			console.error(e);
			cleanupRecordingBits();
			setError("MediaRecorder failed to start on this browser.");
			return;
		}

		recorderRef.current = rec;
		chunksRef.current = [];

		rec.ondataavailable = (e) => {
			if (e.data && e.data.size > 0) chunksRef.current.push(e.data);
		};

		rec.onstop = () => {
			stopRaf();

			const finalType = rec.mimeType || mimeType || "video/webm";
			const blob = new Blob(chunksRef.current, { type: finalType });
			chunksRef.current = [];

			cleanupRecordingBits();

			// iOS tiny-header failure guard
			if (ios && blob.size < 50_000) {
				setError(
					"iOS Safari produced an unusable recording (tiny file). This is a Safari limitation with canvas recording."
				);
				return;
			}

			// Instead of downloading, show video preview
			const url = URL.createObjectURL(blob);
			setPreviewUrl(url);
			setPreviewBlob(blob);
		};

		setRecording(true);
		rec.start(1000); // timeslice helps some Safari builds
		drawLoop();

		// Start countdown timer
		let current = 15;
		setCountdown(current);
		const interval = setInterval(() => {
			current -= 1;
			setCountdown(current);
			if (current <= 0) {
				clearInterval(interval);
				setCountdown(null);
			}
		}, 1000);
	};

	const stopWebRecording = () => {
		const rec = recorderRef.current;
		if (!rec) return;

		setRecording(false);
		setCountdown(null);

		// iOS: force final chunk
		try {
			if (rec.state === "recording") rec.requestData();
		} catch { }

		setTimeout(() => {
			try {
				if (rec.state !== "inactive") rec.stop();
			} catch { }
			recorderRef.current = null;
		}, 150);
	};

	const OverlayVideo = useMemo(() => {
		return (
			<video
				ref={overlayRef}
				src={isIOS ? `${APP_BASE_URL}/storage/${player_mp4_video}` : `${APP_BASE_URL}/storage/${player_webm_video}`}
				crossOrigin="anonymous"
				style={{
				position: "absolute",
				inset: 0,
				width: "100%",
				height: "100%",
				zIndex: 2,
				pointerEvents: "none",
				objectFit: "cover", // ✅ key
				objectPosition: "center",
			}}
				playsInline
				muted
				onPlay={() => setIsVideoPlaying(true)}
				onEnded={() => { setIsVideoPlaying(false); stopWebRecording(); }}
			/>
		);
	}, [player_mp4_video, player_webm_video]);


	const RenderWebcam = useMemo(() => {
		// Only render webcam if orientation is allowed
		if (showRotatePrompt) return null;
			// let aspectRatio = 2 / 3;
			let mirrored = false;
			let facingMode;
			// let mirrored = selectedCameraType == CameraTypes.SELFIE;
			if (isKioskMode) {
				// aspectRatio = 2 / 3;
				facingMode = 'user';
				// mirrored = true;
			} else if (isSelfie && isLandscapeOrientation) {
				// aspectRatio = 3 / 2;
				facingMode = 'user';
				mirrored = true;
			} else if (isPortrait && isPortraitOrientation) {
				// aspectRatio = 2 / 3;
				facingMode = 'environment';
			}
			return (
				<Webcam
					ref={webcamRef}
					audio={false}
					screenshotFormat="image/jpeg"
					screenshotQuality={1}
					videoConstraints={{
						facingMode: facingMode,
						aspectRatio: 1.5,
					}}
					height={frameHeight}
					width={frameWidth}
					mirrored={mirrored}
					onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
					onLoad={() => {}}
					imageSmoothing={true}
					style={{
						// position: "relative",
						// inset: 0,
						// width: "100%",
						// height: "100%",
						objectFit: "cover",
						// objectPosition: "center",
						// zIndex: 1,
					}}
					onUserMediaError={(err) => {
						console.error("[onUserMediaError]", err);
						setError("Camera permission denied/unavailable.");
					}}
				/>
			);
	}, [frameWidth, frameHeight, selectedCameraType, isKioskMode, showRotatePrompt, isSelfie, isPortrait, isLandscapeOrientation, isPortraitOrientation]);

	const handleRetry = () => {
		if (previewUrl) URL.revokeObjectURL(previewUrl);
		setPreviewUrl(null);
		setTimeout(() => {
			overlayRef.current?.play();
			startWebRecording();
		}, 200);
	};

		// Set class based on orientation
		const pageClass = isLandscapeOrientation ? 'live-view-page h-100vh selfie-page' : 'live-view-page video-page-height';
		return (
			<section className={`proximus-photo-section webcam-recorder ${pageClass}`}>
					<LogoHeader showBackIcon={true} />
					{error && (
						<div style={{ color: "crimson", marginBottom: 10, maxWidth: 600 }}>
							{error}
						</div>
					)}
						<>
						<div className="d-flex justify-content-center align-items-center">
							<div className={`photo-video-section mx-auto ${selectedHandType}`}>
								{isLandscapeOrientation && (
									<div className="back-arrow-wrapper">
										<BackArrowLight onClick={() => navigate(-1)} />
									</div>
								)}
								<div
									className={`ph-vd-div position-relative ${
										!isLandscapeOrientation ? 'portrait-video webcam' : 'selfie-webcam'
									}`}
									style={
										!isLandscapeOrientation || orientation.includes('portrait')
											? { height: frameHeight }
											: { width: frameWidth, height: frameHeight, top: layerStyle.top }
										}
								>
									{/* Recording icon */}
									{recording && !showRotatePrompt &&  <RecordIcon />  }

									{/* Webcam preview */}
									{RenderWebcam}

									{/* Overlay preview */}
									{!showRotatePrompt && OverlayVideo}

									{/* Show rotate prompt if orientation is not allowed */}
									{showRotatePrompt && rotateComponent}

									<canvas ref={canvasRef} style={{ display: "none" }} />
									
									{previewUrl &&
										<>
											<div className="captured-img-wrapper">
												<video src={previewUrl} muted autoPlay loop className="captured-img" playsInline>
												Your browser does not support the video tag.
												</video>
											</div>
										</>
									}
								</div>
								{isLandscapeOrientation && (
									<div className="bottom-actions" style={{width: 220}}>
										<LogoHeader showBackIcon={true} />
										{!recording && !previewUrl && !showRotatePrompt && (
											<button 
												className="btn" 
												onClick={() => { overlayRef.current?.play(); startWebRecording()} } 
											>
												<img
													className="sutter-img"
													src="/front/assets/img/shutter-button.svg"
													alt=""
												/>
											</button>
											
										)} 
										{(previewUrl || uploadResponse) && (
										<CapturePictureActions 
											capturedUrl={uploadResponse ? uploadResponse?.content_url : previewUrl} 
											sendImage={previewBlob}
											handleRefresh={handleRetry} 
											contentType="video"
										/>
										)}
									</div>
								)}
							</div>
							</div>
							{!isLandscapeOrientation && (
								<div className="text-center d-flex justify-content-center align-items-center pt-4" style={{ marginTop: 12 }}>
									{!recording && !showRotatePrompt && !previewUrl && !previewBlob && (
									<button 
										className="btn" 
										onClick={() => { overlayRef.current?.play(); startWebRecording() }} 
									>
										<img
										className="sutter-img"
										src="/front/assets/img/shutter-button.svg"
										alt=""
										/>
									</button>
									)}
									{/* Countdown overlay */}
									{recording && countdown !== null && countdown >= 0 && (
										<div className="video-countdown">
											{countdown}
										</div>
									 )} 
									
									{(previewUrl || uploadResponse) && (
									<CapturePictureActions 
										capturedUrl={uploadResponse?.content_url || previewUrl} 
										sendImage={previewBlob}
										handleRefresh={handleRetry} 
										contentType="video"
									/>
									)}
								</div>
								)}
						</div>
			</section>
		);
}
export default WebcamWithOverlayRecorder;