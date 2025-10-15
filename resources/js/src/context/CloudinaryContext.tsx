// src/context/CloudinaryContext.tsx
import React, { createContext, useContext, useEffect, useState } from "react";
import { CLOUDINARY_URL, CLOUDINARY_NAME, CLOUDINARY_PRESET, VITE_APP_CLOUDINARY_NAME, VITE_GUESTCAM_EVENT_NAME } from "../helpers/constants";
import { Locals } from "../helpers/Storage";
import { CloudinaryApi, type CloudinarySignatureData } from "../Apis/PROXClient";


interface CloudinaryResponse {
  secure_url: string;
  public_id: string;
  [key: string]: any;
}

interface CloudinaryContextType {
  uploadImageToCloudinary: (blobImage: Blob) => Promise<CloudinaryResponse | null>;
  uploadResponses: CloudinaryResponse[];
  uploading: boolean;
}

const CloudinaryContext = createContext<CloudinaryContextType | undefined>(undefined);

export const CloudinaryProvider = ({ children }: { children: React.ReactNode }) => {
  const [uploading, setUploading] = useState(false);
  const [uploadResponses, setUploadResponses] = useState<CloudinaryResponse[]>([]);

  const uploadImageToCloudinary = async (blobImage: Blob): Promise<CloudinaryResponse | null> => {
    setUploading(true);

    // const folder = `${VITE_APP_CLOUDINARY_NAME}/${VITE_GUESTCAM_EVENT_NAME}/assets/background_images`;
    // const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA) || '{}');
    // const event_id = registration_data?.event_id ?? '';
    // // const public_id = date('Ymd-His') . '_' . event_id . '_' . rand(0, 1000);
    // const now = new Date();
    // const ymdHis = now.toISOString().replace(/[-:T.]/g, '').slice(0, 15); // YYYYMMDDHHMMSS
    // const random = Math.floor(Math.random() * 1000);
    // const public_id = `${ymdHis}_${event_id}_${random}`;
    
    // const formData = new FormData();
    // formData.append("file", blobImage);
    // formData.append("upload_preset", CLOUDINARY_PRESET);
    // formData.append("folder", folder);
    // formData.append("public_id", public_id);

    try {

        // ✅ CHANGED: Get signature from backend instead of using unsigned preset
      const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA) || '{}');
      const event_id = registration_data?.event_id ?? '';
      const signatureWrapper = await CloudinaryApi.getSignature(event_id);

      if (!signatureWrapper) throw new Error("Failed to get Cloudinary signature");
      const signatureData: CloudinarySignatureData = signatureWrapper.data;

      const formData = new FormData();
      formData.append("file", blobImage);
      formData.append("api_key", signatureData.api_key);
      formData.append("timestamp", signatureData.timestamp.toString());
      formData.append("signature", signatureData.signature);
      formData.append("folder", signatureData.folder);
      formData.append("public_id", signatureData.public_id);
      formData.append("resource_type", 'image');

      const response = await fetch(
        `${CLOUDINARY_URL}/${CLOUDINARY_NAME}/image/upload`,
        { method: "POST", body: formData }
      );

      if (!response.ok) {
        throw new Error(`Cloudinary upload failed: ${response.statusText}`);
      }

      const fullData = await response.json();
      setUploadResponses((prev) => [...prev, fullData]); // ✅ Save all uploads
      return fullData;
    } catch (error) {
      console.error("Upload failed:", error);
      return null;
    } finally {
      setUploading(false);
    }
  };

  return (
    <CloudinaryContext.Provider
      value={{ uploadImageToCloudinary, uploadResponses, uploading }}
    >
      {children}
    </CloudinaryContext.Provider>
  );
};

export const useCloudinary = () => {
  const context = useContext(CloudinaryContext);
  if (!context) throw new Error("useCloudinary must be used within a CloudinaryProvider");
  return context;
};
