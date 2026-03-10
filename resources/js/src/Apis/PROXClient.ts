import axios, { Axios, type AxiosInstance, type AxiosResponse, type RawAxiosRequestConfig } from 'axios'
import { FetchRquest } from '../utils/FetchRequest'
import * as ApiContants from './ApiConstants'
import type { AppSettings } from '../models/AppSettings'
import type { Artist } from '../models/Artist'
import type { Combination } from '../models/Media'
import type { Register } from '../models/Register'
import type { ResponseWrapper } from '../models/ResponseWrapper'
import type { PageTranslations } from '../models/Translations'
import { Team } from '../models/Team'
import { Field } from '../interface/FieldServiceInterface'
import { Filter } from '../interface/FilterServiceInterface'
import { BASE_URL } from './ApiConstants'
import * as Sentry from "@sentry/react";
import { PrinterDetail } from '../models/PrinterDetail'

// axios.defaults.withCredentials = true;

function CreateClient(
  baseURL: string | undefined,
  headers: Record<string, string>,
  _getHeaders?: any,
): AxiosInstance {
  const axiosClient = axios.create({ baseURL: baseURL, headers: headers })
  axiosClient.interceptors.response.use(function (response) {
    return response
  }, function (error) {
    Sentry.captureException(error);
    return Promise.reject(error);
  });
  return axiosClient
}
const API_HEADER = {
  Accept: 'application/json',
  'Content-Type': 'application/json',
  'Content-Transfer-Encoding': 'base64',
}

class PROXClient {
  private static instance: PROXClient
  private apiClient: AxiosInstance
  private constructor(client: AxiosInstance) {
    this.apiClient = client
  }
  public static client(): PROXClient {
    if (!this.instance)
      this.instance = new PROXClient(
        CreateClient(ApiContants.BASE_URL, API_HEADER, async (headers: any) => headers),
      )
    return this.instance
  }

  public get<T>(path: string, params?: any): Promise<AxiosResponse<T>> {
    return this.apiClient.get<T>(path, { params: params })
  }
  public post<T>(
    path: string,
    data: any,
    config?: { headers: { 'Content-Type': string } },
  ): Promise<AxiosResponse<any>> {
    return this.apiClient.post<T>(path, data, config)
  }
  public put<T>(
    path: string,
    data: any,
    config?: RawAxiosRequestConfig,
  ): Promise<AxiosResponse<any>> {
    return this.apiClient.put<T>(path, data, config)
  }
  public delete(path: string, config?: RawAxiosRequestConfig): Promise<AxiosResponse<any>> {
    return this.apiClient.delete(path, config)
  }
}

export class AppSettingApi {
  static getSettings(): Promise<ResponseWrapper<AppSettings>> {
    return PROXClient.client()
      .get<ResponseWrapper<AppSettings>>('/app_settings')
      .then((r) => Promise.resolve(r.data))
  }

  static getSettingsValue(keys: string[], is_kiosk?: boolean): Promise<AxiosResponse<any>> {
    return PROXClient.client().get('/app_settings/value', { keys, is_kiosk })
  }

  static getTranslation(translation_url: string): Promise<PageTranslations> {
    return FetchRquest<PageTranslations>(translation_url, {
      // method: 'GET',
      mode: 'no-cors',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
    })
  }
}
export class PrinterSettingApi {
  static getPrinterSettings(): Promise<ResponseWrapper<PrinterDetail>> {
    return PROXClient.client()
      .get<ResponseWrapper<PrinterDetail>>('/printer-agents/printer-details')
      .then((r) => Promise.resolve(r.data))
  }

  static getPrinterSettingsValue(booth_name: string, printer_name: string): Promise<AxiosResponse<any>> {
    return PROXClient.client().get('/printer-agents/printer-details', { booth_name, printer_name });
  }
}
export class ArtistApi {
  static getArtist(query: string): Promise<ResponseWrapper<Array<Artist>>> {
    return PROXClient.client()
      .get<ResponseWrapper<Array<Artist>>>('/artists?'+query)
      .then((r) => Promise.resolve(r.data))
  }
}

export class MediaApi {
  static getMedias(query: string): Promise<ResponseWrapper<Array<Combination>>> {
    return PROXClient.client()
      .get<ResponseWrapper<Array<Combination>>>('/medias?'+query)
      .then((r) => Promise.resolve(r.data))
  }
}

export class TeamApi {
  static getTeams(): Promise<ResponseWrapper<Array<Team>>> {
    return PROXClient.client()
      .get<ResponseWrapper<Array<Team>>>('/teams')
      .then((r) => Promise.resolve(r.data))
  }
}

// API to create media objects directlly

export class PostImageApi {
  static sendImage(payload: any): Promise<AxiosResponse<any>> {
    return PROXClient.client().post(ApiContants.MEDIA_OBJECT_END_POINT, payload, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })
  }
}
export class GetImageApi {
  static getImage(payload: any): Promise<AxiosResponse<any>> {
    return PROXClient.client().get(ApiContants.GET_END_POINT, payload)
  }
}
export class RegisterApi {
  static register(payload: Register): Promise<AxiosResponse<any>> {
    return PROXClient.client().post('/user-register', payload)
  }
}

export class FieldApi {
  static getFields(): Promise<Array<Field>> {
    return PROXClient.client()
      .get<Array<Field>>('/get-fields')
      .then((r) => Promise.resolve(r.data?.data))
  }
}

export class FilterApi {
  static getFilters(): Promise<ResponseWrapper<Array<Filter>>> {
    return PROXClient.client()
      .get<ResponseWrapper<Array<Filter>>>('/filters')
      .then((r) => Promise.resolve(r.data))
  }
}
export class BackgroundApi {
  static getBackgrounds(bg_type: string): Promise<ResponseWrapper<Array<Filter>>> {
    return PROXClient.client()
      .get<ResponseWrapper<Array<Filter>>>('/backgrounds', { params: { bg_type } })
      .then((r) => Promise.resolve(r.data))
  }
}

export interface CloudinarySignatureData {
  signature: string;
  timestamp: number;
  api_key: string;
  folder: string;
  public_id: string;
}

export class CloudinaryApi {
  static getSignature(event_id: string): Promise<CloudinarySignatureData> {
    return PROXClient.client()
      .get<CloudinarySignatureData>('/cloudinary/signature', { params: { event_id } })
      .then((r) => Promise.resolve(r.data));
  }
}
export class QrApi {
  static generateQr(id: string): Promise<AxiosResponse<any>> {
    return PROXClient.client().get(`/generate-qr/${id}`);
  }   
}

export class CheckAndRegisterApi {
  static checkAndRegister(payload: { email: string, locale: string }): Promise<AxiosResponse<any>> {
    return PROXClient.client().post('/check-and-register', payload)
  }
}

export class StatsApi {
  static sendStats(payload: any): Promise<AxiosResponse<any>> {
    return PROXClient.client().post('/stats/store', payload)
  }
}

export class GifImageApi {
  static getGifImage( payload : {camera_type: string, position: string, hand_type: string, locale: string}): Promise<AxiosResponse<any>> {
    return PROXClient.client()
      .get('/app_settings/gif',  payload )
  }
}
