import React, { createContext, useContext, useMemo, useState } from "react";

type KioskUiState = {
  processing: boolean;
  modalOpen: boolean;
  splashVisible: boolean;
  setProcessing: (v: boolean) => void;
  setModalOpen: (v: boolean) => void;
  setSplashVisible: (v: boolean) => void;
};

const SplashUiContext = createContext<KioskUiState | null>(null);

export const SplashUiProvider = ({ children }: { children: React.ReactNode }) => {
  const [processing, setProcessing] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [splashVisible, setSplashVisible] = useState(false);

  const value = useMemo(
    () => ({ processing, modalOpen, splashVisible, setProcessing, setModalOpen, setSplashVisible }),
    [processing, modalOpen, splashVisible]
  );

  return <SplashUiContext.Provider value={value}>{children}</SplashUiContext.Provider>;
};

export const useSplashUi = () => {
  const ctx = useContext(SplashUiContext);
  if (!ctx) throw new Error("useSplashUi must be used inside SplashUiProvider");
  return ctx;
};
