import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageRoutes } from '../models/RootEnum'
import { toast } from 'react-toastify'
import { useTranslation } from 'react-i18next'
import { Spinner } from './common/Spinner'
import RefreshIcon from './icons/RefreshIcon'
import ShareIcon from './icons/ShareIcon'
import DownloadIcon from './icons/DownloadIcon'
import { getSendImageDataMethod } from '../redux/action/Action'
import { useAppDispatch } from '../redux/store'
import { Locals } from '../helpers/Storage'
import { CloudinaryClient } from '../Apis/PROXClient'
import { GUESTCAM_CLIENT_NAME, GUESTCAM_EVENT_NAME } from '../Apis/ApiConstants'

const CapturePictureActions = ({ capturedUrl = "", handleRefresh = () => {}, handleSharePhoto = () => {}}) => {

    const navigate = useNavigate()
    const { i18n, t } = useTranslation();
    const dispatch = useAppDispatch();
    const [isUploading, setUploading] = useState(false)

    const handleUploadPhoto = async () => {
		if(!capturedUrl.length){
			return;
		}

        setUploading(true);

        try{
            const data = await fetch(capturedUrl ?? '')
            const blob = await data.blob()
            const formdata = new FormData()
            const newFile = new File([blob], "captured.jpg")
            console.info({ data: localStorage.getItem(Locals.REGISTRATION_DATA)})
            const registration_data = JSON.parse(localStorage.getItem(Locals.REGISTRATION_DATA));
            console.info(registration_data)
            const event_id = registration_data.event_id ?? "";
            const mail_recipient_id = registration_data.id ?? "";
            formdata.append('file', newFile)
            formdata.append('locale', i18n.language)

            formdata.append('mail_recipient_id', mail_recipient_id)
            formdata.append('event_id', event_id)

            // if(registration_data){
            //     const parsed = JSON.parse(registration_data);
            //     if(parsed){
            //         Object.keys(parsed).forEach(function(key) {
            //             formdata.append(`fields[${key}]`, parsed[key])
            //         })
            //     }
            // }
            console.log("newFile: ")
            console.log(newFile)

            const dateObj = new Date();
            const month   = dateObj.getUTCMonth() + 1; // months from 1-12
            const day     = dateObj.getUTCDate();
            const year    = dateObj.getUTCFullYear();

            const newDate = `${year}-${month}-${day}`;
            const public_id = `${newDate}-${dateObj.getHours()}${dateObj.getMinutes()}${dateObj.getSeconds()}`;

            const folder = GUESTCAM_CLIENT_NAME + "/" + GUESTCAM_EVENT_NAME + newDate
            const metadata = "mail_recipient_id="+mail_recipient_id + "|event_id="+event_id
            CloudinaryClient.uploadfile(newFile, folder, {public_id: public_id}, metadata)
            .then(() => {
                setUploading(false);
                navigate(PageRoutes.ThankYou, {replace : true});
            }).catch(() => {
                console.error(e)
                setUploading(false);
                toast('Something went wrong please try again')
            })

            // dispatch(getSendImageDataMethod(formdata))
            // .then((_response) => {

            //     setUploading(false);

            //     navigate(PageRoutes.ThankYou, {replace : true});
            // })
            // .catch((e) => {
            //     console.error(e)
            //     setUploading(false);
            //     toast('Something went wrong please try again')
            // })
        }catch(e){
            console.error(e)
            setUploading(false);
            toast('Something went wrong please try again')
        }
	}

    return (
        <div className="photo-tool-section">
            <h3 className={`title ${!capturedUrl.length ? 'text-muted' : ''} `}>{t('general.satisfied')}</h3>

            <div className="photo-tool-btn-wrapper">
                <button type="button" disabled={!capturedUrl.length || isUploading} className="btn main-btn secondary-btn" onClick={handleUploadPhoto}>
                    {isUploading ? <Spinner animating color={`#515151`} /> : t('general.yes')}
                </button>

                <button type="button" disabled={!capturedUrl.length || isUploading} className="btn main-btn secondary-btn" onClick={handleRefresh}>
                    {t('general.no_retry')}
                </button>
                {/**<span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleDownloadPhoto}>
                    {isDownloading ? <Spinner animating color={`#515151`} /> : <DownloadIcon />}
                    <div className="tool-name">
                        <p className="to-name">sla op</p>
                    </div>
                </span>

                <span className={`controle-item ${capturedUrl.length > 0 ? 'active' : ''} `} onClick={handleRefresh}>
                    <RefreshIcon />
                    <div className="tool-name">
                        <p className="to-name">herneem</p>
                    </div>
                </span>*/}
            </div>
        </div>
    )
}

export default CapturePictureActions
