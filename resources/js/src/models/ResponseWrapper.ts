export interface ResponseWrapper<Data> {
  data?: Data,
  status?: boolean,
  status_code?: number
}
