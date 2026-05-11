import { IS_KIOSK_MODE } from "./helpers/constants";

type Listener = (data?: any) => void;

type PrinterAgent = {
  port?: number | null;
  ws_urls?: string[];
  host_ips?: string[];
  booth_name?: string;
  printer_name?: string;
};

type ActiveAgentsResponse = {
  ws_urls?: string[];
  agents?: PrinterAgent[];
};

type ActiveAgentsApiEnvelope = {
  data?: ActiveAgentsResponse;
  status?: boolean;
  status_code?: number;
};

type AgentIdentity = {
  booth_name?: string;
  printer_name?: string;
};

class WsSocketClient {
  private ws: WebSocket | null = null;
  private url: string;
  private urls: string[] = [];
  private currentUrlIndex = 0;
  private manualDisconnect = false;
  private listeners = new Map<string, Set<Listener>>();
  private agentIdentityByUrl = new Map<string, AgentIdentity>();

  constructor(url: string) {
    this.url = url;
    this.urls = [url];
  }

  connect() {
    if (this.ws?.readyState === WebSocket.OPEN) return;
    if (this.ws?.readyState === WebSocket.CONNECTING) {
      // Safari/iPad can leave sockets stuck in CONNECTING after network changes.
      // Force-reset so periodic retry can establish a fresh connection.
      try {
        this.ws.close();
      } catch {
        // ignore
      }
      this.ws = null;
    }
    if (this.ws?.readyState === WebSocket.CLOSED) {
      this.ws = null;
    }

    this.manualDisconnect = false;
    this.currentUrlIndex = 0;
    this.connectCurrentUrl();
  }

