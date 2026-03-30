import { use } from "i18next";
import React, { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import { PageRoutes } from "../models/RootEnum";

const ModeSelectionModal = ({ onImageModeSelect, onReelModeSelect }) => {
  const navigate = useNavigate();

  return (
    <div className="mode-select-model">
      <div className="modal-card">
        <button className="close-btn" onClick={() => navigate(PageRoutes.Background, { replace: true })}>✕</button>
        <h4 className="modal-title">
          Ready to capture <br />
          <span>something with the player?</span>
        </h4>
        <p className="modal-sub">Choose your capture mode with the player</p>
        <div className="text-center">
          <button className=" main-btn mb-3" onClick={onImageModeSelect} style={{ cursor: 'pointer'}} >
            Snap a Photo
          </button>
          <button className=" main-btn" onClick={onReelModeSelect} style={{ cursor: 'pointer'}}>
            Snap a Reel
          </button>
        </div>
      </div>
    </div>
  );
};

export default ModeSelectionModal;