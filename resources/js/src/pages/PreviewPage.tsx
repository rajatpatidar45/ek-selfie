import React, {useEffect, useState} from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { type TranslationState } from '../HOC/withAppSettings'
import { type PreviewModel, withPreview, type URLType } from '../HOC/withPreview'
import { Spinner } from '../components/common/Spinner'
import { imageDownload } from '../hooks/imageDownload'
import { useAppSettings } from '../hooks/useAppSettings'
import { PageRoutes } from '../models/RootEnum'
import { useDispatch } from 'react-redux'
import { getSendImageDataMethod } from '../redux/action/Action'
import {toast} from "react-toastify";
import _ from 'lodash'
import { useTranslation } from 'react-i18next'

const PreviewPage = ({
  url,
  selectedArtist,
  clearSelectedArtist,
}: PreviewModel & URLType & TranslationState) => {
  const appSettingsState = useAppSettings()
  const { t, i18n } = useTranslation();
  const [isDownloading, setDownloading] = useState<boolean>(false)
  const dispatch: any = useDispatch()
  const navigate = useNavigate()
    useEffect(() => {
        if (!url) {
            navigate(PageRoutes.Artists.replace(':locale', i18n.resolvedLanguage))
        }
    }, [url])
  const handleSubmit = async (e: any) => {
    e.preventDefault()
    const data = await fetch(url ?? '')
    const blob = await data.blob()
    const user_id = localStorage.getItem('user_id');
    const mail_recipient_id = localStorage.getItem('email');
    const event_id = localStorage.getItem('event_id');
    const formdata = new FormData()
    formdata.append('image', blob, 'image.jpg')
    formdata.append('user_id', user_id ?? "")
    formdata.append('mail_recipient_id', mail_recipient_id ?? "")
    formdata.append('event_id', event_id ?? "")

    setDownloading(true)
    console.log('Upload media code is commented out, if you want to upload enabled the code first.');
    // dispatch(getSendImageDataMethod(formdata))
    //   .then((_response: any) => {
    //     downloadImage()
    //   })
    //   .catch((error: Error) => {
    //       setDownloading(false)
    //       console.error(error)
    //       toast(t('preview.uploading') + " " + (_.first(error?.response?.data?.data?.image) ?? 'Something went wrong please try again'))
    //   })
  }
    const downloadImage = async () => {
        if (url) {
            imageDownload({
                url,
                start: () => {
                    setDownloading(true)
                },
                finish: () => {
                    setDownloading(false)
                    setTimeout(() => {
                        clearSelectedArtist && clearSelectedArtist()
                        navigate(PageRoutes.ThankYou.replace(':locale', i18n.resolvedLanguage))
                    }, 1000)
                },
                name: selectedArtist?.name?.replace(' ', '-') ?? undefined,
                exception: error => {
                    console.error(error)
                    toast(t('preview.downloading') + " " + (error?.response?.message ?? 'Something went wrong please try again'))
                }
            })
        }
    }


  const style: React.CSSProperties = {
    overflow: 'hidden',
  }
  const buttons = <>
      <div className='btn_one'>
          <button type='submit' onClick={(e) => handleSubmit(e)} className='btn_submit form_submit like-color'>
              {t('preview.accept')}
              <span className='ml-2'>
                  <img src='/images/thumb.svg' />
              </span>
          </button>
      </div>
      <div className='btn_two'>
          <button type='submit' onClick={() => navigate(PageRoutes.Liveview.replace(':locale', i18n.resolvedLanguage))}
              className='btn_submit form_submit'
          >
            {t('preview.cancel')}
            <span className='ml-2'>
              <img src='/images/dislike.svg' />
            </span>
          </button>
      </div>
  </>
    const loader = <>
        <Spinner animating={true} color={appSettingsState?.appSettings?.app_primary_color}/>
        <span style={{color: appSettingsState?.appSettings?.app_primary_color}}>
          { t('preview.uploading')}
        </span>
    </>
  return (
    <>
      <div className='meet_team_wrapper main-wrapper padding_36 preview_wrapper ' style={style}>
        {/* <div className='header_logo d-block'>
          <div className='team_logo register_header'>
            <div className='preview-logo-div'>
              <img src={appSettingsState?.appSettings?.second_logo} alt='' className='img-fluid' />
            </div>
          </div>
        </div> */}
        <div className='team_logo register_header justify-content-center'>
          <div className='desk_width'>
            <div className='preview_img-user d-flex'>
              <div className='preview_logo update_logo live_img'>
                <h2 className='text-center mb-4 team_title title-background'>
                  {t('preview.title')}
                </h2>
                <div className='img-preview preview_main'>
                  {/* <img src='/images/preview_mock.png' alt='' /> */}
                  <img src={url} alt='' />
                </div>
                <div className='button-container'>
                    {isDownloading ? loader : buttons}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}
export default withPreview(PreviewPage)