  async discover(endpoint = "/api/printer-agents/active"): Promise<void> {
    if(!IS_KIOSK_MODE) return;
    try {
      // console.log("[socket] Discovering printer agents from:", endpoint);
      const response = await fetch(endpoint, {
        method: "GET",
        headers: { Accept: "application/json" },
      });
      if (!response.ok) {
        console.warn("[socket] Discovery request failed:", response.status, response.statusText);
        this.urls = [];
        return;
      }

      const raw = (await response.json()) as ActiveAgentsResponse | ActiveAgentsApiEnvelope;
      // console.log("[socket] Discovery response payload:", raw);
      const payload =
        raw &&
        typeof raw === "object" &&
        "data" in raw &&
        raw.data &&
        typeof raw.data === "object"
          ? (raw.data as ActiveAgentsResponse)
          : (raw as ActiveAgentsResponse);
      const isHttpsPage = window.location.protocol === "https:";
      const preferredProtocol = isHttpsPage ? "wss://" : "ws://";
      const discovered: string[] = [];
      this.agentIdentityByUrl.clear();

      const addUrl = (rawUrl?: string) => {
        if (typeof rawUrl !== "string") return;
        const url = rawUrl.trim();
        if (!/^wss?:\/\//i.test(url)) return;
        if (isHttpsPage && !/^wss:\/\//i.test(url)) return;
        if (!discovered.includes(url)) discovered.push(url);
      };

      const toWsUrl = (host: string, port?: number | null) => {
        const safeHost = String(host || "").trim();
        if (!safeHost) return null;
        if (typeof port === "number" && Number.isFinite(port) && port > 0) {
          return `${preferredProtocol}${safeHost}:${port}`;
        }
        return `${preferredProtocol}${safeHost}`;
      };

      (payload?.agents ?? []).forEach((agent) => {
        const port = typeof agent?.port === "number" ? agent.port : null;
        const boothName = typeof agent?.booth_name === "string" ? agent.booth_name : "";
        const printerName = typeof agent?.printer_name === "string" ? agent.printer_name : "";
        // console.log({port});
        const hostIps = Array.isArray(agent?.host_ips) ? agent.host_ips : [];
        // console.log({hostIps});
        const wsUrls = Array.isArray(agent?.ws_urls) ? agent.ws_urls : [];
        // console.log({wsUrls});

        hostIps.forEach((ip) => {
          const builtUrl = toWsUrl(ip, port);
          if (builtUrl) {
            addUrl(builtUrl);
            if (boothName || printerName) {
              this.agentIdentityByUrl.set(builtUrl, {
                booth_name: boothName,
                printer_name: printerName,
              });
            }
          }
        });

        wsUrls
          .filter((rawUrl) => {
            try {
              const hostname = new URL(rawUrl).hostname;
              return hostIps.includes(hostname);
            } catch {
              return false;
            }
          })
          .forEach((rawUrl) => {
            addUrl(rawUrl);
            if (boothName || printerName) {
              this.agentIdentityByUrl.set(rawUrl, {
                booth_name: boothName,
                printer_name: printerName,
              });
            }
          });

        wsUrls.forEach((rawUrl) => {
          addUrl(rawUrl);
          if (boothName || printerName) {
            this.agentIdentityByUrl.set(rawUrl, {
              booth_name: boothName,
              printer_name: printerName,
            });
          }
        });
      });

      (payload?.ws_urls ?? []).forEach(addUrl);

      this.urls = discovered;
      this.currentUrlIndex = 0;
      // console.log("[socket] Discovery URLs:", this.urls);
      if (this.urls.length === 0) {
        console.warn("[socket] Active endpoint returned no usable secure agent URLs for this page protocol");
      }
    } catch (error) {
      this.urls = [];
      console.warn("[socket] Discovery threw an error; no fallback WS URL will be used", error);
    }
  }

  private connectCurrentUrl() {
    if(!IS_KIOSK_MODE) return;
    const targetUrl = this.urls[this.currentUrlIndex];
    if (!targetUrl) {
      console.warn("[socket] No discovered WebSocket URL available; skipping connection attempt");
      this.dispatch("disconnect");
      return;
    }
    // console.log("Attempting to connect to WebSocket at:", targetUrl);
    try {
      this.ws = new WebSocket(targetUrl);
    } catch (error) {
      console.warn("[socket] Failed to create WebSocket for URL:", targetUrl, error);
      this.ws = null;
      if (this.currentUrlIndex < this.urls.length - 1) {
        this.currentUrlIndex += 1;
        this.connectCurrentUrl();
        return;
      }
      this.dispatch("disconnect");
      return;
    }
    // console.log("Attempting to connect to WebSocket at:", targetUrl);

    this.ws.onopen = () => {
      this.dispatch("connect");
      const targetIdentity = this.agentIdentityByUrl.get(targetUrl);
      if (targetIdentity && (targetIdentity.booth_name || targetIdentity.printer_name)) {
        this.dispatch("agent_identity", targetIdentity);
      }
    };

    this.ws.onclose = (_e) => {
      // console.log("WS close", e.code, e.reason, e.wasClean);
      this.ws = null;
      if (this.manualDisconnect) {
        this.dispatch("disconnect");
        return;
      }

      if (this.currentUrlIndex < this.urls.length - 1) {
        this.currentUrlIndex += 1;
        this.connectCurrentUrl();
        return;
      }

      this.dispatch("disconnect");
    };

    this.ws.onerror = (_e) => {
      // Surface connection loss immediately; onclose will still run for fallback/retry.
      this.dispatch("disconnect");
    };

    this.ws.onmessage = (event) => {
      try {
        const parsed = JSON.parse(event.data);
        const eventName = parsed?.event;
        const payload = parsed?.data;

        if (typeof eventName === "string") {
          this.dispatch(eventName, payload);
          return;
        }

        const type = parsed?.type;
        if (typeof type === "string") {
          if (type === "STATUS") {
            const identity = this.extractIdentity(payload);
            if (identity) this.dispatch("agent_identity", identity);
            this.dispatch("printer_state", payload);
            this.dispatch("printer_status", payload);
            return;
          }
          if (type === "PRINT_RESULT") {
            this.dispatch("print_result", payload);
            return;
          }
          if (type === "ERROR") {
            this.dispatch("error", payload);
            return;
          }
        }

        // Compatibility: some agents send raw printer state/status objects
        // without wrapping in { event, data }.
        if (
          parsed &&
          typeof parsed === "object" &&
          ("status" in parsed ||
            "remaining_prints" in parsed ||
            "remaining_capacity" in parsed)
        ) {
          const identity = this.extractIdentity(parsed);
          if (identity) this.dispatch("agent_identity", identity);
          this.dispatch("printer_status", parsed);
          this.dispatch("printer_state", parsed);
        }
      } catch {
        // Ignore non-JSON messages.
      }
    };
  }

  disconnect() {
    if (!this.ws) return;
    this.manualDisconnect = true;
    this.ws.close();
    this.ws = null;
  }

  on(event: string, listener: Listener) {
    if (!this.listeners.has(event)) {
      this.listeners.set(event, new Set());
    }
    this.listeners.get(event)?.add(listener);
  }

  off(event: string, listener?: Listener) {
    if (!this.listeners.has(event)) return;

    if (!listener) {
      this.listeners.delete(event);
      return;
    }

    this.listeners.get(event)?.delete(listener);
  }

  emit(event: string, data?: any) {
    if (!this.ws || this.ws.readyState !== WebSocket.OPEN) return;
    if (event === "print_image") {
      this.ws.send(
        JSON.stringify({
          type: "PRINT",
          data: { url: data?.imageUrl ?? data?.url ?? "" },
        })
      );
      return;
    }
    if (event === "add_prints" || event === "reset_printer_count") {
      const rawCount = Number(data?.count);
      const count = Number.isFinite(rawCount) ? Math.trunc(rawCount) : 0;
      if (count <= 0) return;
      this.ws.send(
        JSON.stringify({
          type: "ADD_PRINTS",
          count,
        })
      );
      return;
    }

    this.ws.send(JSON.stringify({ event, data }));
  }

  private dispatch(event: string, payload?: any) {
    const handlers = this.listeners.get(event);
    if (!handlers) return;
    handlers.forEach((handler) => handler(payload));
  }

  private extractIdentity(payload?: any): AgentIdentity | null {
    if (!payload || typeof payload !== "object") return null;

    const boothName =
      typeof payload?.booth_name === "string"
        ? payload.booth_name
        : typeof payload?.boothName === "string"
          ? payload.boothName
          : "";
    const printerName =
      typeof payload?.printer_name === "string"
        ? payload.printer_name
        : typeof payload?.printerName === "string"
          ? payload.printerName
          : "";

    if (!boothName && !printerName) return null;
    return { booth_name: boothName, printer_name: printerName };
  }
}

const wsUrl =
  (window.location.protocol === "https:" ? "wss://" : "ws://") + window.location.host;

export const socket = new WsSocketClient(wsUrl);
