import React, {
    useEffect,
    useRef,
    useState,
    forwardRef,
    useImperativeHandle
} from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { CameraTypes } from "../models/RootEnum";
import { Locals } from "../helpers/Storage";
import { useWindowSize } from "../hooks/useWidnowSize";
import { deviceOsType } from "../hooks/useDeviceType";

const HighQualityCamera = forwardRef(({ onPhotoCaptured }, ref) => {
    const videoRef = useRef<HTMLVideoElement | null>(null);
    const [imageCapture, setImageCapture] = useState<any>(null);
    const [finalImage, setFinalImage] = useState<string | null>(null);

    const localCameraType =
        localStorage.getItem(Locals.CAMERA_TYPE) ?? CameraTypes.PORTRAIT;

    const [selectedCameraType] = useState(localCameraType);
    const isKioskMode = IS_KIOSK_MODE;
    const { originalWidth } = useWindowSize();
    const { isIOS } = deviceOsType();

    /* -------------------------------------------------------
       Camera initialization
    ------------------------------------------------------- */
    useEffect(() => {
        async function initCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode:
                            selectedCameraType === CameraTypes.SELFIE ||
                            isKioskMode
                                ? "user"
                                : "environment"
                    }
                });

                if (!videoRef.current) return;

                videoRef.current.srcObject = stream;

                const track = stream.getVideoTracks()[0];

                if ("ImageCapture" in window) {
                    setImageCapture(new (window as any).ImageCapture(track));
                } else {
                    console.warn("ImageCapture not supported, using canvas fallback");
                    setImageCapture(null);
                }
            } catch (err) {
                console.error("Camera init failed:", err);
            }
        }

        initCamera();
    }, []);

    /* -------------------------------------------------------
       Fallback capture via <video> + canvas
    ------------------------------------------------------- */
    async function captureViaVideo(): Promise<Blob | null> {
        const video = videoRef.current;
        if (!video) return null;

        const canvas = document.createElement("canvas");
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        const ctx = canvas.getContext("2d");
        if (!ctx) return null;

        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), "image/jpeg", 1);
        });
    }

    /* -------------------------------------------------------
       Public takePhoto API
    ------------------------------------------------------- */
    async function takePhoto() {
        try {
            let blob: Blob | null = null;

            if (imageCapture?.takePhoto) {
                blob = await imageCapture.takePhoto();
            } else {
                blob = await captureViaVideo();
            }

            if (!blob) throw new Error("Capture failed");

            const bitmap = await createImageBitmap(blob);

            const desiredWidth = originalWidth;
            const desiredHeight =
                selectedCameraType === CameraTypes.SELFIE
                    ? (originalWidth * 2) / 3
                    : (originalWidth * 3) / 2;

            const canvas = document.createElement("canvas");
            const ctx = canvas.getContext("2d");
            if (!ctx) return;

            canvas.width = desiredWidth;
            canvas.height = desiredHeight;

            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = "high";

            /* -----------------------------------------------
               Orientation / Mirroring logic
            ----------------------------------------------- */
            if (selectedCameraType === CameraTypes.SELFIE) {
                if (isIOS && !isKioskMode) {
                    const scale = Math.max(
                        canvas.width / bitmap.height,
                        canvas.height / bitmap.width
                    );

                    ctx.save();
                    ctx.translate(canvas.width / 2, canvas.height / 2);
                    ctx.rotate(Math.PI / 2);
                    ctx.scale(-1, 1);
                    ctx.drawImage(
                        bitmap,
                        (-bitmap.width * scale) / 2,
                        (-bitmap.height * scale) / 2,
                        bitmap.width * scale,
                        bitmap.height * scale
                    );
                    ctx.restore();
                } else {
                    ctx.save();
                    ctx.translate(canvas.width, 0);
                    ctx.scale(-1, 1);
                    ctx.drawImage(
                        bitmap,
                        0,
                        0,
                        bitmap.width,
                        bitmap.height,
                        0,
                        0,
                        canvas.width,
                        canvas.height
                    );
                    ctx.restore();
                }
            } else {
                ctx.drawImage(
                    bitmap,
                    0,
                    0,
                    bitmap.width,
                    bitmap.height,
                    0,
                    0,
                    canvas.width,
                    canvas.height
                );
            }

            canvas.toBlob(
                (resizedBlob) => {
                    if (!resizedBlob) return;

                    onPhotoCaptured?.(resizedBlob);

                    const reader = new FileReader();
                    reader.onloadend = () =>
                        setFinalImage(reader.result as string);
                    reader.readAsDataURL(resizedBlob);
                },
                "image/jpeg",
                1
            );
        } catch (err) {
            console.error("takePhoto error:", err);
        }
    }

    /* -------------------------------------------------------
       Expose API
    ------------------------------------------------------- */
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
            <img
                src={finalImage ?? ""}
                alt="Captured"
                style={{ display: "none" }}
            />
        </>
    );
});

export default HighQualityCamera;
