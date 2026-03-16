import { use } from "i18next";
import React, { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import { PageRoutes } from "../models/RootEnum";

const ModeSelectionModal = ({ onImageModeSelect, onReelModeSelect }) => {
  const navigate = useNavigate();
  const [particles, setParticles] = useState([]);

  useEffect(() => {
    setParticles(Array.from({ length: 18 }, (_, i) => ({
      id: i,
      x: Math.random() * 100,
      y: Math.random() * 100,
      size: Math.random() * 3 + 1,
      duration: Math.random() * 4 + 3,
      delay: Math.random() * 3,
    })));
  }, []);
  return (
    <div className="mode-select-model">
      {/* Floating particles */}
      {particles.map(p => (
        <div key={p.id} className="particle" style={{
          left: `${p.x}%`, bottom: `-${p.size * 2}px`,
          width: `${p.size}px`, height: `${p.size}px`,
          background: p.id % 2 === 0 ? 'rgba(139,92,246,0.6)' : 'rgba(236,72,153,0.5)',
          animationDuration: `${p.duration}s`,
          animationDelay: `${p.delay}s`,
        }} />
      ))}

      <div className="modal-card">
        <div className="orb-1" />
        <div className="orb-2" />
        <div className="orb-3" />

        <button className="close-btn" onClick={() => navigate(PageRoutes.Background, { replace: true })}>✕</button>
        <h4 className="modal-title">
          Ready to capture <br />
          <span>something with the player?</span>
        </h4>
        <p className="modal-sub">Choose your capture mode with the player</p>

        <button className="capture-btn btn-photo" onClick={onImageModeSelect}>
          <div className="shimmer-layer" />
          <div className="btn-icon-wrap">
            <div className="btn-icon-bg" />
            <div className="btn-icon">
                <svg
                xmlns="http://www.w3.org/2000/svg"
                version="1.1"
                xmlnsXlink="http://www.w3.org/1999/xlink"
                x="0"
                y="0"
                width={30}
                height={30}
                viewBox="0 0 512 512"
                style={{ enableBackground: "new 0 0 512 512" }}
                xmlSpace="preserve"
                >
                <g>
                    <path
                    d="M101.095 146.557V73.401c0-6.196-5.023-11.219-11.219-11.219H52.493c-6.196 0-11.219 5.023-11.219 11.219v73.156"
                    fill="#e5e9ea"
                    />
                    <path
                    d="M68.441 146.557V62.182H52.493c-6.196 0-11.219 5.023-11.219 11.219v73.156"
                    fill="#d1d1d1"
                    />
                    <path
                    d="M512 159.89v273.711c0 18.766-15.214 33.98-33.98 33.98H33.98c-18.766 0-33.98-15.214-33.98-33.98V159.89c0-18.766 15.214-33.98 33.98-33.98h67.19c14.472 0 27.366-9.164 32.11-22.841l12.403-35.798a33.984 33.984 0 0 1 32.11-22.852h198.214c14.472 0 27.355 9.174 32.099 22.852l12.413 35.798a33.97 33.97 0 0 0 32.099 22.841h25.401c18.767 0 33.981 15.214 33.981 33.98z"
                    fill="#fcb65f"
                    />
                    <path
                    d="M512 218.384v215.218c0 18.766-15.214 33.98-33.98 33.98H33.98c-18.766 0-33.98-15.214-33.98-33.98V218.384h512z"
                    fill="#53bce9"
                    />
                    <circle cx="256" cy="294.139" r="141.573" fill="#e5e9ea" />
                    <path
                    d="M356.101 294.139c0 29.477-12.737 55.975-33.019 74.303C305.33 384.481 281.819 394.25 256 394.25c-25.809 0-49.33-9.77-67.082-25.809-20.281-18.317-33.029-44.826-33.029-74.303s12.748-55.986 33.029-74.292c17.753-16.05 41.273-25.809 67.082-25.809 25.819 0 49.33 9.77 67.082 25.809 20.282 18.318 33.019 44.816 33.019 74.293z"
                    fill="#566368"
                    />
                    <path
                    d="M255.997 253.955c-22.158 0-40.185 18.027-40.185 40.186s18.027 40.185 40.185 40.185 40.185-18.027 40.185-40.185-18.027-40.186-40.185-40.186z"
                    fill="#435054"
                    />
                    <circle cx="97.332" cy="410.237" r="28.338" fill="#566368" />
                </g>
                </svg>
            </div>
          </div>
          <div className="btn-content">
            <span className="btn-label">Snap a Photo</span>
            {/* <span className="btn-desc">Single high-res capture</span> */}
            {/* <span className="btn-tag">Instant</span> */}
          </div>
          <div className="btn-arrow">→</div>
        </button>

        <div className="divider">
          <div className="divider-line" />
          <span className="divider-text">or</span>
          <div className="divider-line" />
        </div>

        <button className="capture-btn btn-reel" onClick={onReelModeSelect}>
          <div className="shimmer-layer" />
          <div className="btn-icon-wrap">
            <div className="btn-icon-bg" />
            <div className="btn-icon"> 
              <svg
                xmlns="http://www.w3.org/2000/svg"
                xmlnsXlink="http://www.w3.org/1999/xlink"
                width="30"
                height="30"
                viewBox="0 0 510 510"
                style={{ enableBackground: "new 0 0 512 512" }}
                xmlSpace="preserve"
              >
                <g>
                  <linearGradient id="a">
                    <stop offset="0" stopColor="#dc4955"></stop>
                    <stop offset="1" stopColor="#c4237c"></stop>
                  </linearGradient>

                  <linearGradient
                    id="c"
                    xlinkHref="#a"
                    x1="39"
                    x2="441.664"
                    y1="39"
                    y2="441.664"
                    gradientUnits="userSpaceOnUse"
                  ></linearGradient>

                  <linearGradient id="b">
                    <stop offset="0" stopColor="#8a1958" stopOpacity="0"></stop>
                    <stop offset="1" stopColor="#8a1958"></stop>
                  </linearGradient>

                  <linearGradient
                    id="d"
                    xlinkHref="#b"
                    x1="255"
                    x2="255"
                    y1="367"
                    y2="495.063"
                    gradientUnits="userSpaceOnUse"
                  ></linearGradient>

                  <linearGradient
                    id="e"
                    xlinkHref="#a"
                    x1="271"
                    x2="271"
                    y1="399.654"
                    y2="123.867"
                    gradientUnits="userSpaceOnUse"
                  ></linearGradient>

                  <linearGradient
                    id="f"
                    xlinkHref="#b"
                    x1="446.48"
                    x2="263.48"
                    y1="464.39"
                    y2="297.39"
                    gradientUnits="userSpaceOnUse"
                  ></linearGradient>

                  <linearGradient
                    id="g"
                    x1="177.535"
                    x2="304.311"
                    y1="205.465"
                    y2="332.24"
                    gradientUnits="userSpaceOnUse"
                  >
                    <stop offset="0" stopColor="#eef4ff"></stop>
                    <stop offset="1" stopColor="#cfe7fd"></stop>
                  </linearGradient>

                  <linearGradient
                    id="h"
                    x1="271.224"
                    x2="297.224"
                    y1="300.212"
                    y2="348.212"
                    gradientUnits="userSpaceOnUse"
                  >
                    <stop offset="0" stopColor="#8aaadc" stopOpacity="0"></stop>
                    <stop offset="1" stopColor="#8aaadc"></stop>
                  </linearGradient>

                  <path
                    fill="url(#c)"
                    d="M403.41 0H106.59C47.72 0 0 47.72 0 106.59v296.82C0 462.28 47.72 510 106.59 510h296.82C462.28 510 510 462.28 510 403.41V106.59C510 47.72 462.28 0 403.41 0z"
                  />

                  <path
                    fill="url(#e)"
                    d="M193.678 421.333c-42.428-.001-76.946-34.518-76.946-76.944V165.611c0-42.427 34.518-76.944 76.946-76.944 13.307 0 26.562 3.592 38.333 10.388l154.829 89.389c24.061 13.892 38.427 38.773 38.427 66.556s-14.366 52.665-38.427 66.556l-154.829 89.389c-11.77 6.795-25.026 10.388-38.332 10.388z"
                  />

                  <path
                    fill="url(#g)"
                    d="m373.813 204.035-148.778-85.896c-39.233-22.651-88.273 5.663-88.273 50.965v171.791c0 45.302 49.041 73.616 88.273 50.965l148.778-85.896c39.233-22.65 39.233-79.278 0-101.929z"
                  />
                </g>
              </svg>
            </div>
          </div>
          <div className="btn-content">
            <span className="btn-label">Snap a Reel</span>
          </div>
          <div className="btn-arrow">→</div>
        </button>
      </div>
    </div>
  );
};

export default ModeSelectionModal;