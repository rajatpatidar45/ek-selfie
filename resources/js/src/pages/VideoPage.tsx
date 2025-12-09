import React, { useRef, useState } from "react";

export default function VideoPage() {
  const videoRef = useRef(null);
  const [isPlaying, setIsPlaying] = useState(true);

  const togglePlay = () => {
    const v = videoRef.current;
    if (!v) return;
    if (v.paused) {
      v.play();
      setIsPlaying(true);
    } else {
      v.pause();
      setIsPlaying(false);
    }
  };

  const styles = {
    page: {
      minHeight: "100vh",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
      background: "transparent",
      padding: "24px",
      boxSizing: "border-box",
      fontFamily: "Inter, Roboto, -apple-system, sans-serif",
    },
    card: {
      width: "min(920px, 96%)",
      borderRadius: 16,
      overflow: "hidden",
      boxShadow: "0 12px 30px rgba(2,6,23,0.6)",
      background: "transparent",
      position: "relative",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
    },
    video: {
      display: "block",
      width: "100%",
      height: "auto",
      maxHeight: "80vh",
      objectFit: "cover",
      backgroundColor: "#000",
    },
    overlay: {
      position: "absolute",
      left: 16,
      right: 16,
      top: 16,
      display: "flex",
      justifyContent: "space-between",
      alignItems: "center",
      pointerEvents: "none",
    },
    title: {
      color: "#e6eef8",
      fontSize: 14,
      fontWeight: 600,
      pointerEvents: "auto",
      textShadow: "0 2px 8px rgba(0,0,0,0.6)",
    },
    controls: {
      pointerEvents: "auto",
      display: "flex",
      gap: 8,
      alignItems: "center",
    },
    btn: {
      border: "none",
      padding: "8px 12px",
      borderRadius: 10,
      background: "rgba(255,255,255,0.06)",
      color: "#e6eef8",
      fontSize: 13,
      cursor: "pointer",
      backdropFilter: "blur(6px)",
      boxShadow: "0 6px 18px rgba(2,6,23,0.5)",
    },
    smallText: {
      color: "#a9c0d9",
      fontSize: 12,
      marginLeft: 8,
    },
    fallback: {
      padding: 24,
      color: "#d8e8ff",
      textAlign: "center",
    },
  };

  return (
    <div style={styles.page}>
      <div style={styles.card}>
        <div style={styles.overlay}>
          <div style={styles.title}>Sample Video — GuestCam</div>
          <div style={styles.controls}>
            <button style={styles.btn} onClick={togglePlay} aria-label={isPlaying ? "Pause video" : "Play video"}>
              {isPlaying ? "Pause" : "Play"}
            </button>
            <div style={styles.smallText}>Muted • Loop • AutoPlay</div>
          </div>
        </div>

        <video
          ref={videoRef}
          style={styles.video}
          poster="/front/assets/img/loader-5.gif"
          width="713"
          height="1070"
          playsInline
          autoPlay
          loop
          muted
          preload="auto"
        >
          {/* Keep original QuickTime source and add a WebM fallback for better browser support. Update URLs as needed. */}
          <source
            src="https://res.cloudinary.com/guestcam/video/upload/v1765198331/Alexis_alpha_lq0ink.mov"
            type="video/quicktime"
          />
          <source
            src="https://res.cloudinary.com/guestcam/video/upload/v1765198331/Alexis_alpha_lq0ink.webm"
            type="video/webm"
          />

          <div style={styles.fallback}>
            Your browser does not support the video tag. You can <a href="#" style={{ color: "#cfe7ff" }}>download the video</a> instead.
          </div>
        </video>
      </div>
    </div>
  );
}
