import React, { createContext, useContext, useEffect, useState } from "react";
import { socket } from "../socket";

type SocketContextType = {
  socket: typeof socket;
  connected: boolean;
  printerStatus: string;
  remainingCapacity: number; 
};

const SocketContext = createContext<SocketContextType | null>(null);

export const SocketProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [connected, setConnected] = useState(false);
  const [printerStatus, setPrinterStatus] = useState("");
  const [remainingCapacity, setRemainingCapacity] = useState(0); 


  useEffect(() => {
    socket.on("connect", () => {
      console.log("Socket connected");
      setConnected(true);
    });

    socket.on("disconnect", () => {
      console.log("Socket disconnected");
      setConnected(false);
    });

    socket.on("printer_state", (state) => {
      const nextCapacity = Number(
        state?.remaining_capacity ?? state?.remaining_prints ?? 0
      );
      setRemainingCapacity(Number.isFinite(nextCapacity) ? nextCapacity : 0);
      // console.log("Remaining capacity:", Number.isFinite(nextCapacity) ? nextCapacity : 0);

      if (state?.status) {
        setPrinterStatus(state.status);
      }
      // console.log("Printer state updated:", state);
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
      socket.off("printer_status");
      socket.off("printer_state");
      socket.disconnect();
    };
  }, []);

  return (
    <SocketContext.Provider value={{ socket, connected, printerStatus, remainingCapacity }}>
      {children}
    </SocketContext.Provider>
  );
};

export const useSocket = () => {
  const ctx = useContext(SocketContext);
  if (!ctx) throw new Error("useSocket must be used inside SocketProvider");
  return ctx;
};
