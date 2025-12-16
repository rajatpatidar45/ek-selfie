import React, { useRef, useState } from "react";

const ImageLoader = () => {
  return (
    <div style={{
      position: 'absolute',
      inset: 0,
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      backgroundColor: '#0a0e1a',
      borderRadius: 16,
    }}>
      <div style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        overflow: 'hidden',
      }}>
        {/* Shimmer effect */}
        <div style={{
          position: 'absolute',
          inset: 0,
          background: 'linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.1) 50%, transparent 100%)',
          animation: 'shimmer 2s infinite',
        }}></div>
        
        {/* Icon with pulse */}
        <div style={{
          position: 'relative',
          zIndex: 1,
          animation: 'pulse 2s ease-in-out infinite',
          display: 'flex',
          flexDirection: 'column',
          alignItems: 'center',
          gap: 12,
        }}>
          <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" style={{ color: '#6b7280' }}>
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
            <circle cx="8.5" cy="8.5" r="1.5"/>
            <polyline points="21 15 16 10 5 21"/>
          </svg>
          <div style={{
            color: '#6b7280',
            fontSize: 13,
            fontWeight: 500,
          }}>
            Loading...
          </div>
        </div>
      </div>
      <style>{`
        @keyframes shimmer {
          0% { transform: translateX(-100%); }
          100% { transform: translateX(100%); }
        }
        @keyframes pulse {
          0%, 100% { opacity: 0.5; transform: scale(1); }
          50% { opacity: 1; transform: scale(1.05); }
        }
      `}</style>
    </div>
  );
};

export default function VideoPage() {
  const videoRef = useRef(null);
  const imgRef = useRef(null);
  const [isPlaying, setIsPlaying] = useState(true);
  const [imageLoaded, setImageLoaded] = useState(false);
  const [showTestLoader, setShowTestLoader] = useState(false);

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

  const handleImageLoad = () => {
    setImageLoaded(true);
  };

  // Check if image is already loaded (cached)
  React.useEffect(() => {
    const img = imgRef.current;
    if (img && img.complete) {
      setImageLoaded(true);
    }
  }, []);

  const styles = {
    page: {
      minHeight: "100vh",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
      background: "linear-gradient(135deg, #0f172a 0%, #1e293b 100%)",
      padding: "24px",
      boxSizing: "border-box",
      fontFamily: "Inter, Roboto, -apple-system, sans-serif",
    },
    card: {
      width: "min(920px, 96%)",
      borderRadius: 16,
      overflow: "hidden",
      boxShadow: "0 20px 50px rgba(0,0,0,0.5)",
      background: "#0a0e1a",
      position: "relative",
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
      zIndex: 10,
    },
    title: {
      color: "#e6eef8",
      fontSize: 14,
      fontWeight: 600,
      pointerEvents: "auto",
      textShadow: "0 2px 8px rgba(0,0,0,0.6)",
      padding: "8px 12px",
      background: "rgba(0,0,0,0.3)",
      borderRadius: 8,
      backdropFilter: "blur(10px)",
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
      borderRadius: 8,
      background: "rgba(255,255,255,0.1)",
      color: "#e6eef8",
      fontSize: 12,
      cursor: "pointer",
      backdropFilter: "blur(10px)",
      boxShadow: "0 4px 12px rgba(0,0,0,0.3)",
      transition: "all 0.2s",
    },
    imageWrapper: {
      position: "relative",
      width: "100%",
      height: "65vh",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#0a0e1a",
    },
    image: {
      display: imageLoaded ? "block" : "none",
      width: "100%",
      height: "100%",
      objectFit: "cover",
      transition: "opacity 0.3s ease-in-out",
      opacity: imageLoaded ? 1 : 0,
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
            ref={imgRef}
            src={`/images/example.apng`}
            alt="Sample content" 
            style={styles.image}
            onLoad={handleImageLoad}
            onError={handleImageLoad}
          />
        </div>
      </div>
    </div>
  );
}