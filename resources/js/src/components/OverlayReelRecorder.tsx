import React, { useEffect, useMemo, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import Webcam from "react-webcam";
import LogoHeader from "../components/common/LogoHeader";
import { deviceOsType } from "../hooks/useDeviceType";
import { APP_BASE_URL, IS_KIOSK_MODE } from "../helpers/constants";
import { FrameSize, useWindowSize } from "../hooks/useWidnowSize";
import { CameraTypes, HandTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import CapturePictureActions from "../components/CapturePictureActions";
import RecordIcon from "../components/common/RecordIcon";
import BackArrowLight from "../components/common/BackArrowLight";
import { useSplashUi } from "../context/SplashUiContext";
import { set } from "date-fns";
import HighQualityCamera from "../pages/HighQualityCamera";
import { AppSettingApi } from "../Apis/PROXClient";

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

function clampCanvasToBox(targetW: number, targetH: number, maxW: number, maxH: number) {
	if (!targetW || !targetH) return { w: Math.min(maxW, 720), h: Math.min(maxH, 1080) };
	const scale = Math.min(1, maxW / targetW, maxH / targetH);
	return {
		w: Math.max(2, Math.round(targetW * scale)),
		h: Math.max(2, Math.round(targetH * scale)),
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

function drawFill(
	ctx: CanvasRenderingContext2D,
	source: CanvasImageSource,
	dx: number,
	dy: number,
	dW: number,
	dH: number
) {
	ctx.drawImage(source, dx, dy, dW, dH);
}

interface OverlayReelRecorderProps {
	webcam: React.ReactNode;
	externalWebcamRef?: React.RefObject<Webcam>;
	embedded?: boolean;
	onCapture?: boolean;
	setStartCountDown?: (val: boolean) => void;
	setOnCapture?: (val: boolean) => void;
	// setShowSliderButton?: (val: boolean) => void;
	setUserInteracted?: (val: boolean) => void;
	onClose?: () => void;
	onCapturePictureActions?: (data: { capturedUrl: string, sendImage: Blob | null, imageName?: string, contentType?: string, handleRefresh?: () => void }) => void;
	cameraObjectFit?: "cover" | "fill";
}

const OverlayReelRecorder: React.FC<OverlayReelRecorderProps> = ({ webcam, externalWebcamRef, embedded = false, onCapture, setStartCountDown, setOnCapture, setUserInteracted, onClose, onCapturePictureActions, cameraObjectFit = "cover" }) => {
		// Start recording when onCapture becomes true
	useEffect(() => {
		if (onCapture) {
			overlayRef.current?.play();
			startWebRecording();
		}
	}, [onCapture]);
	// Ref for overlay video
	const overlayRef = useRef<HTMLVideoElement>(null);
	const overlayImageRef = useRef<HTMLImageElement | null>(null);
	// Ref for webcam
	const internalWebcamRef = useRef<any>(null);
	const webcamRef = externalWebcamRef ?? internalWebcamRef;
	const reelHqCameraRef = useRef<any>(null);

	const isKioskMode = IS_KIOSK_MODE;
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
	const [overlayImageUrl, setOverlayImageUrl] = useState<string>("");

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


	// Restrict mode: if selfie, only landscape; if portrait, only portrait
	const isSelfie = selectedCameraType === CameraTypes.SELFIE;
	const isPortrait = selectedCameraType === CameraTypes.PORTRAIT;
	const isLandscapeOrientation = orientation.includes('landscape');
	const isPortraitOrientation = orientation.includes('portrait');

	let showRotatePrompt = false;
	if (isSelfie && !isLandscapeOrientation) showRotatePrompt = true;
	if (isPortrait && !isPortraitOrientation) showRotatePrompt = true;

	const ios = useMemo(() => isIOS, []);
	const mimeType = useMemo(() => pickRecorderMimeType(), []);

	useEffect(() => {
		const teamId = localStorage.getItem(Locals.TEAM_ID);
		const key = teamId === '2' ? 'selfie_flames_overlay_image' : 'selfie_devils_overlay_image';
		const is_kiosk = IS_KIOSK_MODE;

		AppSettingApi.getSettingsValue([key], is_kiosk)
			.then((res) => {
			const overlayUrl = res?.data?.data?.values?.[key] ?? "";
			setOverlayImageUrl(overlayUrl);
			})
			.catch((err) => {
				console.error("Failed to load overlay image URL", err);
			});
	}, []);

	useEffect(() => {
		if (!overlayImageUrl) {
			overlayImageRef.current = null;
			return;
		}

		const image = new Image();
		image.crossOrigin = "anonymous";
		image.src = overlayImageUrl;
		image.onload = () => {
			overlayImageRef.current = image;
		};
		image.onerror = () => {
			overlayImageRef.current = null;
		};
	}, [overlayImageUrl]);

	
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
					if (cameraObjectFit === "fill") {
						drawFill(ctx, camVideo, 0, 0, w, h);
					} else {
						drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
					}
					ctx.restore();
				} else {
					if (cameraObjectFit === "fill") {
						drawFill(ctx, camVideo, 0, 0, w, h);
					} else {
						drawCover(ctx, camVideo, camVideo.videoWidth, camVideo.videoHeight, 0, 0, w, h);
					}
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

			// IMAGE OVERLAY
			const overlayImage = overlayImageRef.current;
			if (overlayImage) {
				try {
					if (overlayImage.naturalWidth && overlayImage.naturalHeight) {
						drawCover(ctx, overlayImage, overlayImage.naturalWidth, overlayImage.naturalHeight, 0, 0, w, h);
					} else {
						ctx.drawImage(overlayImage, 0, 0, w, h);
					}
				} catch {
					// ignore image overlay draw failures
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

		const isLandscapeReel =
			!isKioskMode &&
			selectedCameraType === CameraTypes.SELFIE &&
			orientation.includes("landscape");

		const aspectRatio = isLandscapeReel ? 3 / 2 : 2 / 3;
		const maxCanvas = ios
			? { width: 720, height: 1080 }
			: { width: 720, height: 1080 };

		let targetW = srcW;
		let targetH = Math.round(targetW / aspectRatio);

		if (targetH > srcH) {
			targetH = srcH;
			targetW = Math.round(targetH * aspectRatio);
		}

		const { w, h } = clampCanvasToBox(targetW, targetH, maxCanvas.width, maxCanvas.height);
		canvas.width = w;
		canvas.height = h;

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
				src={isIOS ? `${APP_BASE_URL}/storage/${player_mp4_video}` : `${APP_BASE_URL}/storage/${player_webm_video}`}
				crossOrigin="anonymous"
				style={{
				position: "absolute",
				inset: 0,
				width: "100%",
				height: "100%",
				zIndex: 2,
				pointerEvents: "none",
				objectFit: "cover", 
				objectPosition: "center",
			}}
				playsInline
				muted
				onPlaying={() => {
					setIsVideoPlaying(true);
					if (setStartCountDown) setStartCountDown(true);
				}}
				onEnded={() => {
					setIsVideoPlaying(false);
					stopWebRecording();
					if (setStartCountDown) setStartCountDown(false);
				}}
			/>
		);
	}, [player_mp4_video, player_webm_video, setStartCountDown]);

		const handleRetry = () => {
			if (previewUrl) URL.revokeObjectURL(previewUrl);
			setPreviewUrl(null);
			setPreviewBlob(null);
			setUploadResponse(null);
			setError(null);
			setRecording(false);
			if (setStartCountDown) setStartCountDown(false);
			// if (setShowSliderButton) setShowSliderButton(true);
			if (setOnCapture) setOnCapture(false);
			if (setUserInteracted) setUserInteracted(false);
			if (overlayRef.current) {
				overlayRef.current.pause();
				overlayRef.current.currentTime = 0;
			}
			if (onClose) onClose();
			if (onCapturePictureActions) {
				onCapturePictureActions({
					capturedUrl: '',
					sendImage: null,
				contentType: 'video',
					handleRefresh: handleRetry
				});
			}
			setTimeout(() => {
				// if (setShowSliderButton) setShowSliderButton(false);
				if (setUserInteracted) setUserInteracted(true);
				if (setOnCapture) setOnCapture(true);
			}, 0);
		};

	return (
		<>
			{error && (
				<div style={{ color: "crimson", marginBottom: 10, maxWidth: 600 }}>
					{error}
				</div>
			)}
			{embedded && (
				isLandscapeOrientation ? (
					<>
					{/* for Selfie mode */}
						{recording && !showRotatePrompt && <RecordIcon />}
						{!showRotatePrompt && overlayImageUrl && (
							<img
								src={overlayImageUrl}
								alt="overlay"
								crossOrigin="anonymous"
								style={{
									position: "absolute",
									inset: 0,
									width: "100%",
									height: "100%",
									zIndex: 3,
									pointerEvents: "none",
									objectFit: "cover",
									objectPosition: "center",
								}}
							/>
						)}
						{!showRotatePrompt && OverlayVideo}
						<canvas ref={canvasRef} style={{ display: "none" }} />
						{previewUrl && (
							<div className="captured-img-wrapper">
								<video src={previewUrl} muted autoPlay loop className="captured-img" playsInline>
									Your browser does not support the video tag.
								</video>
							</div>
						)}
						{/* <p>selfie</p> */}
						{(previewUrl || uploadResponse) && (
							onCapturePictureActions && onCapturePictureActions({
								capturedUrl: uploadResponse ? uploadResponse?.content_url : previewUrl,
								sendImage: previewBlob,
								contentType: 'video',
								handleRefresh: handleRetry
							})
						)}
					</>
				) : (
					<>
					{/* for Portrait mode */}
						{recording && !showRotatePrompt && <RecordIcon />}
						{!showRotatePrompt && overlayImageUrl && (
							<img
								className="overlay-image"
								src={overlayImageUrl}
								alt="overlay"
								crossOrigin="anonymous"
								style={{
									position: "absolute",
									inset: 0,
									width: "100%",
									height: "100%",
									zIndex: 3,
									pointerEvents: "none",
									objectFit: "cover",
									objectPosition: "center",
								}}
							/>
						)}
						{!showRotatePrompt && OverlayVideo}
						<canvas ref={canvasRef} style={{ display: "none" }} />
						{previewUrl && (
							<div className="captured-img-wrapper">
								<video src={previewUrl} muted autoPlay loop className="captured-img" playsInline>
									Your browser does not support the video tag.
								</video>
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
					</>
				)
			)}
			<HighQualityCamera
				ref={reelHqCameraRef}
				onPhotoCaptured={() => {}}
			/>
		</>
	);
}
export default OverlayReelRecorder;

