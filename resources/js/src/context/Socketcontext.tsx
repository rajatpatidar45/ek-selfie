import React, { createContext, useContext, useEffect, useState } from "react";
import { socket } from "../socket";

type SocketContextType = {
  socket: typeof socket;
  connected: boolean;
  printerStatus: string;
  remainingCapacity: number;
  boothName: string;
  printerName: string;
  isPrinting: boolean;
};

const SocketContext = createContext<SocketContextType | null>(null);

export const SocketProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [connected, setConnected] = useState(false);
  const [printerStatus, setPrinterStatus] = useState("");
  const [remainingCapacity, setRemainingCapacity] = useState(0);
  const [boothName, setBoothName] = useState("");
  const [printerName, setPrinterName] = useState("");
  const [isPrinting, setIsPrinting] = useState(false);


  useEffect(() => {
    socket.on("connect", () => {
      console.log("Socket connected");
      setConnected(true);
    });

    socket.on("disconnect", () => {
      console.log("Socket disconnected");
      setConnected(false);
      setIsPrinting(false);
      setPrinterStatus("");
      setRemainingCapacity(0);
    });

    const updateIdentity = (payload?: any) => {
      const booth =
        typeof payload?.booth_name === "string"
          ? payload.booth_name
          : typeof payload?.boothName === "string"
            ? payload.boothName
            : "";
      const printer =
        typeof payload?.printer_name === "string"
          ? payload.printer_name
          : typeof payload?.printerName === "string"
            ? payload.printerName
            : "";

      if (booth) setBoothName(booth);
      if (printer) setPrinterName(printer);
    };

    socket.on("agent_identity", updateIdentity);

    socket.on("printer_state", (state) => {
      const nextStatus = String(state?.status ?? "").toUpperCase();
      const nextCapacity = Number(
        state?.remaining_capacity ?? state?.remaining_prints ?? 0
      );
      setPrinterStatus(nextStatus);
      setRemainingCapacity(Number.isFinite(nextCapacity) ? nextCapacity : 0);
      updateIdentity(state);
      // console.log("Remaining capacity:", Number.isFinite(nextCapacity) ? nextCapacity : 0);

      setIsPrinting(nextStatus === "PRINTING");
      // console.log("Printer state updated:", state);
    });

    socket.on("print_result", () => {
      setIsPrinting(false);
    });

    socket.on("error", () => {
      setIsPrinting(false);
    });
    socket
      .discover()
      .catch((error) => {
        console.warn("Socket discovery failed, using fallback URLs", error);
      })
      .finally(() => {
        socket.connect();
      });

    return () => {
      socket.off("connect");
      socket.off("disconnect");
      socket.off("agent_identity", updateIdentity);
      socket.off("print_result");
      socket.off("error");
      socket.off("printer_status");
      socket.off("printer_state");
      socket.disconnect();
    };
  }, []);

  return (
    <SocketContext.Provider value={{ socket, connected, printerStatus, remainingCapacity, boothName, printerName, isPrinting }}>
      {children}
    </SocketContext.Provider>
  );
};

export const useSocket = () => {
  const ctx = useContext(SocketContext);
  if (!ctx) throw new Error("useSocket must be used inside SocketProvider");
  return ctx;
};
