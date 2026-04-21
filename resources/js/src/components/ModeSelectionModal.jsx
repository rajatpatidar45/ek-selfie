import { use } from "i18next";
import React, { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import { PageRoutes } from "../models/RootEnum";
import { useTranslation } from "react-i18next";
import { Locals } from "../helpers/Storage";

const ModeSelectionModal = ({ onImageModeSelect, onReelModeSelect }) => {
  const navigate = useNavigate();
  const { t, i18n } = useTranslation();
  const isBackgroundNotAvailable = localStorage.getItem(Locals.IS_BACKGROUND_NOT_AVAILABLE) === 'true' ? true : false;

  const handleClose = () => {
    if (isBackgroundNotAvailable) {
      navigate(PageRoutes.Artists);
      return;
    } else {
      navigate(PageRoutes.Background);
      return;
    }
  }

  return (
    <div className="mode-select-model">
      <div className="modal-card">
        <button className="close-btn" onClick={handleClose}>✕</button>
        <h4 className="modal-title">
          {t('photo_reel_selector_menu.title')}
        </h4>
        <p className="modal-sub">{t('photo_reel_selector_menu.subtitle')}</p>
        <div className="text-center">
          <button className=" main-btn mb-3 photo-button" onClick={onImageModeSelect} style={{ cursor: 'pointer'}} >
            {t('photo_reel_selector_menu.snap_photo')}
          </button>
          <button className=" main-btn video-button" onClick={onReelModeSelect} style={{ cursor: 'pointer'}}>
            {t('photo_reel_selector_menu.snap_reel')}
          </button>
        </div>
      </div>
    </div>
  );
};

export default ModeSelectionModal;