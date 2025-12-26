import React, { useEffect, useRef, useState, forwardRef, useImperativeHandle } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { CameraTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import { useWindowSize } from "../hooks/useWidnowSize";
import { read } from "@popperjs/core";
import { deviceOsType } from "../hooks/useDeviceType";

const HighQualityCamera = forwardRef(({ onPhotoCaptured }, ref) => {
    const videoRef = useRef(null);
    const [imageCapture, setImageCapture] = useState(null);
    const [error, setError] = useState(null);
    const [finalImage, setFinalImage] = useState(null);
    const localCameraType = localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;
    const [selectedCameraType] = useState(localCameraType);
    const isKioskMode = IS_KIOSK_MODE;
    const { originalHeight, originalWidth } = useWindowSize();
    const handtype = localStorage.getItem(Locals.HAND_TYPE);  

    useEffect(() => {
        async function initCamera() {
            try {
                
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        // width: { ideal: 4032 },
                        // height: { ideal: 3024 },
                        facingMode: selectedCameraType == CameraTypes.SELFIE || isKioskMode ? "user" : "environment"
                    }
                });

                videoRef.current.srcObject = stream;

                await new Promise<void>(resolve => {
                    videoRef.current!.onloadedmetadata = () => resolve();
                });
                
                const track = stream.getVideoTracks()[0];
                const caps = track.getCapabilities();
                console.log({caps});
                const settings = track.getSettings();

                const maxWidth =
                    // settings.width;
                    // typeof caps.width === "object" ? caps.width.max : undefined;
                    typeof caps.width === "object" ? Math.min(caps.width.max, 1920) : settings.width;
                console.log({maxWidth});
                const maxHeight =
                    // settings.height;
                    // typeof caps.height === "object" ? caps.height.max : undefined;
                    typeof caps.height === "object" ? Math.min(caps.height.max, 1080) : settings.height;
                console.log({maxHeight});
                const maxFrameRate =
                    // settings.frameRate;
                    // typeof caps.frameRate === "object" ? caps.frameRate.max : undefined;
                    typeof caps.frameRate === "object" ? Math.min(caps.frameRate.max, 30) : settings.frameRate;
                console.log({maxFrameRate});

                try {
                    await track.applyConstraints({
                        ...(maxWidth && { width: {ideal: maxWidth} }),
                        ...(maxHeight && { height: {ideal: maxHeight} }),
                        ...(maxFrameRate && { frameRate: {ideal: maxFrameRate} })
                    });
                } catch (e) {
                    console.warn("Max constraints rejected, falling back:", e);
                }
                
                console.log(
                "[Camera Settings]",
                `Resolution: ${settings.width}x${settings.height}`,
                `FrameRate: ${settings.frameRate}`
                );

                if ("ImageCapture" in window) {
                    const capture = new ImageCapture(track);
                    setImageCapture(capture);
                    console.log("ImageCapture initialized");
                } else {
                    setImageCapture(null);
                    console.log("ImageCapture API not supported");
                }
            } catch (err) {
                console.error(err);
                setError("Unable to access camera");
            }
        }

        initCamera();
    }, []);

    async function captureFromVideo() {
        const isLandscapeUI = originalWidth > originalHeight;
        const video = videoRef.current;
        if (!video) return null;

        const canvas = document.createElement("canvas");
        const ctx = canvas.getContext("2d");
        if (!ctx) return null;

        const srcW = video.videoWidth;
        const srcH = video.videoHeight;

        canvas.width = srcW;
        canvas.height = srcH;

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = "high";

        // iPad / iOS selfie: mirror ONLY
        if (selectedCameraType === CameraTypes.SELFIE) {
            if (!isKioskMode && isLandscapeUI) {
                ctx.save();
                ctx.translate(canvas.width / 2, canvas.height / 2);
                ctx.rotate(handtype === "left" ? Math.PI / 2 : -Math.PI / 2);
                ctx.scale(-1, 1);
                ctx.drawImage(video, -srcW / 2, -srcH / 2, srcW, srcH);
                ctx.restore();
            } else{
                ctx.save();
                ctx.translate(canvas.width, 0);
                ctx.scale(1, -1);
                ctx.drawImage(video, 0, 0, srcW, srcH);
                ctx.restore();
            }
        } else {
            ctx.drawImage(video, 0, 0, srcW, srcH);
        }

        // canvas.width = video.videoWidth;
        // canvas.height = video.videoHeight;
        // const bitmap = await createImageBitmap(video);
        // console.log("Canvas size set to:", canvas.width, canvas.height);

        // if(selectedCameraType == CameraTypes.SELFIE){
        //     ctx.setTransform(1, 0, 0, 1, 0, 0);
        //     ctx.clearRect(0, 0, canvas.width, canvas.height);

        //     const srcW = bitmap.width;
        //     const srcH = bitmap.height;

        //     const rotatedW = srcH;
        //     const rotatedH = srcW;

        //     const scale = Math.max(
        //         canvas.width / rotatedW,
        //         canvas.height / rotatedH
        //     );

        //     const drawW = srcW * scale;
        //     const drawH = srcH * scale;

        //     ctx.save();
        //     ctx.translate(canvas.width / 2, canvas.height / 2);
        //     if (handtype === "left") {
        //         ctx.rotate(Math.PI / 2);
        //     } else {
        //         ctx.rotate(-Math.PI / 2);
        //     }
        //     ctx.scale(-1, 1);
        //     ctx.drawImage(
        //         bitmap,
        //         -drawW / 2,
        //         -drawH / 2,
        //         drawW,
        //         drawH
        //     );
        //     ctx.restore();
        // } else {
        //     ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        // }

        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), "image/jpeg", 1);
        });
    }


    async function takePhoto() {
        // if (!imageCapture) return;
        console.log("Taking high-quality photo...");

        try {
            let blob;
            if (imageCapture) {
                blob = await imageCapture.takePhoto();
                console.log("Photo captured using ImageCapture API");
            } else {
                blob = await captureFromVideo();
                console.log("Photo captured from video element");
            }
            // Resize blob to desired dimensions using canvas
            let desiredWidth = originalWidth;
            let desiredHeight = selectedCameraType == CameraTypes.SELFIE ? originalWidth * 2 / 3 : originalWidth * 3 / 2;

            const {isIOS} = deviceOsType();
            const bitmap = await createImageBitmap(blob);
            console.log("Captured:", bitmap.width, bitmap.height, "Resizing to:", desiredWidth, desiredHeight);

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
                        if (handtype === "left") {
                            ctx.rotate(Math.PI / 2);
                        } else {
                            ctx.rotate(-Math.PI / 2);
                        }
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
                    ctx.save();
                    ctx.translate(desiredWidth, 0);
                    ctx.scale(-1, 1);
                    ctx.drawImage(bitmap, 0, 0, bitmap.width, bitmap.height, 0, 0, desiredWidth, desiredHeight);
                    ctx.restore();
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
                    console.log("High-quality photo taken and resized.");
                }
            }, 'image/jpeg', 1);
        } catch (err) {
            console.error("Error taking high-quality photo:", err);
        }
    }

    // Expose method to parent
    useImperativeHandle(ref, () => ({
        takePhoto
    }));

    return (
        <>
        <video
            ref={videoRef}
            autoPlay
            playsInline
            muted
            style={{ display: "none" }}
        />
        <img src={finalImage} alt="High Quality Camera" style={{ display: "none" }} />
        </>
    );
});

export default HighQualityCamera;

