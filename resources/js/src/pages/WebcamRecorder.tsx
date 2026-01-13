import React, { useEffect, useRef, useState } from "react";
import Webcam from "react-webcam";
import { useCloudinary } from '../context/CloudinaryContext';
import { type FrameSize, useWindowSize } from '../hooks/useWidnowSize'
import { Locals } from "../helpers/Storage";
import { deviceOsType } from '../hooks/useDeviceType';

export default function WebcamRecorder({ start, stop, reset, media_url, facingMode, onMergedUrl, onVideoRecorded }: {
	start: boolean;
	stop: boolean;
	reset: boolean;
	media_url?: string;
	facingMode?: string;
	onMergedUrl?: (url: string) => void;
	onVideoRecorded?: (blob: Blob) => void;
}) {
	const [mediaRecorder, setMediaRecorder] = useState<MediaRecorder | null>(null);
	const recordedChunksRef = useRef([]);
	const [recordedVideoUrl, setRecordedVideoUrl] = useState<string | null>(null);
	const [uploadBlob, setUploadBlob] = useState<Blob | null>(null);
	const { frameWidth, frameHeight } = useWindowSize()

	const webcamRef = React.useRef<Webcam>(null)
	const { isIOS } = deviceOsType();
	useEffect(() => {
		if (!webcamRef.current || !webcamRef.current.stream) return;
		recordedChunksRef.current = [];
		const stream = webcamRef.current.stream;
		let mimeType = "video/webm;codecs=vp9";
		if (isIOS) {
			// iOS Safari only supports video/mp4 (sometimes video/mp4;codecs=avc1.42E01E,mp4a.40.2)
			mimeType = "video/mp4";
		}
		const recorder = new MediaRecorder(stream, {
			mimeType
		});
		recorder.ondataavailable = (e) => {
			if (e.data.size > 0) {
				recordedChunksRef.current.push(e.data);
			}
		};
		recorder.onstop = () => {
			// Use the same mimeType as used for MediaRecorder
			const blobType = mimeType;
			const blob = new Blob(recordedChunksRef.current, { type: blobType });
			if (blob.size === 0) {
				console.error("❌ Empty recorded video blob!");
				return;
			}
			setUploadBlob(blob);
			const url = URL.createObjectURL(blob);
			console.log("📹 Recorded video blob size:", blob);
			setRecordedVideoUrl(url);
			console.log("🎬 Recording stopped, video URL:", url);
			if (onVideoRecorded) {
				onVideoRecorded(blob);
			}
		};
		recorder.start();
		setMediaRecorder(recorder);
		console.log("🎥 Recording started");
	}, [start]);

	useEffect(() => {
		if (stop && mediaRecorder) {
			mediaRecorder.stop();
		}
	}, [stop]);

	useEffect(() => {
		if (reset) {
			recordedChunksRef.current = [];
			setMediaRecorder(null);
			console.log("Recorder reset done.");
		}
	}, [reset]);

	console.log("frameWidth, frameHeight in the webcamRecorder:", frameWidth, frameHeight);
	
	return (
		<div style={{ display: "visible" }}>
			<Webcam
				ref={webcamRef}
				audio={false}
				videoConstraints={{
					// width: frameWidth,
					// height: frameHeight,  
					// width: 100,
					// height: 500,
					aspectRatio: 1.5,
					facingMode: facingMode ? facingMode : "user",
				}}
				height={frameHeight}
				width={frameWidth}
				mirrored={facingMode === "user" ? true : false}
				style={{ display: "none" }}
			/>
			<video src={recordedVideoUrl} controls={true} style={{ display: "none" }} />
		</div>
	);
}
