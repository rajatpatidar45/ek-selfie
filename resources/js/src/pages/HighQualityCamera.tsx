import React, { CSSProperties, useEffect, useRef, useState, forwardRef, useImperativeHandle } from "react";
import { ENABLE_FLASH_EFFECT, IS_KIOSK_MODE } from "../helpers/constants";
import { CameraTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import { useWindowSize } from "../hooks/useWidnowSize";
import { read } from "@popperjs/core";
import { deviceOsType } from "../hooks/useDeviceType";

type HighQualityCameraProps = {
    onPhotoCaptured?: (blob: Blob) => void;
    onCameraErrorChange?: (cameraError: string | null) => void;
    onCameraReadyChange?: (isReady: boolean) => void;
    showPreview?: boolean;
    videoClassName?: string;
    videoStyle?: CSSProperties;
    facingMode?: "user" | "environment";
    mirrored?: boolean;
};

const HighQualityCamera = forwardRef<any, HighQualityCameraProps>(({
    onPhotoCaptured,
    onCameraErrorChange,
    onCameraReadyChange,
    showPreview = false,
    videoClassName = "",
    videoStyle,
    facingMode: facingModeProp,
    mirrored

}, ref) => {
    const videoRef = useRef(null);
    const streamRef = useRef(null);     
    const trackListenersCleanupRef = useRef<null | (() => void)>(null);
    const initWatchdogTimeoutRef = useRef<number | null>(null);
    const trackMuteTimeoutRef = useRef<number | null>(null);
    const hasReportedCameraFailureRef = useRef(false);
    const [imageCapture, setImageCapture] = useState(null);
    const [error, setError] = useState(null);
    const [finalImage, setFinalImage] = useState(null);
    const [showFlash, setShowFlash] = useState(false); // Flash effect state
    const localCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;
    const [selectedCameraType] = useState(localCameraType);
    const isKioskMode = IS_KIOSK_MODE;
    const { originalHeight, originalWidth } = useWindowSize();
	const handtype = localStorage.getItem(Locals.HAND_TYPE);  
	const [cameraError, setCameraError] = useState<string | null>(null);
    const shouldMirrorPreview = mirrored ?? (selectedCameraType === CameraTypes.SELFIE || isKioskMode);

    useEffect(() => {
        onCameraErrorChange?.(cameraError);
    }, [cameraError, onCameraErrorChange]);

    useEffect(() => {
        onCameraReadyChange?.(false);
    }, [onCameraReadyChange]);

	function getCameraErrorMessage(err?: any) {
		const errorName = err?.name;

		if (errorName === "NotAllowedError" || errorName === "SecurityError") {
			return "Camera access was blocked. Please allow camera permission and try again.";
		}

		if (
			errorName === "NotReadableError" ||
			errorName === "TrackStartError" ||
			errorName === "AbortError"
		) {
			return "Camera is busy or became unavailable. Close other apps or tabs using the camera and try again.";
		}

		if (errorName === "NotFoundError" || errorName === "DevicesNotFoundError") {
			return "No camera was found on this device.";
		}

		if (errorName === "OverconstrainedError" || errorName === "ConstraintNotSatisfiedError") {
			return "This camera does not support the requested capture settings.";
		}

		return "Unable to access camera";
	}

	function clearTrackListeners() {
		trackListenersCleanupRef.current?.();
		trackListenersCleanupRef.current = null;
        clearTrackMuteTimeout();
	}

	function clearInitWatchdog() {
		if (initWatchdogTimeoutRef.current !== null) {
			window.clearTimeout(initWatchdogTimeoutRef.current);
			initWatchdogTimeoutRef.current = null;
		}
	}

    function clearTrackMuteTimeout() {
        if (trackMuteTimeoutRef.current !== null) {
            window.clearTimeout(trackMuteTimeoutRef.current);
            trackMuteTimeoutRef.current = null;
        }
    }

	function reportCameraUnavailable(message: string, context?: unknown) {
		if (hasReportedCameraFailureRef.current) return;
		hasReportedCameraFailureRef.current = true;
		// console.error("Camera not available", { message, context });
		// window.alert(`Camera not available: ${message}`);
		onCameraReadyChange?.(false);
		setCameraError(message);
		setError(message);
	}

	function attachTrackStateListeners(stream: MediaStream, options?: { tolerateStartupMute?: boolean }) {
		clearTrackListeners();

		const track = stream.getVideoTracks()[0];
		if (!track) return;
        const tolerateStartupMute = options?.tolerateStartupMute === true;

		const handleCameraUnavailable = () => {
            clearTrackMuteTimeout();
			const unavailableMessage = "Camera is busy or became unavailable. Close other apps or tabs using the camera and try again.";
			reportCameraUnavailable(unavailableMessage, {
				type: "track-unavailable",
				readyState: track.readyState,
				muted: track.muted
			});
		};

		const handleTrackEnded = () => {
			handleCameraUnavailable();
		};

		const handleTrackMute = () => {
			if (track.readyState === "ended") {
				handleCameraUnavailable();
                return;
			}

            if (!track.muted) {
                clearTrackMuteTimeout();
                return;
            }

            if (!tolerateStartupMute) {
                handleCameraUnavailable();
                return;
            }

            clearTrackMuteTimeout();
            trackMuteTimeoutRef.current = window.setTimeout(() => {
                if (track.readyState === "ended" || track.muted) {
                    handleCameraUnavailable();
                }
            }, 1500);
		};

        const handleTrackUnmute = () => {
            clearTrackMuteTimeout();
        };

		track.addEventListener("ended", handleTrackEnded);
		track.addEventListener("mute", handleTrackMute);
		track.addEventListener("unmute", handleTrackUnmute);

		track.onended = handleTrackEnded;
		track.onmute = handleTrackMute;
		track.onunmute = handleTrackUnmute;

		trackListenersCleanupRef.current = () => {
			track.removeEventListener("ended", handleTrackEnded);
			track.removeEventListener("mute", handleTrackMute);
			track.removeEventListener("unmute", handleTrackUnmute);
			if (track.onended === handleTrackEnded) track.onended = null;
			if (track.onmute === handleTrackMute) track.onmute = null;
			if (track.onunmute === handleTrackUnmute) track.onunmute = null;
            clearTrackMuteTimeout();
		};
	}

async function getBestStream({ facingMode }) {
  // 1) Safe initial request (avoid IPC by not forcing dimensions up front)
  const stream = await navigator.mediaDevices.getUserMedia({
    video: {
      facingMode,
      resizeMode: "none",
      frameRate: { ideal: 30 }
    },
    audio: false
  });

  const track = stream.getVideoTracks()[0];

  const caps = track.getCapabilities?.() || {};
  const initialSettings = track.getSettings?.() || {};

//   console.log("[Camera Capabilities]", caps);
//   console.log("[Camera Initial Settings]", initialSettings);

  // 2) Compute "nice" target values from caps (cap to something stable)
  const targetWidth =
    caps.width && typeof caps.width === "object"
      ? Math.min(caps.width.max ?? 1920, 1920)
      : undefined;

  const targetHeight =
    caps.height && typeof caps.height === "object"
      ? Math.min(caps.height.max ?? 1080, 1080)
      : undefined;

  const targetFps =
    caps.frameRate && typeof caps.frameRate === "object"
      ? Math.min(caps.frameRate.max ?? 30, 30)
      : 30;

  // console.log("[Camera Targets]", { targetWidth, targetHeight, targetFps });

  // 3) Try to upgrade (best-effort)
  // IMPORTANT: applyConstraints may fail on some Androids; keep it guarded.
  try {
    const nextConstraints = {
      resizeMode: "none",
      ...(targetWidth ? { width: { ideal: targetWidth } } : {}),
      ...(targetHeight ? { height: { ideal: targetHeight } } : {}),
      ...(targetFps ? { frameRate: { ideal: targetFps } } : {})
    };

    await track.applyConstraints(nextConstraints);
  } catch (e) {
    console.warn("[applyConstraints rejected]", e?.name || e);
  }

  // 4) Log final negotiated settings (THIS is what determines quality)
  const finalSettings = track.getSettings?.() || {};
  // console.log(
  //   "[Camera Final Settings]",
  //   `${finalSettings.width}x${finalSettings.height}`,
  //   "fps:",
  //   finalSettings.frameRate
  // );

  return stream;
}

    async function getIOSQualityStream({ facingMode }) {
        const qualityRequests = [
            {
            video: {
                facingMode,
                width: { ideal: 1920 },
                height: { ideal: 1080 },
                frameRate: { ideal: 30 }
            },
            audio: false
            },
            {
            video: {
                facingMode,
                width: { ideal: 1280 },
                height: { ideal: 720 },
                frameRate: { ideal: 30 }
            },
            audio: false
            },
            {
            video: { facingMode },
            audio: false
            }
        ];

        let lastError;

        for (const constraints of qualityRequests) {
            try {
            return await navigator.mediaDevices.getUserMedia(constraints);
            } catch (err) {
            lastError = err;
            }
        }

        throw lastError;
    }

    useEffect(() => {
        async function initCamera() {
            if ( videoRef.current && videoRef.current.srcObject != null) return;
            // console.info(" Initializing high-quality camera...");
            try {
                clearTrackListeners();
                clearInitWatchdog();
                hasReportedCameraFailureRef.current = false;
                onCameraReadyChange?.(false);
                setError(null);
                setCameraError(null);
                const { isIOS } = deviceOsType();
                const isSelfie = selectedCameraType == CameraTypes.SELFIE || isKioskMode;
                const facingMode = facingModeProp ?? (isSelfie ? "user" : "environment");
                
                // const stream = await navigator.mediaDevices.getUserMedia({
                //     video: {
                //         // width: { ideal: 4032 },
                //         // height: { ideal: 3024 },
                //         facingMode: selectedCameraType == CameraTypes.SELFIE || isKioskMode ? "user" : "environment"
                //     }
                // });
                const stream = isIOS
                    ? await getIOSQualityStream({ facingMode })
                    : await getBestStream({ facingMode });

                // videoRef.current.srcObject = stream;

                // streamRef  = stream;
                // await new Promise<void>(resolve => {
                //     videoRef.current!.onloadedmetadata = () => resolve();
                // });

                streamRef.current = stream;
                attachTrackStateListeners(stream, { tolerateStartupMute: isIOS });
                if (videoRef.current) {
                    videoRef.current.srcObject = stream;
                }

				initWatchdogTimeoutRef.current = window.setTimeout(() => {
					const video = videoRef.current;
					if (!video || video.videoWidth > 0 || video.readyState >= 2) return;
					reportCameraUnavailable(
						"Camera preview did not start. Please close other apps using the camera and try again.",
						{ type: "preview-timeout", readyState: video?.readyState }
					);
				}, 5000);

                await new Promise<void>(resolve => {
                    if (videoRef.current) {
                        videoRef.current.onloadedmetadata = () => {
							clearInitWatchdog();
							resolve();
						};
                    } else {
                        resolve();
                    }
                });

                await videoRef.current.play().catch((playError) => {
					reportCameraUnavailable(getCameraErrorMessage(playError), {
						type: "play-error",
						playError
					});
				});

				onCameraReadyChange?.(true);
                
                const track = stream.getVideoTracks()[0];
                if (!isIOS) {
                    const caps = track.getCapabilities?.() || {};
                    // console.log({caps});
                    const settings = track.getSettings?.() || {};

                const maxWidth =
                    // settings.width;
                    // typeof caps.width === "object" ? caps.width.max : undefined;
                    typeof caps.width === "object" ? Math.min(caps.width.max, 1920) : settings.width;
                // console.log({maxWidth});
                const maxHeight =
                    // settings.height;
                    // typeof caps.height === "object" ? caps.height.max : undefined;
                    typeof caps.height === "object" ? Math.min(caps.height.max, 1080) : settings.height;
                // console.log({maxHeight});
                const maxFrameRate =
                    // settings.frameRate;
                    // typeof caps.frameRate === "object" ? caps.frameRate.max : undefined;
                    typeof caps.frameRate === "object" ? Math.min(caps.frameRate.max, 30) : settings.frameRate;
                // console.log({maxFrameRate});

                try {
                    await track.applyConstraints({
                        ...(maxWidth && { width: {ideal: maxWidth} }),
                        ...(maxHeight && { height: {ideal: maxHeight} }),
                        ...(maxFrameRate && { frameRate: {ideal: maxFrameRate} })
                    });
                } catch (e) {
                    console.warn("Max constraints rejected, falling back:", e);
                }
                }
                
                // console.log(
                // "[Camera Settings]",
                // `Resolution: ${settings.width}x${settings.height}`,
                // `FrameRate: ${settings.frameRate}`
                // );

                if ("ImageCapture" in window) {
                    const capture = new ImageCapture(track);
                    setImageCapture(capture);
                    // console.log("ImageCapture initialized");
                } else {
                    setImageCapture(null);
                    // console.log("ImageCapture API not supported");
                }
	            } catch (err) {
	                const message = getCameraErrorMessage(err);
					reportCameraUnavailable(message, { type: "initialization-error", err });
	            }
        }

        initCamera();
        return () => {
            clearTrackListeners();
            clearInitWatchdog();
            onCameraReadyChange?.(false);
            let stream = streamRef.current;
            if (!stream && videoRef.current && videoRef.current.srcObject) {
                stream = videoRef.current.srcObject;
            }
            if (stream && typeof stream.getTracks === 'function') {
                stream.getTracks().forEach(track => track.stop());
            }
            if (videoRef.current) {
                videoRef.current.srcObject = null;
            }
            streamRef.current = null;
        };
    }, [facingModeProp, isKioskMode, onCameraReadyChange, selectedCameraType]);

    function waitForVideoFrame(video) {
        return new Promise((resolve, reject) => {
            if (!video) return reject(new Error("No video element"));

            const ok =
            video.readyState >= 2 && // HAVE_CURRENT_DATA
            video.videoWidth > 0 &&
            video.videoHeight > 0;

            if (ok) return resolve();

            const onReady = () => {
            const okNow =
                video.readyState >= 2 &&
                video.videoWidth > 0 &&
                video.videoHeight > 0;
            if (okNow) {
                cleanup();
                resolve();
            }
            };

            const onError = (e) => {
            cleanup();
            reject(e);
            };

            const cleanup = () => {
            video.removeEventListener("loadeddata", onReady);
            video.removeEventListener("canplay", onReady);
            video.removeEventListener("playing", onReady);
            video.removeEventListener("error", onError);
            };

            video.addEventListener("loadeddata", onReady);
            video.addEventListener("canplay", onReady);
            video.addEventListener("playing", onReady);
            video.addEventListener("error", onError);

            // Kick playback (Android sometimes needs an explicit play call)
            video.play?.().catch(() => {});
        });
    }

    async function captureFromVideo() {
        const isLandscapeUI = originalWidth > originalHeight;
        const video = videoRef.current;
        if (!video) return null;

        const canvas = document.createElement("canvas");
        const ctx = canvas.getContext("2d");
        if (!ctx) return null;

        await waitForVideoFrame(video); 

        const srcW = video.videoWidth;
        const srcH = video.videoHeight;

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = "high";

        // iPad / iOS selfie: mirror ONLY
        if (selectedCameraType === CameraTypes.SELFIE) {
            if (!isKioskMode && isLandscapeUI) {
                canvas.width = srcH;
                canvas.height = srcW;
                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                const scale = Math.max(
                    canvas.width / srcH,
                    canvas.height / srcW
                );

                const drawW = srcW * scale;
                const drawH = srcH * scale;

                ctx.save();
                ctx.translate(canvas.width / 2, canvas.height / 2);
                ctx.rotate(handtype === "left" ? Math.PI / 2 : -Math.PI / 2);
                // ctx.scale(1, -1);
                ctx.drawImage(video, -drawW / 2, -drawH / 2, drawW, drawH);
                ctx.restore();
            } else{
                canvas.width = srcW;
                canvas.height = srcH;
                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                ctx.save();
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, srcW, srcH);
                ctx.restore();
            }
        } else {
            canvas.width = srcW;
            canvas.height = srcH;
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            ctx.drawImage(video, 0, 0, srcW, srcH);
        }

        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), "image/jpeg", 1);
        });
    }

    function drawCoverIOSPortrait(ctx, img, dx, dy, dWidth, dHeight) {
        const sWidth = img.width;
        const sHeight = img.height;

        const srcRatio = sWidth / sHeight;
        const dstRatio = dWidth / dHeight;

        let sx = 0, sy = 0, sw = sWidth, sh = sHeight;

        if (srcRatio > dstRatio) {
            // source is wider -> crop left/right
            sw = Math.round(sHeight * dstRatio);
            sx = Math.round((sWidth - sw) / 2);
        } else {
            // source is taller -> crop top/bottom
            sh = Math.round(sWidth / dstRatio);
            sy = Math.round((sHeight - sh) / 2);
        }

        ctx.drawImage(img, sx, sy, sw, sh, dx, dy, dWidth, dHeight);
    }
    
    function drawAndroidSelfie(ctx, img, dWidth, dHeight) {
        const srcW = img.width;
        const srcH = img.height;

        const srcIsLandscape = srcW > srcH;
        const dstIsLandscape = dWidth > dHeight;

        const needsRotate90 = srcIsLandscape !== dstIsLandscape;

        ctx.save();

        if (needsRotate90) {
            ctx.translate(dWidth / 2, dHeight / 2);
            ctx.rotate(handtype === "left" ? Math.PI / 2 : -Math.PI / 2);

            // mirror (front camera)
            ctx.scale(-1, 1);

            // cover-crop to fill destination without stretching
            const rotatedW = srcH;
            const rotatedH = srcW;
            const scale = Math.max(dWidth / rotatedW, dHeight / rotatedH);
            const drawW = srcW * scale;
            const drawH = srcH * scale;

            ctx.drawImage(img, -drawW / 2, -drawH / 2, drawW, drawH);
        } else {
            ctx.translate(dWidth / 2, dHeight / 2);
            ctx.scale(-1, 1);

            const scale = Math.max(dWidth / srcW, dHeight / srcH);
            const drawW = srcW * scale;
            const drawH = srcH * scale;

            ctx.drawImage(img, -drawW / 2, -drawH / 2, drawW, drawH);
        }

        ctx.restore();
    }

    async function takePhoto() {
        // if (!imageCapture) return;
        // console.log("Taking high-quality photo...");

        try {
            if (cameraError) {
                throw new Error(cameraError);
            }

            if (ENABLE_FLASH_EFFECT === true) {
                setShowFlash(true);
                setTimeout(() => setShowFlash(false), 500);
            }

            const {isIOS} = deviceOsType();
            let blob;
            
            const video = videoRef.current;
            await waitForVideoFrame(video);

            if (isIOS) {
                blob = await captureFromVideo();
                // console.log("Photo captured from video element (iOS workaround)");
            } else if (imageCapture && isIOS) {
                blob = await imageCapture.takePhoto();
                //console.log("Photo captured using ImageCapture API");
            } else {
                blob = await captureFromVideo();
                // console.log("Photo captured from video element");
            }
            // Resize blob to desired dimensions using canvas
            let desiredWidth = originalWidth;
            let desiredHeight = selectedCameraType == CameraTypes.SELFIE ? originalWidth * 2 / 3 : originalWidth * 3 / 2;

            const bitmap = await createImageBitmap(blob);
            // console.log("Captured:", bitmap.width, bitmap.height, "Resizing to:", desiredWidth, desiredHeight);

            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');

            if (ctx) {
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                // Mirror image if facingMode is 'user'
                if (selectedCameraType == CameraTypes.SELFIE && isIOS) {
                    if (isKioskMode) {
                        canvas.width = desiredWidth;
                        canvas.height = desiredHeight;
                        ctx.setTransform(1, 0, 0, 1, 0, 0);
                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                        
                        ctx.save();
                        ctx.translate(desiredWidth, 0);
                        ctx.scale(-1, 1);
                        ctx.drawImage(bitmap, 0, 0, bitmap.width, bitmap.height, 0, 0, desiredWidth, desiredHeight);
                        ctx.restore();
                    } else {
                        // iOS selfie needs rotation
                        canvas.width = desiredWidth;
                        canvas.height = desiredHeight;

                        ctx.setTransform(1, 0, 0, 1, 0, 0);
                        ctx.clearRect(0, 0, canvas.width, canvas.height);

                        const srcW = bitmap.width;
                        const srcH = bitmap.height;

                        const rotatedW = srcH;
                        const rotatedH = srcW;

                        const scale = Math.max(
                            canvas.width / rotatedW,
                            canvas.height / rotatedH
                        );

                        const drawW = srcW * scale;
                        const drawH = srcH * scale;

                        ctx.save();
                        ctx.translate(canvas.width / 2, canvas.height / 2);
                        ctx.rotate(handtype === "left" ? Math.PI / 2 : -Math.PI / 2);
                        ctx.scale(-1, 1);
                        ctx.drawImage(
                            bitmap,
                            -drawW / 2,
                            -drawH / 2,
                            drawW,
                            drawH
                        );
                        ctx.restore();
                    }
                } else if (selectedCameraType == CameraTypes.SELFIE && !isIOS) {
                    canvas.width = desiredWidth;
                    canvas.height = desiredHeight;
                    drawAndroidSelfie(ctx, bitmap, desiredWidth, desiredHeight);
                    // ctx.save();
                    // ctx.translate(desiredWidth, 0);
                    // ctx.scale(-1, 1);
                    // ctx.drawImage(bitmap, 0, 0, bitmap.width, bitmap.height, 0, 0, desiredWidth, desiredHeight);
                    // ctx.restore();
                } else if (selectedCameraType == CameraTypes.PORTRAIT && isIOS) {
                    canvas.width = desiredWidth;
                    canvas.height = desiredHeight;
                    // ctx.drawImage(bitmap, 0, 0, bitmap.width, bitmap.height, 0, 0, desiredWidth, desiredHeight);
                    drawCoverIOSPortrait(ctx, bitmap, 0, 0, desiredWidth, desiredHeight);
                } else {
                    canvas.width = desiredWidth;
                    canvas.height = desiredHeight;
                    ctx.drawImage(bitmap, 0, 0, bitmap.width, bitmap.height, 0, 0, desiredWidth, desiredHeight);
                }
            }
            canvas.toBlob((resizedBlob) => {
                if (resizedBlob) {
                    onPhotoCaptured?.(resizedBlob);
                    const reader = new FileReader();
                    reader.onloadend = () => {
                        setFinalImage(reader.result);
                    };
                    reader.readAsDataURL(resizedBlob);
                    // console.log("High-quality photo taken and resized.");
                }
            }, 'image/jpeg', 1);
        } catch (err) {
            console.error("Error taking high-quality photo:", err);
        }
    }

    // Expose method to parent
    useImperativeHandle(ref, () => ({
        takePhoto,
        reset: () => {
            setFinalImage(null);
            setError(null);
            setCameraError(null);
            setImageCapture(null);
        },
    }));

    return (
        <>
        <video
            ref={videoRef}
            autoPlay
            playsInline
            muted
            className={videoClassName}
            style={showPreview ? {
                ...videoStyle,
                transform: `${videoStyle?.transform ?? ""}${shouldMirrorPreview ? `${videoStyle?.transform ? " " : ""}scaleX(-1)` : ""}`.trim()
            } : { display: "none" }}
        />
        <img src={finalImage} alt="High Quality Camera" style={{ display: "none" }} />
        {cameraError && (
            <div className="camera-error-msg">
                <div className="msg-modal">
                    <div className="camera-icon">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="40"
                            height="40"
                            viewBox="0 0 24 24"
                            >
                            <circle cx="12" cy="13" r="3.5" fill="#ffffff" />
                            <path
                                d="M19.807 6H18.58a1.193 1.193 0 0 1-1.133-.816A3.19 3.19 0 0 0 14.42 3H9.581a3.19 3.19 0 0 0-3.03 2.184A1.193 1.193 0 0 1 5.42 6H4.193A3.197 3.197 0 0 0 1 9.193v8.614A3.197 3.197 0 0 0 4.193 21h15.614A3.197 3.197 0 0 0 23 17.807V9.193A3.197 3.197 0 0 0 19.807 6ZM5 11a1 1 0 1 1 1-1 1 1 0 0 1-1 1Zm7 7.5a5.5 5.5 0 1 1 5.5-5.5 5.507 5.507 0 0 1-5.5 5.5Z"
                                fill="#ffffff"
                            />
                        </svg>
                    </div>
                    <h2>Camera not available</h2>
                    <p>
                      {cameraError}
                    </p>
                    <div className="divider"></div>
                    <button className="retry-btn" onClick={() => window.location.reload()}>Try Again</button>
                </div>
            </div>
        )}
        {showFlash && (
            <div className="flash-overlay" />
        )}
        </>
    );
});

export default HighQualityCamera;

