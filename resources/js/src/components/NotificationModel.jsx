import React from 'react';
import { useTranslation } from 'react-i18next';
const NotificationModel = ({ currentMessage, modalMessage, handleOverlayClick, handleCheckAgain, isAnimating, isChecking, showCheckAgain }) => {
    const { t } = useTranslation();
    const displayedMessage = modalMessage || currentMessage;
    return (
        <div className='modal-overlay-artist-page' id='modal-overlay-artist-page' onClick={handleOverlayClick}>
            <div
                className="modal-container "
                id="modal"
                role="dialog"
                aria-modal="true"
                tabIndex={-1}
                onClick={(e) => e.stopPropagation()}
            >
                <div className='model-header'>
                    <header className="title">
                        <span className="emoji">
                                <svg
                                xmlns="http://www.w3.org/2000/svg"
                                width={24}
                                height={24}
                                viewBox="0 0 100 100"
                                style={{ enableBackground: "new 0 0 512 512" }}
                                xmlSpace="preserve"
                                >
                                <g>
                                    <g style={{ fill: "#f9c442", opacity: 1 }}>
                                    <path d="M36.98 37.41s20.28 20.36 20.4 28.92-20.71 28.76-20.71 28.76 20.2-20.82 28.76-20.7 28.92 20.4 28.92 20.4-20.28-20.36-20.4-28.92 20.71-28.76 20.71-28.76-20.2 20.82-28.76 20.7-28.92-20.4-28.92-20.4z" />
                                    <path d="M9.57 11s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73C14.22 15.63 9.57 11 9.57 11z" />
                                    <path d="M79.39 29.04s4.63 4.65 4.66 6.61-4.73 6.57-4.73 6.57 4.62-4.76 6.57-4.73c1.96.03 6.61 4.66 6.61 4.66s-4.63-4.65-4.66-6.61 4.73-6.57 4.73-6.57-4.62 4.76-6.57 4.73-6.61-4.66-6.61-4.66z" />
                                    <path d="M4.74 49.11s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47c1.43.02 4.84 3.41 4.84 3.41s-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
                                    <path d="M86 68.88s3.39 3.41 3.41 4.84-3.47 4.81-3.47 4.81 3.38-3.48 4.81-3.47 4.84 3.41 4.84 3.41-3.39-3.41-3.41-4.84 3.47-4.81 3.47-4.81-3.38 3.48-4.81 3.47c-1.43-.02-4.84-3.41-4.84-3.41z" />
                                    <path d="M31.26 10.52S44.3 23.61 44.38 29.11 31.06 47.6 31.06 47.6s12.99-13.39 18.49-13.31 18.59 13.12 18.59 13.12S55.1 34.32 55.02 28.82s13.32-18.49 13.32-18.49-12.99 13.39-18.49 13.31-18.59-13.12-18.59-13.12z" />
                                    <path d="M20.04 66.23s8.7 8.73 8.75 12.41-8.89 12.34-8.89 12.34 8.67-8.93 12.34-8.88 12.41 8.75 12.41 8.75-8.7-8.73-8.75-12.41 8.89-12.34 8.89-12.34-8.67 8.93-12.34 8.88-12.41-8.75-12.41-8.75z" />
                                    </g>
                                </g>
                                </svg>
                        </span>
                        <span>{t('background_page.model_heading')}</span>
                    </header>
                    <p className="subtitle" aria-live="polite">
                        {t('background_page.model_subheading')}
                    </p>
                </div>
                {/* {showCheckAgain && <div className="spinner"></div>} */}
                <div className="spinner"></div>
                    <div className="side-stars left">
                        {[
                        { x: "-74px", y: "-18px", s: 1, d: "0ms" },
                        { x: "-62px", y: "14px", s: 0.9, d: "120ms" },
                        { x: "-48px", y: "-36px", s: 0.7, d: "260ms" },
                        { x: "-86px", y: "28px", s: 0.8, d: "420ms" },
                        { x: "-52px", y: "42px", s: 0.7, d: "640ms" }
                        ].map((s, i) => (
                        <span
                            key={i}
                            style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
                        />
                        ))}
                    </div>
                    <div className="side-stars right">
                        {[
                        { x: "74px", y: "-18px", s: 1, d: "80ms" },
                        { x: "62px", y: "12px", s: 0.9, d: "240ms" },
                        { x: "48px", y: "-34px", s: 0.7, d: "380ms" },
                        { x: "86px", y: "26px", s: 0.8, d: "540ms" },
                        { x: "52px", y: "40px", s: 0.7, d: "760ms" }
                        ].map((s, i) => (
                        <span
                            key={i}
                            style={{ "--x": s.x, "--y": s.y, "--s": s.s, "--d": s.d }}
                        />
                        ))}
                    </div>
                {showCheckAgain && (
                    <p className="expected">
                        {t('background_page.model_expected_time_label')} <strong>{t('background_page.model_expected_time_value')}</strong>
                    </p>
                )}
                <p className="fun" >
                    <span className={isAnimating ? 'fade-out' : 'swap'}>
                        {displayedMessage}
                    </span>
                </p>
                {showCheckAgain && (
                    <button className="primary" onClick={handleCheckAgain} disabled={isChecking} aria-busy={isChecking}>
                        <span className="btnlabel">{isChecking ? t('background_page.model_checking') : t('background_page.model_check_again')}</span>
                    </button>
                )}
            </div>
        </div>
    )
}
export default NotificationModel;
