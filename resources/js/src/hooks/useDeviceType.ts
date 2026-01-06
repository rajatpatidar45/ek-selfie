import Bowser from "bowser";

function getIOSVersion(): number | null {
  const ua = navigator.userAgent || "";
  const match = ua.match(/OS (\d+)_(\d+)_?(\d+)?/);
  
  if (match) {
    return parseInt(match[1], 10);
  }
  
  return null;
}

function isIPadOS(): boolean {
  const ua = navigator.userAgent || "";
  return ua.includes("iPad") || 
         (ua.includes("Macintosh") && navigator.maxTouchPoints > 1);
}

function isIOS(): boolean {
  const ua = navigator.userAgent || "";
  return /(iPad|iPhone|iPod)/i.test(ua) || isIPadOS();
}

function getIOSVersionString(): string | null {
  const ua = navigator.userAgent || "";
  const match = ua.match(/OS (\d+_\d+(?:_\d+)?)/);
  
  if (match) {
    return match[1].replace(/_/g, '.');
  }
  
  return null;
}

export function checkIOSVersionSupport(): boolean {
  if (!isIOS()) {
    // Non-iOS devices are supported
    return true;
  }

  const iosVersion = getIOSVersion();
  
  // If iOS 18 or above, allow access
  if (iosVersion !== null && iosVersion >= 18) {
    return true;
  }

  // If iOS below 18, block access
  return false;
}

export function getDeviceInfo() {
  const ua = navigator.userAgent || "";
  const isIOSDevice = isIOS();
  const iosVersion = getIOSVersion();
  const versionString = getIOSVersionString();
  
  return {
    isIOS: isIOSDevice,
    iosVersion,
    iosVersionString: versionString,
    isSupported: checkIOSVersionSupport()
  };
}

// Call this in your main app entry point
export function initIOSVersionCheck() {
  const deviceInfo = getDeviceInfo();
  
  if (!deviceInfo.isSupported) {
    // Show error page aur website block karo
    showUnsupportedVersionError(deviceInfo);
    return false;
  }
  
  // Website load karo
  return true;
}

function showUnsupportedVersionError(deviceInfo: any) {
  const errorHTML = `
    <!DOCTYPE html>
    <html lang="hi">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Unsupported iOS Version</title>
      <style>
        * {
          margin: 0;
          padding: 0;
          box-sizing: border-box;
        }
        
        body {
          font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
          background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          min-height: 100vh;
          display: flex;
          align-items: center;
          justify-content: center;
          padding: 20px;
        }
        
        .error-container {
          background: white;
          border-radius: 16px;
          padding: 40px 30px;
          max-width: 400px;
          width: 100%;
          box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
          text-align: center;
        }
        
        .error-icon {
          width: 80px;
          height: 80px;
          background: #fee;
          border-radius: 50%;
          margin: 0 auto 20px;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 40px;
        }
        
        h1 {
          color: #222;
          font-size: 24px;
          margin-bottom: 12px;
          font-weight: 700;
        }
        
        .version-info {
          background: #fef3f3;
          border-left: 4px solid #e74c3c;
          padding: 16px;
          border-radius: 8px;
          margin: 20px 0;
          text-align: left;
        }
        
        .version-info p {
          color: #555;
          font-size: 14px;
          margin: 8px 0;
          line-height: 1.5;
        }
        
        .current-version {
          font-weight: 600;
          color: #e74c3c;
          font-size: 16px;
        }
        
        .message {
          color: #666;
          font-size: 15px;
          line-height: 1.6;
          margin: 20px 0;
        }
        
        .update-steps {
          background: #f0f4ff;
          padding: 16px;
          border-radius: 8px;
          text-align: left;
          margin: 20px 0;
        }
        
        .update-steps h3 {
          color: #333;
          font-size: 14px;
          margin-bottom: 12px;
          font-weight: 600;
        }
        
        .update-steps ol {
          margin-left: 20px;
          color: #666;
          font-size: 13px;
          line-height: 1.8;
        }
        
        .update-steps li {
          margin: 8px 0;
        }
        
        .button {
          width: 100%;
          padding: 14px;
          background: #667eea;
          color: white;
          border: none;
          border-radius: 8px;
          font-size: 16px;
          font-weight: 600;
          cursor: pointer;
          margin-top: 20px;
          transition: background 0.3s;
        }
        
        .button:active {
          background: #5568d3;
        }
        
        .footer {
          color: #999;
          font-size: 12px;
          margin-top: 16px;
        }
      </style>
    </head>
    <body>
      <div class="error-container">
        <div class="error-icon">⚠️</div>
        
        <h1>Unsupported iOS Version</h1>
        
        <div class="version-info">
          <p>❌ Aapka Device Supported Nahi Hai</p>
          <p style="margin-top: 12px;">
            <span class="current-version">Current: iOS ${deviceInfo.iosVersionString}</span>
          </p>
          <p style="margin-top: 8px; color: #e74c3c; font-weight: 600;">
            Required: iOS 18+
          </p>
        </div>
        
        <p class="message">
          Yeh website iOS 18 aur usse uper ke versions mein hi kaam karti hai. Aapka device update karna padega.
        </p>
        
        <div class="update-steps">
          <h3>📱 Update Kaise Karein:</h3>
          <ol>
            <li><strong>Settings</strong> kholen</li>
            <li><strong>General</strong> mein jayen</li>
            <li><strong>Software Update</strong> par tap karein</li>
            <li>Latest version download aur install karein</li>
            <li>Update ke baad website dobara kholen</li>
          </ol>
        </div>
        
        <button class="button" onclick="location.reload()">🔄 Dobara Check Karein</button>
        
        <p class="footer">Agar problem rahe toh support se contact karein</p>
      </div>
    </body>
    </html>
  `;
  
  // Replace entire page with error
  document.open();
  document.write(errorHTML);
  document.close();
}