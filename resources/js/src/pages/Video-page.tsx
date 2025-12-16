import React, { useRef, useState } from "react";

const ImageLoader = () => {
  return (
    <div style={{
      position: 'absolute',
      inset: 0,
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      backgroundColor: 'rgba(0, 0, 0, 0.8)',
    }}>
      <div style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
      }}>
        <div style={{
          position: 'absolute',
          inset: 0,
          background: 'linear-gradient(90deg, rgba(255,255,255,0.03) 0%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0.03) 100%)',
          animation: 'shimmer 2s infinite',
        }}></div>
        <div style={{
          position: 'relative',
          zIndex: 1,
          animation: 'pulse 2s ease-in-out infinite',
        }}>
          <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlnsXlink="http://www.w3.org/1999/xlink" width="40"
            height="40" x="0" y="0" viewBox="0 0 24 24" style={{ enableBackground: 'new 0 0 512 512' }} xmlSpace="preserve">
            <g>
              <clipPath id="a">
                <path d="M0 0h24v24H0z" fill="#747474" opacity="0.65"></path>
              </clipPath>
              <g fill="#000" clipPath="url(#a)">
                <path d="M6 8.5a2 2 0 1 1 4 0 2 2 0 0 1-4 0z" fill="#747474" opacity="0.65"></path>
                <path fillRule="evenodd"
                  d="M1.25 6.5A4.25 4.25 0 0 1 5.5 2.25h13a4.25 4.25 0 0 1 4.25 4.25v11a4.25 4.25 0 0 1-4.25 4.25h-13a4.25 4.25 0 0 1-4.25-4.25zM5.5 3.75A2.75 2.75 0 0 0 2.75 6.5v9.69l2.659-2.66a2.25 2.25 0 0 1 3.182 0l1.909 1.91 4.909-4.91a2.25 2.25 0 0 1 3.182 0l2.659 2.66V6.5a2.75 2.75 0 0 0-2.75-2.75z"
                  clipRule="evenodd" fill="#747474" opacity="0.65"></path>
              </g>
            </g>
          </svg>
        </div>
      </div>
      <style>{`
        @keyframes shimmer {
          0% { transform: translateX(-100%); }
          100% { transform: translateX(100%); }
        }
        @keyframes pulse {
          0%, 100% { opacity: 0.4; }
          50% { opacity: 1; }
        }
      `}</style>
    </div>
  );
};

export default function VideoPage() {
  const videoRef = useRef(null);
  const [isPlaying, setIsPlaying] = useState(true);
  const [imageLoaded, setImageLoaded] = useState(false);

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
      maxHeight: "65vh",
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
      zIndex: 2,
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
    imageWrapper: {
      position: "relative",
      width: "100%",
      minHeight: "65vh",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
    },
    image: {
      display: imageLoaded ? "block" : "none",
      width: "100%",
      height: "auto",
      maxHeight: "65vh",
      objectFit: "cover",
    },
  };

  return (
    <div style={styles.page}>
      <div style={styles.card}>
        <div style={styles.overlay}>
          <div style={styles.title}>Sample Video</div>
        </div>
        <div style={styles.imageWrapper}>
          {!imageLoaded && <ImageLoader />}
          <img 
            src={`/images/example.apng`} 
            alt="" 
            style={styles.image}
            onLoad={() => setImageLoaded(true)}
            onError={() => setImageLoaded(true)}
          />
        </div>
      </div>
    </div>
  );
}