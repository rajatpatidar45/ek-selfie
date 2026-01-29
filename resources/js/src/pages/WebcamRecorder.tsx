import React, { useEffect, useMemo, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import Webcam from "react-webcam";
import LogoHeader from "../components/common/LogoHeader";
import { deviceOsType } from "../hooks/useDeviceType";
import { API_BASE_URL, IS_KIOSK_MODE } from "../helpers/constants";
import { FrameSize, useWindowSize } from "../hooks/useWidnowSize";
import { CameraTypes, HandTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import { t } from "i18next";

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

export default function WebcamWithOverlayRecorder() {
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

	const player_video = JSON.parse(localStorage.getItem('player_video') || '{}');
	const player_video_object = player_video?.data?.video;
	const player_webm_video = player_video_object?.asset_webm;
	const player_mp4_video = player_video_object?.asset_mp4;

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
				drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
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
		};

		setRecording(true);
		rec.start(1000); // timeslice helps some Safari builds
		drawLoop();
	};

	const stopWebRecording = () => {
		const rec = recorderRef.current;
		if (!rec) return;

		setRecording(false);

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
				src={isIOS ? `${API_BASE_URL}/storage/${player_mp4_video}` : `${API_BASE_URL}/storage/${player_webm_video}`}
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
				onEnded={stopWebRecording}
			/>
		);
	}, [player_mp4_video, player_webm_video]);


	const RenderWebcam = useMemo(() => {
		// Only render webcam if orientation is allowed
		if (showRotatePrompt) return null;
			let aspectRatio = 2 / 3;
			let facingMode = selectedCameraType == CameraTypes.SELFIE ? 'user' : 'environment';
			// let mirrored = selectedCameraType == CameraTypes.SELFIE;
			if (isKioskMode) {
				aspectRatio = 2 / 3;
				facingMode = 'user';
				// mirrored = true;
			} else if (isSelfie && isLandscapeOrientation) {
				aspectRatio = 3 / 2;
			} else if (isPortrait && isPortraitOrientation) {
				aspectRatio = 2 / 3;
			}
			return (
				<Webcam
					ref={webcamRef}
					audio={false}
					screenshotFormat="image/jpeg"
					screenshotQuality={1}
					videoConstraints={{
						facingMode: facingMode,
						aspectRatio: aspectRatio,
					}}
					height={frameHeight}
					width={frameWidth}
					// mirrored={mirrored}
					onUserMedia={(stream) => console.info("[onUserMedia]", stream)}
					onLoad={() => {}}
					imageSmoothing={true}
					style={{
						position: "relative",
						inset: 0,
						width: "100%",
						height: "100%",
						objectFit: "cover",
						objectPosition: "center",
						zIndex: 1,
					}}
					onUserMediaError={(err) => {
						console.error("[onUserMediaError]", err);
						setError("Camera permission denied/unavailable.");
					}}
				/>
			);
	}, [frameWidth, frameHeight, selectedCameraType, isKioskMode, showRotatePrompt, isSelfie, isPortrait, isLandscapeOrientation, isPortraitOrientation]);

		// Set class based on orientation
		const pageClass = isLandscapeOrientation ? 'landscape-page h-100vh selfie-page' : 'portrait-page live-view-page filter-page video-real-page';
		return (
			<section className="proximus-form-section choose-section">
				<div className={`proximus-photo-section justify-content-around logo-header ${pageClass}`}>
					<LogoHeader showBackIcon={true} />
					{error && (
						<div style={{ color: "crimson", marginBottom: 10, maxWidth: 600 }}>
							{error}
						</div>
					)}

					{orientation.includes('portrait') && (
						<>
							<div className={`photo-video-section ${selectedHandType}`}>
								<div
									className={`ph-vd-div position-relative ${
										!isLandscapeOrientation ? 'filter-video-h' : ''
									}`}
									style={{ height: frameHeight }}
								>
									{RenderWebcam}
									{!showRotatePrompt && OverlayVideo}
									{showRotatePrompt && rotateComponent}
									<canvas ref={canvasRef} style={{ display: "none" }} />
									
									{previewUrl && (
										<div style={{ position: 'absolute', top: 0, left: 0, width: '100%', height: '100%', zIndex: 10, background: 'rgba(0,0,0,0.8)', display: 'flex', alignItems: 'center', justifyContent: 'center', flexDirection: 'column' }}>
											<video
												src={previewUrl}
												controls
												autoPlay
												style={{ maxWidth: '90%', maxHeight: '70%', borderRadius: 8, background: '#000', marginBottom: 24 }}
											/>
											<div style={{ display: 'flex', gap: 24, marginBottom: 16 }}>
												<button
													style={{ padding: '12px 32px', fontSize: 18, borderRadius: 8, background: '#28a745', color: '#fff', border: 'none', cursor: 'pointer', fontWeight: 600 }}
													onClick={() => {
														if (previewUrl) URL.revokeObjectURL(previewUrl);
														setPreviewUrl(null);
														navigate('/funfactor');
													}}
												>
													Yes
												</button>
												<button
													style={{ padding: '12px 32px', fontSize: 18, borderRadius: 8, background: '#dc3545', color: '#fff', border: 'none', cursor: 'pointer', fontWeight: 600 }}
													onClick={() => {
														if (previewUrl) URL.revokeObjectURL(previewUrl);
														setPreviewUrl(null);
														setTimeout(() => {
															overlayRef.current?.play();
															startWebRecording();
														}, 200);
													}}
												>
													No
												</button>
											</div>
											<button
												style={{ position: 'absolute', top: 20, right: 20, zIndex: 11, background: 'crimson', color: '#fff', border: 'none', borderRadius: '50%', width: 40, height: 40, fontSize: 24, cursor: 'pointer' }}
												onClick={() => {
													if (previewUrl) URL.revokeObjectURL(previewUrl);
													setPreviewUrl(null);
												}}
												title="Close preview"
											>
												×
											</button>
										</div>
									)}
								</div>
							</div>

							<div className="choose-div m-0">
								<div className="logo-div logo-div-3">
									<img src={`/front/assets/img/logo.svg`} alt="" className="logo" />
								</div>
								<div className="text-center" style={{ marginTop: 12 }}>
									{!recording && !showRotatePrompt && (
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
								</div>
							</div>
						</>
					)}

					{orientation.includes('landscape') && (
						<div style={{ 
							display: 'flex', 
							width: '100%', 
							height: 'calc(100vh - 40px)',
							gap: '20px',
							overflow: 'hidden',
							alignItems: 'stretch', 
							justifyContent: 'flex-start'
						}}>
							<div className={`photo-video-section ${selectedHandType}`} style={{ 
								flex: '1 1 auto',
								minWidth: 0,
								display: 'flex',
								alignItems: 'center',
								justifyContent: 'center',
								backgroundColor: 'transparent',
								height: 'auto',
								background: 'none'
							}}>
								<div className="ph-vd-div position-relative" style={{
									width: frameWidth,
									height: frameHeight,
									maxWidth: '100%',
									maxHeight: '100%'
								}}>
									{RenderWebcam}
									{!showRotatePrompt && OverlayVideo}
									{showRotatePrompt && rotateComponent}
									<canvas ref={canvasRef} style={{ display: "none" }} />
									
									{previewUrl && (
										<div style={{ position: 'absolute', top: 0, left: 0, width: '100%', height: '100%', zIndex: 10, background: 'rgba(0,0,0,0.8)', display: 'flex', alignItems: 'center', justifyContent: 'center', flexDirection: 'column' }}>
											<video
												src={previewUrl}
												controls
												autoPlay
												style={{ maxWidth: '90%', maxHeight: '70%', borderRadius: 8, background: '#000', marginBottom: 24 }}
											/>
											<div style={{ display: 'flex', gap: 24, marginBottom: 16 }}>
												<button
													style={{ padding: '12px 32px', fontSize: 18, borderRadius: 8, background: '#28a745', color: '#fff', border: 'none', cursor: 'pointer', fontWeight: 600 }}
													onClick={() => {
														if (previewUrl) URL.revokeObjectURL(previewUrl);
														setPreviewUrl(null);
														navigate('/funfactor');
													}}
												>
													Yes
												</button>
												<button
													style={{ padding: '12px 32px', fontSize: 18, borderRadius: 8, background: '#dc3545', color: '#fff', border: 'none', cursor: 'pointer', fontWeight: 600 }}
													onClick={() => {
														if (previewUrl) URL.revokeObjectURL(previewUrl);
														setPreviewUrl(null);
														setTimeout(() => {
															overlayRef.current?.play();
															startWebRecording();
														}, 200);
													}}
												>
													No
												</button>
											</div>
											<button
												style={{ position: 'absolute', top: 20, right: 20, zIndex: 11, background: 'crimson', color: '#fff', border: 'none', borderRadius: '50%', width: 40, height: 40, fontSize: 24, cursor: 'pointer' }}
												onClick={() => {
													if (previewUrl) URL.revokeObjectURL(previewUrl);
													setPreviewUrl(null);
												}}
												title="Close preview"
											>
												×
											</button>
										</div>
									)}
								</div>
							</div>

							<div className="choose-div m-0" style={{ 
								display: 'flex', 
								flexDirection: 'column', 
								alignItems: 'center', 
								justifyContent: 'center',
								flex: '0 0 auto',
								minWidth: 220
							}}>
								<div className="logo-div logo-div-3">
									<img src={`/front/assets/img/logo.svg`} alt="" className="" />
								</div>
								<div className="text-center" style={{ marginTop: 12 }}>
									{!recording && !showRotatePrompt && (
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
								</div>
							</div>
						</div>
					)}
				</div>
			</section>
		);
}