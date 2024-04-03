// import * as ActionTypes from '../../Apis/ActionTypes'
import { PostImageApi, GetImageApi, RegisterApi } from '../../Apis/PROXClient'
export const ErrorHandler = () => (promise) => promise.catch(async (error) => Promise.reject(error))

export const getSendImageDataMethod = (formdata) => (dispatch) =>
  ErrorHandler(dispatch)(
    PostImageApi.sendImage(formdata).then((response) => Promise.resolve(response?.data)),
  )

export const getImageDataMethod = (formdata) => (dispatch) =>
  ErrorHandler(dispatch)(
    GetImageApi.getImage(formdata).then((response) => Promise.resolve(response?.data)),
  )

export const getRegisterDataMethod = (formdata) => (dispatch) =>
  ErrorHandler(dispatch)(
    RegisterApi.getRegister(formdata).then((response) => Promise.resolve(response?.data)),
  )
