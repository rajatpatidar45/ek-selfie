import React,{ useEffect, useRef, useState } from "react";

export default function HighQualityCamera() {
  const videoRef = useRef(null);
  const [imageCapture, setImageCapture] = useState(null);
  const [photoURL, setPhotoURL] = useState(null);
  const [error, setError] = useState(null);

  // Step 1: Setup Camera and ImageCapture
  useEffect(() => {
    async function initCamera() {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({
          video: {
            width: { ideal: 1920 },      // Try for Full HD
            height: { ideal: 1080 },
            facingMode: "environment"    // or "user"
          }
        });

        // Attach the stream to the video element
        videoRef.current.srcObject = stream;

        // Get the highest-quality track
        const track = stream.getVideoTracks()[0];

        // Create ImageCapture instance
        const capture = new ImageCapture(track);
        setImageCapture(capture);
      } catch (err) {
        console.error(err);
        setError("Unable to access camera");
      }
    }

    initCamera();
  }, []);

  // Step 2: Capture High-Resolution Photo
  async function takePhoto() {
    if (!imageCapture) return;

    try {
      const blob = await imageCapture.takePhoto();   // FULL RESOLUTION
      const url = URL.createObjectURL(blob);
      setPhotoURL(url);
    } catch (err) {
      console.error("Photo capture failed:", err);
      setError("Photo capture failed");
    }
  }

  return (
    <div style={{ maxWidth: 400, margin: "auto" }}>
      <h2>High Quality Camera</h2>

      {error && <p style={{ color: "red" }}>{error}</p>}

      {/* Camera Preview */}
      <video
        ref={videoRef}
        autoPlay
        playsInline
        style={{
          width: "100%",
          borderRadius: 10,
          background: "#000"
        }}
      />

      <button
        onClick={takePhoto}
        style={{
          marginTop: 20,
          width: "100%",
          padding: "12px 18px",
          fontSize: 16
        }}
      >
        Capture Photo
      </button>

      {/* Display High-Quality Captured Photo */}
      {photoURL && (
        <div style={{ marginTop: 20 }}>
          <h3>Captured Image:</h3>
          <img
            src={photoURL}
            alt="Captured"
            style={{ width: "100%", borderRadius: 10 }}
          />
        </div>
      )}
    </div>
  );
}
