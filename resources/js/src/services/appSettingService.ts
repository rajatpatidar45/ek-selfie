import { AppSettingApi } from "../Apis/PROXClient";

let appSettings: any = null;
let settingsPromise: Promise<any> | null = null;

export const AppSettingApiData = async () => {
  const res = await AppSettingApi.getSettings();
  return res.data;
};

export const initAppSettings = () => {
  if (!settingsPromise) {
    settingsPromise = AppSettingApiData().then((data) => {
      appSettings = data;
      // console.log('App Settings Loaded:', appSettings);
      return data;
    });
  }
  return settingsPromise;
};

export const getAppSettingsAsync = async () => {
  if (appSettings) return appSettings;
  return await initAppSettings();
};
